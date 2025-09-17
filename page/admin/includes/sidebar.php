<?php
// Modern sidebar for admin dashboard
require_once __DIR__ . '/../../../config/database.php';

// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);

// Get user profile information
$current_user = 'Admin';
$current_email = 'admin@example.com';
$current_user_id = 0;

// Try multiple session variable names
if (isset($_SESSION['user_id'])) {
    $current_user_id = (int)$_SESSION['user_id'];
} elseif (isset($_SESSION['admin_id'])) {
    $current_user_id = (int)$_SESSION['admin_id'];
} elseif (isset($_SESSION['id'])) {
    $current_user_id = (int)$_SESSION['id'];
}

// Try to get name from session first
if (isset($_SESSION['name']) && !empty($_SESSION['name'])) {
    $current_user = (string)$_SESSION['name'];
} elseif (isset($_SESSION['admin_name']) && !empty($_SESSION['admin_name'])) {
    $current_user = (string)$_SESSION['admin_name'];
}

// Fetch user profile picture and email from database
$profile_photo = '';
if ($current_user_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT profile_photo, email, name FROM users WHERE id = ?");
        $stmt->execute([$current_user_id]);
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user_data) {
            // Always use database values if available
            if (!empty($user_data['name'])) {
                $current_user = $user_data['name'];
            }
            if (!empty($user_data['email'])) {
                $current_email = $user_data['email'];
            }
            if (!empty($user_data['profile_photo'])) {
                $profile_photo = $user_data['profile_photo'];
            }
        }
    } catch (PDOException $e) {
        // Use default if database error
        $profile_photo = '';
    }
}

