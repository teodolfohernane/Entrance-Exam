<?php
session_start();
require_once '../../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

$user_name = $_SESSION['name'] ?? 'Admin';
$user_profile_img = '';

// Fetch user profile picture
try {
    $uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : (isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : 0);
    if ($uid > 0) {
        $s = $pdo->prepare('SELECT name, profile_photo FROM users WHERE id = ?');
        $s->execute([$uid]);
        if ($r = $s->fetch(PDO::FETCH_ASSOC)) {
            if (!empty($r['name'])) { $user_name = (string)$r['name']; }
            $photo = (string)($r['profile_photo'] ?? '');
            if ($photo !== '') {
                $user_profile_img = (preg_match('/^(\.\.\/|\/)/', $photo)) ? $photo : ('../../uploads/profile_photos/' . $photo);
            }
        }
    }
} catch (PDOException $e) {
    // Use default if database error
}

// Get filter parameters
$filter_strand = $_GET['strand'] ?? '';
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';
$filter_status = $_GET['status'] ?? '';

// Build WHERE conditions
$where_conditions = [];
$params = [];

if ($filter_strand) {
    $where_conditions[] = "e.strand_id = ?";
    $params[] = $filter_strand;
}

if ($filter_date_from) {
    $where_conditions[] = "DATE(ea.created_at) >= ?";
    $params[] = $filter_date_from;
}

if ($filter_date_to) {
    $where_conditions[] = "DATE(ea.created_at) <= ?";
    $params[] = $filter_date_to;
}

