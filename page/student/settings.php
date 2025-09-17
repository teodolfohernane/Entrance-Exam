<?php
session_start();
require_once '../../config/database.php';

// Check if user is student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header('Location: ../../index.php');
    exit();
}

$success_message = '';
$error_message = '';

// Get current user data
try {
    $user_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $user_stmt->execute([$_SESSION['user_id']]);
    $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        header('Location: ../../index.php');
        exit();
    }
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Update profile information
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $birthday = $_POST['birthday'] ?? null;
        
        if (empty($name) || empty($email)) {
            $error_message = "Name and email are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Invalid email address.";
        } else {
            try {
                // Check if email is already taken by another user
                $email_check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $email_check->execute([$email, $_SESSION['user_id']]);
                
                if ($email_check->fetch()) {
                    $error_message = "Email address is already taken.";
                } else {
                    $update_stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, birthday = ? WHERE id = ?");
                    if ($update_stmt->execute([$name, $email, $birthday, $_SESSION['user_id']])) {
                        $_SESSION['username'] = $name;
                        $success_message = "Profile updated successfully!";
                        // Refresh user data
                        $user_stmt->execute([$_SESSION['user_id']]);
                        $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
                    } else {
                        $error_message = "Failed to update profile.";
                    }
                }
            } catch (PDOException $e) {
                $error_message = "Database error: " . $e->getMessage();
            }
        }
    }
    
    // Update profile picture
    if (isset($_POST['update_photo'])) {
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/profile_photos/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file = $_FILES['profile_photo'];
            $file_name = basename($file['name']);
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($file_ext, $allowed_extensions)) {
                $new_filename = 'student_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_ext;
                $target_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($file['tmp_name'], $target_path)) {
                    try {
                        $photo_stmt = $pdo->prepare("UPDATE users SET profile_photo = ? WHERE id = ?");
                        if ($photo_stmt->execute([$new_filename, $_SESSION['user_id']])) {
                            $success_message = "Profile picture updated successfully!";
                            // Refresh user data
                            $user_stmt->execute([$_SESSION['user_id']]);
                            $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
                        } else {
                            $error_message = "Failed to update profile picture.";
                        }
                    } catch (PDOException $e) {
                        $error_message = "Database error: " . $e->getMessage();
                    }
                } else {
                    $error_message = "Failed to upload file.";
                }
            } else {
                $error_message = "Invalid file type. Please upload JPG, PNG, GIF, or WebP images only.";
            }
        } else {
            $error_message = "Please select a valid image file.";
        }
    }
    
    // Change password
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error_message = "All password fields are required.";
        } elseif ($new_password !== $confirm_password) {
            $error_message = "New passwords do not match.";
        } elseif (strlen($new_password) < 6) {
            $error_message = "New password must be at least 6 characters long.";
        } else {
            try {
                // Verify current password
                if (password_verify($current_password, $user['password'])) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $password_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    
                    if ($password_stmt->execute([$hashed_password, $_SESSION['user_id']])) {
                        $success_message = "Password changed successfully!";
                    } else {
                        $error_message = "Failed to change password.";
                    }
                } else {
                    $error_message = "Current password is incorrect.";
                }
            } catch (PDOException $e) {
                $error_message = "Database error: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="user-id" content="<?php echo $_SESSION['user_id']; ?>">
    <title>Settings - Student Portal</title>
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
        
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid var(--primary-color);
        }
        
        
        .user-avatar i {
            font-size: 40px;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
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
        
        .settings-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .settings-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .settings-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .settings-icon {
            font-size: 40px;
            margin-bottom: 15px;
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
        
        .settings-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        .settings-subtitle {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .settings-body {
            padding: 40px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(46, 182, 44, 0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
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
        
        .btn-danger {
            background: #dc3545;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .profile-photo-section {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .current-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin: 0 auto 20px;
            overflow: hidden;
            border: 4px solid var(--primary-color);
        }
        
        .current-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .current-photo i {
            font-size: 60px;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
        }
        
        .file-input-wrapper {
            position: relative;
            display: inline-block;
            margin-bottom: 15px;
        }
        
        .file-input {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-input-label {
            display: inline-block;
            padding: 10px 20px;
            background: var(--primary-color);
            color: white;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .file-input-label:hover {
            background: var(--primary-dark);
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid;
        }
        
        .alert-success {
            background: #d4edda;
            border-color: #28a745;
            color: #155724;
        }
        
        .alert-danger {
            background: #f8d7da;
            border-color: #dc3545;
            color: #721c24;
        }
        
        .section-divider {
            height: 1px;
            background: #e9ecef;
            margin: 40px 0;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tabs-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .tabs-header {
            display: flex;
            background: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
        }
        
        .tab-button {
            flex: 1;
            padding: 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            color: #6c757d;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .tab-button:hover {
            background: #e9ecef;
            color: #333;
        }
        
        .tab-button.active {
            background: white;
            color: var(--primary-color);
            border-bottom: 3px solid var(--primary-color);
        }
        
        .tab-content {
            display: none;
            padding: 40px;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .tab-icon {
            font-size: 18px;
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
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .settings-body {
                padding: 30px 20px;
            }
            
            .tabs-header {
                flex-direction: column;
            }
            
            .tab-button {
                padding: 15px;
                font-size: 14px;
            }
            
            .tab-content {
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
                        <h1>Account Settings</h1>
                        <p>Manage your profile information and account preferences</p>
                    </div>
                </div>
            </div>
            
            <div class="content-wrapper">
                <div class="settings-container">
                    <?php if ($success_message): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?php echo $success_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?php echo $error_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Tabs Container -->
                    <div class="tabs-container">
                        <div class="tabs-header">
                            <button class="tab-button active" onclick="switchTab('profile')">
                                <i class="fas fa-camera tab-icon"></i>
                                Profile Picture
                            </button>
                            <button class="tab-button" onclick="switchTab('personal')">
                                <i class="fas fa-user-edit tab-icon"></i>
                                Personal Info
                            </button>
                            <button class="tab-button" onclick="switchTab('password')">
                                <i class="fas fa-lock tab-icon"></i>
                                Password
                            </button>
                        </div>
                        
                        <!-- Profile Picture Tab -->
                        <div id="profile-tab" class="tab-content active">
                            <div class="section-title">
                                <i class="fas fa-camera"></i>
                                Profile Picture
                            </div>
                            <p style="color: #6c757d; margin-bottom: 30px;">Update your profile photo to personalize your account.</p>
                            
                            <div class="profile-photo-section">
                                <div class="current-photo">
                                    <?php if (!empty($user['profile_photo'])): ?>
                                        <img src="../../uploads/profile_photos/<?php echo htmlspecialchars($user['profile_photo']); ?>" alt="Profile Photo">
                                    <?php else: ?>
                                        <i class="fas fa-user"></i>
                                    <?php endif; ?>
                                </div>
                                
                                <form method="POST" enctype="multipart/form-data">
                                    <div class="file-input-wrapper">
                                        <input type="file" name="profile_photo" class="file-input" accept="image/*" required>
                                        <label for="profile_photo" class="file-input-label">
                                            <i class="fas fa-upload"></i> Choose Photo
                                        </label>
                                    </div>
                                    <button type="submit" name="update_photo" class="btn">
                                        <i class="fas fa-save"></i> Update Photo
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Personal Information Tab -->
                        <div id="personal-tab" class="tab-content">
                            <div class="section-title">
                                <i class="fas fa-user-edit"></i>
                                Personal Information
                            </div>
                            <p style="color: #6c757d; margin-bottom: 30px;">Update your personal details and contact information.</p>
                            
                            <form method="POST">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Birthday</label>
                                    <input type="date" name="birthday" class="form-control" value="<?php echo htmlspecialchars($user['birthday'] ?? ''); ?>">
                                </div>
                                
                                <button type="submit" name="update_profile" class="btn">
                                    <i class="fas fa-save"></i> Update Profile
                                </button>
                            </form>
                        </div>
                        
                        <!-- Password Change Tab -->
                        <div id="password-tab" class="tab-content">
                            <div class="section-title">
                                <i class="fas fa-lock"></i>
                                Change Password
                            </div>
                            <p style="color: #6c757d; margin-bottom: 30px;">Update your account password for better security.</p>
                            
                            <form method="POST">
                                <div class="form-group">
                                    <label class="form-label">Current Password</label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">New Password</label>
                                        <input type="password" name="new_password" class="form-control" minlength="6" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Confirm New Password</label>
                                        <input type="password" name="confirm_password" class="form-control" minlength="6" required>
                                    </div>
                                </div>
                                
                                <button type="submit" name="change_password" class="btn btn-danger">
                                    <i class="fas fa-key"></i> Change Password
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function switchTab(tabName) {
            // Remove active class from all tabs and buttons
            document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            
            // Add active class to selected tab and button
            document.querySelector(`[onclick="switchTab('${tabName}')"]`).classList.add('active');
            document.getElementById(`${tabName}-tab`).classList.add('active');
        }
    </script>
    <script src="../../assets/js/activity-tracker.js"></script>
    <script src="../../assets/js/session-tracker.js"></script>
</body>
</html>
