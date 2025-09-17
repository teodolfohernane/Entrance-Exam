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

if (!$input || !isset($input['action'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

$action = $input['action'];
$user_id = $input['user_id'] ?? null;
$session_id = session_id();

if (!$user_id) {
    http_response_code(400);
    echo json_encode(['error' => 'User ID required']);
    exit;
}

try {
    // Get client IP address
    $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 
                 $_SERVER['HTTP_X_REAL_IP'] ?? 
                 $_SERVER['REMOTE_ADDR'] ?? 
                 'unknown';

    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    if ($action === 'login') {
        // Mark old sessions as inactive
        $stmt = $pdo->prepare("UPDATE user_sessions SET is_active = FALSE WHERE user_id = ?");
        $stmt->execute([$user_id]);

        // Create new session
        $stmt = $pdo->prepare("
            INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent, login_time, last_activity, is_active) 
            VALUES (?, ?, ?, ?, NOW(), NOW(), TRUE)
        ");
        $stmt->execute([$user_id, $session_id, $ip_address, $user_agent]);

        echo json_encode([
            'success' => true,
            'message' => 'Login session recorded'
        ]);

    } elseif ($action === 'logout') {
        // Mark session as inactive
        $stmt = $pdo->prepare("UPDATE user_sessions SET is_active = FALSE WHERE user_id = ? AND session_id = ?");
        $stmt->execute([$user_id, $session_id]);

        echo json_encode([
            'success' => true,
            'message' => 'Logout session recorded'
        ]);

    } elseif ($action === 'activity') {
        // Update last activity
        $stmt = $pdo->prepare("
            UPDATE user_sessions 
            SET last_activity = NOW() 
            WHERE user_id = ? AND is_active = TRUE
        ");
        $stmt->execute([$user_id]);

        // Check if any rows were affected
        if ($stmt->rowCount() > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Activity updated'
            ]);
        } else {
            // No active session found, create a new one
            $stmt = $pdo->prepare("
                INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent, login_time, last_activity, is_active) 
                VALUES (?, ?, ?, ?, NOW(), NOW(), TRUE)
            ");
            $stmt->execute([$user_id, $session_id, $ip_address, $user_agent]);

            echo json_encode([
                'success' => true,
                'message' => 'New session created'
            ]);
        }

    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
    }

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
