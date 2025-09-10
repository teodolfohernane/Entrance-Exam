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

// Create tables if they don't exist
try {
    // Create exam_attempts table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS exam_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        exam_id INT NOT NULL,
        student_id INT NOT NULL,
        attempt_number INT NOT NULL,
        start_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        end_time TIMESTAMP NULL,
        score INT DEFAULT 0,
        total_questions INT DEFAULT 0,
        percentage DECIMAL(5,2) DEFAULT 0.00,
        status ENUM('in_progress', 'completed', 'abandoned') DEFAULT 'in_progress',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (exam_id),
        INDEX (student_id),
        INDEX (status),
        FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
    )");
    
    // Create student_answers table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS student_answers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        attempt_id INT NOT NULL,
        question_id INT NOT NULL,
        selected_option_id INT NULL,
        is_correct BOOLEAN DEFAULT FALSE,
        answered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (attempt_id),
        INDEX (question_id),
        FOREIGN KEY (attempt_id) REFERENCES exam_attempts(id) ON DELETE CASCADE,
        FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
    )");
    
} catch (PDOException $e) {
    // Tables might already exist, continue
}

// Handle actions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_attempt'])) {
        $attempt_id = (int)$_POST['attempt_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM exam_attempts WHERE id = ?");
            if ($stmt->execute([$attempt_id])) {
                $message = "Exam attempt deleted successfully.";
                $message_type = "success";
            } else {
                $message = "Failed to delete exam attempt.";
                $message_type = "error";
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $message_type = "error";
        }
    }
}

// Get filter parameters
$filter_exam = $_GET['exam_id'] ?? '';
$filter_strand = $_GET['strand_id'] ?? '';
$filter_status = $_GET['status'] ?? '';
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';

// Build query for results
$where_conditions = [];
$params = [];

if ($filter_exam) {
    $where_conditions[] = "ea.exam_id = ?";
    $params[] = $filter_exam;
}

if ($filter_strand) {
    $where_conditions[] = "e.strand_id = ?";
    $params[] = $filter_strand;
}

if ($filter_status) {
    $where_conditions[] = "ea.status = ?";
    $params[] = $filter_status;
}

if ($filter_date_from) {
    $where_conditions[] = "DATE(ea.created_at) >= ?";
    $params[] = $filter_date_from;
}

if ($filter_date_to) {
    $where_conditions[] = "DATE(ea.created_at) <= ?";
    $params[] = $filter_date_to;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get results with pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 20;
$offset = ($page - 1) * $limit;

try {
    // Get total count
    $count_query = "SELECT COUNT(*) as total 
                    FROM exam_attempts ea 
                    JOIN exams e ON ea.exam_id = e.id 
                    JOIN users u ON ea.student_id = u.id 
                    $where_clause";
    $count_stmt = $pdo->prepare($count_query);
    $count_stmt->execute($params);
    $total_results = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_results / $limit);

    // Get results
    $results_query = "SELECT ea.*, e.title as exam_title, e.passing_score, 
                             u.name as student_name, u.email as student_email,
                             s.name as strand_name
                      FROM exam_attempts ea 
                      JOIN exams e ON ea.exam_id = e.id 
                      JOIN users u ON ea.student_id = u.id 
                      LEFT JOIN strands s ON e.strand_id = s.id
                      $where_clause 
                      ORDER BY ea.created_at DESC 
                      LIMIT $limit OFFSET $offset";
    
    $results_stmt = $pdo->prepare($results_query);
    $results_stmt->execute($params);
    $results = $results_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $results = [];
    $total_results = 0;
    $total_pages = 0;
}

// Get exams for filter dropdown
try {
    $exams_stmt = $pdo->query("SELECT id, title FROM exams ORDER BY title");
    $exams = $exams_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $exams = [];
}

// Get strands for filter dropdown
try {
    $strands_stmt = $pdo->query("SELECT id, name FROM strands ORDER BY name");
    $strands = $strands_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $strands = [];
}

