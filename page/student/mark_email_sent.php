<?php
session_start();
require_once '../../config/database.php';

// Check if user is logged in as student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$student_id = $input['student_id'] ?? $_SESSION['user_id'];

try {
    // Mark all completed exam attempts for this student as email sent
    $stmt = $pdo->prepare("
        UPDATE exam_attempts 
        SET email_sent = 1 
        WHERE student_id = ? AND status = 'completed' AND email_sent = 0
    ");
    $stmt->execute([$student_id]);
    
    $affected_rows = $stmt->rowCount();
    
    echo json_encode([
        'success' => true, 
        'message' => "Marked {$affected_rows} exam attempts as email sent",
        'affected_rows' => $affected_rows
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
