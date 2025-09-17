<?php
// IT Department Dashboard
// Technology: PHP (PDO MySQL), TailwindCSS (CDN), Chart.js (CDN)

require_once __DIR__ . '/../../config/database.php';
if (session_status() === PHP_SESSION_NONE) { @session_start(); }


// Resolve current user's display name and profile image
$__itDisplayName = 'Admin';
$__itProfileImg = '';

// Try multiple session variable names and database lookup
$uid = 0;
if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
} elseif (isset($_SESSION['admin_id'])) {
    $uid = (int)$_SESSION['admin_id'];
} elseif (isset($_SESSION['id'])) {
    $uid = (int)$_SESSION['id'];
}

// Try to get name from session first
if (isset($_SESSION['name']) && !empty($_SESSION['name'])) {
    $__itDisplayName = (string)$_SESSION['name'];
} elseif (isset($_SESSION['admin_name']) && !empty($_SESSION['admin_name'])) {
    $__itDisplayName = (string)$_SESSION['admin_name'];
}

// Always try to get from database if we have a user ID
if ($uid > 0) {
    try {
        $s = $pdo->prepare('SELECT name, profile_photo FROM users WHERE id = ?');
        $s->execute([$uid]);
        if ($r = $s->fetch(PDO::FETCH_ASSOC)) {
            if (!empty($r['name'])) { 
                $__itDisplayName = (string)$r['name']; 
            }
            $photo = (string)($r['profile_photo'] ?? '');
            if ($photo !== '') {
                $__itProfileImg = (preg_match('/^(\.\.\/|\/)/', $photo)) ? $photo : ('../../uploads/profile_photos/' . $photo);
            }
        }
    } catch (Throwable $e) {
        // Fallback to session or default
    }
}
if ($__itProfileImg === '') {
    $__itProfileImg = 'https://ui-avatars.com/api/?background=E2F7E1&color=2E7D32&name=' . urlencode($__itDisplayName);
}

