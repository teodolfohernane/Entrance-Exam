<?php
session_start();
require_once '../../config/database.php';

// Check if user is student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header('Location: ../../index.php');
    exit();
}

$exam_id = $_GET['exam_id'] ?? null;
if (!$exam_id) {
    header('Location: exam.php');
    exit();
}

// Ensure exam_attempts table has is_auto_submitted column
try {
    $table_check = $pdo->query("SHOW TABLES LIKE 'exam_attempts'");
    if ($table_check->rowCount() > 0) {
        $columns_stmt = $pdo->query("DESCRIBE exam_attempts");
        $columns = $columns_stmt->fetchAll(PDO::FETCH_ASSOC);
        $existing_columns = array_column($columns, 'Field');
        
        // Add is_auto_submitted column if it doesn't exist
        if (!in_array('is_auto_submitted', $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE exam_attempts ADD COLUMN is_auto_submitted BOOLEAN DEFAULT FALSE");
            } catch (PDOException $e) {
                // Column might already exist
            }
        }
        
        // Add answered_questions column if it doesn't exist
        if (!in_array('answered_questions', $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE exam_attempts ADD COLUMN answered_questions INT DEFAULT 0");
            } catch (PDOException $e) {
                // Column might already exist
            }
        }
    }
} catch (PDOException $e) {
    // Table doesn't exist or other error
}

// Create student_answers table if it doesn't exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS student_answers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        attempt_id INT NOT NULL,
        question_id INT NOT NULL,
        answer TEXT,
        is_correct BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (attempt_id),
        INDEX (question_id),
        FOREIGN KEY (attempt_id) REFERENCES exam_attempts(id) ON DELETE CASCADE
    )");
    
    // Check if table exists and add missing columns
    $table_check = $pdo->query("SHOW TABLES LIKE 'student_answers'");
    if ($table_check->rowCount() > 0) {
        $columns_stmt = $pdo->query("DESCRIBE student_answers");
        $columns = $columns_stmt->fetchAll(PDO::FETCH_ASSOC);
        $existing_columns = array_column($columns, 'Field');
        
        // Add answer column if it doesn't exist
        if (!in_array('answer', $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE student_answers ADD COLUMN answer TEXT");
            } catch (PDOException $e) {
                // Column might already exist
            }
        }
        
        // Add is_correct column if it doesn't exist
        if (!in_array('is_correct', $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE student_answers ADD COLUMN is_correct BOOLEAN DEFAULT FALSE");
            } catch (PDOException $e) {
                // Column might already exist
            }
        }
        
        // Add created_at column if it doesn't exist
        if (!in_array('created_at', $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE student_answers ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            } catch (PDOException $e) {
                // Column might already exist
            }
        }
    }
} catch (PDOException $e) {
    // Table creation failed
}

// Get exam details
try {
    $exam_stmt = $pdo->prepare("
        SELECT e.*, s.name as strand_name
        FROM exams e 
        LEFT JOIN strands s ON e.strand_id = s.id
        WHERE e.id = ? AND e.is_active = TRUE
    ");
    $exam_stmt->execute([$exam_id]);
    $exam = $exam_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$exam) {
        header('Location: exam.php');
        exit();
    }
    
    // Check if student has already completed this exam
    $check_stmt = $pdo->prepare("SELECT COUNT(*) as attempts FROM exam_attempts WHERE exam_id = ? AND student_id = ?");
    $check_stmt->execute([$exam_id, $_SESSION['user_id']]);
    $completed_attempts = $check_stmt->fetch(PDO::FETCH_ASSOC)['attempts'];
    
    if ($completed_attempts >= $exam['attempts_allowed']) {
        header('Location: exam.php');
        exit();
    }
    
} catch (PDOException $e) {
    header('Location: exam.php');
    exit();
}

// Get active exam policy
$policy = null;
try {
    $policy_stmt = $pdo->prepare("SELECT * FROM exam_policies WHERE is_active = TRUE ORDER BY created_at DESC LIMIT 1");
    $policy_stmt->execute();
    $policy = $policy_stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Policy fetch failed, continue without policy
}