// Get statistics
try {
    $stats_stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_attempts,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_attempts,
            COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress_attempts,
            COUNT(CASE WHEN status = 'abandoned' THEN 1 END) as abandoned_attempts,
            AVG(CASE WHEN status = 'completed' THEN percentage END) as avg_score,
            COUNT(CASE WHEN status = 'completed' AND percentage >= 70 THEN 1 END) as passing_attempts
        FROM exam_attempts
    ");
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $stats = [
        'total_attempts' => 0,
        'completed_attempts' => 0,
        'in_progress_attempts' => 0,
        'abandoned_attempts' => 0,
        'avg_score' => 0,
        'passing_attempts' => 0
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Results - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Header -->
            <header class="bg-white border-b border-gray-200 px-6 py-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Exam Results</h1>
                        <p class="text-gray-600">View and manage student exam results</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right">
                            <p class="text-sm text-gray-500">Welcome back,</p>
                            <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($user_name); ?></p>
                        </div>
                        <?php if (!empty($user_profile_img)): ?>
                            <div class="w-10 h-10 rounded-full overflow-hidden border-2 border-white shadow-sm">
                                <img src="<?php echo htmlspecialchars($user_profile_img); ?>" 
                                     alt="Profile" class="w-full h-full object-cover">
                            </div>
                        <?php else: ?>
                            <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center">
                                <i class="fas fa-user text-white"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </header>

            <!-- Main Content Area -->
            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
                <?php
                $hero_title = 'Exam Results';
                $hero_subtitle = 'View and manage student exam results';
                $hero_right_image_src = '../../assets/gif/Angry Inside Out GIF by Disney Pixar.gif';
                include __DIR__ . '/includes/hero_banner.php';
                ?>
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                                <i class="fas fa-clipboard-list text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Total Attempts</p>
                                <p class="text-2xl font-semibold text-gray-900"><?php echo number_format($stats['total_attempts']); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-green-100 text-green-600">
                                <i class="fas fa-check-circle text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Completed</p>
                                <p class="text-2xl font-semibold text-gray-900"><?php echo number_format($stats['completed_attempts']); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                                <i class="fas fa-clock text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">In Progress</p>
                                <p class="text-2xl font-semibold text-gray-900"><?php echo number_format($stats['in_progress_attempts']); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                                <i class="fas fa-chart-line text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">Average Score</p>
                                <p class="text-2xl font-semibold text-gray-900"><?php echo number_format($stats['avg_score'], 1); ?>%</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="bg-white rounded-lg shadow mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Filter Results</h3>
                        <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                            <div>
                                <label for="exam_id" class="block text-sm font-medium text-gray-700 mb-2">Exam</label>
                                <select id="exam_id" name="exam_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                    <option value="">All Exams</option>
                                    <?php foreach ($exams as $exam): ?>
                                        <option value="<?php echo $exam['id']; ?>" <?php echo $filter_exam == $exam['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($exam['title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label for="strand_id" class="block text-sm font-medium text-gray-700 mb-2">Strand</label>
                                <select id="strand_id" name="strand_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                    <option value="">All Strands</option>
                                    <?php foreach ($strands as $strand): ?>
                                        <option value="<?php echo $strand['id']; ?>" <?php echo $filter_strand == $strand['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($strand['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label for="status" class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                                <select id="status" name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                    <option value="">All Status</option>
                                    <option value="completed" <?php echo $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="in_progress" <?php echo $filter_status == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="abandoned" <?php echo $filter_status == 'abandoned' ? 'selected' : ''; ?>>Abandoned</option>
                                </select>
                            </div>
                            
                            <div>
                                <label for="date_from" class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                                <input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($filter_date_from); ?>" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                            </div>
                            
                            <div>
                                <label for="date_to" class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                                <input type="date" id="date_to" name="date_to" value="<?php echo htmlspecialchars($filter_date_to); ?>" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                            </div>
                            
                            <div class="lg:col-span-5 flex gap-2">
                                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2">
                                    <i class="fas fa-search mr-2"></i>Filter
                                </button>
                                <a href="result.php" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2">
                                    <i class="fas fa-times mr-2"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Results Table -->
                <div class="bg-white rounded-lg shadow">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Student Results</h3>
                        <p class="text-sm text-gray-600">Showing <?php echo number_format($total_results); ?> results</p>
                    </div>
                    
                    <?php if (!empty($results)): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Exam</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Strand</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Score</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($results as $result): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div>
                                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($result['student_name']); ?></div>
                                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($result['student_email']); ?></div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?php echo htmlspecialchars($result['exam_title']); ?></div>
                                                <div class="text-sm text-gray-500">Attempt #<?php echo $result['attempt_number']; ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo htmlspecialchars($result['strand_name'] ?? 'N/A'); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="text-sm font-medium text-gray-900">
                                                        <?php echo $result['score']; ?>/<?php echo $result['total_questions']; ?>
                                                    </div>
                                                    <div class="ml-2 text-sm text-gray-500">
                                                        (<?php echo number_format($result['percentage'], 1); ?>%)
                                                    </div>
                                                </div>
                                                <?php if ($result['status'] === 'completed'): ?>
                                                    <div class="mt-1">
                                                        <?php if ($result['percentage'] >= $result['passing_score']): ?>
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                                <i class="fas fa-check mr-1"></i>Passed
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                                <i class="fas fa-times mr-1"></i>Failed
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php
                                                $status_colors = [
                                                    'completed' => 'bg-green-100 text-green-800',
                                                    'in_progress' => 'bg-yellow-100 text-yellow-800',
                                                    'abandoned' => 'bg-red-100 text-red-800'
                                                ];
                                                $status_icons = [
                                                    'completed' => 'fas fa-check-circle',
                                                    'in_progress' => 'fas fa-clock',
                                                    'abandoned' => 'fas fa-times-circle'
                                                ];
                                                ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $status_colors[$result['status']]; ?>">
                                                    <i class="<?php echo $status_icons[$result['status']]; ?> mr-1"></i>
                                                    <?php echo ucfirst(str_replace('_', ' ', $result['status'])); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo date('M j, Y g:i A', strtotime($result['created_at'])); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex space-x-2">
                                                    <button onclick="viewDetails(<?php echo $result['id']; ?>)" 
                                                            class="text-blue-600 hover:text-blue-900">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this exam attempt?')">
                                                        <input type="hidden" name="attempt_id" value="<?php echo $result['id']; ?>">
                                                        <button type="submit" name="delete_attempt" class="text-red-600 hover:text-red-900">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <div class="px-6 py-4 border-t border-gray-200">
                                <div class="flex items-center justify-between">
                                    <div class="text-sm text-gray-700">
                                        Showing page <?php echo $page; ?> of <?php echo $total_pages; ?>
                                    </div>
                                    <div class="flex space-x-2">
                                        <?php if ($page > 1): ?>
                                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                                               class="px-3 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                                                Previous
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                                               class="px-3 py-2 <?php echo $i == $page ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> rounded-lg">
                                                <?php echo $i; ?>
                                            </a>
                                        <?php endfor; ?>
                                        
                                        <?php if ($page < $total_pages): ?>
                                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                                               class="px-3 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                                                Next
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="text-center py-12">
                            <i class="fas fa-clipboard-list text-4xl text-gray-300 mb-4"></i>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">No Results Found</h3>
                            <p class="text-gray-500">No exam results match your current filters.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Message Display -->
    <?php if ($message): ?>
        <div id="message" class="fixed top-4 right-4 z-50 max-w-sm w-full bg-white rounded-lg shadow-lg border-l-4 <?php echo $message_type === 'success' ? 'border-green-400' : 'border-red-400'; ?> p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <?php if ($message_type === 'success'): ?>
                        <i class="fas fa-check-circle text-green-400"></i>
                    <?php else: ?>
                        <i class="fas fa-exclamation-circle text-red-400"></i>
                    <?php endif; ?>
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium <?php echo $message_type === 'success' ? 'text-green-800' : 'text-red-800'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </p>
                </div>
                <div class="ml-auto pl-3">
                    <button onclick="document.getElementById('message').style.display='none'" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script>
        function viewDetails(attemptId) {
            // This would open a modal or redirect to a detailed view
            alert('View details for attempt ID: ' + attemptId);
        }
    </script>
</body>
</html>
