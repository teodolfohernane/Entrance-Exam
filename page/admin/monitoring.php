<?php
session_start();
require_once '../../config/database.php';

// Set timezone to Manila/Asia
date_default_timezone_set('Asia/Manila');

// Helper function to convert UTC timestamp to Manila time
function toManilaTime($utc_timestamp) {
    $utc = new DateTime($utc_timestamp, new DateTimeZone('UTC'));
    $utc->setTimezone(new DateTimeZone('Asia/Manila'));
    return $utc->format('Y-m-d H:i:s');
}

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

// Create activity_logs table if it doesn't exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS activity_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        activity_type VARCHAR(50) NOT NULL,
        activity_description TEXT,
        page_url VARCHAR(255),
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (user_id),
        INDEX (activity_type),
        INDEX (created_at),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
} catch (PDOException $e) {
    // Table creation failed
}

// Create tab_switching_logs table if it doesn't exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS tab_switching_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        activity_type VARCHAR(50) NOT NULL,
        activity_description TEXT,
        page_url VARCHAR(255),
        ip_address VARCHAR(45),
        user_agent TEXT,
        switch_count INT DEFAULT 0,
        exam_page VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (user_id),
        INDEX (activity_type),
        INDEX (created_at),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
} catch (PDOException $e) {
    // Table creation failed
}

// Create user_sessions table if it doesn't exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        session_id VARCHAR(128) NOT NULL,
        ip_address VARCHAR(45),
        user_agent TEXT,
        login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        is_active BOOLEAN DEFAULT TRUE,
        INDEX (user_id),
        INDEX (session_id),
        INDEX (is_active),
        INDEX (last_activity),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
} catch (PDOException $e) {
    // Table creation failed
}

// Get filter parameters
$filter_student = $_GET['student'] ?? '';
$filter_activity = $_GET['activity'] ?? '';
$filter_date = $_GET['date'] ?? '';
$filter_time_range = $_GET['time_range'] ?? 'today';

// Build WHERE clause for filtering
$where_conditions = [];
$params = [];

if (!empty($filter_student)) {
    $where_conditions[] = "u.name LIKE ?";
    $params[] = "%$filter_student%";
}

if (!empty($filter_activity)) {
    $where_conditions[] = "al.activity_type = ?";
    $params[] = $filter_activity;
}

