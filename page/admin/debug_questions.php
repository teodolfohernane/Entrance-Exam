<?php
session_start();
require_once '../../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

// Get exam ID from URL
$exam_id = $_GET['exam_id'] ?? null;

if (!$exam_id) {
    die("Please provide exam_id parameter");
}

try {
    // Get exam details
    $exam_stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
    $exam_stmt->execute([$exam_id]);
    $exam = $exam_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$exam) {
        die("Exam not found");
    }
    
    // Get questions with options and category information
    $questions_stmt = $pdo->prepare("
        SELECT q.*, c.name as category_name,
               GROUP_CONCAT(
                   CONCAT(qo.id, ':', qo.option_text, ':', qo.is_correct) 
                   ORDER BY qo.id SEPARATOR '|'
               ) as options
        FROM questions q 
        LEFT JOIN question_options qo ON q.id = qo.question_id 
        LEFT JOIN categories c ON q.category_id = c.id
        WHERE q.exam_id = ? 
        GROUP BY q.id 
        ORDER BY q.id
    ");
    $questions_stmt->execute([$exam_id]);
    $questions = $questions_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Parse options for each question
    foreach ($questions as &$question) {
        $question['parsed_options'] = [];
        if ($question['options']) {
            $option_parts = explode('|', $question['options']);
            foreach ($option_parts as $part) {
                $option_data = explode(':', $part, 3);
                if (count($option_data) >= 3) {
                    $question['parsed_options'][] = [
                        'id' => $option_data[0],
                        'text' => $option_data[1],
                        'is_correct' => $option_data[2]
                    ];
                }
            }
        }
    }
    
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Questions - Exam ID: <?php echo $exam_id; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 p-8">
    <div class="max-w-4xl mx-auto">
        <h1 class="text-3xl font-bold text-gray-900 mb-6">Debug Questions for Exam ID: <?php echo $exam_id; ?></h1>
        
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-semibold mb-4">Exam Details</h2>
            <div class="grid grid-cols-2 gap-4">
                <div><strong>Title:</strong> <?php echo htmlspecialchars($exam['title']); ?></div>
                <div><strong>Total Questions:</strong> <?php echo $exam['total_questions']; ?></div>
                <div><strong>Created:</strong> <?php echo $exam['created_at']; ?></div>
                <div><strong>Strand ID:</strong> <?php echo $exam['strand_id']; ?></div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-semibold mb-4">Questions Found: <?php echo count($questions); ?></h2>
            
            <?php if (empty($questions)): ?>
                <p class="text-red-600">No questions found for this exam!</p>
            <?php else: ?>
                <div class="space-y-6">
                    <?php foreach ($questions as $index => $question): ?>
                        <div class="border border-gray-200 rounded-lg p-4">
                            <div class="flex items-start justify-between mb-3">
                                <h3 class="text-lg font-semibold">Question <?php echo $index + 1; ?></h3>
                                <div class="flex gap-2">
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded">
                                        Category: <?php echo $question['category_name'] ?: 'No Category'; ?>
                                    </span>
                                    <span class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded">
                                        ID: <?php echo $question['id']; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <p class="text-gray-800 mb-3"><?php echo htmlspecialchars($question['question_text']); ?></p>
                            
                            <div class="space-y-2">
                                <?php foreach ($question['parsed_options'] as $option_index => $option): ?>
                                    <div class="flex items-center p-2 rounded <?php echo $option['is_correct'] ? 'bg-green-50 border border-green-200' : 'bg-gray-50 border border-gray-200'; ?>">
                                        <span class="w-6 h-6 rounded-full text-xs font-medium flex items-center justify-center mr-3 <?php echo $option['is_correct'] ? 'bg-green-500 text-white' : 'bg-gray-300 text-gray-700'; ?>">
                                            <?php echo chr(65 + $option_index); ?>
                                        </span>
                                        <span class="flex-1"><?php echo htmlspecialchars($option['text']); ?></span>
                                        <?php if ($option['is_correct']): ?>
                                            <span class="text-green-600 text-sm font-medium">✓ Correct</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-semibold mb-4">Raw Database Query</h2>
            <pre class="bg-gray-100 p-4 rounded text-sm overflow-x-auto"><?php 
                echo "SELECT q.*, c.name as category_name,
                       GROUP_CONCAT(
                           CONCAT(qo.id, ':', qo.option_text, ':', qo.is_correct) 
                           ORDER BY qo.id SEPARATOR '|'
                       ) as options
                FROM questions q 
                LEFT JOIN question_options qo ON q.id = qo.question_id 
                LEFT JOIN categories c ON q.category_id = c.id
                WHERE q.exam_id = $exam_id 
                GROUP BY q.id 
                ORDER BY q.id";
            ?></pre>
        </div>
        
        <div class="mt-6">
            <a href="exam.php?tab=questions&exam_id=<?php echo $exam_id; ?>" 
               class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                Back to Exam Questions
            </a>
        </div>
    </div>
</body>
</html>