// Helper to run COUNT queries safely
function fetchCount(PDO $pdo, string $sql, array $params = []): int {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

// Overview metrics for exam system
$totalStrands = fetchCount($pdo, 'SELECT COUNT(*) FROM strands');
$totalStudents = fetchCount($pdo, 'SELECT COUNT(*) FROM users WHERE user_type = "student"');

// Total exams taken all time
$totalExamsAllTime = fetchCount($pdo, 'SELECT COUNT(*) FROM exam_attempts WHERE status = "completed"');

// Daily exams taken
$totalExamsDaily = fetchCount($pdo, 'SELECT COUNT(*) FROM exam_attempts WHERE status = "completed" AND DATE(created_at) = CURDATE()');

// Weekly exams taken
$totalExamsWeekly = fetchCount($pdo, 'SELECT COUNT(*) FROM exam_attempts WHERE status = "completed" AND YEARWEEK(created_at) = YEARWEEK(NOW())');

// Monthly exams taken
$totalExamsMonthly = fetchCount($pdo, 'SELECT COUNT(*) FROM exam_attempts WHERE status = "completed" AND YEAR(created_at) = YEAR(NOW()) AND MONTH(created_at) = MONTH(NOW())');

// Exam results (Passed vs Failed)
$passedCount = 0;
$failedCount = 0;
try {
    $stmt = $pdo->query("
        SELECT 
            COUNT(CASE WHEN ea.percentage >= e.passing_score THEN 1 END) as passed,
            COUNT(CASE WHEN ea.percentage < e.passing_score THEN 1 END) as failed
        FROM exam_attempts ea
        JOIN exams e ON ea.exam_id = e.id
        WHERE ea.status = 'completed'
    ");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $passedCount = (int) ($result['passed'] ?? 0);
    $failedCount = (int) ($result['failed'] ?? 0);
} catch (Throwable $e) {
    $passedCount = 0;
    $failedCount = 0;
}

// Result summary data
$resultSummary = [];
try {
    $stmt = $pdo->query("
        SELECT 
            s.name as strand_name,
            COUNT(ea.id) as total_attempts,
            COUNT(CASE WHEN ea.percentage >= e.passing_score THEN 1 END) as passed,
            COUNT(CASE WHEN ea.percentage < e.passing_score THEN 1 END) as failed,
            AVG(ea.percentage) as avg_score
        FROM exam_attempts ea
        JOIN exams e ON ea.exam_id = e.id
        LEFT JOIN strands s ON e.strand_id = s.id
        WHERE ea.status = 'completed'
        GROUP BY s.id, s.name
        ORDER BY total_attempts DESC
    ");
    $resultSummary = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $resultSummary = [];
}

// Daily exam activity for chart
$dailyActivity = [];
try {
    $stmt = $pdo->query("
        SELECT 
            DATE(created_at) as exam_date,
            COUNT(*) as total_attempts,
            COUNT(CASE WHEN ea.percentage >= e.passing_score THEN 1 END) as passed,
            COUNT(CASE WHEN ea.percentage < e.passing_score THEN 1 END) as failed
        FROM exam_attempts ea
        JOIN exams e ON ea.exam_id = e.id
        WHERE ea.status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY exam_date DESC
    ");
    $dailyActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $dailyActivity = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpg">
    <title>Admin Dashboard - Exam System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .card-hover {
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }
        .card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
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
                                    <img src="<?php echo $__itProfileImg; ?>?v=<?php echo time(); ?>" 
                                         alt="Profile" class="w-8 h-8 rounded-full">
                                    <span class="text-sm font-medium text-gray-700"><?php echo htmlspecialchars($__itDisplayName); ?></span>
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
                $hero_title = 'Welcome, ' . htmlspecialchars($__itDisplayName);
                $hero_subtitle = 'Manage Your Exam System Dashboard';
                $hero_actions_html = '<button class="bg-white text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-50 transition-colors">View All Exams</button>';
                $hero_right_image_src = '../../assets/gif/Angry Inside Out GIF by Disney Pixar.gif';
                include __DIR__ . '/includes/hero_banner.php';
                ?>
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
                    <!-- Total Strands -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 card-hover">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-purple-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                    </svg>
                </div>
                                <span class="text-sm text-gray-600">Total Strands</span>
                            </div>
                        </div>
                        <div class="text-3xl font-bold text-gray-900"><?php echo number_format($totalStrands); ?></div>
                        <div class="text-sm text-gray-500 mt-1">Available</div>
                </div>
                
                    <!-- Total Students -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 card-hover">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"/>
                                    </svg>
                                </div>
                                <span class="text-sm text-gray-600">Total Students</span>
                            </div>
                        </div>
                        <div class="text-3xl font-bold text-gray-900"><?php echo number_format($totalStudents); ?></div>
                        <div class="text-sm text-gray-500 mt-1">Registered</div>
                    </div>
                    
                    <!-- Total Exams All Time -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 card-hover">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M3 3a1 1 0 000 2v8a2 2 0 002 2h2.586l-1.293 1.293a1 1 0 101.414 1.414L10 15.414l2.293 2.293a1 1 0 001.414-1.414L12.414 15H15a2 2 0 002-2V5a1 1 0 100-2H3zm11.707 4.707a1 1 0 00-1.414-1.414L10 9.586 8.707 8.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <span class="text-sm text-gray-600">Total Exams</span>
                            </div>
                        </div>
                        <div class="text-3xl font-bold text-gray-900"><?php echo number_format($totalExamsAllTime); ?></div>
                        <div class="text-sm text-gray-500 mt-1">All time</div>
                    </div>

                    <!-- Active Exams -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 card-hover">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-orange-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <span class="text-sm text-gray-600">Active Exams</span>
                            </div>
                        </div>
                        <div class="text-3xl font-bold text-gray-900"><?php echo number_format(fetchCount($pdo, 'SELECT COUNT(*) FROM exams WHERE is_active = TRUE')); ?></div>
                        <div class="text-sm text-gray-500 mt-1">Available now</div>
                    </div>

                    <!-- Exam Statistics (Combined) -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 card-hover">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <span class="text-sm text-gray-600">Exam Statistics</span>
                            </div>
                            <div class="relative">
                                <select id="examPeriodSelect" class="appearance-none bg-gray-50 border border-gray-200 rounded-lg px-3 py-1 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="daily">Daily</option>
                                    <option value="weekly">Weekly</option>
                                    <option value="monthly">Monthly</option>
                                </select>
                                <div class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div class="text-3xl font-bold text-gray-900" id="examCount"><?php echo number_format($totalExamsDaily); ?></div>
                        <div class="text-sm text-gray-500 mt-1" id="examPeriod">Today</div>
                    </div>

                    <!-- Pass Rate -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 card-hover">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <span class="text-sm text-gray-600">Pass Rate</span>
                            </div>
                        </div>
                        <div class="text-3xl font-bold text-gray-900">
                        <?php
                            $totalAttempts = $passedCount + $failedCount;
                            $passRate = $totalAttempts > 0 ? round(($passedCount / $totalAttempts) * 100, 1) : 0;
                            echo $passRate . '%';
                            ?>
                        </div>
                        <div class="text-sm text-gray-500 mt-1">Overall</div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Exam Results Chart -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Exam Results</h3>
                        <div class="relative h-64">
                            <canvas id="examResultsChart"></canvas>
                        </div>
                    </div>
                    
                    <!-- Daily Activity Chart -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Daily Exam Activity (Last 7 Days)</h3>
                        <div class="relative h-64">
                            <canvas id="dailyActivityChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Result Summary Table -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Result Summary by Strand</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Strand</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Attempts</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Passed</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Failed</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pass Rate</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Avg Score</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($resultSummary as $summary): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($summary['strand_name'] ?: 'Unknown'); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo number_format($summary['total_attempts']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600 font-medium">
                                        <?php echo number_format($summary['passed']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 font-medium">
                                        <?php echo number_format($summary['failed']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php 
                                        $strandPassRate = $summary['total_attempts'] > 0 ? round(($summary['passed'] / $summary['total_attempts']) * 100, 1) : 0;
                                        echo $strandPassRate . '%';
                                        ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo round($summary['avg_score'], 1); ?>%
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
            </div>
        </main>
        </div>
    </div>
    
    <script>
        // Exam Results Chart (Passed vs Failed)
        const examResultsCtx = document.getElementById('examResultsChart').getContext('2d');
        new Chart(examResultsCtx, {
            type: 'doughnut',
            data: {
                labels: ['Passed', 'Failed'],
                datasets: [{
                    data: [<?php echo $passedCount; ?>, <?php echo $failedCount; ?>],
                    backgroundColor: [
                        '#10b981', // Green for passed
                        '#ef4444'  // Red for failed
                    ],
                    borderColor: [
                        '#059669',
                        '#dc2626'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                    }
                }
            });

        // Daily Activity Chart
        const dailyActivityCtx = document.getElementById('dailyActivityChart').getContext('2d');
        new Chart(dailyActivityCtx, {
            type: 'line',
            data: {
                labels: [<?php echo implode(',', array_map(function($d) { return "'" . date('M j', strtotime($d['exam_date'])) . "'"; }, array_reverse($dailyActivity))); ?>],
                datasets: [{
                    label: 'Total Attempts',
                    data: [<?php echo implode(',', array_map(function($d) { return $d['total_attempts']; }, array_reverse($dailyActivity))); ?>],
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4,
                    fill: true
                }, {
                    label: 'Passed',
                    data: [<?php echo implode(',', array_map(function($d) { return $d['passed']; }, array_reverse($dailyActivity))); ?>],
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4,
                    fill: false
                }, {
                    label: 'Failed',
                    data: [<?php echo implode(',', array_map(function($d) { return $d['failed']; }, array_reverse($dailyActivity))); ?>],
                    borderColor: '#ef4444',
                    backgroundColor: 'rgba(239, 68, 68, 0.1)',
                    tension: 0.4,
                    fill: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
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

         // Exam Statistics Dropdown Handler
         const examData = {
             daily: {
                 count: <?php echo $totalExamsDaily; ?>,
                 period: 'Today'
             },
             weekly: {
                 count: <?php echo $totalExamsWeekly; ?>,
                 period: 'This week'
             },
             monthly: {
                 count: <?php echo $totalExamsMonthly; ?>,
                 period: 'This month'
             }
         };

         document.getElementById('examPeriodSelect').addEventListener('change', function() {
             const selectedPeriod = this.value;
             const data = examData[selectedPeriod];
             
             document.getElementById('examCount').textContent = data.count.toLocaleString();
             document.getElementById('examPeriod').textContent = data.period;
         });
    </script>
</body>
</html>
