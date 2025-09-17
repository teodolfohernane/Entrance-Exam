<?php
session_start();
require_once '../../config/database.php';

// Check if user is student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header('Location: ../../index.php');
    exit();
}

// Get student's exam results
$student_results = [];
$recommendations = [];

try {
    // Get all completed exam attempts for the student
    $results_stmt = $pdo->prepare("
        SELECT ea.*, e.title as exam_title, e.passing_score, e.strand_id, s.name as strand_name, s.code as strand_code
        FROM exam_attempts ea 
        JOIN exams e ON ea.exam_id = e.id 
        LEFT JOIN strands s ON e.strand_id = s.id
        WHERE ea.student_id = ? AND ea.status = 'completed'
        ORDER BY ea.created_at DESC
    ");
    $results_stmt->execute([$_SESSION['user_id']]);
    $student_results = $results_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all available strands
    $strands_stmt = $pdo->query("SELECT * FROM strands WHERE is_active = TRUE ORDER BY name");
    $all_strands = $strands_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Function to analyze strand performance and provide recommendations
function analyzeStrandPerformance($passed_strands, $strand_scores) {
    $analysis = [];
    
    foreach ($passed_strands as $strand) {
        $code = $strand['code'];
        $score = $strand['score'];
        $passing_score = $strand['passing_score'];
        
        // Calculate analysis score based on multiple factors
        $analysis_score = 0;
        $reasons = [];
        
        // Factor 1: Score performance (40% weight)
        $score_factor = ($score - $passing_score) / (100 - $passing_score) * 40;
        $analysis_score += $score_factor;
        
        if ($score >= 95) {
            $reasons[] = "Exceptional performance with " . number_format($score, 1) . "% score";
        } elseif ($score >= 85) {
            $reasons[] = "Strong performance with " . number_format($score, 1) . "% score";
        } else {
            $reasons[] = "Good performance with " . number_format($score, 1) . "% score";
        }
        
        // Factor 2: Strand difficulty and competitiveness (30% weight)
        $difficulty_bonus = 0;
        switch ($code) {
            case 'STEM':
                $difficulty_bonus = 30; // STEM is most challenging
                $reasons[] = "STEM requires strong analytical and problem-solving skills";
                break;
            case 'ABM':
                $difficulty_bonus = 25; // ABM is moderately challenging
                $reasons[] = "ABM develops business acumen and financial literacy";
                break;
            case 'HUMSS':
                $difficulty_bonus = 20; // HUMSS is moderately challenging
                $reasons[] = "HUMSS enhances critical thinking and communication skills";
                break;
        }
        $analysis_score += $difficulty_bonus;
        
        // Factor 3: Career opportunities and market demand (20% weight)
        $career_bonus = 0;
        switch ($code) {
            case 'STEM':
                $career_bonus = 20; // High demand for STEM careers
                $reasons[] = "STEM offers diverse career opportunities in technology, engineering, and sciences";
                break;
            case 'ABM':
                $career_bonus = 18; // Good business opportunities
                $reasons[] = "ABM prepares for careers in business, finance, and entrepreneurship";
                break;
            case 'HUMSS':
                $career_bonus = 15; // Good opportunities in social sciences
                $reasons[] = "HUMSS leads to careers in law, education, and social services";
                break;
        }
        $analysis_score += $career_bonus;
        
        // Factor 4: Consistency bonus (10% weight)
        $attempts = $strand_scores[$code]['attempts'] ?? 1;
        if ($attempts == 1 && $score >= 90) {
            $analysis_score += 10;
            $reasons[] = "Achieved high score on first attempt, showing natural aptitude";
        } elseif ($attempts > 1 && $score >= 85) {
            $analysis_score += 5;
            $reasons[] = "Showed improvement and determination through multiple attempts";
        }
        
        // Factor 5: Score margin bonus
        $margin = $score - $passing_score;
        if ($margin >= 30) {
            $analysis_score += 15;
            $reasons[] = "Exceeded passing requirement by " . number_format($margin, 1) . " points";
        } elseif ($margin >= 20) {
            $analysis_score += 10;
            $reasons[] = "Exceeded passing requirement by " . number_format($margin, 1) . " points";
        } elseif ($margin >= 10) {
            $analysis_score += 5;
            $reasons[] = "Exceeded passing requirement by " . number_format($margin, 1) . " points";
        }
        
        $analysis[$code] = [
            'analysis_score' => $analysis_score,
            'reasons' => $reasons,
            'score' => $score,
            'passing_score' => $passing_score,
            'margin' => $margin,
            'attempts' => $attempts
        ];
    }
    
    return $analysis;
}

// Recommendation logic
function generateRecommendations($results, $all_strands) {
    $recommendations = [];
    $strand_scores = [];
    
    // Define strand categories
    $academic_strands = ['ABM', 'HUMSS', 'STEM'];
    $general_strands = ['TVL', 'GAS'];
    
    // Calculate scores for each strand
    foreach ($results as $result) {
        $strand_code = $result['strand_code'] ?? '';
        $percentage = $result['percentage'] ?? 0;
        $passing_score = $result['passing_score'] ?? 60;
        
        if (!isset($strand_scores[$strand_code])) {
            $strand_scores[$strand_code] = [
                'score' => 0,
                'passing_score' => $passing_score,
                'passed' => false,
                'strand_name' => $result['strand_name'] ?? $strand_code,
                'attempts' => 0
            ];
        }
        
        $strand_scores[$strand_code]['score'] = max($strand_scores[$strand_code]['score'], $percentage);
        $strand_scores[$strand_code]['attempts']++;
        
        if ($percentage >= $passing_score) {
            $strand_scores[$strand_code]['passed'] = true;
        }
    }
    
    // Check if student passed any academic strands
    $passed_academic = [];
    foreach ($academic_strands as $strand_code) {
        if (isset($strand_scores[$strand_code]) && $strand_scores[$strand_code]['passed']) {
            // Get the proper strand name from the all_strands array
            $strand_name = $strand_code; // Default to code
            foreach ($all_strands as $strand) {
                if ($strand['code'] === $strand_code) {
                    $strand_name = $strand['name'];
                    break;
                }
            }
            
            $passed_academic[] = [
                'code' => $strand_code,
                'name' => $strand_name,
                'score' => $strand_scores[$strand_code]['score'],
                'passing_score' => $strand_scores[$strand_code]['passing_score']
            ];
        }
    }
    
    // Generate recommendations
    if (!empty($passed_academic)) {
        // Student passed at least one academic strand
        $recommendations['type'] = 'academic';
        $recommendations['message'] = 'Congratulations! You have qualified for academic strands.';
        $recommendations['strands'] = $passed_academic;
        
        // Analyze and rank strands based on multiple factors
        $analyzed_strands = analyzeStrandPerformance($passed_academic, $strand_scores);
        
        // Sort by analysis score (highest first)
        usort($recommendations['strands'], function($a, $b) use ($analyzed_strands) {
            $score_a = $analyzed_strands[$a['code']]['analysis_score'] ?? 0;
            $score_b = $analyzed_strands[$b['code']]['analysis_score'] ?? 0;
            return $score_b <=> $score_a;
        });
        
        $recommendations['primary'] = $recommendations['strands'][0];
        $recommendations['analysis'] = $analyzed_strands;
        
    } else {
        // Student didn't pass any academic strands - recommend general strands
        $recommendations['type'] = 'general';
        $recommendations['message'] = 'Based on your performance, we recommend considering general strands that offer diverse opportunities.';
        
        // Get available general strands
        $available_general = [];
        foreach ($all_strands as $strand) {
            if (in_array($strand['code'], $general_strands)) {
                $available_general[] = [
                    'code' => $strand['code'],
                    'name' => $strand['name'], // Use proper strand name from database
                    'description' => $strand['description'] ?? '',
                    'score' => isset($strand_scores[$strand['code']]) ? $strand_scores[$strand['code']]['score'] : 0
                ];
            }
        }
        
        $recommendations['strands'] = $available_general;
        $recommendations['primary'] = !empty($available_general) ? $available_general[0] : null;
    }
    
    // Add performance summary
    $recommendations['performance'] = $strand_scores;
    
    return $recommendations;
}

if (!empty($student_results)) {
    $recommendations = generateRecommendations($student_results, $all_strands ?? []);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="user-id" content="<?php echo $_SESSION['user_id']; ?>">
    <title>Strand Recommendation - Student Portal</title>
    <link rel="stylesheet" href="../../assets/css/main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
            margin-top: 70px;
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
        
        .content-wrapper {
            padding: 0 30px;
        }
        
        .recommendation-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .recommendation-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .recommendation-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 40px;
            text-align: center;
        }
        
        .recommendation-icon {
            font-size: 48px;
            margin-bottom: 20px;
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
        
        .recommendation-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .recommendation-subtitle {
            font-size: 16px;
            opacity: 0.9;
        }
        
        .recommendation-body {
            padding: 40px;
        }
        
        .primary-recommendation {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border: 2px solid var(--primary-color);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .primary-strand {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .primary-score {
            font-size: 18px;
            color: #6c757d;
            margin-bottom: 20px;
        }
        
        .strands-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .strand-card {
            background: white;
            border: 1px solid #e9ecef;
            border-radius: 12px;
            padding: 25px;
            transition: all 0.3s ease;
        }
        
        .strand-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .strand-card.passed {
            border-color: var(--primary-color);
            background: rgba(46, 182, 44, 0.05);
        }
        
        .strand-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .strand-name {
            font-size: 20px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .strand-code {
            background: var(--primary-color);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .strand-score {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .score-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .score-label {
            font-size: 14px;
            color: #6c757d;
        }
        
        .strand-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-passed {
            background: #d4edda;
            color: #155724;
        }
        
        .status-failed {
            background: #f8d7da;
            color: #721c24;
        }
        
        .performance-summary {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 30px;
            margin-top: 30px;
        }
        
        .summary-title {
            font-size: 20px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 20px;
        }
        
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .summary-item {
            background: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #e9ecef;
        }
        
        .summary-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .summary-label {
            font-size: 14px;
            color: #6c757d;
        }
        
        .no-results {
            text-align: center;
            padding: 60px 40px;
            color: #6c757d;
        }
        
        .no-results i {
            font-size: 64px;
            color: #e9ecef;
            margin-bottom: 20px;
        }
        
        .no-results h3 {
            font-size: 24px;
            margin-bottom: 10px;
            color: #2c3e50;
        }
        
        .btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
            font-size: 14px;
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
            
            .page-banner {
                padding: 24px;
                margin-bottom: 20px;
            }
            
            .banner-text h1 {
                font-size: 20px;
            }
            
            .strands-grid {
                grid-template-columns: 1fr;
            }
            
            .recommendation-header {
                padding: 30px 20px;
            }
            
            .recommendation-body {
                padding: 30px 20px;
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
                        <h1>Strand Recommendation</h1>
                        <p>Your personalized strand recommendation based on exam results</p>
                    </div>
                </div>
            </div>
            
            <div class="content-wrapper">
                <div class="recommendation-container">
                    <?php if (empty($student_results)): ?>
                        <div class="recommendation-card">
                            <div class="no-results">
                                <i class="fas fa-clipboard-list"></i>
                                <h3>No Exam Results Found</h3>
                                <p>You need to complete at least one exam to receive strand recommendations.</p>
                                <a href="exam.php" class="btn" style="margin-top: 20px;">
                                    <i class="fas fa-play"></i> Take Exam
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="recommendation-card">
                            <div class="recommendation-body">
                                <?php if ($recommendations['type'] === 'academic' && !empty($recommendations['primary'])): ?>
                                    <div class="primary-recommendation">
                                        <div class="primary-strand"><?php echo htmlspecialchars($recommendations['primary']['name']); ?></div>
                                        <div class="primary-score">
                                            Score: <?php echo number_format($recommendations['primary']['score'], 1); ?>% 
                                            (Required: <?php echo $recommendations['primary']['passing_score']; ?>%)
                                        </div>
                                        
                                        <?php if (isset($recommendations['analysis'][$recommendations['primary']['code']])): ?>
                                            <?php $analysis = $recommendations['analysis'][$recommendations['primary']['code']]; ?>
                                            <div style="margin: 20px 0; padding: 20px; background: rgba(255,255,255,0.8); border-radius: 8px; text-align: left;">
                                                <h4 style="color: var(--primary-color); margin-bottom: 15px; font-size: 16px;">
                                                    <i class="fas fa-brain"></i> Why This Strand?
                                                </h4>
                                                <ul style="list-style: none; padding: 0; margin: 0;">
                                                    <?php foreach ($analysis['reasons'] as $reason): ?>
                                                        <li style="margin-bottom: 8px; padding-left: 20px; position: relative;">
                                                            <i class="fas fa-check-circle" style="color: var(--primary-color); position: absolute; left: 0; top: 2px;"></i>
                                                            <?php echo htmlspecialchars($reason); ?>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                                <div style="margin-top: 15px; padding: 10px; background: rgba(46, 182, 44, 0.1); border-radius: 6px; font-size: 14px;">
                                                    <strong>Analysis Score:</strong> <?php echo number_format($analysis['analysis_score'], 1); ?>/100
                                                    <span style="color: #6c757d; margin-left: 10px;">
                                                        (Based on performance, difficulty, career opportunities, and consistency)
                                                    </span>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <p style="margin-top: 15px; font-style: italic;">
                                            This recommendation is based on comprehensive analysis of your performance, not just the most recent exam.
                                        </p>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="strands-grid">
                                    <?php foreach ($recommendations['strands'] as $strand): ?>
                                        <div class="strand-card <?php echo isset($strand['passed']) && $strand['passed'] ? 'passed' : ''; ?>">
                                            <div class="strand-header">
                                                <div class="strand-name"><?php echo htmlspecialchars($strand['name']); ?></div>
                                                <div class="strand-code"><?php echo htmlspecialchars($strand['code']); ?></div>
                                            </div>
                                            
                                            <?php if (isset($strand['score']) && !in_array($strand['code'], ['GAS', 'TVL'])): ?>
                                                <div class="strand-score">
                                                    <div class="score-value"><?php echo number_format($strand['score'], 1); ?>%</div>
                                                    <div class="score-label">Your Score</div>
                                                </div>
                                                
                                                <?php if (isset($strand['passing_score'])): ?>
                                                    <div class="strand-status <?php echo $strand['score'] >= $strand['passing_score'] ? 'status-passed' : 'status-failed'; ?>">
                                                        <?php echo $strand['score'] >= $strand['passing_score'] ? 'Passed' : 'Not Passed'; ?>
                                                    </div>
                                                <?php endif; ?>
                                            <?php elseif (in_array($strand['code'], ['GAS', 'TVL'])): ?>
                                                <div class="strand-status status-recommended" style="background: #d1ecf1; color: #0c5460; padding: 8px 16px; border-radius: 20px; font-size: 14px; font-weight: 600; text-align: center; margin: 15px 0;">
                                                    <i class="fas fa-thumbs-up"></i> Recommended
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if (isset($strand['description']) && !empty($strand['description'])): ?>
                                                <p style="margin-top: 15px; color: #6c757d; font-size: 14px;">
                                                    <?php echo htmlspecialchars($strand['description']); ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <div class="performance-summary">
                                    <h3 class="summary-title">Performance Summary</h3>
                                    <div class="summary-grid">
                                        <div class="summary-item">
                                            <div class="summary-value"><?php echo count($student_results); ?></div>
                                            <div class="summary-label">Exams Taken</div>
                                        </div>
                                        <div class="summary-item">
                                            <div class="summary-value"><?php echo count(array_filter($recommendations['performance'], function($s) { return $s['passed']; })); ?></div>
                                            <div class="summary-label">Strands Passed</div>
                                        </div>
                                        <div class="summary-item">
                                            <div class="summary-value"><?php echo $recommendations['type'] === 'academic' ? 'Academic' : 'General'; ?></div>
                                            <div class="summary-label">Recommendation Type</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div style="text-align: center; margin-top: 30px;">
                                    <a href="results.php" class="btn btn-secondary">
                                        <i class="fas fa-chart-line"></i> View Detailed Results
                                    </a>
                                    <a href="exam.php" class="btn" style="margin-left: 10px;">
                                        <i class="fas fa-redo"></i> Retake Exam
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <script src="../../assets/js/activity-tracker.js"></script>
    <script src="../../assets/js/session-tracker.js"></script>
</body>
</html>
