<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar">
    <div class="sidebar-header">
        <!-- Background Banner with GIF -->
        <div class="profile-banner" style="height: 120px; background: linear-gradient(135deg, #000000, #333333); position: relative; border-radius: 0 0 20px 20px; overflow: hidden;">
            <!-- Background GIF -->
            <div style="position: absolute; inset: 0; background-image: url('../../assets/gif/The Office No GIF.gif'); background-size: 300px 200px; background-position: center; opacity: 0.6;"></div>
            <div style="position: absolute; inset: 0; background: rgba(0,0,0,0.2);"></div>
            
            <!-- Profile Picture Overlay -->
            <div style="position: absolute; top: 70px; left: 50%; transform: translateX(-50%); z-index: 10;">
                <div style="width: 60px; height: 60px; border-radius: 50%; overflow: hidden; border: 4px solid white; box-shadow: 0 4px 12px rgba(0,0,0,0.3); background: white;">
                    <?php
                    // Get user profile photo and email
                    $profile_photo = '';
                    $user_email = '';
                    try {
                        require_once '../../config/database.php';
                        $user_stmt = $pdo->prepare("SELECT profile_photo, email FROM users WHERE id = ?");
                        $user_stmt->execute([$_SESSION['user_id']]);
                        $user_result = $user_stmt->fetch(PDO::FETCH_ASSOC);
                        if ($user_result) {
                            if (!empty($user_result['profile_photo'])) {
                                $profile_photo = '../../uploads/profile_photos/' . $user_result['profile_photo'];
                            }
                            $user_email = $user_result['email'] ?? $_SESSION['username'];
                        }
                    } catch (PDOException $e) {
                        // Use default values if database error
                        $user_email = $_SESSION['username'];
                    }
                    ?>
                    <?php if (!empty($profile_photo) && file_exists($profile_photo)): ?>
                        <img src="<?php echo htmlspecialchars($profile_photo); ?>" alt="Profile Photo" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                    <?php else: ?>
                        <i class="fas fa-user-circle" style="font-size: 50px; color: #2EB62C; display: flex; align-items: center; justify-content: center; height: 100%; background: white;"></i>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- User Email Below Profile -->
        <div class="user-details" style="text-align: center; padding: 20px 0 10px;">
            <div class="user-email" style="font-size: 12px; color: #666; word-break: break-all;"><?php echo htmlspecialchars($user_email); ?></div>
        </div>
    </div>
    
    <nav class="sidebar-nav">
        <div class="nav-section">
            <div class="nav-section-title">STUDENT</div>
            <ul class="nav-list">
                <li class="nav-item <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                    <a href="dashboard.php" class="nav-link">
                        <i class="fas fa-home dashboard-icon"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="nav-section">
            <div class="nav-section-title">ACADEMIC</div>
            <ul class="nav-list">
                <li class="nav-item <?php echo $current_page === 'exam.php' ? 'active' : ''; ?>">
                    <a href="exam.php" class="nav-link">
                        <i class="fas fa-file-alt exam-icon"></i>
                        <span>Exam</span>
                    </a>
                </li>
                
                <li class="nav-item <?php echo $current_page === 'results.php' ? 'active' : ''; ?>">
                    <a href="results.php" class="nav-link">
                        <i class="fas fa-chart-line result-icon"></i>
                        <span>Result</span>
                    </a>
                </li>
                
                <li class="nav-item <?php echo $current_page === 'recommendation.php' ? 'active' : ''; ?>">
                    <a href="recommendation.php" class="nav-link">
                        <i class="fas fa-star recommendation-icon"></i>
                        <span>Recommendation</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="nav-section">
            <div class="nav-section-title">SYSTEM</div>
            <ul class="nav-list">
                <li class="nav-item <?php echo $current_page === 'settings.php' ? 'active' : ''; ?>">
                    <a href="settings.php" class="nav-link">
                        <i class="fas fa-cog settings-icon"></i>
                        <span>Settings</span>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="../../logout.php" class="nav-link">
                        <i class="fas fa-sign-out-alt logout-icon"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>
</div>
