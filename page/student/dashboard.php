<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header('Location: ../../index.php');
    exit();
}

// Get student's name from database
$student_name = 'Student';
try {
    $name_stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
    $name_stmt->execute([$_SESSION['user_id']]);
    $name_result = $name_stmt->fetch(PDO::FETCH_ASSOC);
    if ($name_result && !empty($name_result['name'])) {
        $student_name = $name_result['name'];
    }
} catch (PDOException $e) {
    // Use default name if database error
}

// Get dashboard statistics
$total_taken_exams = 0;
$total_available_exams = 0;
$total_results = 0;
$strand_stats = ['HUMSS' => 0, 'ABM' => 0, 'STEM' => 0];
$passed_exams = 0;
$failed_exams = 0;

try {
    // Total taken exams
    $taken_stmt = $pdo->prepare("SELECT COUNT(*) FROM exam_attempts WHERE student_id = ? AND status = 'completed'");
    $taken_stmt->execute([$_SESSION['user_id']]);
    $total_taken_exams = $taken_stmt->fetchColumn();
    
    // Total available exams
    $available_stmt = $pdo->query("SELECT COUNT(*) FROM exams WHERE is_active = TRUE");
    $total_available_exams = $available_stmt->fetchColumn();
    
    // Total results (same as taken exams for now)
    $total_results = $total_taken_exams;
    
    // Get passed/failed statistics
    $result_stmt = $pdo->prepare("
        SELECT 
            COUNT(CASE WHEN ea.percentage >= e.passing_score THEN 1 END) as passed,
            COUNT(CASE WHEN ea.percentage < e.passing_score THEN 1 END) as failed
        FROM exam_attempts ea 
        JOIN exams e ON ea.exam_id = e.id 
        WHERE ea.student_id = ? AND ea.status = 'completed'
    ");
    $result_stmt->execute([$_SESSION['user_id']]);
    $result_data = $result_stmt->fetch(PDO::FETCH_ASSOC);
    $passed_exams = (int)$result_data['passed'];
    $failed_exams = (int)$result_data['failed'];
    
    // Get strand statistics
    $strand_stmt = $pdo->prepare("
        SELECT s.code, COUNT(ea.id) as count 
        FROM exam_attempts ea 
        JOIN exams e ON ea.exam_id = e.id 
        LEFT JOIN strands s ON e.strand_id = s.id 
        WHERE ea.student_id = ? AND ea.status = 'completed'
        GROUP BY s.code
    ");
    $strand_stmt->execute([$_SESSION['user_id']]);
    $strand_results = $strand_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($strand_results as $result) {
        $strand_code = $result['code'] ?? 'OTHER';
        if (isset($strand_stats[$strand_code])) {
            $strand_stats[$strand_code] = (int)$result['count'];
        }
    }
    
} catch (PDOException $e) {
    // Use default values if database error
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="user-id" content="<?php echo $_SESSION['user_id']; ?>">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        window.userId = <?php echo $_SESSION['user_id']; ?>;
    </script>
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
            flex-direction: column;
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
        
        .dashboard-icon {
            color: #ff6b35;
        }
        
        .exam-icon {
            color: #4a90e2;
        }
        
        .result-icon {
            color: #7ed321;
        }
        
        .recommendation-icon {
            color: #ff6b35;
        }
        
        .settings-icon {
            color: #9013fe;
        }
        
        .logout-icon {
            color: #dc3545;
        }
        
        
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 0;
        }
        
        .page-banner {
            position: relative;
            overflow: hidden;
            border-radius: 16px;
            padding: 50px;
            margin-top: 20px;
            margin-bottom: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            background-color: #2EB62C;
            color: white;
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
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .banner-profile {
            display: flex;
            align-items: center;
        }
        
        .banner-text h1 {
            color: white;
            font-size: 24px;
            font-weight: 600;
            margin: 0 0 4px 0;
        }
        
        .banner-text p {
            color: white;
            font-size: 16px;
            margin: 0;
        }
        
        .user-welcome {
            margin-top: 10px;
        }
        
        .welcome-text {
            color: rgba(255,255,255,0.95);
            font-size: 18px;
            text-shadow: 0 1px 2px rgba(0,0,0,0.3);
        }
        
        .welcome-text strong {
            color: white;
            font-weight: 600;
        }
        
        .content-wrapper {
            padding: 0 30px;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .card-number {
            font-size: 28px;
            font-weight: 700;
            color: #000000;
            margin: 10px 0;
        }
        
        .chart-section {
            margin-top: 30px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        .chart-card {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .chart-title {
            font-size: 24px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 30px;
        }
        
        .chart-container {
            position: relative;
            height: 250px;
            margin-bottom: 20px;
        }
        
        .chart-legend {
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .legend-color {
            width: 16px;
            height: 16px;
            border-radius: 50%;
        }
        
        .legend-label {
            font-size: 14px;
            font-weight: 500;
            color: #2c3e50;
        }
        
        .dashboard-card {
            background: white;
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        
        .card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .card-icon i {
            font-size: 24px;
        }
        
        .card-icon.taken-exams {
            background: rgba(52, 152, 219, 0.1);
        }
        
        .card-icon.taken-exams i {
            color: #3498db;
        }
        
        .card-icon.available-exams {
            background: rgba(155, 89, 182, 0.1);
        }
        
        .card-icon.available-exams i {
            color: #9b59b6;
        }
        
        .card-icon.results {
            background: rgba(46, 204, 113, 0.1);
        }
        
        .card-icon.results i {
            color: #2ecc71;
        }
        
        .card-content {
            flex: 1;
        }
        
        .card-title {
            color: #2c3e50;
            font-size: 18px;
            font-weight: 600;
            margin: 0;
        }
        
        .card-description {
            color: #6c757d;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 15px;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-completed {
            background: #d4edda;
            color: #155724;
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
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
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
            
            .welcome-text {
                font-size: 16px;
            }
            
            .dashboard-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .chart-section {
                grid-template-columns: 1fr;
                gap: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="student-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <?php include 'includes/top_bar.php'; ?>
        
        <div class="main-content">
            
            <div class="page-banner">
                <div class="banner-pattern">
                    <svg xmlns='http://www.w3.org/2000/svg' width='100%' height='100%' viewBox='0 0 200 200' preserveAspectRatio='xMidYMid slice'>
                        <path fill='#2EB62C' d='M0 0h200v200H0z'/>
                        <g fill='#FFFFFF' opacity='1'>
                            <path opacity='.6' d='M14 89.5l69.75-61.25L100 127z'/>
                            <path opacity='.5' d='M83.75 28.25L167 43l-67 84z'/>
                            <path opacity='.3' d='M100 127l-6 53.5-80-91z'/>
                            <path opacity='.4' d='M83.75 28.25L94-19.5 167 43z'/>
                            <path opacity='.2' d='M167 43l46.5 46.5L100 127zM-33 43l46.5 46.5L-100 127z'/>
                            <path opacity='.8' d='M94 180.5l73-35.833L100 127'/>
                            <path opacity='.3' d='M167 144.667L213.5 89.5l24.834 70.833zM-33 144.667L13.5 89.5l24.834 70.833z'/>
                            <path d='M167 145v98'/>
                            <path opacity='.3' d='M167 144.667V243l-73-62.5zM167-55v98L94-19.5z'/>
                            <path opacity='.6' d='M100 127l113.5-37.5-46.5 55.167zM-100 127L13.5 89.5-33 144.667z'/>
                            <path opacity='.3' d='M38.334-39.667L83.75 28.25 94-19.5z'/>
                            <path opacity='.6' d='M14 89.5l80 91-55.666-20.167z'/>
                            <path opacity='.5' d='M167 144.667l71.334 15.666L167 243z'/>
                            <path opacity='.6' d='M167-55l71.334 15.333L167 43z'/>
                            <path opacity='.5' d='M-33 145l71.334 15.333L-33 243z'/>
                            <path opacity='.6' d='M-33-55l71.334 15.333L-33 43z'/>
                            <path opacity='.2' d='M38.334-39.667L83.75 28.25-33 43z'/>
                            <path opacity='.3' d='M38.334 160.334L83.75 228.25 94 180.501z'/>
                            <path opacity='.2' d='M38.334 160.334L83.75 228.25-33 243z'/>
                            <path opacity='.4' d='M83.75 228.25L94 180.5l73 62.5z'/>
                            <path opacity='.2' d='M238.334-39.667L283.75 28.25 167 43z'/>
                        </g>
                    </svg>
                </div>
                <div class="banner-content">
                    <div class="banner-text">
                        <h1>Welcome, <?php echo htmlspecialchars($student_name); ?></h1>
                    </div>
                </div>
            </div>
            
            <div class="content-wrapper">
                <!-- Statistics Cards -->
                <div class="dashboard-grid">
                <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon taken-exams">
                                <i class="fas fa-clipboard-check"></i>
                            </div>
                            <h3 class="card-title">Total Taken Exams</h3>
                        </div>
                        <div class="card-number"><?php echo $total_taken_exams; ?></div>
                    </div>
                    
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon available-exams">
                                <i class="fas fa-list-alt"></i>
                            </div>
                            <h3 class="card-title">Total Available Exams</h3>
                        </div>
                        <div class="card-number"><?php echo $total_available_exams; ?></div>
                </div>
                
                <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon results">
                        <i class="fas fa-chart-line"></i>
                            </div>
                            <h3 class="card-title">Total Results</h3>
                        </div>
                        <div class="card-number"><?php echo $total_results; ?></div>
                    </div>
                </div>
                
                <!-- Charts Section -->
                <div class="chart-section">
                    <!-- Strand Chart -->
                    <div class="chart-card">
                        <h3 class="chart-title">Total Exam Strand</h3>
                        <div class="chart-container">
                            <canvas id="strandChart"></canvas>
                        </div>
                        <div class="chart-legend">
                            <div class="legend-item">
                                <span class="legend-color" style="background-color: #87CEEB;"></span>
                                <span class="legend-label">HUMSS (<?php echo $strand_stats['HUMSS']; ?>)</span>
                            </div>
                            <div class="legend-item">
                                <span class="legend-color" style="background-color: #9370DB;"></span>
                                <span class="legend-label">ABM (<?php echo $strand_stats['ABM']; ?>)</span>
                            </div>
                            <div class="legend-item">
                                <span class="legend-color" style="background-color: #FF69B4;"></span>
                                <span class="legend-label">STEM (<?php echo $strand_stats['STEM']; ?>)</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Pass/Fail Chart -->
                    <div class="chart-card">
                        <h3 class="chart-title">Exams Results</h3>
                        <div class="chart-container">
                            <canvas id="resultChart"></canvas>
                        </div>
                        <div class="chart-legend">
                            <div class="legend-item">
                                <span class="legend-color" style="background-color: #28a745;"></span>
                                <span class="legend-label">Passed (<?php echo $passed_exams; ?>)</span>
                            </div>
                            <div class="legend-item">
                                <span class="legend-color" style="background-color: #dc3545;"></span>
                                <span class="legend-label">Failed (<?php echo $failed_exams; ?>)</span>
                            </div>
                </div>
                </div>
            </div>
            </div>
        </div>
    </div>
    
    <script>
        // Pie Chart for Strand Statistics
        const strandCtx = document.getElementById('strandChart').getContext('2d');
        const strandChart = new Chart(strandCtx, {
            type: 'pie',
            data: {
                labels: ['HUMSS', 'ABM', 'STEM'],
                datasets: [{
                    data: [<?php echo $strand_stats['HUMSS']; ?>, <?php echo $strand_stats['ABM']; ?>, <?php echo $strand_stats['STEM']; ?>],
                    backgroundColor: [
                        '#87CEEB', // Light Blue for HUMSS
                        '#9370DB', // Purple for ABM
                        '#FF69B4'  // Pink for STEM
                    ],
                    borderColor: [
                        '#87CEEB',
                        '#9370DB',
                        '#FF69B4'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false // We're using custom legend
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed;
                                return label + ': ' + value + ' exam(s)';
                            }
                        }
                    }
                }
            }
        });

        // Pie Chart for Pass/Fail Results
        const resultCtx = document.getElementById('resultChart').getContext('2d');
        const resultChart = new Chart(resultCtx, {
            type: 'pie',
            data: {
                labels: ['Passed', 'Failed'],
                datasets: [{
                    data: [<?php echo $passed_exams; ?>, <?php echo $failed_exams; ?>],
                    backgroundColor: [
                        '#28a745', // Green for Passed
                        '#dc3545'  // Red for Failed
                    ],
                    borderColor: [
                        '#28a745',
                        '#dc3545'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false // We're using custom legend
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed;
                                return label + ': ' + value + ' exam(s)';
                            }
                        }
                    }
                }
            }
        });
    </script>
    <script src="../../assets/js/activity-tracker.js"></script>
    <script src="../../assets/js/session-tracker.js"></script>
</body>
</html>