if (!empty($filter_date)) {
    $where_conditions[] = "DATE(DATE_ADD(al.created_at, INTERVAL 8 HOUR)) = ?";
    $params[] = $filter_date;
} else {
    // Apply time range filter using Philippines time
    switch ($filter_time_range) {
        case 'today':
            $where_conditions[] = "DATE(DATE_ADD(al.created_at, INTERVAL 8 HOUR)) = DATE(DATE_ADD(NOW(), INTERVAL 8 HOUR))";
            break;
        case 'yesterday':
            $where_conditions[] = "DATE(DATE_ADD(al.created_at, INTERVAL 8 HOUR)) = DATE(DATE_SUB(DATE_ADD(NOW(), INTERVAL 8 HOUR), INTERVAL 1 DAY))";
            break;
        case 'week':
            $where_conditions[] = "DATE_ADD(al.created_at, INTERVAL 8 HOUR) >= DATE_SUB(DATE_ADD(NOW(), INTERVAL 8 HOUR), INTERVAL 7 DAY)";
            break;
        case 'month':
            $where_conditions[] = "DATE_ADD(al.created_at, INTERVAL 8 HOUR) >= DATE_SUB(DATE_ADD(NOW(), INTERVAL 8 HOUR), INTERVAL 30 DAY)";
            break;
    }
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get activity logs
try {
    // Get activity logs with proper Philippines timezone conversion
    $activity_logs = $pdo->query("
        SELECT al.*, u.name as student_name, u.email as student_email,
               DATE_ADD(al.created_at, INTERVAL 8 HOUR) as created_at_philippines
        FROM activity_logs al
        JOIN users u ON al.user_id = u.id
        ORDER BY al.created_at DESC
        LIMIT 100
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // If no results, try without JOIN to see if there are any logs at all
    if (empty($activity_logs)) {
        $raw_logs = $pdo->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($raw_logs)) {
            echo "<!-- Debug: Found " . count($raw_logs) . " raw logs but JOIN failed -->";
        }
    }
} catch (PDOException $e) {
    $activity_logs = [];
    echo "<!-- Debug: Activity logs query error: " . $e->getMessage() . " -->";
}

// Get tab switching logs
try {
    $tab_switching_logs = $pdo->query("
        SELECT tsl.*, u.name as student_name, u.email as student_email,
               DATE_ADD(tsl.created_at, INTERVAL 8 HOUR) as created_at_philippines
        FROM tab_switching_logs tsl
        JOIN users u ON tsl.user_id = u.id
        ORDER BY tsl.created_at DESC
        LIMIT 50
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $tab_switching_logs = [];
    echo "<!-- Debug: Tab switching logs query error: " . $e->getMessage() . " -->";
}

// Get current online students (logged in with active sessions)
try {
    $online_students = $pdo->query("
        SELECT DISTINCT u.id, u.name, u.email, 
               DATE_ADD(us.last_activity, INTERVAL 8 HOUR) as last_activity,
               DATE_ADD(us.login_time, INTERVAL 8 HOUR) as login_time,
               us.ip_address
        FROM users u
        JOIN user_sessions us ON u.id = us.user_id
        WHERE u.user_type = 'student' 
        AND us.is_active = TRUE
        AND us.last_activity >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
        ORDER BY us.last_activity DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $online_students = [];
    echo "<!-- Debug: Online students query error: " . $e->getMessage() . " -->";
}


// Get exam activity summary
try {
    $exam_activity = $pdo->query("
        SELECT 
            COUNT(CASE WHEN ea.status = 'in_progress' THEN 1 END) as active_exams,
            COUNT(CASE WHEN ea.status = 'completed' AND DATE(DATE_ADD(ea.created_at, INTERVAL 8 HOUR)) = DATE(DATE_ADD(NOW(), INTERVAL 8 HOUR)) THEN 1 END) as completed_today,
            COUNT(CASE WHEN ea.status = 'abandoned' AND DATE(DATE_ADD(ea.created_at, INTERVAL 8 HOUR)) = DATE(DATE_ADD(NOW(), INTERVAL 8 HOUR)) THEN 1 END) as abandoned_today
        FROM exam_attempts ea
        WHERE DATE_ADD(ea.created_at, INTERVAL 8 HOUR) >= DATE_SUB(DATE_ADD(NOW(), INTERVAL 8 HOUR), INTERVAL 24 HOUR)
    ")->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $exam_activity = ['active_exams' => 0, 'completed_today' => 0, 'abandoned_today' => 0];
}

// Get activity types for filter dropdown
try {
    $activity_types = $pdo->query("
        SELECT DISTINCT activity_type 
        FROM activity_logs 
        ORDER BY activity_type
    ")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $activity_types = [];
}

// Get students for filter dropdown
try {
    $students = $pdo->query("
        SELECT id, name, email 
        FROM users 
        WHERE user_type = 'student' 
        ORDER BY name
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $students = [];
}

// Get recent exam attempts
try {
    $recent_attempts = $pdo->query("
        SELECT ea.*, u.name as student_name, e.title as exam_title,
               DATE_ADD(ea.created_at, INTERVAL 8 HOUR) as created_at_philippines
        FROM exam_attempts ea
        JOIN users u ON ea.student_id = u.id
        JOIN exams e ON ea.exam_id = e.id
        WHERE ea.created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ORDER BY ea.created_at DESC
        LIMIT 20
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recent_attempts = [];
}



// Handle delete all activity logs
if (isset($_POST['delete_all_activity_logs'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM activity_logs");
        $stmt->execute();
        header('Location: monitoring.php?activity_logs_deleted=1');
        exit();
    } catch (PDOException $e) {
        // Delete failed
    }
}

// Handle delete all tab switching logs
if (isset($_POST['delete_all_tab_logs'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM tab_switching_logs");
        $stmt->execute();
        header('Location: monitoring.php?tab_logs_deleted=1');
        exit();
    } catch (PDOException $e) {
        // Delete failed
    }
}

// Real-time activity tracking - no sample data needed
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Monitoring - Admin Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/main.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .monitoring-container {
            display: flex;
            min-height: 100vh;
            background: #f8f9fa;
        }
        
        .main-content {
            flex: 1;
            margin-left: 256px; /* w-64 = 256px */
            padding: 20px;
            overflow-x: auto;
        }
        
        
        
        .filter-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .filter-section h3 {
            color: #333;
            font-size: 1.3rem;
            margin-bottom: 20px;
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            color: #555;
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .filter-group select,
        .filter-group input {
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }
        
        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        
        .btn-filter {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-filter:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .monitoring-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .monitoring-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            padding: 25px;
        }
        
        .monitoring-card h3 {
            color: #333;
            font-size: 1.3rem;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f8f9fa;
        }

        /* Tab Styles */
        .tab-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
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
            color: #3b82f6;
            border-bottom-color: #3b82f6;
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
        
        .online-student {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: #d4edda;
            border-radius: 10px;
            margin-bottom: 10px;
        }
        
        .student-info h4 {
            color: #155724;
            font-size: 1rem;
            margin-bottom: 5px;
        }
        
        .student-info p {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .status-online {
            color: #28a745;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .status-time {
            color: #6c757d;
            font-size: 0.8rem;
        }
        
        .exam-attempt {
            padding: 15px;
            border: 1px solid #e9ecef;
            border-radius: 10px;
            margin-bottom: 10px;
            transition: background-color 0.3s ease;
        }
        
        .exam-attempt:hover {
            background: #f8f9fa;
        }
        
        .attempt-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }
        
        .attempt-info h4 {
            color: #333;
            font-size: 1rem;
            margin-bottom: 5px;
        }
        
        .attempt-info p {
            color: #666;
            font-size: 0.9rem;
        }
        
        .activity-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .badge-completed { background: #d4edda; color: #155724; }
        .badge-in_progress { background: #fff3cd; color: #856404; }
        .badge-abandoned { background: #f8d7da; color: #721c24; }
        
        .attempt-score {
            color: #666;
            font-size: 0.9rem;
            margin-top: 5px;
        }
        
        .activity-logs {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            padding: 25px;
        }
        
        .activity-logs h3 {
            color: #333;
            font-size: 1.3rem;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f8f9fa;
        }
        
        .log-entry {
            padding: 15px;
            border-bottom: 1px solid #f8f9fa;
            transition: background-color 0.3s ease;
        }
        
        .log-entry:hover {
            background: #f8f9fa;
        }
        
        .log-entry:last-child {
            border-bottom: none;
        }
        
        .log-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }
        
        .log-badges {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .badge-login { background: #cce5ff; color: #004085; }
        .badge-exam { background: #fff3cd; color: #856404; }
        .badge-navigation { background: #d1ecf1; color: #0c5460; }
        .badge-system { background: #e2e3e5; color: #383d41; }
        .badge-page_view { background: #f8d7da; color: #721c24; }
        .badge-tab_switch { background: #f8d7da; color: #721c24; }
        .badge-tab_return { background: #d4edda; color: #155724; }
        .badge-exam_start { background: #fff3cd; color: #856404; }
        .badge-exam_submit { background: #d1ecf1; color: #0c5460; }
        .badge-take_exam_click { background: #e2e3e5; color: #383d41; }
        .badge-results_view { background: #cce5ff; color: #004085; }
        
        .log-student {
            font-weight: 600;
            color: #333;
        }
        
        .log-email {
            color: #666;
            font-size: 0.9rem;
        }
        
        .log-description {
            color: #555;
            margin-bottom: 5px;
        }
        
        .log-page {
            color: #999;
            font-size: 0.8rem;
        }
        
        .log-time {
            text-align: right;
            color: #999;
            font-size: 0.8rem;
        }
        
        .no-data {
            text-align: center;
            color: #999;
            padding: 40px;
            font-style: italic;
        }
        
        /* Ensure sidebar displays correctly */
        #sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 1000;
        }
        
        /* Override any conflicting styles */
        .monitoring-container {
            position: relative;
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            
            .monitoring-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            #sidebar {
                position: relative;
                height: auto;
            }
        }
    </style>
</head>
<body>
    <div class="monitoring-container">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="main-content">
            <?php
            $hero_title = 'Student Monitoring';
            $hero_subtitle = 'Real-time monitoring of student activities and system usage';
            include __DIR__ . '/includes/hero_banner.php';
            ?>
            
            <?php if (isset($_GET['activity_logs_deleted'])): ?>
                <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    ✅ All activity logs have been deleted successfully!
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['tab_logs_deleted'])): ?>
                <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    ✅ All tab switching logs have been deleted successfully!
                </div>
            <?php endif; ?>
            


            <!-- Filters -->
            <div class="filter-section">
                <h3>Filters</h3>
                <form method="GET" class="filter-grid">
                    <div class="filter-group">
                        <label>Student</label>
                        <select name="student">
                            <option value="">All Students</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo htmlspecialchars($student['name']); ?>" <?php echo $filter_student === $student['name'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($student['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Activity Type</label>
                        <select name="activity">
                            <option value="">All Activities</option>
                            <?php foreach ($activity_types as $type): ?>
                                <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $filter_activity === $type ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(ucfirst($type)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Time Range</label>
                        <select name="time_range">
                            <option value="today" <?php echo $filter_time_range === 'today' ? 'selected' : ''; ?>>Today</option>
                            <option value="yesterday" <?php echo $filter_time_range === 'yesterday' ? 'selected' : ''; ?>>Yesterday</option>
                            <option value="week" <?php echo $filter_time_range === 'week' ? 'selected' : ''; ?>>Last 7 Days</option>
                            <option value="month" <?php echo $filter_time_range === 'month' ? 'selected' : ''; ?>>Last 30 Days</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <button type="submit" class="btn-filter">Apply Filters</button>
                    </div>
                </form>
            </div>

            <!-- Tab Container -->
            <div class="tab-container">
                <div class="tab-header">
                    <button class="tab-button active" onclick="showTab('online')">
                        Currently Online
                        <?php if (!empty($online_students)): ?>
                            <span class="tab-badge"><?php echo count($online_students); ?></span>
                        <?php endif; ?>
                    </button>
                    <button class="tab-button" onclick="showTab('exam-activity')">
                        Recent Exam Activity
                        <?php if (!empty($recent_attempts)): ?>
                            <span class="tab-badge"><?php echo count($recent_attempts); ?></span>
                        <?php endif; ?>
                    </button>
                    <button class="tab-button" onclick="showTab('activity-logs')">
                        Activity Logs
                        <?php if (!empty($activity_logs)): ?>
                            <span class="tab-badge"><?php echo count($activity_logs); ?></span>
                        <?php endif; ?>
                    </button>
                    <button class="tab-button" onclick="showTab('tab-switching')">
                        Tab Switching
                        <?php if (!empty($tab_switching_logs)): ?>
                            <span class="tab-badge"><?php echo count($tab_switching_logs); ?></span>
                        <?php endif; ?>
                    </button>
                </div>

                <!-- Currently Online Tab -->
                <div id="online" class="tab-content active">
                    <?php if (empty($online_students)): ?>
                        <div class="no-data">No students currently logged in</div>
                    <?php else: ?>
                        <?php foreach ($online_students as $student): ?>
                            <div class="online-student">
                                <div class="student-info">
                                    <h4><?php echo htmlspecialchars($student['name']); ?></h4>
                                </div>
                                <div class="status-info">
                                    <div class="status-online">● Online</div>
                                    <div class="status-time">
                                        <div>Last: <?php echo date('H:i', strtotime($student['last_activity'])); ?></div>
                                        <div>Login: <?php echo date('H:i', strtotime($student['login_time'])); ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Recent Exam Activity Tab -->
                <div id="exam-activity" class="tab-content">
                    <?php if (empty($recent_attempts)): ?>
                        <div class="no-data">No recent exam activity</div>
                    <?php else: ?>
                        <?php foreach ($recent_attempts as $attempt): ?>
                            <div class="exam-attempt">
                                <div class="attempt-header">
                                    <div class="attempt-info">
                                        <h4><?php echo htmlspecialchars($attempt['student_name']); ?></h4>
                                        <p><?php echo htmlspecialchars($attempt['exam_title']); ?></p>
                                    </div>
                                    <div class="attempt-status">
                                        <span class="activity-badge badge-<?php echo $attempt['status']; ?>">
                                            <?php echo ucfirst($attempt['status']); ?>
                                        </span>
                                        <div class="status-time"><?php echo date('H:i', strtotime($attempt['created_at_philippines'])); ?></div>
                                    </div>
                                </div>
                                <?php if ($attempt['status'] === 'completed'): ?>
                                    <div class="attempt-score">
                                        Score: <?php echo $attempt['score']; ?>/<?php echo $attempt['total_questions']; ?> (<?php echo number_format($attempt['percentage'], 1); ?>%)
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Activity Logs Tab -->
                <div id="activity-logs" class="tab-content">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h4 style="margin: 0;">Activity Logs</h4>
                        <?php if (!empty($activity_logs)): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete ALL activity logs? This action cannot be undone.');">
                                <button type="submit" name="delete_all_activity_logs" class="btn-filter" style="background: #dc3545; color: white;">
                                    🗑️ Delete All Activity Logs
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <?php if (empty($activity_logs)): ?>
                        <div class="no-data">No activity logs found</div>
                    <?php else: ?>
                        <?php foreach ($activity_logs as $log): ?>
                            <div class="log-entry">
                                <div class="log-header">
                                    <div class="log-badges">
                                        <span class="activity-badge badge-<?php echo strtolower($log['activity_type']); ?>">
                                            <?php echo ucfirst($log['activity_type']); ?>
                                        </span>
                                        <span class="log-student"><?php echo htmlspecialchars($log['student_name']); ?></span>
                                        <span class="log-email"><?php echo htmlspecialchars($log['student_email']); ?></span>
                                    </div>
                                    <div class="log-time">
                                        <div><?php echo date('M j, Y', strtotime($log['created_at_philippines'])); ?></div>
                                        <div><?php echo date('H:i:s', strtotime($log['created_at_philippines'])); ?></div>
                                    </div>
                                </div>
                                <div class="log-description"><?php echo htmlspecialchars($log['activity_description']); ?></div>
                                <?php if (!empty($log['page_url'])): ?>
                                    <div class="log-page">Page: <?php echo htmlspecialchars($log['page_url']); ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Tab Switching Logs Tab -->
                <div id="tab-switching" class="tab-content">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h4 style="margin: 0;">Tab Switching Logs</h4>
                        <?php if (!empty($tab_switching_logs)): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete ALL tab switching logs? This action cannot be undone.');">
                                <button type="submit" name="delete_all_tab_logs" class="btn-filter" style="background: #dc3545; color: white;">
                                    🗑️ Delete All Tab Switching Logs
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <?php if (empty($tab_switching_logs)): ?>
                        <div class="no-data">No tab switching logs found</div>
                    <?php else: ?>
                        <?php foreach ($tab_switching_logs as $log): ?>
                            <div class="log-entry" style="border-left: 4px solid #dc3545;">
                                <div class="log-header">
                                    <div class="log-badges">
                                        <span class="activity-badge badge-<?php echo strtolower($log['activity_type']); ?>">
                                            <?php echo ucfirst($log['activity_type']); ?>
                                        </span>
                                        <span class="log-student"><?php echo htmlspecialchars($log['student_name']); ?></span>
                                        <span class="log-email"><?php echo htmlspecialchars($log['student_email']); ?></span>
                                        <?php if (!empty($log['switch_count'])): ?>
                                            <span class="activity-badge" style="background: #ffc107; color: #000;">Switch #<?php echo $log['switch_count']; ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="log-time">
                                        <div><?php echo date('M j, Y', strtotime($log['created_at_philippines'])); ?></div>
                                        <div><?php echo date('H:i:s', strtotime($log['created_at_philippines'])); ?></div>
                                    </div>
                                </div>
                                <div class="log-description"><?php echo htmlspecialchars($log['activity_description']); ?></div>
                                <?php if (!empty($log['exam_page'])): ?>
                                    <div class="log-page">Exam Page: <?php echo htmlspecialchars($log['exam_page']); ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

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
            
            // Add active class to clicked button
            event.target.classList.add('active');
        }

        // Auto-refresh every 30 seconds
        setInterval(function() {
            location.reload();
        }, 30000);
        
        // Test activity tracker and API endpoint
        document.addEventListener('DOMContentLoaded', function() {
            // Test if activity tracker is available
            if (typeof window.activityTracker !== 'undefined') {
                document.getElementById('tracker-status').textContent = 'Active';
                document.getElementById('tracker-status').style.color = '#28a745';
            } else {
                document.getElementById('tracker-status').textContent = 'Not Found';
                document.getElementById('tracker-status').style.color = '#dc3545';
            }
            
            // Test API endpoint
            fetch('api/log_activity.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ activities: [] })
            })
            .then(response => {
                if (response.ok) {
                    document.getElementById('api-status').textContent = 'Working';
                    document.getElementById('api-status').style.color = '#28a745';
                } else {
                    document.getElementById('api-status').textContent = 'Error: ' + response.status;
                    document.getElementById('api-status').style.color = '#dc3545';
                }
            })
            .catch(error => {
                document.getElementById('api-status').textContent = 'Failed';
                document.getElementById('api-status').style.color = '#dc3545';
                console.error('API test failed:', error);
            });
        });
    </script>
</body>
</html> 