// Helper function to get active state classes
function getActiveClasses($page, $current_page) {
    if ($page === $current_page) {
        return 'flex items-center gap-3 px-3 py-2 rounded-lg bg-green-50 border border-green-200 text-green-700 font-medium';
    } else {
        return 'flex items-center gap-3 px-3 py-2 rounded-lg text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors';
    }
}
?>
<aside id="sidebar" class="w-64 bg-white flex flex-col h-screen">
    <!-- User Profile Section with Background -->
    <div class="relative">
        <!-- Background Banner with Anime Character -->
        <div class="h-32 bg-gradient-to-br from-gray-800 via-gray-700 to-gray-900 relative">
            <!-- Anime Character Background -->
            <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('../../assets/gif/Whats Up Dog Sticker by Originals.gif'); opacity: 0.8;"></div>
            <div class="absolute inset-0 bg-black/40"></div>
        </div>
        
        <!-- Profile Picture Overlay - Outside banner container -->
        <div class="absolute top-24 left-1/2 transform -translate-x-1/2 z-30">
            <div class="w-20 h-20 rounded-full overflow-hidden border-4 border-white shadow-xl bg-white relative">
                <!-- Decorative Border -->
                <div class="absolute inset-0 rounded-full border-2 border-blue-400 opacity-60"></div>
                <div class="absolute inset-1 rounded-full border border-white opacity-80"></div>
                
                <?php if (!empty($profile_photo)): ?>
                    <img src="<?php echo htmlspecialchars($profile_photo); ?>?v=<?php echo time(); ?>" 
                         alt="Profile" class="w-full h-full object-cover relative z-10">
                <?php else: ?>
                    <img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=80&h=80&fit=crop&crop=face&auto=format&q=80" 
                         alt="Profile" class="w-full h-full object-cover relative z-10">
                <?php endif; ?>
            </div>
        </div>
        
        <!-- User Info -->
        <div class="pt-10 pb-4 text-center">
            <h3 class="text-lg font-bold text-gray-900 mb-1"><?php echo htmlspecialchars($current_user); ?></h3>
            <p class="text-sm text-orange-500 font-medium"><?php echo htmlspecialchars($current_email); ?></p>
        </div>
    </div>

    <!-- Navigation Menu -->
    <nav class="flex-1 px-4 py-2 overflow-y-auto">
        <ul class="space-y-6">
            <!-- SYSTEM MANAGEMENT -->
            <li>
                <h4 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3 px-3">SYSTEM MANAGEMENT</h4>
                <ul class="space-y-1">
                    <li>
                        <a href="dashboard.php" class="<?php echo getActiveClasses('dashboard.php', $current_page); ?>">
                            <svg class="w-5 h-5 text-amber-600" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"/>
                            </svg>
                            Dashboard
                        </a>
                    </li>
                </ul>
            </li>

            <!-- ACADEMIC -->
            <li>
                <h4 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3 px-3">ACADEMIC</h4>
                <ul class="space-y-1">
                    <li>
                        <a href="strand.php" class="<?php echo getActiveClasses('strand.php', $current_page); ?>">
                            <svg class="w-5 h-5 text-orange-500" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                            Strand
                        </a>
                    </li>
                    <li>
                        <a href="exam.php" class="<?php echo getActiveClasses('exam.php', $current_page); ?>">
                            <svg class="w-5 h-5 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd"/>
                            </svg>
                            Exam
                        </a>
                    </li>
                    <li>
                        <a href="result.php" class="<?php echo getActiveClasses('result.php', $current_page); ?>">
                            <svg class="w-5 h-5 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M3 3a1 1 0 000 2v8a2 2 0 002 2h2.586l-1.293 1.293a1 1 0 101.414 1.414L10 15.414l2.293 2.293a1 1 0 001.414-1.414L12.414 15H15a2 2 0 002-2V5a1 1 0 100-2H3zm11.707 4.707a1 1 0 00-1.414-1.414L10 9.586 8.707 8.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            Result
                        </a>
                    </li>
                
                        <a href="category.php" class="<?php echo getActiveClasses('category.php', $current_page); ?>">
                            <svg class="w-5 h-5 text-purple-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M17.707 9.293a1 1 0 010 1.414l-7 7a1 1 0 01-1.414 0l-7-7A.997.997 0 012 10V5a3 3 0 013-3h5c.256 0 .512.098.707.293l7 7zM5 6a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
                            </svg>
                            Category
                        </a>
                    </li>
                </ul>
            </li>

 
            
            <!-- MONITORING -->
            <li>
                <h4 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3 px-3">MONITORING</h4>
                <ul class="space-y-1">
                    <li>
                        <a href="monitoring.php" class="<?php echo getActiveClasses('monitoring.php', $current_page); ?>">
                            <svg class="w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M3 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z" clip-rule="evenodd"/>
                            </svg>
                            System Monitor
                        </a>
                    </li>
                </ul>
            </li>

            <!-- STUDENTS -->
            <li class="mb-4">
                <h4 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">System</h4>
                <ul class="space-y-1">
                 
                    <li>
                        <a href="student-reports.php" class="<?php echo getActiveClasses('student-reports.php', $current_page); ?>">
                            <svg class="w-5 h-5 text-yellow-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M3 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z" clip-rule="evenodd"/>
                            </svg>
                            Reports
                        </a>
                    </li>
                </ul>
            </li>

            <!-- ACCOUNT -->
            <li>
                <h4 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3 px-3">ACCOUNT</h4>
                <ul class="space-y-1">
                    <li>
                        <a href="account_settings.view.php" class="<?php echo getActiveClasses('account_settings.view.php', $current_page); ?>">
                            <svg class="w-5 h-5 text-purple-600" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M11.49 3.17c-.38-1.56-2.6-1.56-2.98 0a1.532 1.532 0 01-2.286.948c-1.372-.836-2.942.734-2.106 2.106.54.886.061 2.042-.947 2.287-1.561.379-1.561 2.6 0 2.978a1.532 1.532 0 01.947 2.287c-.836 1.372.734 2.942 2.106 2.106a1.532 1.532 0 012.287.947c.379 1.561 2.6 1.561 2.978 0a1.533 1.533 0 012.287-.947c1.372.836 2.942-.734 2.106-2.106a1.533 1.533 0 01.947-2.287c1.561-.379 1.561-2.6 0-2.978a1.532 1.532 0 01-.947-2.287c.836-1.372-.734-2.942-2.106-2.106a1.532 1.532 0 01-2.287-.947zM10 13a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd"/>
                            </svg>
                            Settings
                        </a>
                    </li>
                    <li>
                        <a href="../../index.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors">
                            <svg class="w-5 h-5 text-amber-600" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M3 3a1 1 0 00-1 1v12a1 1 0 102 0V4a1 1 0 00-1-1zm10.293 9.293a1 1 0 001.414 1.414l3-3a1 1 0 000-1.414l-3-3a1 1 0 10-1.414 1.414L14.586 9H7a1 1 0 100 2h7.586l-1.293 1.293z" clip-rule="evenodd"/>
                            </svg>
                            Logout
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </nav>
</aside>

<script>
// Simple sidebar toggle functionality
document.addEventListener('DOMContentLoaded', function() {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('hidden');
        });
    }
});
</script>
