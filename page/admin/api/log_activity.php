<?php
session_start();
require_once '../../../config/database.php';

// Set timezone to Manila/Asia
date_default_timezone_set('Asia/Manila');

// Set JSON header
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['activities'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

$activities = $input['activities'];
$logged_count = 0;

    try {
        // Prepare statements for inserting activities
        $stmt_activity = $pdo->prepare("
            INSERT INTO activity_logs (user_id, activity_type, activity_description, page_url, ip_address, user_agent, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt_tab = $pdo->prepare("
            INSERT INTO tab_switching_logs (user_id, activity_type, activity_description, page_url, ip_address, user_agent, switch_count, exam_page, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($activities as $activity) {
            // Validate required fields
            if (!isset($activity['user_id']) || !isset($activity['activity_type']) || !isset($activity['activity_description'])) {
                continue;
            }

            // Get client IP address
            $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 
                         $_SERVER['HTTP_X_REAL_IP'] ?? 
                         $_SERVER['REMOTE_ADDR'] ?? 
                         'unknown';

            // Check if this is a tab switching activity
            if (in_array($activity['activity_type'], ['tab_switch', 'tab_return', 'exam_monitoring_stop'])) {
                // Insert into tab_switching_logs table
                $stmt_tab->execute([
                    $activity['user_id'],
                    $activity['activity_type'],
                    $activity['activity_description'],
                    $activity['page_url'] ?? '',
                    $ip_address,
                    $activity['user_agent'] ?? '',
                    $activity['switch_count'] ?? 0,
                    $activity['exam_page'] ?? '',
                    $activity['timestamp'] ?? date('Y-m-d H:i:s')
                ]);
            } else {
                // Insert into regular activity_logs table
                $stmt_activity->execute([
                    $activity['user_id'],
                    $activity['activity_type'],
                    $activity['activity_description'],
                    $activity['page_url'] ?? '',
                    $ip_address,
                    $activity['user_agent'] ?? '',
                    $activity['timestamp'] ?? date('Y-m-d H:i:s')
                ]);
            }

            $logged_count++;
        }

    echo json_encode([
        'success' => true,
        'logged_count' => $logged_count,
        'message' => "Successfully logged $logged_count activities"
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}
?>
