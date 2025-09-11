<?php
/**
 * Student Exam Submission API
 * Clean API for handling exam submissions (manual and auto)
 */

session_start();
require_once '../../../config/database.php';
require_once 'ExamSubmissionHandler.php';

// Check if user is student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

// Set JSON response header
header('Content-Type: application/json');

try {
    $submissionHandler = new ExamSubmissionHandler($pdo);
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $exam_id = $_POST['exam_id'] ?? null;
        $answers = $_POST['answers'] ?? [];
        $is_auto_submit = isset($_POST['auto_submit_exam']);
        
        // Handle JSON answers if sent as JSON string
        if (is_string($answers)) {
            $answers = json_decode($answers, true) ?? [];
        }
        
        if (!$exam_id) {
            http_response_code(400);
            echo json_encode(['error' => 'Exam ID is required']);
            exit();
        }
        
        // Get exam questions
        $questions_stmt = $pdo->prepare("
            SELECT q.id, q.correct_answer as correct
            FROM questions q
            JOIN exam_questions eq ON q.id = eq.question_id
            WHERE eq.exam_id = ?
            ORDER BY eq.question_order
        ");
        $questions_stmt->execute([$exam_id]);
        $questions = $questions_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get completed attempts count
        $attempts_stmt = $pdo->prepare("
            SELECT COUNT(*) as completed_attempts 
            FROM exam_attempts 
            WHERE exam_id = ? AND student_id = ? AND status = 'completed'
        ");
        $attempts_stmt->execute([$exam_id, $_SESSION['user_id']]);
        $attempts_data = $attempts_stmt->fetch(PDO::FETCH_ASSOC);
        $completed_attempts = $attempts_data['completed_attempts'];
        
        // Submit exam
        $result = $submissionHandler->submitExam(
            $exam_id, 
            $_SESSION['user_id'], 
            $answers, 
            $questions, 
            $completed_attempts, 
            $is_auto_submit
        );
        
        if ($result['success']) {
            $message = $is_auto_submit ? 
                'Exam automatically submitted due to time expiration' : 
                'Exam submitted successfully';
                
            echo json_encode([
                'success' => true,
                'attempt_id' => $result['attempt_id'],
                'message' => $message,
                'score' => $result['score'],
                'total_questions' => $result['total_questions'],
                'percentage' => $result['percentage']
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $result['error'],
                'debug' => [
                    'exam_id' => $exam_id,
                    'answers_count' => count($answers),
                    'questions_count' => count($questions),
                    'completed_attempts' => $completed_attempts,
                    'is_auto_submit' => $is_auto_submit
                ]
            ]);
        }
    } else {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Internal server error',
        'message' => $e->getMessage(),
        'debug' => [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]
    ]);
}
?>
