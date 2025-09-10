<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header('Location: ../../index.php');
    exit();
}

// Fetch student's exam results
$student_results = [];
try {
    $results_stmt = $pdo->prepare("
        SELECT ea.*, e.title as exam_title, e.description as exam_description, 
               e.passing_score, e.duration_minutes, e.total_questions,
               s.name as strand_name, s.description as strand_description
        FROM exam_attempts ea 
        JOIN exams e ON ea.exam_id = e.id 
        LEFT JOIN strands s ON e.strand_id = s.id
        WHERE ea.student_id = ? AND ea.status = 'completed'
        ORDER BY ea.created_at DESC
    ");
    $results_stmt->execute([$_SESSION['user_id']]);
    $student_results = $results_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $student_results = [];
}

// Calculate overall statistics
$total_exams = count($student_results);
$passed_exams = 0;
$total_score = 0;
$best_score = 0;

foreach ($student_results as $result) {
    if ($result['percentage'] >= $result['passing_score']) {
        $passed_exams++;
    }
    $total_score += $result['percentage'];
    if ($result['percentage'] > $best_score) {
        $best_score = $result['percentage'];
    }
}

$average_score = $total_exams > 0 ? $total_score / $total_exams : 0;
$pass_rate = $total_exams > 0 ? ($passed_exams / $total_exams) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Results - Student Portal</title>
    <link rel="stylesheet" href="../../assets/css/main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2EB62C;
            --primary-dark: #259624;
            --primary-light: #4BC849;
            --sidebar-width: 280px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            color: #333;
        }
        
        .student-layout {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: var(--sidebar-width);
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            z-index: 1000;
            display: flex;
            flex-direction: column;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .user-avatar i {
            font-size: 40px;
            color: var(--primary-color);
        }
        
        .user-name {
            font-weight: 600;
            color: #333;
            font-size: 16px;
        }
        
        .user-role {
            font-size: 12px;
            color: #6c757d;
        }
        
        .sidebar-nav {
            flex: 1;
            padding: 20px 0;
        }
        
        .nav-section {
            margin-bottom: 25px;
        }
        
        .nav-section-title {
            color: #6c757d;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 0 20px 10px 20px;
            margin-bottom: 5px;
        }
        
        .nav-list {
            list-style: none;
        }
        
        .nav-item {
            margin-bottom: 2px;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 20px;
            color: #6c757d;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .nav-link:hover {
            background: #f8f9fa;
            color: #333;
        }
        
        .nav-item.active .nav-link {
            background: rgba(46, 182, 44, 0.1);
            color: var(--primary-color);
            border-left-color: var(--primary-color);
        }
        
        .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 16px;
        }
        
        .result-icon {
            color: #7ed321;
        }
        
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 0;
        }
        
        .page-banner {
            position: relative;
            height: 200px;
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .banner-pattern {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }
        
        .banner-content {
            position: relative;
            z-index: 2;
            height: 100%;
            display: flex;
            align-items: center;
            padding: 0 30px;
        }
        
        .banner-text h1 {
            color: white;
            font-size: 32px;
            font-weight: 700;
            margin: 0 0 8px 0;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        
        .banner-text p {
            color: rgba(255,255,255,0.9);
            font-size: 16px;
            margin: 0 0 10px 0;
            text-shadow: 0 1px 2px rgba(0,0,0,0.3);
        }
        
        .content-wrapper {
            padding: 0 30px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            background: rgba(46, 182, 44, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
        }
        
        .stat-icon i {
            font-size: 24px;
            color: var(--primary-color);
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 14px;
        }
        
        .results-section {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .section-header {
            padding: 25px;
            border-bottom: 1px solid #e9ecef;
            background: #f8f9fa;
        }
        
        .section-title {
            color: #2c3e50;
            font-size: 20px;
            font-weight: 600;
            margin: 0;
        }
        
        .result-item {
            padding: 25px;
            border-bottom: 1px solid #e9ecef;
            transition: background 0.3s ease;
        }
        
        .result-item:hover {
            background: #f8f9fa;
        }
        
        .result-item:last-child {
            border-bottom: none;
        }
        
        .result-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .result-title {
            color: #2c3e50;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .result-strand {
            color: var(--primary-color);
            font-size: 14px;
            font-weight: 500;
        }
        
        .result-date {
            color: #6c757d;
            font-size: 14px;
        }
        
        .result-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #6c757d;
            font-size: 14px;
        }
        
        .detail-item i {
            color: var(--primary-color);
            width: 16px;
        }
        
        .score-section {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-top: 15px;
        }
        
        .score-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
            color: white;
        }
        
        .score-pass {
            background: #28a745;
        }
        
        .score-fail {
            background: #dc3545;
        }
        
        .score-info {
            flex: 1;
        }
        
        .score-percentage {
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
        }
        
        .score-status {
            font-size: 14px;
            font-weight: 500;
            margin-top: 5px;
        }
        
        .status-pass {
            color: #28a745;
        }
        
        .status-fail {
            color: #dc3545;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 64px;
            color: #e9ecef;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            color: #6c757d;
            margin-bottom: 10px;
        }
        
        .btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .content-wrapper {
                padding: 0 15px;
            }
            
            .banner-content {
                padding: 0 15px;
            }
            
            .banner-text h1 {
                font-size: 24px;
            }
            
            .banner-text p {
                font-size: 14px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }
            
            .result-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .result-details {
                grid-template-columns: 1fr;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="student-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="main-content">
            <?php 
            $page_title = 'My Results';
            $page_description = 'View your exam results and performance';
            include 'includes/banner.php'; 
            ?>
            
            <div class="content-wrapper">
                <?php if ($total_exams > 0): ?>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-clipboard-list"></i>
                            </div>
                            <div class="stat-value"><?php echo $total_exams; ?></div>
                            <div class="stat-label">Exams Taken</div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stat-value"><?php echo $passed_exams; ?></div>
                            <div class="stat-label">Exams Passed</div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-percentage"></i>
                            </div>
                            <div class="stat-value"><?php echo number_format($average_score, 1); ?>%</div>
                            <div class="stat-label">Average Score</div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-trophy"></i>
                            </div>
                            <div class="stat-value"><?php echo number_format($best_score, 1); ?>%</div>
                            <div class="stat-label">Best Score</div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="results-section">
                    <div class="section-header">
                        <h2 class="section-title">Exam Results</h2>
                    </div>
                    
                    <?php if (empty($student_results)): ?>
                        <div class="empty-state">
                            <i class="fas fa-clipboard-list"></i>
                            <h3>No Results Yet</h3>
                            <p>You haven't completed any exams yet. Take an exam to see your results here.</p>
                            <br>
                            <a href="exam.php" class="btn">Take Exam</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($student_results as $result): ?>
                            <div class="result-item">
                                <div class="result-header">
                                    <div>
                                        <h3 class="result-title"><?php echo htmlspecialchars($result['exam_title']); ?></h3>
                                        <span class="result-strand"><?php echo htmlspecialchars($result['strand_name'] ?? 'General'); ?></span>
                                    </div>
                                    <div class="result-date">
                                        <?php echo date('M j, Y g:i A', strtotime($result['created_at'])); ?>
                                    </div>
                                </div>
                                
                                <div class="result-details">
                                    <div class="detail-item">
                                        <i class="fas fa-clock"></i>
                                        <span><?php echo $result['duration_minutes']; ?> minutes</span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-question-circle"></i>
                                        <span><?php echo $result['total_questions']; ?> questions</span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-redo"></i>
                                        <span>Attempt #<?php echo $result['attempt_number']; ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-trophy"></i>
                                        <span><?php echo $result['passing_score']; ?>% to pass</span>
                                    </div>
                                </div>
                                
                                <div class="score-section">
                                    <div class="score-circle <?php echo $result['percentage'] >= $result['passing_score'] ? 'score-pass' : 'score-fail'; ?>">
                                        <?php echo number_format($result['percentage'], 0); ?>%
                                    </div>
                                    <div class="score-info">
                                        <div class="score-percentage"><?php echo number_format($result['percentage'], 1); ?>%</div>
                                        <div class="score-status <?php echo $result['percentage'] >= $result['passing_score'] ? 'status-pass' : 'status-fail'; ?>">
                                            <?php echo $result['percentage'] >= $result['passing_score'] ? 'PASSED' : 'FAILED'; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
