<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header('Location: ../../index.php');
    exit();
}

// Fetch student's exam results and student info
$student_results = [];
$student_info = [];
$admin_info = [];
try {
    // Get student information
    $student_stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
    $student_stmt->execute([$_SESSION['user_id']]);
    $student_info = $student_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get admin information (first admin user)
    $admin_stmt = $pdo->prepare("SELECT name FROM users WHERE user_type = 'admin' ORDER BY id LIMIT 1");
    $admin_stmt->execute();
    $admin_info = $admin_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Ensure email_sent column exists in exam_attempts table
    try {
        $pdo->exec("ALTER TABLE exam_attempts ADD COLUMN email_sent TINYINT(1) DEFAULT 0");
    } catch (PDOException $e) {
        // Column already exists, ignore error
    }
    
    // Get exam results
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
    $student_info = [];
    $admin_info = [];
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
    <meta name="user-id" content="<?php echo $_SESSION['user_id']; ?>">
    <title>My Results - Student Portal</title>
    <link rel="stylesheet" href="../../assets/css/main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        window.userId = <?php echo $_SESSION['user_id']; ?>;
    </script>
    <!-- EmailJS -->
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/@emailjs/browser@3/dist/email.min.js"></script>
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
        
        .result-icon {
            color: #7ed321;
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
            margin-top: 20  px;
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
        
        
        .results-section {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .section-header {
            padding: 20px 24px;
            border-bottom: 1px solid #f1f3f4;
            background: #fafbfc;
        }
        
        .section-title {
            color: #1a1a1a;
            font-size: 18px;
            font-weight: 600;
            margin: 0;
        }
        
        .result-item {
            padding: 20px 24px;
            border-bottom: 1px solid #f1f3f4;
            transition: all 0.2s ease;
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
            align-items: center;
            margin-bottom: 12px;
        }
        
        .result-title {
            color: #1a1a1a;
            font-size: 16px;
            font-weight: 600;
            margin: 0;
        }
        
        .result-strand {
            color: var(--primary-color);
            font-size: 12px;
            font-weight: 500;
            background: rgba(46, 182, 44, 0.1);
            padding: 2px 8px;
            border-radius: 12px;
            margin-top: 4px;
            display: inline-block;
        }
        
        .result-date {
            color: #6b7280;
            font-size: 13px;
            font-weight: 400;
        }
        
        .result-details {
            display: flex;
            gap: 20px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #6b7280;
            font-size: 13px;
        }
        
        .detail-item i {
            color: #9ca3af;
            width: 14px;
            font-size: 12px;
        }
        
        .score-section {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-top: 8px;
        }
        
        .score-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .score-circle {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            color: white;
        }
        
        .score-pass {
            background: #10b981;
        }
        
        .score-fail {
            background: #ef4444;
        }
        
        .score-info {
            display: flex;
            flex-direction: column;
        }
        
        .score-percentage {
            font-size: 18px;
            font-weight: 700;
            color: #1a1a1a;
            line-height: 1;
        }
        
        .score-status {
            font-size: 12px;
            font-weight: 500;
            margin-top: 2px;
        }
        
        .status-pass {
            color: #10b981;
        }
        
        .status-fail {
            color: #ef4444;
        }
        
        .score-right {
            text-align: right;
        }
        
        .passing-score {
            font-size: 12px;
            color: #6b7280;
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
                        <h1>Exam Results</h1>
                        <p>View your exam performance and detailed score breakdown</p>
                        </div>
                            </div>
                        </div>
                        
            <div class="content-wrapper">
                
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
                                        <?php echo date('M j, Y', strtotime($result['created_at'])); ?>
                                    </div>
                                </div>
                                
                                <div class="result-details">
                                    <div class="detail-item">
                                        <i class="fas fa-clock"></i>
                                        <span><?php echo $result['duration_minutes']; ?> min</span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-question-circle"></i>
                                        <span>
                                            <?php 
                                            $answered = isset($result['answered_questions']) ? $result['answered_questions'] : $result['total_questions'];
                                            echo $answered . ' of ' . $result['total_questions'] . ' answered';
                                            ?>
                                        </span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-redo"></i>
                                        <span>Attempt #<?php echo $result['attempt_number']; ?></span>
                                    </div>
                                    <?php if (isset($result['is_auto_submitted']) && $result['is_auto_submitted']): ?>
                                    <div class="detail-item">
                                        <i class="fas fa-robot" style="color: #ff6b6b;"></i>
                                        <span style="color: #ff6b6b; font-weight: 500;">Auto-Submitted</span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="score-section">
                                    <div class="score-left">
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
                                    <div class="score-right">
                                        <div class="passing-score">Pass: <?php echo $result['passing_score']; ?>%</div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize EmailJS
        (function() {
            // Replace with your EmailJS public key
            emailjs.init("Gn1VOdMT1DYuSV25t");
        })();

        // Function to send exam results email
        function sendExamResultsEmail() {
            <?php if (!empty($student_results) && !empty($student_info)): ?>
            const studentName = "<?php echo htmlspecialchars($student_info['name'] ?? 'Student'); ?>";
            const studentEmail = "<?php echo htmlspecialchars($student_info['email'] ?? ''); ?>";
            
            // Check if we have a valid email
            if (!studentEmail || studentEmail === '') {
                console.error('No valid email address found for student');
                showNotification('No email address found. Please update your profile.', 'error');
                return;
            }
            
            // Prepare exam results data
            const averageScore = <?php echo number_format($average_score, 1); ?>;
            
            // Send single email with multiple recipients listed in the email body
            const templateParams = {
                admin_name: "<?php echo htmlspecialchars($admin_info['name'] ?? 'Admin'); ?>",
                to_email: studentEmail, // Send to student's registered email (EmailJS requirement)
                to_name: studentName,
                student_name: studentName,
                average_score: averageScore,
                current_date: new Date().toLocaleDateString(),
                subject: "Please Check Your Exam Result",
                contact_us: "{{Exam Result}}"
            };
            
            console.log('📧 Sending exam results email with multiple recipient info:', templateParams);
            
            // Send single email with all recipient information
            emailjs.send('service_jfwf658', 'template_kpfezyk', templateParams)
                .then(function(response) {
                    console.log('✅ Email sent successfully:', response);
                    console.log('📧 Response status:', response.status);
                    console.log('📧 Response text:', response.text);
                    // Email sent silently - no popup notification
                })
                .catch(function(error) {
                    console.error('❌ Failed to send email:', error);
                    console.error('❌ Error details:', {
                        status: error.status,
                        text: error.text,
                        message: error.message
                    });
                    // Only show error notification if email fails
                    showNotification('Failed to send exam results email. Please check console for details.', 'error');
                });
            <?php endif; ?>
        }
        
        // Function to show notifications
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <div style="
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: ${type === 'success' ? '#4CAF50' : '#f44336'};
                    color: white;
                    padding: 15px 20px;
                    border-radius: 8px;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                    z-index: 10000;
                    font-weight: 500;
                    max-width: 400px;
                    animation: slideIn 0.3s ease-out;
                ">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}" style="margin-right: 8px;"></i>
                    ${message}
                </div>
            `;
            
            document.body.appendChild(notification);
            
            // Remove notification after 5 seconds
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease-in';
                setTimeout(() => {
                    document.body.removeChild(notification);
                }, 300);
            }, 5000);
        }
        
        // Add CSS animations
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            
            @keyframes slideOut {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(100%);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
        
        // Test EmailJS connection and configuration
        function testEmailJSConnection() {
            console.log('🔧 EmailJS Debug Information:');
            console.log('EmailJS initialized:', typeof emailjs !== 'undefined');
            console.log('EmailJS version:', emailjs?.version || 'Unknown');
            console.log('Service ID: service_jfwf658');
            console.log('Template ID: template_kpfezyk');
            console.log('Public Key: Gn1VOdMT1DYuSV25t');
            
            // Test if EmailJS can access the service
            if (typeof emailjs !== 'undefined') {
                console.log('✅ EmailJS is ready to send emails');
            } else {
                console.error('❌ EmailJS is not properly initialized');
            }
        }
        
        // Check for unsent emails and send them once
        document.addEventListener('DOMContentLoaded', function() {
            // Test EmailJS connection on page load
            setTimeout(() => {
                testEmailJSConnection();
            }, 1000);
            
            <?php if (!empty($student_results) && !empty($student_info)): ?>
            // Check if there are any exam results that haven't had emails sent yet
            const hasUnsentEmails = <?php 
                $hasUnsent = false;
                foreach ($student_results as $result) {
                    if (!isset($result['email_sent']) || $result['email_sent'] == 0) {
                        $hasUnsent = true;
                        break;
                    }
                }
                echo $hasUnsent ? 'true' : 'false';
            ?>;
            
            if (hasUnsentEmails) {
                console.log('Found exam results without email sent - sending email once...');
                sendExamResultsEmail();
                
                // Mark all exam attempts as email sent
                fetch('mark_email_sent.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        student_id: <?php echo $_SESSION['user_id']; ?>
                    })
                })
                .then(response => response.json())
                .then(data => {
                    console.log('Email sent status updated:', data);
                })
                .catch(error => {
                    console.error('Error updating email sent status:', error);
                });
            } else {
                console.log('All exam results already have emails sent - no action needed');
            }
            <?php endif; ?>
        });
    </script>
    <script src="../../assets/js/activity-tracker.js"></script>
    <script src="../../assets/js/session-tracker.js"></script>
</body>
</html>