if ($filter_status) {
    $where_conditions[] = "ea.status = ?";
    $params[] = $filter_status;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get overall statistics
try {
    // Total students
    $total_students = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'student'")->fetchColumn();
    
    // Total exams taken
    $total_exams_taken = $pdo->query("SELECT COUNT(*) FROM exam_attempts WHERE status = 'completed'")->fetchColumn();
    
    // Average score
    $avg_score = $pdo->query("SELECT AVG(percentage) FROM exam_attempts WHERE status = 'completed'")->fetchColumn();
    $avg_score = $avg_score ? round($avg_score, 2) : 0;
    
    // Pass rate
    $total_completed = $pdo->query("SELECT COUNT(*) FROM exam_attempts ea JOIN exams e ON ea.exam_id = e.id WHERE ea.status = 'completed'")->fetchColumn();
    $total_passed = $pdo->query("SELECT COUNT(*) FROM exam_attempts ea JOIN exams e ON ea.exam_id = e.id WHERE ea.status = 'completed' AND ea.percentage >= e.passing_score")->fetchColumn();
    $pass_rate = $total_completed > 0 ? round(($total_passed / $total_completed) * 100, 2) : 0;
    
    // Auto-submitted exams
    $auto_submitted = $pdo->query("SELECT COUNT(*) FROM exam_attempts WHERE is_auto_submitted = 1")->fetchColumn();
    
} catch (PDOException $e) {
    $total_students = 0;
    $total_exams_taken = 0;
    $avg_score = 0;
    $pass_rate = 0;
    $auto_submitted = 0;
}

// Get strand performance data
try {
    $strand_performance = $pdo->query("
        SELECT s.name as strand_name, 
               COUNT(ea.id) as total_attempts,
               AVG(ea.percentage) as avg_percentage,
               COUNT(CASE WHEN ea.percentage >= e.passing_score THEN 1 END) as passed_count,
               COUNT(CASE WHEN ea.is_auto_submitted = 1 THEN 1 END) as auto_submitted_count
        FROM exam_attempts ea
        JOIN exams e ON ea.exam_id = e.id
        LEFT JOIN strands s ON e.strand_id = s.id
        WHERE ea.status = 'completed'
        GROUP BY s.id, s.name
        ORDER BY avg_percentage DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $strand_performance = [];
}

// Get daily exam activity
try {
    $daily_activity = $pdo->query("
        SELECT DATE(created_at) as exam_date,
               COUNT(*) as total_attempts,
               COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_attempts,
               AVG(CASE WHEN status = 'completed' THEN percentage END) as avg_score
        FROM exam_attempts
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY exam_date DESC
        LIMIT 30
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $daily_activity = [];
}

// Get top performing students
try {
    $top_students = $pdo->query("
        SELECT u.name as student_name,
               u.email as student_email,
               COUNT(ea.id) as total_exams,
               AVG(ea.percentage) as avg_percentage,
               MAX(ea.percentage) as best_score
        FROM exam_attempts ea
        JOIN users u ON ea.student_id = u.id
        WHERE ea.status = 'completed'
        GROUP BY u.id, u.name, u.email
        HAVING total_exams >= 1
        ORDER BY avg_percentage DESC
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $top_students = [];
}

// Get exam completion rates
try {
    $completion_rates = $pdo->query("
        SELECT e.title as exam_title,
               s.name as strand_name,
               COUNT(ea.id) as total_attempts,
               COUNT(CASE WHEN ea.status = 'completed' THEN 1 END) as completed_attempts,
               COUNT(CASE WHEN ea.status = 'in_progress' THEN 1 END) as in_progress_attempts,
               COUNT(CASE WHEN ea.status = 'abandoned' THEN 1 END) as abandoned_attempts
        FROM exams e
        LEFT JOIN exam_attempts ea ON e.id = ea.exam_id
        LEFT JOIN strands s ON e.strand_id = s.id
        GROUP BY e.id, e.title, s.name
        ORDER BY total_attempts DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $completion_rates = [];
}

// Get strands for filter dropdown
try {
    $strands = $pdo->query("SELECT id, name FROM strands ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $strands = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Reports - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .chart-container {
            position: relative;
            height: 300px;
        }
        .simple-table {
            border-collapse: separate;
            border-spacing: 0;
        }
        .simple-table th {
            background: #f8fafc;
            border-bottom: 2px solid #e2e8f0;
        }
        .simple-table td {
            border-bottom: 1px solid #f1f5f9;
        }
        .simple-table tr:hover {
            background: #f8fafc;
        }
    </style>
</head>
<body class="bg-gray-50">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Header -->
            <header class="bg-white shadow-sm border-b border-gray-200">
                <div class="px-6 py-4">
                    <div class="flex items-center justify-end">
                        <div class="flex items-center space-x-4">
                            <div class="relative">
                                <button id="profileDropdownBtn" class="flex items-center space-x-2 hover:bg-gray-50 rounded-lg px-2 py-1 transition-colors">
                                    <img src="<?php echo $user_profile_img ?: 'https://ui-avatars.com/api/?background=E2F7E1&color=2E7D32&name=' . urlencode($user_name); ?>" 
                                         alt="Profile" class="w-8 h-8 rounded-full">
                                    <span class="text-sm font-medium text-gray-700"><?php echo htmlspecialchars($user_name); ?></span>
                                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </button>
                                
                                <!-- Dropdown Menu -->
                                <div id="profileDropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg border border-gray-200 z-50">
                                    <div class="py-1">
                                        <a href="account_settings.view.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition-colors">
                                            <svg class="w-4 h-4 mr-3 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            </svg>
                                            Settings
                                        </a>
                                        <a href="../../logout.php" class="flex items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors">
                                            <svg class="w-4 h-4 mr-3 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                            </svg>
                                            Logout
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Content -->
            <main class="flex-1 overflow-y-auto p-6">
                <?php
                $hero_title = 'Student Analytics & Reports';
                $hero_subtitle = 'Comprehensive insights into student performance and exam trends';
                $hero_actions_html = '<button class="bg-white text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-50 transition-colors">Export Data</button>';
                $hero_right_image_src = '../../assets/gif/Angry Inside Out GIF by Disney Pixar.gif';
                include __DIR__ . '/includes/hero_banner.php';
                ?>

                <!-- Filters Section -->
                <div class="mb-8">
                    <div class="bg-white rounded-lg border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Filter Reports</h3>
                        <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Strand</label>
                                <select name="strand" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">All Strands</option>
                                    <?php foreach ($strands as $strand): ?>
                                        <option value="<?php echo $strand['id']; ?>" <?php echo $filter_strand == $strand['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($strand['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Date From</label>
                                <input type="date" name="date_from" value="<?php echo htmlspecialchars($filter_date_from); ?>" 
                                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Date To</label>
                                <input type="date" name="date_to" value="<?php echo htmlspecialchars($filter_date_to); ?>" 
                                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                                <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">All Status</option>
                                    <option value="completed" <?php echo $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="in_progress" <?php echo $filter_status == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="abandoned" <?php echo $filter_status == 'abandoned' ? 'selected' : ''; ?>>Abandoned</option>
                                </select>
                            </div>
                            <div class="flex items-end space-x-2">
                                <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700 transition-colors">
                                    <i class="fas fa-filter mr-2"></i>Apply
                                </button>
                                <a href="student-reports.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-600 transition-colors">
                                    <i class="fas fa-times"></i>
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Charts Section -->
                <div class="mb-8">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <!-- Strand Performance Chart -->
                        <div class="bg-white rounded-lg border border-gray-200 p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Strand Performance</h3>
                            <div class="chart-container">
                                <canvas id="strandChart"></canvas>
                            </div>
                        </div>
                        
                        <!-- Daily Activity Chart -->
                        <div class="bg-white rounded-lg border border-gray-200 p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Daily Exam Activity (Last 30 Days)</h3>
                            <div class="chart-container">
                                <canvas id="dailyChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Data Tables Section -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Top Performing Students -->
                    <div class="bg-white rounded-lg border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Top Performing Students</h3>
                        <div class="overflow-x-auto">
                            <table class="simple-table w-full">
                                <thead>
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Exams</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Avg Score</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Best Score</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($top_students as $student): ?>
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div>
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($student['student_name']); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($student['student_email']); ?></div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900"><?php echo $student['total_exams']; ?></td>
                                        <td class="px-4 py-3 text-sm text-gray-900"><?php echo round($student['avg_percentage'], 1); ?>%</td>
                                        <td class="px-4 py-3 text-sm text-gray-900"><?php echo round($student['best_score'], 1); ?>%</td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Exam Completion Rates -->
                    <div class="bg-white rounded-lg border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Exam Completion Rates</h3>
                        <div class="overflow-x-auto">
                            <table class="simple-table w-full">
                                <thead>
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Exam</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Strand</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Completed</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($completion_rates as $exam): ?>
                                    <tr>
                                        <td class="px-4 py-3 text-sm font-medium text-gray-900"><?php echo htmlspecialchars($exam['exam_title']); ?></td>
                                        <td class="px-4 py-3 text-sm text-gray-500"><?php echo htmlspecialchars($exam['strand_name'] ?: 'N/A'); ?></td>
                                        <td class="px-4 py-3 text-sm text-gray-900"><?php echo $exam['total_attempts']; ?></td>
                                        <td class="px-4 py-3 text-sm text-gray-900"><?php echo $exam['completed_attempts']; ?></td>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            <?php 
                                            $rate = $exam['total_attempts'] > 0 ? round(($exam['completed_attempts'] / $exam['total_attempts']) * 100, 1) : 0;
                                            echo $rate . '%';
                                            ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        // Strand Performance Chart
        const strandCtx = document.getElementById('strandChart').getContext('2d');
        new Chart(strandCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(function($s) { return "'" . addslashes($s['strand_name'] ?: 'Unknown') . "'"; }, $strand_performance)); ?>],
                datasets: [{
                    label: 'Average Score (%)',
                    data: [<?php echo implode(',', array_map(function($s) { return round($s['avg_percentage'], 1); }, $strand_performance)); ?>],
                    backgroundColor: [
                        'rgba(59, 130, 246, 0.8)',
                        'rgba(16, 185, 129, 0.8)',
                        'rgba(245, 158, 11, 0.8)',
                        'rgba(239, 68, 68, 0.8)',
                        'rgba(139, 92, 246, 0.8)',
                        'rgba(236, 72, 153, 0.8)'
                    ],
                    borderColor: [
                        'rgba(59, 130, 246, 1)',
                        'rgba(16, 185, 129, 1)',
                        'rgba(245, 158, 11, 1)',
                        'rgba(239, 68, 68, 1)',
                        'rgba(139, 92, 246, 1)',
                        'rgba(236, 72, 153, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });

        // Daily Activity Chart
        const dailyCtx = document.getElementById('dailyChart').getContext('2d');
        new Chart(dailyCtx, {
            type: 'line',
            data: {
                labels: [<?php echo implode(',', array_map(function($d) { return "'" . date('M j', strtotime($d['exam_date'])) . "'"; }, array_reverse($daily_activity))); ?>],
                datasets: [{
                    label: 'Total Attempts',
                    data: [<?php echo implode(',', array_map(function($d) { return $d['total_attempts']; }, array_reverse($daily_activity))); ?>],
                    borderColor: 'rgba(59, 130, 246, 1)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4
                }, {
                    label: 'Completed Attempts',
                    data: [<?php echo implode(',', array_map(function($d) { return $d['completed_attempts']; }, array_reverse($daily_activity))); ?>],
                    borderColor: 'rgba(16, 185, 129, 1)',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
        // Profile Dropdown Toggle
        document.getElementById('profileDropdownBtn').addEventListener('click', function(e) {
            e.stopPropagation();
            const dropdown = document.getElementById('profileDropdown');
            dropdown.classList.toggle('hidden');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            const dropdown = document.getElementById('profileDropdown');
            const button = document.getElementById('profileDropdownBtn');
            if (!button.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });
    </script>
</body>
</html>
