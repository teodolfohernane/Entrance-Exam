<?php
session_start();
require_once '../../config/database.php';

// Check if user is student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header('Location: ../../index.php');
    exit();
}

// Create exam_attempts table if it doesn't exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS exam_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        exam_id INT NOT NULL,
        student_id INT NOT NULL,
        attempt_number INT NOT NULL,
        start_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        end_time TIMESTAMP NULL,
        score INT DEFAULT 0,
        total_questions INT DEFAULT 0,
        percentage DECIMAL(5,2) DEFAULT 0.00,
        status ENUM('in_progress', 'completed', 'abandoned') DEFAULT 'in_progress',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (exam_id),
        INDEX (student_id),
        INDEX (status)
    )");
} catch (PDOException $e) {
    // Table creation failed
}

// Check if the table exists and what columns it has, then add missing columns
try {
    // First, check if table exists
    $table_check = $pdo->query("SHOW TABLES LIKE 'exam_attempts'");
    if ($table_check->rowCount() > 0) {
        // Drop any existing foreign key constraints that might cause issues
        try {
            $pdo->exec("ALTER TABLE exam_attempts DROP FOREIGN KEY exam_attempts_ibfk_1");
        } catch (PDOException $e) {
            // Foreign key doesn't exist, that's fine
        }
        
        try {
            $pdo->exec("ALTER TABLE exam_attempts DROP FOREIGN KEY exam_attempts_ibfk_2");
        } catch (PDOException $e) {
            // Foreign key doesn't exist, that's fine
        }
        
        // Table exists, check columns
        $columns_stmt = $pdo->query("DESCRIBE exam_attempts");
        $columns = $columns_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $existing_columns = array_column($columns, 'Field');
        
        // Handle student_id column - check if user_id exists and rename it, or add student_id
        if (in_array('user_id', $existing_columns) && !in_array('student_id', $existing_columns)) {
            try {
                // Rename user_id to student_id
                $pdo->exec("ALTER TABLE exam_attempts CHANGE COLUMN user_id student_id INT NOT NULL DEFAULT 0");
                $pdo->exec("ALTER TABLE exam_attempts ADD INDEX (student_id)");
            } catch (PDOException $e) {
                // Rename failed, try to add student_id column
                try {
                    $pdo->exec("ALTER TABLE exam_attempts ADD COLUMN student_id INT NOT NULL DEFAULT 0");
                    $pdo->exec("ALTER TABLE exam_attempts ADD INDEX (student_id)");
                } catch (PDOException $e2) {
                    // Both failed
                }
            }
        } elseif (!in_array('student_id', $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE exam_attempts ADD COLUMN student_id INT NOT NULL DEFAULT 0");
                $pdo->exec("ALTER TABLE exam_attempts ADD INDEX (student_id)");
            } catch (PDOException $e) {
                // Column might already exist or other error
            }
        }
        
        // Add status column if it doesn't exist
        if (!in_array('status', $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE exam_attempts ADD COLUMN status ENUM('in_progress', 'completed', 'abandoned') DEFAULT 'in_progress'");
                $pdo->exec("ALTER TABLE exam_attempts ADD INDEX (status)");
            } catch (PDOException $e) {
                // Column might already exist or other error
            }
        }
        
        // Add attempt_number column if it doesn't exist
        if (!in_array('attempt_number', $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE exam_attempts ADD COLUMN attempt_number INT NOT NULL DEFAULT 1");
            } catch (PDOException $e) {
                // Column might already exist or other error
            }
        }
        
        // Add total_questions column if it doesn't exist
        if (!in_array('total_questions', $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE exam_attempts ADD COLUMN total_questions INT DEFAULT 0");
            } catch (PDOException $e) {
                // Column might already exist or other error
            }
        }
        
        // Add percentage column if it doesn't exist
        if (!in_array('percentage', $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE exam_attempts ADD COLUMN percentage DECIMAL(5,2) DEFAULT 0.00");
            } catch (PDOException $e) {
                // Column might already exist or other error
            }
        }
        
        // Add created_at column if it doesn't exist
        if (!in_array('created_at', $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE exam_attempts ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            } catch (PDOException $e) {
                // Column might already exist or other error
            }
        }
        
        // Add updated_at column if it doesn't exist
        if (!in_array('updated_at', $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE exam_attempts ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
            } catch (PDOException $e) {
                // Column might already exist or other error
            }
        }
        
        // Add is_auto_submitted column if it doesn't exist
        if (!in_array('is_auto_submitted', $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE exam_attempts ADD COLUMN is_auto_submitted BOOLEAN DEFAULT FALSE");
            } catch (PDOException $e) {
                // Column might already exist or other error
            }
        }
        
        // Add answered_questions column if it doesn't exist
        if (!in_array('answered_questions', $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE exam_attempts ADD COLUMN answered_questions INT DEFAULT 0");
            } catch (PDOException $e) {
                // Column might already exist or other error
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

// Handle exam start
if (isset($_POST['start_exam'])) {
    $exam_id = $_POST['exam_id'];
    
    // Check if student has already completed this exam (only count completed attempts)
    try {
        $check_stmt = $pdo->prepare("SELECT COUNT(*) as attempts FROM exam_attempts WHERE exam_id = ? AND student_id = ?");
        $check_stmt->execute([$exam_id, $_SESSION['user_id']]);
        $completed_attempts = $check_stmt->fetch(PDO::FETCH_ASSOC)['attempts'];
        
        // Get exam details to check attempts allowed
        $exam_stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ? AND is_active = TRUE");
        $exam_stmt->execute([$exam_id]);
        $exam = $exam_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($exam && $completed_attempts < $exam['attempts_allowed']) {
            // Don't create database record yet - just redirect to exam with exam_id
            header("Location: take_exam.php?exam_id=" . $exam_id);
            exit();
        } else {
            if (!$exam) {
                $error = "Exam not found or is not active.";
            } else {
                $error = "You have reached the maximum number of attempts for this exam.";
            }
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Fetch available exams organized by strand
try {
    $exams_stmt = $pdo->query("
        SELECT e.*, s.name as strand_name 
        FROM exams e 
        LEFT JOIN strands s ON e.strand_id = s.id 
        WHERE e.is_active = TRUE 
        ORDER BY s.name, e.created_at DESC
    ");
    $all_exams = $exams_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Organize exams by strand
    $exams_by_strand = [
        'HUMMS' => [],
        'ABM' => [],
        'STEM' => []
    ];
    
    foreach ($all_exams as $exam) {
        $strand = $exam['strand_name'] ?? '';
        // Normalize strand names to match our tabs
        if (stripos($strand, 'HUMMS') !== false || stripos($strand, 'Humanities') !== false || stripos($strand, 'Social') !== false) {
            $exams_by_strand['HUMMS'][] = $exam;
        } elseif (stripos($strand, 'ABM') !== false || stripos($strand, 'Accountancy') !== false || stripos($strand, 'Business') !== false || stripos($strand, 'Management') !== false) {
            $exams_by_strand['ABM'][] = $exam;
        } elseif (stripos($strand, 'STEM') !== false || stripos($strand, 'Science') !== false || stripos($strand, 'Technology') !== false || stripos($strand, 'Engineering') !== false || stripos($strand, 'Mathematics') !== false) {
            $exams_by_strand['STEM'][] = $exam;
        } else {
            // If no clear match, try to categorize based on exam title or description
            $title = strtolower($exam['title'] ?? '');
            $description = strtolower($exam['description'] ?? '');
            
            if (stripos($title, 'humms') !== false || stripos($title, 'humanities') !== false || stripos($title, 'social') !== false ||
                stripos($description, 'humms') !== false || stripos($description, 'humanities') !== false || stripos($description, 'social') !== false) {
                $exams_by_strand['HUMMS'][] = $exam;
            } elseif (stripos($title, 'abm') !== false || stripos($title, 'accountancy') !== false || stripos($title, 'business') !== false ||
                     stripos($description, 'abm') !== false || stripos($description, 'accountancy') !== false || stripos($description, 'business') !== false) {
                $exams_by_strand['ABM'][] = $exam;
            } elseif (stripos($title, 'stem') !== false || stripos($title, 'science') !== false || stripos($title, 'math') !== false ||
                     stripos($description, 'stem') !== false || stripos($description, 'science') !== false || stripos($description, 'math') !== false) {
                $exams_by_strand['STEM'][] = $exam;
            } else {
                // Default to STEM if no clear categorization
                $exams_by_strand['STEM'][] = $exam;
            }
        }
    }
} catch (PDOException $e) {
    $exams_by_strand = [
        'HUMMS' => [],
        'ABM' => [],
        'STEM' => []
    ];
}

// Get student's exam attempts (only completed ones for history display)
$student_attempts = [];
try {
    // First try with all columns - only show completed attempts in history
    $attempts_stmt = $pdo->prepare("
        SELECT ea.*, e.title as exam_title, e.passing_score 
        FROM exam_attempts ea 
        JOIN exams e ON ea.exam_id = e.id 
        WHERE ea.student_id = ? AND ea.status = 'completed'
        ORDER BY ea.created_at DESC
    ");
    $attempts_stmt->execute([$_SESSION['user_id']]);
    $student_attempts = $attempts_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // If that fails, try with basic columns only
    try {
        $attempts_stmt = $pdo->prepare("
            SELECT ea.id, ea.exam_id, ea.student_id, ea.start_time, ea.end_time, ea.score, 
                   e.title as exam_title, e.passing_score 
            FROM exam_attempts ea 
            JOIN exams e ON ea.exam_id = e.id 
            WHERE ea.student_id = ? AND ea.end_time IS NOT NULL
            ORDER BY ea.start_time DESC
        ");
        $attempts_stmt->execute([$_SESSION['user_id']]);
        $student_attempts = $attempts_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Add default values for missing columns
        foreach ($student_attempts as &$attempt) {
            $attempt['status'] = 'completed';
            $attempt['attempt_number'] = 1;
            $attempt['total_questions'] = 0;
            $attempt['percentage'] = 0.00;
            $attempt['created_at'] = $attempt['start_time'];
            $attempt['updated_at'] = $attempt['end_time'];
        }
    } catch (PDOException $e2) {
        $student_attempts = [];
    }
}

// Get all attempts (including in-progress) for exam logic
$all_attempts = [];
try {
    $all_attempts_stmt = $pdo->prepare("
        SELECT ea.*, e.title as exam_title, e.passing_score 
        FROM exam_attempts ea 
        JOIN exams e ON ea.exam_id = e.id 
        WHERE ea.student_id = ? 
        ORDER BY ea.created_at DESC
    ");
    $all_attempts_stmt->execute([$_SESSION['user_id']]);
    $all_attempts = $all_attempts_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $all_attempts = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="user-id" content="<?php echo $_SESSION['user_id']; ?>">
    <title>Take Exam - Student Portal</title>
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
            --sidebar-width: 280px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            color: #333;
        }
        
        .student-layout {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: var(--sidebar-width);
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            z-index: 1000;
            display: flex;
            flex-direction: column;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .user-profile {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
        }
        
        
        .user-avatar i {
            font-size: 40px;
            color: var(--primary-color);
        }
        
        .user-name {
            font-weight: 600;
            color: #333;
            font-size: 16px;
        }
        
        .user-role {
            font-size: 12px;
            color: #6c757d;
        }
        
        .sidebar-nav {
            flex: 1;
            padding: 20px 0;
        }
        
        .nav-section {
            margin-bottom: 25px;
        }
        
        .nav-section-title {
            color: #6c757d;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 0 20px 10px 20px;
            margin-bottom: 5px;
        }
        
        .nav-list {
            list-style: none;
        }
        
        .nav-item {
            margin-bottom: 2px;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 20px;
            color: #6c757d;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .nav-link:hover {
            background: #f8f9fa;
            color: #333;
        }
        
        .nav-item.active .nav-link {
            background: rgba(46, 182, 44, 0.1);
            color: var(--primary-color);
            border-left-color: var(--primary-color);
        }
        
        .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 16px;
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
        
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 0;
        }
        
        .page-banner {
            position: relative;
            overflow: hidden;
            border-radius: 16px;
            padding: 50px;
            margin-top: 20px;
            margin-bottom: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            background-color: #2EB62C;
            color: white;
        }
        
        .banner-pattern {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }
        
        .banner-content {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .banner-text h1 {
            color: white;
            font-size: 24px;
            font-weight: 600;
            margin: 0 0 4px 0;
        }
        
        .banner-text p {
            color: white;
            font-size: 16px;
            margin: 0;
        }
        
        .content-wrapper {
            padding: 0 30px;
        }
        
        .exam-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        /* Tab Styles */
        .tab-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .tab-header {
            display: flex;
            border-bottom: 1px solid #e5e7eb;
            background: #f9fafb;
            border-radius: 15px 15px 0 0;
        }

        .tab-button {
            flex: 1;
            padding: 15px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            color: #6b7280;
            transition: all 0.2s;
            border-bottom: 3px solid transparent;
        }

        .tab-button:hover {
            background: #f3f4f6;
            color: #374151;
        }

        .tab-button.active {
            color: #2EB62C;
            border-bottom-color: #2EB62C;
            background: white;
        }

        .tab-content {
            display: none;
            padding: 25px;
        }

        .tab-content.active {
            display: block;
        }

        .tab-badge {
            background: #ef4444;
            color: white;
            border-radius: 12px;
            padding: 2px 8px;
            font-size: 12px;
            margin-left: 8px;
        }
        
        .exam-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .exam-card:hover {
            transform: translateY(-5px);
        }
        
        .exam-header {
            display: flex;
            justify-content: between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .exam-title {
            color: #2c3e50;
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .exam-strand {
            color: var(--primary-color);
            font-size: 14px;
            font-weight: 500;
        }
        
        .exam-description {
            color: #6c757d;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        
        .exam-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #6c757d;
            font-size: 14px;
        }
        
        .detail-item i {
            color: var(--primary-color);
            width: 16px;
        }
        
        .exam-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .btn:disabled {
            background: #e9ecef;
            color: #6c757d;
            cursor: not-allowed;
            transform: none;
        }
        
        .attempts-section {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid #e5e7eb;
        }
        
        .section-title {
            color: #1f2937;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 3px solid #2EB62C;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-title::before {
            content: "📊";
            font-size: 20px;
        }
        
        .history-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .history-table th {
            background: #f8fafc;
            color: #374151;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 15px 20px;
            text-align: left;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .history-table td {
            padding: 18px 20px;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }
        
        .history-table tr:hover {
            background: #f9fafb;
        }
        
        .history-table tr:last-child td {
            border-bottom: none;
        }
        
        .exam-name {
            font-weight: 600;
            color: #1f2937;
            font-size: 16px;
            margin-bottom: 4px;
        }
        
        .exam-strand {
            color: #6b7280;
            font-size: 13px;
            font-weight: 500;
        }
        
        .attempt-number {
            background: #e5e7eb;
            color: #374151;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        
        .attempt-details {
            color: #6b7280;
            font-size: 14px;
            line-height: 1.5;
        }
        
        .attempt-details strong {
            color: #374151;
            font-weight: 600;
        }
        
        .attempt-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-block;
        }
        
        .status-completed {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .status-in-progress {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        
        .status-failed {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        .score-display {
            font-weight: 700;
            font-size: 16px;
        }
        
        .score-passed {
            color: #059669;
        }
        
        .score-failed {
            color: #dc2626;
        }
        
        .no-history {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }
        
        .no-history i {
            font-size: 48px;
            color: #d1d5db;
            margin-bottom: 20px;
        }
        
        .no-history h3 {
            color: #374151;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .no-history p {
            font-size: 14px;
            line-height: 1.5;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid;
        }
        
        .alert-danger {
            background: #f8d7da;
            border-color: #dc3545;
            color: #721c24;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .content-wrapper {
                padding: 0 15px;
            }
            
            .banner-content {
                padding: 0 15px;
            }
            
            .banner-text h1 {
                font-size: 24px;
            }
            
            .banner-text p {
                font-size: 14px;
            }
            
            .exam-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="student-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <?php include 'includes/top_bar.php'; ?>
        
        <div class="main-content">
            
            <div class="page-banner">
                <div class="banner-pattern">
                    <svg xmlns='http://www.w3.org/2000/svg' width='100%' height='100%' viewBox='0 0 200 200' preserveAspectRatio='xMidYMid slice'>
                        <path fill='#2EB62C' d='M0 0h200v200H0z'/>
                        <g fill='#FFFFFF' opacity='1'>
                            <path opacity='.6' d='M14 89.5l69.75-61.25L100 127z'/>
                            <path opacity='.5' d='M83.75 28.25L167 43l-67 84z'/>
                            <path opacity='.3' d='M100 127l-6 53.5-80-91z'/>
                            <path opacity='.4' d='M83.75 28.25L94-19.5 167 43z'/>
                            <path opacity='.2' d='M167 43l46.5 46.5L100 127zM-33 43l46.5 46.5L-100 127z'/>
                            <path opacity='.8' d='M94 180.5l73-35.833L100 127'/>
                            <path opacity='.3' d='M167 144.667L213.5 89.5l24.834 70.833zM-33 144.667L13.5 89.5l24.834 70.833z'/>
                            <path d='M167 145v98'/>
                            <path opacity='.3' d='M167 144.667V243l-73-62.5zM167-55v98L94-19.5z'/>
                            <path opacity='.6' d='M100 127l113.5-37.5-46.5 55.167zM-100 127L13.5 89.5-33 144.667z'/>
                            <path opacity='.3' d='M38.334-39.667L83.75 28.25 94-19.5z'/>
                            <path opacity='.6' d='M14 89.5l80 91-55.666-20.167z'/>
                            <path opacity='.5' d='M167 144.667l71.334 15.666L167 243z'/>
                            <path opacity='.6' d='M167-55l71.334 15.333L167 43z'/>
                            <path opacity='.5' d='M-33 145l71.334 15.333L-33 243z'/>
                            <path opacity='.6' d='M-33-55l71.334 15.333L-33 43z'/>
                            <path opacity='.2' d='M38.334-39.667L83.75 28.25-33 43z'/>
                            <path opacity='.3' d='M38.334 160.334L83.75 228.25 94 180.501z'/>
                            <path opacity='.2' d='M38.334 160.334L83.75 228.25-33 243z'/>
                            <path opacity='.4' d='M83.75 228.25L94 180.5l73 62.5z'/>
                            <path opacity='.2' d='M238.334-39.667L283.75 28.25 167 43z'/>
                        </g>
                    </svg>
                </div>
                <div class="banner-content">
                    <div class="banner-text">
                        <h1>Available Exams</h1>
                        <p>Select an exam to begin your assessment and track your progress</p>
                    </div>
                </div>
            </div>
            
            <div class="content-wrapper">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Tab Container -->
                <div class="tab-container">
                    <div class="tab-header">
                        <button class="tab-button active" onclick="showTab('humms')">
                            HUMMS
                            <?php if (!empty($exams_by_strand['HUMMS'])): ?>
                                <span class="tab-badge"><?php echo count($exams_by_strand['HUMMS']); ?></span>
                            <?php endif; ?>
                        </button>
                        <button class="tab-button" onclick="showTab('abm')">
                            ABM
                            <?php if (!empty($exams_by_strand['ABM'])): ?>
                                <span class="tab-badge"><?php echo count($exams_by_strand['ABM']); ?></span>
                            <?php endif; ?>
                        </button>
                        <button class="tab-button" onclick="showTab('stem')">
                            STEM
                            <?php if (!empty($exams_by_strand['STEM'])): ?>
                                <span class="tab-badge"><?php echo count($exams_by_strand['STEM']); ?></span>
                            <?php endif; ?>
                        </button>
                    </div>

                    <!-- HUMMS Tab -->
                    <div id="humms" class="tab-content active">
                <div class="exam-grid">
                            <?php if (empty($exams_by_strand['HUMMS'])): ?>
                        <div class="exam-card" style="grid-column: 1 / -1; text-align: center; padding: 40px;">
                            <i class="fas fa-clipboard-list" style="font-size: 48px; color: #e9ecef; margin-bottom: 20px;"></i>
                                    <h3 style="color: #6c757d; margin-bottom: 10px;">No HUMMS Exams Available</h3>
                                    <p style="color: #6c757d;">There are currently no active HUMMS exams available.</p>
                        </div>
                    <?php else: ?>
                                <?php foreach ($exams_by_strand['HUMMS'] as $exam): ?>
                            <?php
                            // Check student's completed attempts for this exam
                            $student_exam_attempts = array_filter($all_attempts, function($attempt) use ($exam) {
                                return $attempt['exam_id'] == $exam['id'];
                            });
                            $completed_count = count($student_exam_attempts);
                            $can_take_exam = $completed_count < $exam['attempts_allowed'];
                            ?>
                            <div class="exam-card">
                                <div class="exam-header">
                                    <div>
                                        <h3 class="exam-title"><?php echo htmlspecialchars($exam['title']); ?></h3>
                                        <span class="exam-strand"><?php echo htmlspecialchars($exam['strand_name'] ?? 'General'); ?></span>
                                    </div>
                                </div>
                                
                                <?php if ($exam['description']): ?>
                                    <p class="exam-description"><?php echo htmlspecialchars($exam['description']); ?></p>
                                <?php endif; ?>
                                
                                <div class="exam-details">
                                        <div class="detail-item">
                                            <i class="fas fa-clock"></i>
                                        <span><?php echo $exam['duration_minutes']; ?> minutes</span>
                                    </div>
                                        <div class="detail-item">
                                        <i class="fas fa-question-circle"></i>
                                        <span><?php echo $exam['total_questions']; ?> questions</span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-redo"></i>
                                        <span><?php echo $exam['attempts_allowed']; ?> attempts allowed</span>
                                    </div>
                                        <div class="detail-item">
                                        <i class="fas fa-trophy"></i>
                                        <span><?php echo $exam['passing_score']; ?>% to pass</span>
                                    </div>
                                </div>
                                
                                <div class="exam-actions">
                                    <?php if ($can_take_exam): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="exam_id" value="<?php echo $exam['id']; ?>">
                                            <button type="submit" name="start_exam" class="btn">
                                                <i class="fas fa-play"></i> Start Exam
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn" disabled>
                                            <i class="fas fa-ban"></i> Max Attempts Reached
                                        </button>
                                    <?php endif; ?>
                                    
                                    <a href="results.php" class="btn btn-secondary">
                                        <i class="fas fa-chart-line"></i> View Results
                                    </a>
                                </div>
                                
                                <?php if ($completed_count > 0): ?>
                                    <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e9ecef;">
                                        <small style="color: #6c757d;">
                                            <i class="fas fa-history"></i> 
                                            Completed: <?php echo $completed_count; ?> attempt(s)
                                        </small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                        </div>
                </div>
                
                    <!-- ABM Tab -->
                    <div id="abm" class="tab-content">
                        <div class="exam-grid">
                            <?php if (empty($exams_by_strand['ABM'])): ?>
                                <div class="exam-card" style="grid-column: 1 / -1; text-align: center; padding: 40px;">
                                    <i class="fas fa-clipboard-list" style="font-size: 48px; color: #e9ecef; margin-bottom: 20px;"></i>
                                    <h3 style="color: #6c757d; margin-bottom: 10px;">No ABM Exams Available</h3>
                                    <p style="color: #6c757d;">There are currently no active ABM exams available.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($exams_by_strand['ABM'] as $exam): ?>
                                    <?php
                                    // Check student's completed attempts for this exam
                                    $student_exam_attempts = array_filter($all_attempts, function($attempt) use ($exam) {
                                        return $attempt['exam_id'] == $exam['id'];
                                    });
                                    $completed_count = count($student_exam_attempts);
                                    $can_take_exam = $completed_count < $exam['attempts_allowed'];
                                    ?>
                                    <div class="exam-card">
                                        <div class="exam-header">
                                            <div>
                                                <h3 class="exam-title"><?php echo htmlspecialchars($exam['title']); ?></h3>
                                                <span class="exam-strand"><?php echo htmlspecialchars($exam['strand_name'] ?? 'General'); ?></span>
                                            </div>
                                        </div>
                                        
                                        <?php if ($exam['description']): ?>
                                            <p class="exam-description"><?php echo htmlspecialchars($exam['description']); ?></p>
                                        <?php endif; ?>
                                        
                                        <div class="exam-details">
                                            <div class="detail-item">
                                                <i class="fas fa-clock"></i>
                                                <span><?php echo $exam['duration_minutes']; ?> minutes</span>
                                            </div>
                                            <div class="detail-item">
                                                <i class="fas fa-question-circle"></i>
                                                <span><?php echo $exam['total_questions']; ?> questions</span>
                                            </div>
                                            <div class="detail-item">
                                                <i class="fas fa-redo"></i>
                                                <span><?php echo $exam['attempts_allowed']; ?> attempts allowed</span>
                                            </div>
                                            <div class="detail-item">
                                                <i class="fas fa-trophy"></i>
                                                <span><?php echo $exam['passing_score']; ?>% to pass</span>
                                            </div>
                                        </div>
                                        
                                        <div class="exam-actions">
                                            <?php if ($can_take_exam): ?>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="exam_id" value="<?php echo $exam['id']; ?>">
                                                    <button type="submit" name="start_exam" class="btn">
                                                        <i class="fas fa-play"></i> Start Exam
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <button class="btn" disabled>
                                                    <i class="fas fa-ban"></i> Max Attempts Reached
                                                </button>
                                            <?php endif; ?>
                                            
                                            <a href="results.php" class="btn btn-secondary">
                                                <i class="fas fa-chart-line"></i> View Results
                                            </a>
                                        </div>
                                        
                                        <?php if ($completed_count > 0): ?>
                                            <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e9ecef;">
                                                <small style="color: #6c757d;">
                                                    <i class="fas fa-history"></i> 
                                                    Completed: <?php echo $completed_count; ?> attempt(s)
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- STEM Tab -->
                    <div id="stem" class="tab-content">
                        <div class="exam-grid">
                            <?php if (empty($exams_by_strand['STEM'])): ?>
                                <div class="exam-card" style="grid-column: 1 / -1; text-align: center; padding: 40px;">
                                    <i class="fas fa-clipboard-list" style="font-size: 48px; color: #e9ecef; margin-bottom: 20px;"></i>
                                    <h3 style="color: #6c757d; margin-bottom: 10px;">No STEM Exams Available</h3>
                                    <p style="color: #6c757d;">There are currently no active STEM exams available.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($exams_by_strand['STEM'] as $exam): ?>
                                    <?php
                                    // Check student's completed attempts for this exam
                                    $student_exam_attempts = array_filter($all_attempts, function($attempt) use ($exam) {
                                        return $attempt['exam_id'] == $exam['id'];
                                    });
                                    $completed_count = count($student_exam_attempts);
                                    $can_take_exam = $completed_count < $exam['attempts_allowed'];
                                    ?>
                                    <div class="exam-card">
                                        <div class="exam-header">
                                            <div>
                                                <h3 class="exam-title"><?php echo htmlspecialchars($exam['title']); ?></h3>
                                                <span class="exam-strand"><?php echo htmlspecialchars($exam['strand_name'] ?? 'General'); ?></span>
                                            </div>
                                        </div>
                                        
                                        <?php if ($exam['description']): ?>
                                            <p class="exam-description"><?php echo htmlspecialchars($exam['description']); ?></p>
                                        <?php endif; ?>
                                        
                                        <div class="exam-details">
                                            <div class="detail-item">
                                                <i class="fas fa-clock"></i>
                                                <span><?php echo $exam['duration_minutes']; ?> minutes</span>
                                            </div>
                                            <div class="detail-item">
                                                <i class="fas fa-question-circle"></i>
                                                <span><?php echo $exam['total_questions']; ?> questions</span>
                                            </div>
                                            <div class="detail-item">
                                                <i class="fas fa-redo"></i>
                                                <span><?php echo $exam['attempts_allowed']; ?> attempts allowed</span>
                                            </div>
                                            <div class="detail-item">
                                                <i class="fas fa-trophy"></i>
                                                <span><?php echo $exam['passing_score']; ?>% to pass</span>
                                            </div>
                                        </div>
                                        
                                        <div class="exam-actions">
                                            <?php if ($can_take_exam): ?>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="exam_id" value="<?php echo $exam['id']; ?>">
                                                    <button type="submit" name="start_exam" class="btn">
                                                        <i class="fas fa-play"></i> Start Exam
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <button class="btn" disabled>
                                                    <i class="fas fa-ban"></i> Max Attempts Reached
                                                </button>
                                            <?php endif; ?>
                                            
                                            <a href="results.php" class="btn btn-secondary">
                                                <i class="fas fa-chart-line"></i> View Results
                                            </a>
                                        </div>
                                        
                                        <?php if ($completed_count > 0): ?>
                                            <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e9ecef;">
                                                <small style="color: #6c757d;">
                                                    <i class="fas fa-history"></i> 
                                                    Completed: <?php echo $completed_count; ?> attempt(s)
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
                
                    <div class="attempts-section">
                    <h2 class="section-title">Academic Performance Record</h2>
                    <?php if (!empty($student_attempts)): ?>
                        <table class="history-table">
                            <thead>
                                <tr>
                                    <th>Exam Details</th>
                                    <th>Attempt</th>
                                    <th>Date & Time</th>
                                    <th>Score</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                        <?php foreach ($student_attempts as $attempt): ?>
                                    <?php
                                    $is_passed = $attempt['percentage'] >= $attempt['passing_score'];
                                    $score_class = $is_passed ? 'score-passed' : 'score-failed';
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="exam-name"><?php echo htmlspecialchars($attempt['exam_title']); ?></div>
                                            <div class="exam-strand">Academic Assessment</div>
                                        </td>
                                        <td>
                                            <span class="attempt-number">#<?php echo $attempt['attempt_number']; ?></span>
                                        </td>
                                        <td>
                                    <div class="attempt-details">
                                                <strong>Started:</strong> <?php echo date('M j, Y', strtotime($attempt['start_time'])); ?><br>
                                                <strong>Time:</strong> <?php echo date('g:i A', strtotime($attempt['start_time'])); ?>
                                        <?php if ($attempt['end_time']): ?>
                                                    <br><strong>Completed:</strong> <?php echo date('M j, Y g:i A', strtotime($attempt['end_time'])); ?>
                                            <?php endif; ?>
                                    </div>
                                        </td>
                                        <td>
                                            <?php if ($attempt['percentage']): ?>
                                                <div class="score-display <?php echo $score_class; ?>">
                                                    <?php echo number_format($attempt['percentage'], 1); ?>%
                                </div>
                                                <div style="font-size: 12px; color: #6b7280; margin-top: 2px;">
                                                    Pass: <?php echo $attempt['passing_score']; ?>%
                                </div>
                                            <?php else: ?>
                                                <span style="color: #9ca3af;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="attempt-status status-<?php echo $attempt['status']; ?>">
                                                <?php 
                                                $status_text = ucfirst(str_replace('_', ' ', $attempt['status']));
                                                if ($attempt['status'] === 'completed' && $attempt['percentage']) {
                                                    $status_text = $is_passed ? 'Passed' : 'Failed';
                                                }
                                                echo $status_text; 
                                                ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="no-history">
                            <i class="fas fa-clipboard-list"></i>
                            <h3>No Exam History Available</h3>
                            <p>You haven't completed any exams yet. Start taking exams to build your academic record.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    </div>
    <script src="../../assets/js/activity-tracker.js"></script>
    <script src="../../assets/js/session-tracker.js"></script>
    
    <script>
        // Tab switching function
        function showTab(tabName) {
            // Hide all tab contents
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach(content => {
                content.classList.remove('active');
            });
            
            // Remove active class from all tab buttons
            const tabButtons = document.querySelectorAll('.tab-button');
            tabButtons.forEach(button => {
                button.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to clicked tab button
            event.target.classList.add('active');
        }
    </script>
</body>
</html>
