<?php
/**
 * Auto-submit expired exams background process
 * This script should be run via cron job every minute to check for expired exams
 * 
 * Cron job example: * * * * * /usr/bin/php /path/to/auto_submit_expired_exams.php
 */

require_once '../../config/database.php';
require_once 'ExamAutoSubmitter.php';

try {
    $autoSubmitter = new ExamAutoSubmitter($pdo);
    $result = $autoSubmitter->processExpiredExams();
    
    if ($result['total_found'] > 0) {
        echo "Auto-submitted {$result['success_count']} expired exam attempts. Errors: {$result['error_count']}\n";
    } else {
        echo "No expired exam attempts found.\n";
    }
    
} catch (Exception $e) {
    error_log("Error in auto_submit_expired_exams.php: " . $e->getMessage());
    echo "Error: " . $e->getMessage() . "\n";
}
?>
