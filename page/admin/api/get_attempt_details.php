<?php
session_start();
require_once '../../../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Get attempt ID from query parameter
$attempt_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$attempt_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid attempt ID']);
    exit();
}

try {
    // Get attempt details with related information
    $attempt_query = "SELECT ea.*, e.title as exam_title, e.passing_score, 
                             u.name as student_name, u.email as student_email,
                             s.name as strand_name
                      FROM exam_attempts ea 
                      JOIN exams e ON ea.exam_id = e.id 
                      JOIN users u ON ea.student_id = u.id 
                      LEFT JOIN strands s ON e.strand_id = s.id
                      WHERE ea.id = ?";
    
    $attempt_stmt = $pdo->prepare($attempt_query);
    $attempt_stmt->execute([$attempt_id]);
    $attempt = $attempt_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$attempt) {
        echo json_encode(['success' => false, 'message' => 'Attempt not found']);
        exit();
    }
    
    // Get student answers for this attempt with proper table structure
    $answers_query = "SELECT sa.*, q.question_text, 
                             CASE 
                                 WHEN sa.selected_option_id IS NOT NULL THEN qo_selected.option_text
                                 ELSE NULL
                             END as student_answer,
                             qo_correct.option_text as correct_answer
                      FROM student_answers sa
                      JOIN questions q ON sa.question_id = q.id
                      LEFT JOIN question_options qo_selected ON sa.selected_option_id = qo_selected.id
                      LEFT JOIN question_options qo_correct ON qo_correct.question_id = q.id AND qo_correct.is_correct = 1
                      WHERE sa.attempt_id = ?
                      ORDER BY q.id";
    
    $answers_stmt = $pdo->prepare($answers_query);
    $answers_stmt->execute([$attempt_id]);
    $answers = $answers_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Add answers to attempt data
    $attempt['answers'] = $answers;
    
    echo json_encode([
        'success' => true,
        'attempt' => $attempt
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>