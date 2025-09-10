<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar">
    <div class="sidebar-header">
        <div class="user-profile">
            <div class="user-avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <div class="user-details">
                <div class="user-name"><?php echo $_SESSION['username']; ?></div>
                <div class="user-role">Student</div>
            </div>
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
