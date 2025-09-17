<?php
session_start();
require_once 'config/database.php';

// Track logout session if user is logged in
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("UPDATE user_sessions SET is_active = FALSE WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } catch (PDOException $e) {
        // Logout tracking failed, but continue with logout
    }
}

session_destroy();
header('Location: index.php');
exit();
?>