// Fetch questions from database that were created by admin
$questions = [];
try {
    // Get questions with options from database
    $questions_stmt = $pdo->prepare("
        SELECT q.*, 
               GROUP_CONCAT(
                   CONCAT(qo.id, ':', qo.option_text, ':', qo.is_correct) 
                   ORDER BY qo.id SEPARATOR '|'
               ) as options
        FROM questions q 
        LEFT JOIN question_options qo ON q.id = qo.question_id 
        WHERE q.exam_id = ? 
        GROUP BY q.id 
        ORDER BY q.id
    ");
    $questions_stmt->execute([$exam_id]);
    $db_questions = $questions_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convert database format to the format expected by the form
    foreach ($db_questions as $db_question) {
        $question_options = [];
        $correct_answer = 0;
        
        if ($db_question['options']) {
            $option_parts = explode('|', $db_question['options']);
            foreach ($option_parts as $index => $part) {
                $option_data = explode(':', $part, 3);
                if (count($option_data) >= 3) {
                    $question_options[] = $option_data[1]; // option text
                    if ($option_data[2] == '1') {
                        $correct_answer = $index; // correct answer index
                    }
                }
            }
        }
        
        $questions[] = [
            'id' => $db_question['id'],
            'question' => $db_question['question_text'],
            'options' => $question_options,
            'correct' => $correct_answer
        ];
    }
    
} catch (PDOException $e) {
    // Fallback to generated questions if database fetch fails
    $questions = generateCategoryQuestions('General');
}

// Handle manual submission via AJAX
if (isset($_POST['submit_exam'])) {
    header('Content-Type: application/json');
    
    $answers = $_POST['answers'] ?? [];
    
    try {
        // Direct submission (more reliable)
    $correct_answers = 0;
    $total_questions = count($questions);
        $answered_questions = count($answers);
        
        // Calculate score - unanswered questions count as wrong
        foreach ($questions as $question_index => $question) {
            if (isset($answers[$question_index])) {
                // Student answered this question
                if ($question['correct'] == $answers[$question_index]) {
            $correct_answers++;
        }
            }
            // If student didn't answer, it counts as wrong (no need to increment correct_answers)
    }
    
        // Calculate percentage based on total questions (unanswered = wrong)
    $percentage = $total_questions > 0 ? ($correct_answers / $total_questions) * 100 : 0;
    
        // Get attempt number
        $attempt_number = $completed_attempts + 1;
        
        // Create new attempt record
        $create_stmt = $pdo->prepare("
            INSERT INTO exam_attempts (exam_id, student_id, attempt_number, start_time, end_time, score, total_questions, percentage, status, is_auto_submitted, answered_questions) 
            VALUES (?, ?, ?, NOW(), NOW(), ?, ?, ?, 'completed', ?, ?)
        ");
        $create_stmt->execute([$exam_id, $_SESSION['user_id'], $attempt_number, $correct_answers, $total_questions, $percentage, 0, $answered_questions]);
        
        $attempt_id = $pdo->lastInsertId();
        
        // Save individual answers - include unanswered questions as wrong
        foreach ($questions as $question_index => $question) {
            $question_id = $question['id'];
            $student_answer = isset($answers[$question_index]) ? $answers[$question_index] : '';
            $is_correct = isset($answers[$question_index]) && $question['correct'] == $answers[$question_index];
            
            $answer_stmt = $pdo->prepare("
                INSERT INTO student_answers (attempt_id, question_id, answer, is_correct) 
                VALUES (?, ?, ?, ?)
            ");
            $answer_stmt->execute([$attempt_id, $question_id, $student_answer, $is_correct]);
        }
        
        echo json_encode([
            'success' => true, 
            'attempt_id' => $attempt_id, 
            'message' => 'Exam submitted successfully'
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
        exit();
}

// Handle auto-submission via AJAX
if (isset($_POST['auto_submit_exam'])) {
    header('Content-Type: application/json');
    
    $answers = $_POST['answers'] ?? [];
    
    try {
        // Use direct submission (more reliable than API call)
        $correct_answers = 0;
        $total_questions = count($questions);
        $answered_questions = count($answers);
        
        // Calculate score - unanswered questions count as wrong
        foreach ($questions as $question_index => $question) {
            if (isset($answers[$question_index])) {
                // Student answered this question
                if ($question['correct'] == $answers[$question_index]) {
                    $correct_answers++;
                }
            }
            // If student didn't answer, it counts as wrong (no need to increment correct_answers)
        }
        
        // Calculate percentage based on total questions (unanswered = wrong)
        $percentage = $total_questions > 0 ? ($correct_answers / $total_questions) * 100 : 0;
        
        // Get attempt number
        $attempt_number = $completed_attempts + 1;
        
        // Create new attempt record
        $create_stmt = $pdo->prepare("
            INSERT INTO exam_attempts (exam_id, student_id, attempt_number, start_time, end_time, score, total_questions, percentage, status, is_auto_submitted, answered_questions) 
            VALUES (?, ?, ?, NOW(), NOW(), ?, ?, ?, 'completed', ?, ?)
        ");
        $create_stmt->execute([$exam_id, $_SESSION['user_id'], $attempt_number, $correct_answers, $total_questions, $percentage, 1, $answered_questions]);
        
        $attempt_id = $pdo->lastInsertId();
        
        // Save individual answers - include unanswered questions as wrong
        foreach ($questions as $question_index => $question) {
            $question_id = $question['id'];
            $student_answer = isset($answers[$question_index]) ? $answers[$question_index] : '';
            $is_correct = isset($answers[$question_index]) && $question['correct'] == $answers[$question_index];
            
            $answer_stmt = $pdo->prepare("
                INSERT INTO student_answers (attempt_id, question_id, answer, is_correct) 
                VALUES (?, ?, ?, ?)
            ");
            $answer_stmt->execute([$attempt_id, $question_id, $student_answer, $is_correct]);
        }
        
        echo json_encode([
            'success' => true, 
            'attempt_id' => $attempt_id, 
            'message' => 'Exam automatically submitted due to time expiration'
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit();
}

// Fallback function for generating questions (only used if database fetch fails)
function generateCategoryQuestions($category_name) {
    return [
        [
            'id' => 0,
            'question' => 'What is the capital of the Philippines?',
            'options' => ['Manila', 'Cebu', 'Davao', 'Quezon City'],
            'correct' => 0
        ],
        [
            'id' => 1,
            'question' => 'Who wrote "Noli Me Tangere"?',
            'options' => ['Jose Rizal', 'Andres Bonifacio', 'Emilio Aguinaldo', 'Juan Luna'],
            'correct' => 0
        ],
        [
            'id' => 2,
            'question' => 'What is the largest planet in our solar system?',
            'options' => ['Earth', 'Saturn', 'Jupiter', 'Neptune'],
            'correct' => 2
        ]
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="user-id" content="<?php echo $_SESSION['user_id']; ?>">
    <title>Take Exam - <?php echo htmlspecialchars($exam['title']); ?></title>
    <link rel="stylesheet" href="../../assets/css/main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        window.userId = <?php echo $_SESSION['user_id']; ?>;
    </script>
    <style>
        :root {
            --primary-color: #2EB62C;
            --primary-dark: #259624;
            --primary-light: #4BC849;
            --text-primary: #2c3e50;
            --text-secondary: #6c757d;
            --text-light: #adb5bd;
            --border-color: #e9ecef;
            --background: #f8f9fa;
            --white: #ffffff;
            --shadow: 0 2px 12px rgba(0,0,0,0.08);
            --shadow-hover: 0 4px 20px rgba(0,0,0,0.12);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--background);
            color: var(--text-primary);
            line-height: 1.6;
        }
        
        .exam-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        
        .exam-header {
            background: var(--white);
            padding: 40px;
            border-radius: 16px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
            border: 1px solid var(--border-color);
        }
        
        .exam-title {
            color: var(--text-primary);
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 12px;
            letter-spacing: -0.5px;
        }
        
        .exam-description {
            color: var(--text-secondary);
            font-size: 16px;
            margin-bottom: 24px;
            line-height: 1.5;
        }
        
        .exam-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px;
            background: rgba(46, 182, 44, 0.05);
            border-radius: 12px;
            border: 1px solid rgba(46, 182, 44, 0.1);
        }
        
        .info-item i {
            color: var(--primary-color);
            font-size: 18px;
            width: 20px;
            text-align: center;
        }
        
        .info-item span {
            color: var(--text-primary);
            font-weight: 500;
            font-size: 14px;
        }
        
        .policy-section {
            background: var(--white);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            margin-bottom: 24px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: box-shadow 0.3s ease;
        }
        
        .policy-section:hover {
            box-shadow: var(--shadow-hover);
        }
        
        .policy-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 20px 30px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .policy-header i {
            font-size: 18px;
            color: #ffc107;
        }
        
        .policy-header h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
        }
        
        .policy-content {
            padding: 30px;
        }
        
        .policy-content h4 {
            color: var(--text-primary);
            font-size: 20px;
            font-weight: 600;
            margin: 0 0 20px 0;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--border-color);
        }
        
        .policy-text {
            color: var(--text-secondary);
            line-height: 1.7;
            font-size: 15px;
            background: rgba(46, 182, 44, 0.02);
            padding: 24px;
            border-radius: 12px;
            border: 1px solid rgba(46, 182, 44, 0.1);
        }
        
        .timer-section {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 20px 30px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        
        .timer-label {
            font-size: 16px;
            font-weight: 500;
        }
        
        .timer-display {
            font-size: 24px;
            font-weight: 700;
            font-family: 'Courier New', monospace;
            letter-spacing: 2px;
            transition: color 0.3s ease;
        }
        
        .progress-section {
            margin-bottom: 20px;
        }
        
        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
            color: var(--text-secondary);
        }
        
        .progress-bar {
            background: var(--border-color);
            height: 6px;
            border-radius: 3px;
            overflow: hidden;
        }
        
        .progress-fill {
            background: linear-gradient(90deg, var(--primary-color), var(--primary-light));
            height: 100%;
            transition: width 0.4s ease;
            border-radius: 3px;
        }
        
        .question-container {
            background: var(--white);
            padding: 40px;
            border-radius: 16px;
            box-shadow: var(--shadow);
            margin-bottom: 24px;
            border: 1px solid var(--border-color);
            transition: box-shadow 0.3s ease;
        }
        
        .question-container:hover {
            box-shadow: var(--shadow-hover);
        }
        
        .question-number {
            color: var(--primary-color);
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 20px;
        }
        
        .question-text {
            font-size: 20px;
            font-weight: 500;
            margin-bottom: 30px;
            line-height: 1.6;
            color: var(--text-primary);
        }
        
        .options {
            list-style: none;
        }
        
        .option {
            margin-bottom: 16px;
        }
        
        .option input[type="radio"] {
            display: none;
        }
        
        .option label {
            cursor: pointer;
            display: flex;
            align-items: center;
            padding: 20px 24px;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            transition: all 0.3s ease;
            background: var(--white);
            font-size: 16px;
            font-weight: 400;
            position: relative;
        }
        
        .option label::before {
            content: '';
            width: 20px;
            height: 20px;
            border: 2px solid var(--border-color);
            border-radius: 50%;
            margin-right: 16px;
            transition: all 0.3s ease;
            flex-shrink: 0;
        }
        
        .option label:hover {
            border-color: var(--primary-color);
            background: rgba(46, 182, 44, 0.02);
            transform: translateY(-1px);
        }
        
        .option input[type="radio"]:checked + label {
            border-color: var(--primary-color);
            background: rgba(46, 182, 44, 0.08);
        }
        
        .option input[type="radio"]:checked + label::before {
            border-color: var(--primary-color);
            background: var(--primary-color);
            box-shadow: inset 0 0 0 4px white;
        }
        
        .submit-section {
            background: var(--white);
            padding: 40px;
            border-radius: 16px;
            box-shadow: var(--shadow);
            text-align: center;
            border: 1px solid var(--border-color);
        }
        
        .btn {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            padding: 16px 40px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(46, 182, 44, 0.3);
            letter-spacing: 0.5px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(46, 182, 44, 0.4);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .btn:disabled {
            background: var(--border-color);
            color: var(--text-light);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .alert {
            padding: 20px 24px;
            border-radius: 12px;
            margin-bottom: 24px;
            border-left: 4px solid;
            font-weight: 500;
        }
        
        .alert-danger {
            background: rgba(220, 53, 69, 0.1);
            border-color: #dc3545;
            color: #721c24;
        }
        
        .no-questions {
            text-align: center;
            padding: 60px 40px;
            color: var(--text-secondary);
        }
        
        .no-questions i {
            font-size: 48px;
            color: var(--text-light);
            margin-bottom: 20px;
        }
        
        .no-questions h3 {
            font-size: 20px;
            margin-bottom: 12px;
            color: var(--text-primary);
        }
        
        @media (max-width: 768px) {
            .exam-container {
                padding: 20px 15px;
            }
            
            .exam-header {
                padding: 30px 24px;
            }
            
            .exam-title {
                font-size: 24px;
            }
            
            .exam-info {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            
            .question-container {
                padding: 30px 24px;
            }
            
            .question-text {
                font-size: 18px;
            }
            
            .option label {
                padding: 16px 20px;
                font-size: 15px;
            }
            
            .timer-section {
                flex-direction: column;
                gap: 12px;
                text-align: center;
            }
            
            .timer-display {
                font-size: 20px;
            }
            
            .policy-section {
                margin-bottom: 20px;
            }
            
            .policy-header {
                padding: 16px 20px;
            }
            
            .policy-header h3 {
                font-size: 16px;
            }
            
            .policy-content {
                padding: 20px;
            }
            
            .policy-content h4 {
                font-size: 18px;
            }
            
            .policy-text {
                padding: 20px;
                font-size: 14px;
            }
        }
        
        .dashboard-icon {
            color: #ff6b35;
        }
        
        .exam-icon {
            color: #4a90e2;
        }
        
        .result-icon {
            color: #7ed321;
        }
        
        .recommendation-icon {
            color: #ff6b35;
        }
        
        .settings-icon {
            color: #9013fe;
        }
        
        .logout-icon {
            color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="exam-container">
        <div class="exam-header">
            <h1 class="exam-title"><?php echo htmlspecialchars($exam['title']); ?></h1>
            <?php if ($exam['description']): ?>
                <p class="exam-description"><?php echo htmlspecialchars($exam['description']); ?></p>
            <?php endif; ?>
            
            <div class="exam-info">
                <div class="info-item">
                    <i class="fas fa-clock"></i>
                    <span>Duration: <?php echo $exam['duration_minutes']; ?> minutes</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-question-circle"></i>
                    <span>Questions: <?php echo count($questions); ?></span>
                </div>
                <div class="info-item">
                    <i class="fas fa-trophy"></i>
                    <span>Passing Score: <?php echo $exam['passing_score']; ?>%</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-graduation-cap"></i>
                    <span>Strand: <?php echo htmlspecialchars($exam['strand_name'] ?? 'General'); ?></span>
                </div>
            </div>
            
            <?php if ($policy): ?>
            <div class="policy-section">
                <div class="policy-header">
                    <i class="fas fa-gavel"></i>
                    <h3>Exam Policy</h3>
                </div>
                <div class="policy-content">
                    <h4><?php echo htmlspecialchars($policy['title']); ?></h4>
                    <div class="policy-text">
                        <?php echo nl2br(htmlspecialchars($policy['content'])); ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="timer-section">
                <div class="timer-label">
                    <i class="fas fa-stopwatch"></i>
                    Time Remaining
                </div>
                <div class="timer-display" id="time-display"><?php echo $exam['duration_minutes']; ?>:00</div>
            </div>
            
            <div class="progress-section">
                <div class="progress-label">
                    <span>Progress</span>
                    <span id="progress-text">0 of <?php echo count($questions); ?> answered</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 0%"></div>
                </div>
            </div>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($questions)): ?>
            <div class="question-container no-questions">
                <i class="fas fa-question-circle"></i>
                <h3>No Questions Available</h3>
                <p>There are currently no questions available for this exam. Please contact your instructor.</p>
            </div>
        <?php else: ?>
            <form method="POST" id="exam-form">
                <?php foreach ($questions as $index => $question): ?>
                    <div class="question-container" data-question="<?php echo $index; ?>">
                        <div class="question-number">Question <?php echo $index + 1; ?> of <?php echo count($questions); ?></div>
                        <div class="question-text"><?php echo htmlspecialchars($question['question']); ?></div>
                        
                        <ul class="options">
                            <?php foreach ($question['options'] as $optionIndex => $option): ?>
                                <li class="option">
                                    <input type="radio" 
                                           name="answers[<?php echo $index; ?>]" 
                                           value="<?php echo $optionIndex; ?>" 
                                           id="q<?php echo $index; ?>_opt<?php echo $optionIndex; ?>">
                                    <label for="q<?php echo $index; ?>_opt<?php echo $optionIndex; ?>">
                                        <?php echo htmlspecialchars($option); ?>
                                    </label>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
                
                <div class="submit-section">
                    <button type="button" class="btn" id="submit-btn" onclick="submitExam()">
                        <i class="fas fa-paper-plane"></i> Submit Exam
                    </button>
                    <p style="margin-top: 16px; color: var(--text-secondary); font-size: 14px;">
                        Make sure you have answered all questions before submitting.
                    </p>
                </div>
            </form>
        <?php endif; ?>
    </div>
    
    <script>
        // Timer functionality with persistence
        const examId = <?php echo $exam_id; ?>;
        const totalDuration = <?php echo $exam['duration_minutes'] * 60; ?>; // Total duration in seconds
        const timerDisplay = document.getElementById('time-display');
        const submitBtn = document.getElementById('submit-btn');
        
        // Initialize timer with persistence
        function initializeTimer() {
            const storageKey = `exam_timer_${examId}`;
            const now = Math.floor(Date.now() / 1000); // Current time in seconds
            
            // Check if timer already exists in localStorage
            let startTime = localStorage.getItem(storageKey);
            
            if (!startTime) {
                // First time starting this exam - set start time
                startTime = now;
                localStorage.setItem(storageKey, startTime);
            }
            
            // Calculate elapsed time
            const elapsed = now - parseInt(startTime);
            let timeRemaining = totalDuration - elapsed;
            
            // If time has already expired, submit immediately
            if (timeRemaining <= 0) {
                localStorage.removeItem(storageKey);
                autoSubmitExam();
                return;
            }
            
            return timeRemaining;
        }
        
        // Update timer display
        function updateTimer() {
            const storageKey = `exam_timer_${examId}`;
            const startTime = localStorage.getItem(storageKey);
            
            if (!startTime) {
                // Timer was cleared (exam submitted)
                return;
            }
            
            const now = Math.floor(Date.now() / 1000);
            const elapsed = now - parseInt(startTime);
            let timeRemaining = totalDuration - elapsed;
            
            if (timeRemaining <= 0) {
                // Time's up - auto submit via AJAX
                localStorage.removeItem(storageKey);
                autoSubmitExam();
                return;
            }
            
            const minutes = Math.floor(timeRemaining / 60);
            const seconds = timeRemaining % 60;
            timerDisplay.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            // Change color when time is running low
            if (timeRemaining <= 300) { // Last 5 minutes
                timerDisplay.style.color = '#ff6b6b';
            } else if (timeRemaining <= 600) { // Last 10 minutes
                timerDisplay.style.color = '#ffa726';
            } else {
                timerDisplay.style.color = 'white';
            }
        }
        
        // Auto-submit exam function
        function autoSubmitExam() {
            // Collect all answers
            const answers = {};
            document.querySelectorAll('input[type="radio"]:checked').forEach(radio => {
                const questionIndex = radio.name.replace('answers[', '').replace(']', '');
                answers[questionIndex] = radio.value;
            });
            
            // Show auto-submit message
            timerDisplay.textContent = 'TIME UP!';
            timerDisplay.style.color = '#ff0000';
            timerDisplay.style.fontWeight = 'bold';
            
            // Disable form
            document.querySelectorAll('input[type="radio"]').forEach(radio => {
                radio.disabled = true;
            });
            document.getElementById('submit-btn').disabled = true;
            document.getElementById('submit-btn').innerHTML = '<i class="fas fa-clock"></i> Auto-Submitted';
            
            // Submit via AJAX
            const formData = new FormData();
            formData.append('auto_submit_exam', '1');
            
            // Add answers as individual form fields
            Object.keys(answers).forEach(key => {
                formData.append(`answers[${key}]`, answers[key]);
            });
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show modern success message with white background
                    const message = document.createElement('div');
                    message.innerHTML = `
                        <div style="
                            position: fixed; 
                            top: 0; 
                            left: 0; 
                            width: 100%; 
                            height: 100%; 
                            background: rgba(0,0,0,0.8); 
                            z-index: 10000; 
                            display: flex; 
                            align-items: center; 
                            justify-content: center;
                            animation: fadeIn 0.3s ease-in-out;
                        ">
                            <div style="
                                background: white;
                                color: #333; 
                                padding: 40px 50px; 
                                border-radius: 20px; 
                                text-align: center; 
                                box-shadow: 0 20px 40px rgba(0,0,0,0.3);
                                max-width: 400px;
                                width: 90%;
                                animation: slideUp 0.4s ease-out;
                            ">
                                <div style="
                                    width: 80px; 
                                    height: 80px; 
                                    background: #fef3c7; 
                                    border-radius: 50%; 
                                    display: flex; 
                                    align-items: center; 
                                    justify-content: center; 
                                    margin: 0 auto 20px;
                                    animation: pulse 2s infinite;
                                ">
                                    <i class="fas fa-clock" style="font-size: 32px; color: #f59e0b;"></i>
                                </div>
                                <h3 style="margin: 0 0 10px; font-size: 24px; font-weight: 600; color: #111827;">Time's Up!</h3>
                                <p style="margin: 0 0 20px; font-size: 16px; color: #6b7280;">Your exam has been automatically submitted</p>
                                <div style="
                                    background: #f9fafb; 
                                    padding: 15px; 
                                    border-radius: 10px; 
                                    margin-bottom: 20px;
                                    border: 1px solid #e5e7eb;
                                ">
                                    <div style="font-size: 14px; color: #6b7280;">Redirecting to results in</div>
                                    <div id="countdown" style="font-size: 20px; font-weight: bold; margin-top: 5px; color: #111827;">3</div>
                                </div>
                            </div>
                        </div>
                        <style>
                            @keyframes fadeIn {
                                from { opacity: 0; }
                                to { opacity: 1; }
                            }
                            @keyframes slideUp {
                                from { transform: translateY(50px); opacity: 0; }
                                to { transform: translateY(0); opacity: 1; }
                            }
                            @keyframes pulse {
                                0%, 100% { transform: scale(1); }
                                50% { transform: scale(1.05); }
                            }
                        </style>
                    `;
                    document.body.appendChild(message);
                    
                    // Countdown timer
                    let countdown = 3;
                    const countdownElement = document.getElementById('countdown');
                    const countdownInterval = setInterval(() => {
                        countdown--;
                        countdownElement.textContent = countdown;
                        if (countdown <= 0) {
                            clearInterval(countdownInterval);
                        }
                    }, 1000);
                    
                    // Redirect to results after 3 seconds
                    setTimeout(() => {
                        window.location.href = 'results.php?attempt_id=' + data.attempt_id;
                    }, 3000);
                } else {
                    console.error('Auto-submit error:', data);
                    let errorMsg = 'Error auto-submitting exam: ' + (data.message || data.error || 'Unknown error');
                    if (data.debug) {
                        errorMsg += '\n\nDebug info:\n' + JSON.stringify(data.debug, null, 2);
                    }
                    alert(errorMsg);
                }
            })
            .catch(error => {
                console.error('Network error:', error);
                alert('Network error auto-submitting exam. Please try submitting manually.');
            });
        }
        
        // Manual submission function
        function submitExam() {
            // Show confirmation dialog first
            const answers = {};
            document.querySelectorAll('input[type="radio"]:checked').forEach(radio => {
                const questionIndex = radio.name.replace('answers[', '').replace(']', '');
                answers[questionIndex] = radio.value;
            });
            
            const totalQuestions = document.querySelectorAll('.question-container').length;
            const answeredQuestions = Object.keys(answers).length;
            const unansweredQuestions = totalQuestions - answeredQuestions;
            
            // Show confirmation popup
            const confirmMessage = document.createElement('div');
            confirmMessage.innerHTML = `
                <div style="
                    position: fixed; 
                    top: 0; 
                    left: 0; 
                    width: 100%; 
                    height: 100%; 
                    background: rgba(0,0,0,0.8); 
                    z-index: 10000; 
                    display: flex; 
                    align-items: center; 
                    justify-content: center;
                    animation: fadeIn 0.3s ease-in-out;
                ">
                    <div style="
                        background: white;
                        color: #333; 
                        padding: 40px 50px; 
                        border-radius: 20px; 
                        text-align: center; 
                        box-shadow: 0 20px 40px rgba(0,0,0,0.3);
                        max-width: 450px;
                        width: 90%;
                        animation: slideUp 0.4s ease-out;
                    ">
                        <div style="
                            width: 80px; 
                            height: 80px; 
                            background: #f3f4f6; 
                            border-radius: 50%; 
                            display: flex; 
                            align-items: center; 
                            justify-content: center; 
                            margin: 0 auto 20px;
                            border: 3px solid #e5e7eb;
                        ">
                            <i class="fas fa-question-circle" style="font-size: 32px; color: #6b7280;"></i>
                        </div>
                        <h3 style="margin: 0 0 15px; font-size: 24px; font-weight: 600; color: #111827;">Confirm Submission</h3>
                        <p style="margin: 0 0 20px; font-size: 16px; color: #6b7280;">Are you sure you want to submit your exam?</p>
                        
                        <div style="
                            background: #f9fafb; 
                            padding: 20px; 
                            border-radius: 12px; 
                            margin-bottom: 25px;
                            border: 1px solid #e5e7eb;
                        ">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                <span style="color: #374151;">Total Questions:</span>
                                <span style="font-weight: 600; color: #111827;">${totalQuestions}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                <span style="color: #374151;">Answered:</span>
                                <span style="font-weight: 600; color: #10b981;">${answeredQuestions}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #374151;">Unanswered:</span>
                                <span style="font-weight: 600; color: #ef4444;">${unansweredQuestions}</span>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 15px; justify-content: center;">
                            <button onclick="cancelSubmission()" style="
                                background: #f3f4f6; 
                                color: #374151; 
                                border: none; 
                                padding: 12px 24px; 
                                border-radius: 10px; 
                                font-weight: 600; 
                                cursor: pointer;
                                transition: all 0.2s;
                            " onmouseover="this.style.background='#e5e7eb'" onmouseout="this.style.background='#f3f4f6'">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                            <button onclick="confirmSubmission()" style="
                                background: #10b981; 
                                color: white; 
                                border: none; 
                                padding: 12px 24px; 
                                border-radius: 10px; 
                                font-weight: 600; 
                                cursor: pointer;
                                transition: all 0.2s;
                            " onmouseover="this.style.background='#059669'" onmouseout="this.style.background='#10b981'">
                                <i class="fas fa-check"></i> Submit
                            </button>
                        </div>
                    </div>
                </div>
                <style>
                    @keyframes fadeIn {
                        from { opacity: 0; }
                        to { opacity: 1; }
                    }
                    @keyframes slideUp {
                        from { transform: translateY(50px); opacity: 0; }
                        to { transform: translateY(0); opacity: 1; }
                    }
                </style>
            `;
            document.body.appendChild(confirmMessage);
            
            // Store answers globally for confirmation
            window.pendingAnswers = answers;
        }
        
        // Cancel submission function
        function cancelSubmission() {
            // Remove confirmation popup
            const confirmPopup = document.querySelector('div[style*="position: fixed"]');
            if (confirmPopup) {
                confirmPopup.remove();
            }
        }
        
        // Confirm submission function
        function confirmSubmission() {
            // Remove confirmation popup
            const confirmPopup = document.querySelector('div[style*="position: fixed"]');
            if (confirmPopup) {
                confirmPopup.remove();
            }
            
            const answers = window.pendingAnswers || {};
            
            // Disable form
            document.querySelectorAll('input[type="radio"]').forEach(radio => {
                radio.disabled = true;
            });
            document.getElementById('submit-btn').disabled = true;
            document.getElementById('submit-btn').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
            
            // Submit via AJAX
            const formData = new FormData();
            formData.append('submit_exam', '1');
            
            // Add answers as individual form fields
            Object.keys(answers).forEach(key => {
                formData.append(`answers[${key}]`, answers[key]);
            });
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show modern success message with white background
                    const message = document.createElement('div');
                    message.innerHTML = `
                        <div style="
                            position: fixed; 
                            top: 0; 
                            left: 0; 
                            width: 100%; 
                            height: 100%; 
                            background: rgba(0,0,0,0.8); 
                            z-index: 10000; 
                            display: flex; 
                            align-items: center; 
                            justify-content: center;
                            animation: fadeIn 0.3s ease-in-out;
                        ">
                            <div style="
                                background: white;
                                color: #333; 
                                padding: 40px 50px; 
                                border-radius: 20px; 
                                text-align: center; 
                                box-shadow: 0 20px 40px rgba(0,0,0,0.3);
                                max-width: 400px;
                                width: 90%;
                                animation: slideUp 0.4s ease-out;
                            ">
                                <div style="
                                    width: 80px; 
                                    height: 80px; 
                                    background: #dcfce7; 
                                    border-radius: 50%; 
                                    display: flex; 
                                    align-items: center; 
                                    justify-content: center; 
                                    margin: 0 auto 20px;
                                    animation: pulse 2s infinite;
                                ">
                                    <i class="fas fa-check-circle" style="font-size: 32px; color: #10b981;"></i>
                                </div>
                                <h3 style="margin: 0 0 10px; font-size: 24px; font-weight: 600; color: #111827;">Exam Submitted!</h3>
                                <p style="margin: 0 0 20px; font-size: 16px; color: #6b7280;">Your answers have been successfully submitted</p>
                                <div style="
                                    background: #f9fafb; 
                                    padding: 15px; 
                                    border-radius: 10px; 
                                    margin-bottom: 20px;
                                    border: 1px solid #e5e7eb;
                                ">
                                    <div style="font-size: 14px; color: #6b7280;">Redirecting to results in</div>
                                    <div id="countdown-manual" style="font-size: 20px; font-weight: bold; margin-top: 5px; color: #111827;">3</div>
                                </div>
                            </div>
                        </div>
                        <style>
                            @keyframes fadeIn {
                                from { opacity: 0; }
                                to { opacity: 1; }
                            }
                            @keyframes slideUp {
                                from { transform: translateY(50px); opacity: 0; }
                                to { transform: translateY(0); opacity: 1; }
                            }
                            @keyframes pulse {
                                0%, 100% { transform: scale(1); }
                                50% { transform: scale(1.05); }
                            }
                        </style>
                    `;
                    document.body.appendChild(message);
                    
                    // Countdown timer
                    let countdown = 3;
                    const countdownElement = document.getElementById('countdown-manual');
                    const countdownInterval = setInterval(() => {
                        countdown--;
                        countdownElement.textContent = countdown;
                        if (countdown <= 0) {
                            clearInterval(countdownInterval);
                        }
                    }, 1000);
                    
                    // Redirect to results after 3 seconds
                    setTimeout(() => {
                        window.location.href = 'results.php?attempt_id=' + data.attempt_id;
                    }, 3000);
                } else {
                    console.error('Submit error:', data);
                    alert('Error submitting exam: ' + (data.message || 'Unknown error'));
                    
                    // Re-enable form
                    document.querySelectorAll('input[type="radio"]').forEach(radio => {
                        radio.disabled = false;
                    });
                    document.getElementById('submit-btn').disabled = false;
                    document.getElementById('submit-btn').innerHTML = '<i class="fas fa-paper-plane"></i> Submit Exam';
                }
            })
            .catch(error => {
                console.error('Network error:', error);
                alert('Network error submitting exam. Please try again.');
                
                // Re-enable form
                document.querySelectorAll('input[type="radio"]').forEach(radio => {
                    radio.disabled = false;
                });
                document.getElementById('submit-btn').disabled = false;
                document.getElementById('submit-btn').innerHTML = '<i class="fas fa-paper-plane"></i> Submit Exam';
            });
        }
        
        // Initialize timer
        let timeRemaining = initializeTimer();
        
        // Update timer every second
        setInterval(updateTimer, 1000);
        
        // Progress tracking
        function updateProgress() {
            const answered = document.querySelectorAll('input[type="radio"]:checked').length;
            const total = <?php echo count($questions); ?>;
            const percentage = (answered / total) * 100;
            document.querySelector('.progress-fill').style.width = percentage + '%';
            document.getElementById('progress-text').textContent = `${answered} of ${total} answered`;
        }
        
        // Update progress when answers change
        document.querySelectorAll('input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', updateProgress);
        });
        
        // Initial progress update
        updateProgress();
        
        // Prevent accidental page refresh
        window.addEventListener('beforeunload', function(e) {
            e.preventDefault();
            e.returnValue = 'Are you sure you want to leave? Your progress will be lost.';
        });
        
        // Remove warning and clear timer when form is submitted
        document.getElementById('exam-form').addEventListener('submit', function() {
            window.removeEventListener('beforeunload', arguments.callee);
            // Clear the timer from localStorage when exam is submitted
            const storageKey = `exam_timer_${examId}`;
            localStorage.removeItem(storageKey);
        });
    </script>
    <script src="../../assets/js/activity-tracker.js"></script>
    <script src="../../assets/js/session-tracker.js"></script>
</body>
</html>
