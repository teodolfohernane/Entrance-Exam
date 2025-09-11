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
    
    // Create question_options table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS question_options (
        id INT AUTO_INCREMENT PRIMARY KEY,
        question_id INT NOT NULL,
        option_text TEXT NOT NULL,
        is_correct BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (question_id),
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

// Get strands for filter dropdown (excluding GAS and TVL)
try {
    $strands_stmt = $pdo->query("SELECT id, name FROM strands WHERE UPPER(name) NOT IN ('GAS', 'TVL', 'GENERAL ACADEMIC STRAND', 'TECHNICAL-VOCATIONAL-LIVELIHOOD') ORDER BY name");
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
    <style>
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

            <!-- Main Content Area -->
            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
                <?php
                $hero_title = 'Exam Results Management';
                $hero_subtitle = 'View and manage student exam results and performance';
                $hero_actions_html = '<button class="bg-white text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-50 transition-colors">Export Results</button>';
                $hero_right_image_src = '../../assets/gif/Angry Inside Out GIF by Disney Pixar.gif';
                include __DIR__ . '/includes/hero_banner.php';
                ?>

                <!-- Filters Section -->
                <div class="mb-8">
                    <div class="bg-white rounded-lg border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Filter Results</h3>
                        <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div>
                                <label for="exam_id" class="block text-sm font-medium text-gray-700 mb-2">Exam</label>
                                <select id="exam_id" name="exam_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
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
                                <select id="strand_id" name="strand_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">All Strands</option>
                                    <?php foreach ($strands as $strand): ?>
                                        <option value="<?php echo $strand['id']; ?>" <?php echo $filter_strand == $strand['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($strand['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="lg:col-span-3 flex gap-2">
                                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                    <i class="fas fa-search mr-2"></i>Filter
                                </button>
                                <a href="result.php" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors">
                                    <i class="fas fa-times mr-2"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Results Table -->
                <div class="bg-white rounded-lg border border-gray-200">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Student Results</h3>
                        <p class="text-sm text-gray-600">Showing <?php echo number_format($total_results); ?> results</p>
                    </div>
                    
                    <?php if (!empty($results)): ?>
                        <div class="overflow-x-auto">
                            <table class="simple-table w-full">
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

    <!-- View Details Modal -->
    <div id="viewDetailsModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-eye text-2xl text-blue-600"></i>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-lg font-semibold text-gray-900">Exam Attempt Details</h3>
                                <p class="text-sm text-gray-500">View detailed information about this exam attempt</p>
                            </div>
                        </div>
                        <button onclick="closeViewDetailsModal()" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                    
                    <div id="attemptDetails" class="space-y-6">
                        <!-- Content will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function viewDetails(attemptId) {
            // Show loading state
            document.getElementById('attemptDetails').innerHTML = `
                <div class="flex items-center justify-center py-8">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                    <span class="ml-3 text-gray-600">Loading details...</span>
                </div>
            `;
            
            // Show modal
            document.getElementById('viewDetailsModal').classList.remove('hidden');
            
            // Fetch attempt details
            fetch(`api/get_attempt_details.php?id=${attemptId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayAttemptDetails(data.attempt);
                    } else {
                        document.getElementById('attemptDetails').innerHTML = `
                            <div class="text-center py-8">
                                <i class="fas fa-exclamation-triangle text-4xl text-red-500 mb-4"></i>
                                <h3 class="text-lg font-medium text-gray-900 mb-2">Error Loading Details</h3>
                                <p class="text-gray-500">${data.message || 'Failed to load attempt details'}</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('attemptDetails').innerHTML = `
                        <div class="text-center py-8">
                            <i class="fas fa-exclamation-triangle text-4xl text-red-500 mb-4"></i>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Error Loading Details</h3>
                            <p class="text-gray-500">Network error occurred while loading details</p>
                        </div>
                    `;
                });
        }

        function displayAttemptDetails(attempt) {
            // Calculate additional metrics
            const startTime = new Date(attempt.start_time);
            const endTime = attempt.end_time ? new Date(attempt.end_time) : null;
            const timeTaken = endTime ? Math.round((endTime - startTime) / 1000 / 60) : null; // in minutes
            const answeredQuestions = attempt.answers ? attempt.answers.filter(a => a.student_answer).length : 0;
            const unansweredQuestions = attempt.total_questions - answeredQuestions;
            const correctAnswers = attempt.answers ? attempt.answers.filter(a => a.is_correct).length : 0;
            const incorrectAnswers = attempt.answers ? attempt.answers.filter(a => !a.is_correct && a.student_answer).length : 0;
            
            const detailsHtml = `
                <!-- Performance Overview -->
                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl p-6 border border-blue-200 mb-6">
                    <div class="flex items-center justify-between mb-6">
                        <h4 class="text-xl font-bold text-gray-900 flex items-center">
                            <i class="fas fa-chart-pie mr-3 text-blue-600"></i>
                            Performance Overview
                        </h4>
                        <span class="inline-flex items-center px-4 py-2 rounded-full text-sm font-bold ${parseFloat(attempt.percentage) >= attempt.passing_score ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">
                            <i class="fas ${parseFloat(attempt.percentage) >= attempt.passing_score ? 'fa-check-circle' : 'fa-times-circle'} mr-2"></i>
                            ${parseFloat(attempt.percentage) >= attempt.passing_score ? 'PASSED' : 'FAILED'}
                        </span>
                    </div>
                    
                    <!-- Key Metrics Grid -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                        <div class="text-center bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-3xl font-bold text-blue-600">${correctAnswers}</div>
                            <div class="text-sm text-gray-600 font-medium">Correct</div>
                        </div>
                        <div class="text-center bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-3xl font-bold text-red-600">${incorrectAnswers}</div>
                            <div class="text-sm text-gray-600 font-medium">Incorrect</div>
                        </div>
                        <div class="text-center bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-3xl font-bold text-gray-600">${unansweredQuestions}</div>
                            <div class="text-sm text-gray-600 font-medium">Unanswered</div>
                        </div>
                        <div class="text-center bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-3xl font-bold text-purple-600">${parseFloat(attempt.percentage).toFixed(1)}%</div>
                            <div class="text-sm text-gray-600 font-medium">Score</div>
                        </div>
                    </div>
                    
                    <!-- Progress Bar -->
                    <div class="mb-4">
                        <div class="flex justify-between text-sm text-gray-600 mb-2">
                            <span class="font-medium">Overall Progress</span>
                            <span class="font-bold">${parseFloat(attempt.percentage).toFixed(1)}% (${attempt.passing_score}% required)</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-3">
                            <div class="h-3 rounded-full ${parseFloat(attempt.percentage) >= attempt.passing_score ? 'bg-gradient-to-r from-green-500 to-green-600' : 'bg-gradient-to-r from-red-500 to-red-600'}" 
                                 style="width: ${Math.min(parseFloat(attempt.percentage), 100)}%"></div>
                        </div>
                    </div>
                </div>

                <!-- Student & Exam Information -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                    <!-- Student Information -->
                    <div class="bg-white rounded-xl p-6 border border-gray-200 shadow-sm">
                        <h4 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                            <i class="fas fa-user-graduate mr-3 text-blue-600"></i>
                            Student Information
                        </h4>
                        <div class="space-y-4">
                            <div class="flex items-center">
                                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mr-4">
                                    <i class="fas fa-user text-blue-600"></i>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900">${attempt.student_name}</p>
                                    <p class="text-sm text-gray-500">${attempt.student_email}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Exam Information -->
                    <div class="bg-white rounded-xl p-6 border border-gray-200 shadow-sm">
                        <h4 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                            <i class="fas fa-clipboard-list mr-3 text-green-600"></i>
                            Exam Information
                        </h4>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-600">Exam Title:</span>
                                <span class="text-sm text-gray-900 font-medium">${attempt.exam_title}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-600">Strand:</span>
                                <span class="text-sm text-gray-900 font-medium">${attempt.strand_name || 'N/A'}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-600">Attempt #:</span>
                                <span class="text-sm text-gray-900 font-medium">${attempt.attempt_number}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-600">Passing Score:</span>
                                <span class="text-sm text-gray-900 font-medium">${attempt.passing_score}%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Timing & Status Information -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                    <!-- Timing Information -->
                    <div class="bg-white rounded-xl p-6 border border-gray-200 shadow-sm">
                        <h4 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                            <i class="fas fa-clock mr-3 text-yellow-600"></i>
                            Timing Information
                        </h4>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-600">Start Time:</span>
                                <span class="text-sm text-gray-900 font-medium">${startTime.toLocaleString()}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-600">End Time:</span>
                                <span class="text-sm text-gray-900 font-medium">${endTime ? endTime.toLocaleString() : 'Not completed'}</span>
                            </div>
                            ${timeTaken ? `
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-600">Time Taken:</span>
                                <span class="text-sm text-gray-900 font-medium">${timeTaken} minutes</span>
                            </div>
                            ` : ''}
                        </div>
                    </div>

                    <!-- Status Information -->
                    <div class="bg-white rounded-xl p-6 border border-gray-200 shadow-sm">
                        <h4 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                            <i class="fas fa-info-circle mr-3 text-purple-600"></i>
                            Status Information
                        </h4>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-600">Status:</span>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium ${getStatusColor(attempt.status)}">
                                    <i class="fas ${getStatusIcon(attempt.status)} mr-2"></i>
                                    ${attempt.status.charAt(0).toUpperCase() + attempt.status.slice(1).replace('_', ' ')}
                                </span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-600">Answered:</span>
                                <span class="text-sm text-gray-900 font-medium">${answeredQuestions}/${attempt.total_questions}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-600">Unanswered:</span>
                                <span class="text-sm text-gray-900 font-medium">${unansweredQuestions}</span>
                            </div>
                        </div>
                    </div>
                </div>

                ${attempt.answers && attempt.answers.length > 0 ? `
                <!-- Detailed Answer Analysis -->
                <div class="bg-white rounded-xl p-6 border border-gray-200 shadow-sm">
                    <h4 class="text-lg font-semibold text-gray-900 mb-6 flex items-center">
                        <i class="fas fa-question-circle mr-3 text-indigo-600"></i>
                        Detailed Answer Analysis
                    </h4>
                    
                    <!-- Answer Summary -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                        <div class="bg-green-50 rounded-lg p-4 border border-green-200">
                            <div class="flex items-center">
                                <i class="fas fa-check-circle text-green-600 text-xl mr-3"></i>
                                <div>
                                    <div class="text-2xl font-bold text-green-600">${correctAnswers}</div>
                                    <div class="text-sm text-green-700">Correct Answers</div>
                                </div>
                            </div>
                        </div>
                        <div class="bg-red-50 rounded-lg p-4 border border-red-200">
                            <div class="flex items-center">
                                <i class="fas fa-times-circle text-red-600 text-xl mr-3"></i>
                                <div>
                                    <div class="text-2xl font-bold text-red-600">${incorrectAnswers}</div>
                                    <div class="text-sm text-red-700">Incorrect Answers</div>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                            <div class="flex items-center">
                                <i class="fas fa-question text-gray-600 text-xl mr-3"></i>
                                <div>
                                    <div class="text-2xl font-bold text-gray-600">${unansweredQuestions}</div>
                                    <div class="text-sm text-gray-700">Unanswered</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Individual Questions -->
                    <div class="space-y-4">
                        ${attempt.answers.map((answer, index) => `
                            <div class="border rounded-xl p-4 ${answer.is_correct ? 'border-green-200 bg-green-50' : answer.student_answer ? 'border-red-200 bg-red-50' : 'border-gray-200 bg-gray-50'}">
                                <div class="flex items-start justify-between mb-3">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-medium mr-3 ${answer.is_correct ? 'bg-green-100 text-green-800' : answer.student_answer ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800'}">
                                            ${index + 1}
                                        </div>
                                        <span class="text-sm font-medium text-gray-700">Question ${index + 1}</span>
                                    </div>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium ${answer.is_correct ? 'bg-green-100 text-green-800' : answer.student_answer ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800'}">
                                        <i class="fas ${answer.is_correct ? 'fa-check' : answer.student_answer ? 'fa-times' : 'fa-question'} mr-2"></i>
                                        ${answer.is_correct ? 'Correct' : answer.student_answer ? 'Incorrect' : 'Unanswered'}
                                    </span>
                                </div>
                                
                                <div class="mb-4">
                                    <p class="text-sm text-gray-800 font-medium leading-relaxed">${answer.question_text}</p>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500 mb-2">Student's Answer:</label>
                                        <div class="p-3 rounded-lg ${answer.student_answer ? 'bg-white border border-gray-200' : 'bg-gray-100 border border-gray-200'}">
                                            <p class="text-sm ${answer.student_answer ? 'text-gray-900' : 'text-gray-500 italic'}">
                                                ${answer.student_answer || 'Not answered'}
                                            </p>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500 mb-2">Correct Answer:</label>
                                        <div class="p-3 rounded-lg bg-white border border-green-200">
                                            <p class="text-sm text-gray-900">${answer.correct_answer}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
                ` : ''}
            `;
            
            document.getElementById('attemptDetails').innerHTML = detailsHtml;
        }

        function getStatusColor(status) {
            const colors = {
                'completed': 'bg-green-100 text-green-800',
                'in_progress': 'bg-yellow-100 text-yellow-800',
                'abandoned': 'bg-red-100 text-red-800'
            };
            return colors[status] || 'bg-gray-100 text-gray-800';
        }

        function getStatusIcon(status) {
            const icons = {
                'completed': 'fa-check-circle',
                'in_progress': 'fa-clock',
                'abandoned': 'fa-times-circle'
            };
            return icons[status] || 'fa-question-circle';
        }

        function closeViewDetailsModal() {
            document.getElementById('viewDetailsModal').classList.add('hidden');
        }

        // Close modal when clicking outside
        document.getElementById('viewDetailsModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeViewDetailsModal();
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
