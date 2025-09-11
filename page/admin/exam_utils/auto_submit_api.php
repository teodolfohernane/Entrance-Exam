<?php
/**
 * Auto-Submit API Endpoint
 * Clean API for handling exam auto-submission requests
 */

session_start();
require_once '../../../config/database.php';
require_once 'ExamAutoSubmitter.php';

// Check if user is admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

// Set JSON response header
header('Content-Type: application/json');

try {
    $autoSubmitter = new ExamAutoSubmitter($pdo);
    
    // Handle different request methods
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'GET':
            // Get statistics
            $stats = $autoSubmitter->getAutoSubmitStats();
            echo json_encode([
                'success' => true,
                'stats' => $stats
            ]);
            break;
            
        case 'POST':
            // Process expired exams
            $result = $autoSubmitter->processExpiredExams();
            echo json_encode([
                'success' => true,
                'message' => "Processed {$result['total_found']} expired attempts. Success: {$result['success_count']}, Errors: {$result['error_count']}",
                'data' => $result
            ]);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Internal server error',
        'message' => $e->getMessage()
    ]);
}
?>
