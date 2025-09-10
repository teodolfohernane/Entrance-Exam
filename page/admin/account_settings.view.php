<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../config/database.php';

// Initialize session-derived vars for display purposes
$currentUserType = strtolower($_SESSION['user_type'] ?? 'admin');
$currentUserId = (int)($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 1);

function getCurrentAccount(PDO $pdo, int $id, string $userType): ?array {
    try {
        // First, try users table by id
        $stmt = $pdo->prepare("SELECT id, name, email, profile_photo, password, birthday, LOWER(user_type) AS user_type, 'users' AS source FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) { return $row; }

        // Fallback to tbladmin (some IT users may be stored there depending on provisioning)
        $stmt = $pdo->prepare("SELECT id, name, email, profile_photo, password, NULL AS birthday, 'admin' AS user_type, 'tbladmin' AS source FROM tbladmin WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) { return $row; }
    } catch (PDOException $e) {
        // If tables don't exist, return a default account
        error_log("Database error in getCurrentAccount: " . $e->getMessage());
    }

    // Return default account if no data found
    return [
        'id' => $id,
        'name' => 'Admin User',
        'email' => 'admin@example.com',
        'profile_photo' => '',
        'password' => null,
        'birthday' => null,
        'user_type' => 'admin',
        'source' => 'default'
    ];
}

$account = getCurrentAccount($pdo, $currentUserId, $currentUserType);
if (!$account) {
    // If account not found, allow page to show a friendly error instead of redirect loop
    $account = ['id' => $currentUserId, 'name' => '', 'email' => '', 'profile_photo' => '', 'password' => null, 'source' => 'unknown'];
}

// Determine a displayable user type for the UI, preferring DB value then session
$displayUserType = '';
if (!empty($account['user_type'])) {
    $displayUserType = strtoupper((string)$account['user_type']);
} elseif (!empty($_SESSION['user_type'])) {
    $displayUserType = strtoupper((string)$_SESSION['user_type']);
}

// Resolve a profile image for header avatar
$profileImg = '';
if (!empty($account['profile_photo'])) {
    $profileImg = $account['profile_photo'];
} else if (!empty($_SESSION['admin_name'])) {
   $profileImg = 'https://ui-avatars.com/api/?background=E2F7E1&color=2E7D32&name=' . urlencode($_SESSION['admin_name']);
} else if (!empty($account['name'])) {
   $profileImg = 'https://ui-avatars.com/api/?background=E2F7E1&color=2E7D32&name=' . urlencode($account['name']);
} else {
   $profileImg = 'https://ui-avatars.com/api/?background=E2F7E1&color=2E7D32&name=IT';
}

$profileMessage = '';
$passwordMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update profile
    if (isset($_POST['update_profile'])) {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $profile_photo = $account['profile_photo'] ?? null;
        // Accept editable birthday (YYYY-MM-DD)
        $birthday = $_POST['birthday'] ?? null;
        if (is_string($birthday)) {
            $birthday = trim($birthday);
            if ($birthday === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday)) {
                $birthday = null;
            }
        } else {
            $birthday = null;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $profileMessage = 'Invalid email address.';
        } else {
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = __DIR__ . '/../../uploads/profile_photos/';
                if (!is_dir($upload_dir)) { @mkdir($upload_dir, 0755, true); }
                $tmp = $_FILES['profile_photo']['tmp_name'];
                $file_name = basename((string)$_FILES['profile_photo']['name']);
                $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed = ['jpg','jpeg','png','gif','webp'];
                if (in_array($ext, $allowed, true)) {
                    $prefix = $currentUserType === 'admin' ? 'admin_' : 'it_';
                    $new_name = $prefix . $account['id'] . '_' . time() . '.' . $ext;
                    $target = $upload_dir . $new_name;
                    if (move_uploaded_file($tmp, $target)) {
                        // Save relative path from project root uploads/
                        $profile_photo = '../../uploads/profile_photos/' . $new_name;
                    }
                }
            }

            if (($account['source'] ?? 'tbluser') === 'tbladmin') {
                $stmt = $pdo->prepare('UPDATE tbladmin SET name = ?, email = ?, profile_photo = ? WHERE id = ?');
                $stmt->execute([$name, $email, $profile_photo, $account['id']]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, profile_photo = ?, birthday = ? WHERE id = ?");
                $stmt->execute([$name, $email, $profile_photo, $birthday, $account['id']]);
            }

            header('Location: account_settings.view.php?success=1');
            exit();
        }
    }

    // Change password
    if (isset($_POST['change_password'])) {
        $current_password = (string)($_POST['current_password'] ?? '');
        $new_password = (string)($_POST['new_password'] ?? '');
        $confirm_password = (string)($_POST['confirm_password'] ?? '');

        if (!empty($account['password']) && password_verify($current_password, $account['password'])) {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 6) {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    if (($account['source'] ?? 'tbluser') === 'tbladmin') {
                        $stmt = $pdo->prepare('UPDATE tbladmin SET password = ? WHERE id = ?');
                        $stmt->execute([$hashed, $account['id']]);
                    } else {
                        $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
                        $stmt->execute([$hashed, $account['id']]);
                    }
                    header('Location: account_settings.view.php?password_changed=1');
                    exit();
                } else {
                    $passwordMessage = 'New password must be at least 6 characters.';
                }
            } else {
                $passwordMessage = 'New passwords do not match.';
            }
        } else {
            $passwordMessage = 'Current password is incorrect.';
        }
    }

    // Refresh account after update
    $account = getCurrentAccount($pdo, $currentUserId, $currentUserType);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpg">
    <title>IT • Account Settings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#f5f7fb] text-[#0f172a]">
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="flex-1 flex flex-col">
            <header class="sticky top-0 z-20 bg-white/80 backdrop-blur border-b border-slate-200/60">
                <div class="max-w-7xl mx-auto px-4 py-3 flex items-center">
                    <button id="sidebarToggle" class="md:hidden inline-flex items-center justify-center h-10 w-10 rounded-lg bg-emerald-500/10 text-emerald-600">≡</button>
                    <div class="relative flex-1 max-w-xl ml-2">
                        <input type="text" placeholder="Search settings..." class="w-full pl-10 pr-3 py-2 rounded-xl bg-white border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-400/30" />
                        <svg class="w-5 h-5 absolute left-3 top-2.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10 18a8 8 0 100-16 8 8 0 000 16z"></path></svg>
                    </div>
                    <div class="ml-auto flex items-center gap-3">
                        <span class="hidden sm:inline px-3 py-1 rounded-full bg-emerald-500 text-white text-xs font-semibold">Settings</span>
                        <img src="<?php echo htmlspecialchars($profileImg); ?>" alt="Profile" class="h-10 w-10 rounded-full object-cover border border-slate-200 shadow-sm"/>
                    </div>
                </div>
            </header>
            <div class="max-w-7xl mx-auto w-full px-4 py-6">
                <?php
                    $hero_title = 'Account Settings';
                    $hero_subtitle = 'Manage your profile and password';
                    $hero_actions_html = '';
                    $hero_right_image_src = '../../assets/img/illustrations/rocket-white.png';
                    include __DIR__ . '/includes/hero_banner.php';
                ?>
                <div class="grid grid-cols-1 md:grid-cols-[280px_1fr] gap-4">
                    <aside class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                        <div class="flex flex-col items-center text-center">
                            <div class="w-24 h-24 rounded-full bg-sky-100 ring-8 ring-sky-50 flex items-center justify-center mb-3">
                                <img src="<?php echo htmlspecialchars($profileImg); ?>" alt="Profile" class="w-20 h-20 rounded-full object-cover" />
                            </div>
                            <div class="font-semibold text-slate-900"><?php echo htmlspecialchars($account['name'] ?? ''); ?></div>
                            <div class="text-xs text-slate-500 mb-4">IT Department</div>
                            
                        </div>
                        <nav class="mt-2 space-y-2">
                            <button data-panel="profile" class="w-full text-left px-3 py-2 rounded-lg hover:bg-slate-50 border border-slate-200 text-slate-700">Personal Information</button>
                            
                            <button data-panel="password" class="w-full text-left px-3 py-2 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200">Change Password</button>
                            
                        </nav>
                    </aside>

                    <section class="space-y-4">
                        <div id="profilePanel" class="hidden bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                            <h3 class="text-slate-900 font-semibold mb-3">Personal Information</h3>
                            <?php if (isset($_GET['success'])): ?>
                                <div class="alert alert-success">Profile updated successfully.</div>
                            <?php endif; ?>
                            <?php if (!empty($profileMessage)): ?>
                                <div class="alert alert-danger"><?php echo htmlspecialchars($profileMessage); ?></div>
                            <?php endif; ?>
                            <form method="POST" enctype="multipart/form-data" class="mb-2">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Name</label>
                                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($account['name'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($account['email'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Date of Birth</label>
                                        <?php 
                                            $bd_raw = isset($account['birthday']) ? substr($account['birthday'],0,10) : '';
                                            $bd_y = $bd_raw ? (int)substr($bd_raw,0,4) : '';
                                            $bd_m = $bd_raw ? (int)substr($bd_raw,5,2) : '';
                                            $bd_d = $bd_raw ? (int)substr($bd_raw,8,2) : '';
                                        ?>
                                        <div class="d-flex align-items-center gap-2">
                                            <select name="birth_month" class="form-select" style="max-width: 150px;">
                                                <?php 
                                                    $months = [1=>'January','February','March','April','May','June','July','August','September','October','November','December'];
                                                    foreach ($months as $mi => $mn): 
                                                ?>
                                                    <option value="<?php echo $mi; ?>" <?php echo ($bd_m === $mi) ? 'selected' : ''; ?>><?php echo $mn; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <select name="birth_day" class="form-select" style="max-width: 110px;">
                                                <?php for ($d=1;$d<=31;$d++): ?>
                                                    <option value="<?php echo $d; ?>" <?php echo ($bd_d === $d) ? 'selected' : ''; ?>><?php echo $d; ?></option>
                                                <?php endfor; ?>
                                            </select>
                                            <div class="input-group" style="max-width: 150px;">
                                                <input type="number" name="birth_year" class="form-control" min="1900" max="<?php echo date('Y'); ?>" value="<?php echo htmlspecialchars($bd_y); ?>" placeholder="Year">
                                                <span class="input-group-text"><i class="far fa-calendar"></i></span>
                                            </div>
                                        </div>
                                        <input type="hidden" name="birthday" id="birthdayHidden" value="<?php echo htmlspecialchars($bd_raw); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">UserType</label>
                                        <input type="text" name="designation" class="form-control" value="<?php echo htmlspecialchars($displayUserType !== '' ? $displayUserType : 'IT'); ?>" disabled>
                                    </div>
                                    <div class="col-12 d-flex align-items-center gap-3">
                                        <div>
                                            <label class="form-label">Profile Photo</label><br>
                                            <?php $hasPhoto = !empty($account['profile_photo']) && (strpos($account['profile_photo'], 'uploads/') !== false || file_exists($account['profile_photo'])); ?>
                                            <img id="profile-photo-img" src="<?php echo $hasPhoto ? htmlspecialchars($account['profile_photo']) : ''; ?>" alt="Profile Photo" style="max-height:60px;border-radius:50%;<?php echo $hasPhoto ? '' : 'display:none;'; ?>">
                                            <span id="no-photo-text" class="text-muted" style="<?php echo $hasPhoto ? 'display:none;' : ''; ?>">No photo uploaded</span>
                                        </div>
                                        <div>
                                            <input type="file" name="profile_photo" accept=".jpg,.jpeg,.png,.gif,.webp" class="form-control mt-2">
                                            <small class="text-muted">Allowed: jpg, jpeg, png, gif, webp</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-3 flex items-center gap-2">
                                    <button type="submit" name="update_profile" class="btn btn-primary">Save</button>
                                    <button type="reset" class="btn btn-outline-secondary">Cancel</button>
                                </div>
                            </form>
                        </div>

                        <div id="passwordPanel" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                            <h3 class="text-slate-900 font-semibold mb-3">Change Password</h3>
                            <?php if (isset($_GET['password_changed'])): ?>
                                <div class="alert alert-success">Password changed successfully.</div>
                            <?php endif; ?>
                            <?php if (!empty($passwordMessage)): ?>
                                <div class="alert alert-info"><?php echo htmlspecialchars($passwordMessage); ?></div>
                            <?php endif; ?>
                            <form method="POST" class="mb-2">
                                <div class="row g-4">
                                    <div class="col-md-7">
                                        <div class="mb-3">
                                            <label class="form-label">Old Password</label>
                                            <div class="input-group">
                                                <input type="password" name="current_password" id="oldPassword" class="form-control" required>
                                                <button class="btn btn-outline-secondary" type="button" data-toggle-pass="#oldPassword"><i class="far fa-eye"></i></button>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">New Password</label>
                                            <div class="input-group">
                                                <input type="password" name="new_password" id="newPassword" class="form-control" minlength="6" required>
                                                <button class="btn btn-outline-secondary" type="button" data-toggle-pass="#newPassword"><i class="far fa-eye"></i></button>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Confirm Password</label>
                                            <div class="input-group">
                                                <input type="password" name="confirm_password" id="confirmPassword" class="form-control" minlength="6" required>
                                                <button class="btn btn-outline-secondary" type="button" data-toggle-pass="#confirmPassword"><i class="far fa-eye"></i></button>
                                            </div>
                                        </div>
                                        <div class="mt-4 flex items-center gap-2">
                                            <button type="button" class="btn btn-outline-secondary" onclick="(function(f){f.reset();})(this.form)">Cancel</button>
                                            <button type="submit" name="change_password" class="btn btn-success">Save</button>
                                        </div>
                                    </div>
                                    <div class="col-md-5">
                                        <div class="p-3 rounded border border-slate-200 bg-slate-50">
                                            <div class="text-slate-700 text-sm mb-2">New Password must contain:</div>
                                            <ul class="text-xs text-slate-600 space-y-2">
                                                <li>At least 8 characters</li>
                                                <li>At least 1 lower letter (a-z)</li>
                                                <li>At least 1 uppercase letter (A-Z)</li>
                                                <li>At least 1 number (0-9)</li>
                                                <li>At least 1 special character</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </div>

    <script>
    (function () {
        // Build hidden YYYY-MM-DD from month/day/year inputs
        function pad(n){ return n.toString().padStart(2,'0'); }
        function syncBirthdate(){
            var m = document.querySelector('select[name="birth_month"]');
            var d = document.querySelector('select[name="birth_day"]');
            var y = document.querySelector('input[name="birth_year"]');
            var hidden = document.getElementById('birthdayHidden');
            if (!m || !d || !y || !hidden) return;
            var mv = parseInt(m.value,10); var dv = parseInt(d.value,10); var yv = parseInt(y.value,10);
            if (!isNaN(mv) && !isNaN(dv) && !isNaN(yv) && yv>=1900) {
                hidden.value = yv + '-' + pad(mv) + '-' + pad(dv);
            }
        }
        document.addEventListener('change', function(e){
            if (e.target && (e.target.name === 'birth_month' || e.target.name === 'birth_day' || e.target.name === 'birth_year')) {
                syncBirthdate();
            }
        });
        document.addEventListener('input', function(e){
            if (e.target && e.target.name === 'birth_year') { syncBirthdate(); }
        });

        const profileBtn = document.querySelector('aside [data-panel="profile"]');
        const passwordBtn = document.querySelector('aside [data-panel="password"]');
        const profilePanel = document.getElementById('profilePanel');
        const passwordPanel = document.getElementById('passwordPanel');

        const activeClasses = ['bg-emerald-50','text-emerald-700','border-emerald-200'];
        const inactiveClasses = ['text-slate-700','border-slate-200','hover:bg-slate-50'];

        function activate(btn){ if(!btn) return; activeClasses.forEach(c=>btn.classList.add(c)); inactiveClasses.forEach(c=>btn.classList.remove(c)); }
        function deactivate(btn){ if(!btn) return; activeClasses.forEach(c=>btn.classList.remove(c)); inactiveClasses.forEach(c=>btn.classList.add(c)); }

        function setActive(which){
            if (profilePanel) profilePanel.classList.toggle('hidden', which !== 'profile');
            if (passwordPanel) passwordPanel.classList.toggle('hidden', which !== 'password');
            if (which === 'profile') { activate(profileBtn); deactivate(passwordBtn); }
            else { activate(passwordBtn); deactivate(profileBtn); }
        }

        if (profileBtn) profileBtn.addEventListener('click', () => setActive('profile'));
        if (passwordBtn) passwordBtn.addEventListener('click', () => setActive('password'));

        setActive('profile');

        document.querySelectorAll('[data-toggle-pass]').forEach(btn => {
            const sel = btn.getAttribute('data-toggle-pass');
            const input = sel ? document.querySelector(sel) : null;
            if (!input) return;
            btn.addEventListener('click', () => {
                input.type = input.type === 'password' ? 'text' : 'password';
                const icon = btn.querySelector('i');
                if (icon) { icon.classList.toggle('fa-eye'); icon.classList.toggle('fa-eye-slash'); }
            });
        });
    })();
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Message Notification System -->
    <audio id="notificationSound" preload="auto">
        <source src="tone/messenger.mp3" type="audio/mpeg">
    </audio>

    <script>
        // Audio context for Web Audio API
        let audioContext = null;
        let audioPermissionGranted = false;
        let lastMessageCount = 0;
        let messageNotificationInterval;

        // Request audio permission on user interaction
        function requestAudioPermission() {
            if (!audioContext) {
                audioContext = new (window.AudioContext || window.webkitAudioContext)();
            }
            
            if (audioContext.state === 'suspended') {
                audioContext.resume();
            }
            
            audioPermissionGranted = true;
            console.log('✅ Audio permission granted');
        }

        // Add event listeners for audio permission
        document.addEventListener('click', requestAudioPermission, { once: true });
        document.addEventListener('keydown', requestAudioPermission, { once: true });
        document.addEventListener('touchstart', requestAudioPermission, { once: true });

        // Function to play notification sound
        function playNotificationSound() {
            console.log('Attempting to play notification sound...');
            
            // Try HTML5 audio first (messenger.mp3)
            try {
                const notificationSound = document.getElementById('notificationSound');
                if (notificationSound) {
                    notificationSound.currentTime = 0;
                    notificationSound.volume = 0.5;
                    const playPromise = notificationSound.play();

                    if (playPromise !== undefined) {
                        playPromise.then(() => {
                            console.log('✅ HTML5 audio notification played successfully');
                        }).catch(e => {
                            console.log('❌ HTML5 audio failed:', e);
                            // Fallback to Web Audio API
                            playWebAudioFallback();
                        });
                    }
                } else {
                    console.log('⚠️ No notification sound element found, using Web Audio fallback');
                    playWebAudioFallback();
                }
            } catch (e) {
                console.log('❌ Audio error, using Web Audio fallback:', e);
                playWebAudioFallback();
            }
        }

        // Web Audio API fallback
        function playWebAudioFallback() {
            if (audioContext && audioPermissionGranted) {
                try {
                    const oscillator = audioContext.createOscillator();
                    const gainNode = audioContext.createGain();

                    oscillator.connect(gainNode);
                    gainNode.connect(audioContext.destination);

                    oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
                    oscillator.frequency.setValueAtTime(600, audioContext.currentTime + 0.1);
                    oscillator.frequency.setValueAtTime(800, audioContext.currentTime + 0.2);

                    gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                    gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);

                    oscillator.start(audioContext.currentTime);
                    oscillator.stop(audioContext.currentTime + 0.3);

                    console.log('✅ Web Audio fallback played successfully');
                } catch (e) {
                    console.log('❌ Web Audio fallback failed:', e);
                    // Final fallback - create simple beep
                    createSimpleBeep();
                }
            } else {
                console.log('⚠️ Web Audio not available, using simple beep');
                createSimpleBeep();
            }
        }

        // Simple beep fallback
        function createSimpleBeep() {
            try {
                const tempAudio = new Audio('tone/messenger.mp3');
                tempAudio.volume = 0.5;
                tempAudio.play().then(() => {
                    console.log('✅ Simple beep fallback played successfully');
                }).catch(e => {
                    console.log('❌ Simple beep fallback failed:', e);
                    // Final fallback - browser notification
                    if ('Notification' in window && Notification.permission === 'granted') {
                        new Notification('New Message', { body: 'You have a new message' });
                        console.log('✅ Browser notification sent');
                    }
                });
            } catch (e) {
                console.log('❌ All audio methods failed:', e);
            }
        }

        // Function to check for new messages
        function checkForNewMessages() {
            const currentUserId = <?php echo json_encode($_SESSION['user_id'] ?? null); ?>;
            const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'it'); ?>;

            if (!currentUserId) {
                console.log('⚠️ No current user ID found');
                return;
            }
            
            console.log(`🔍 Checking for new messages for user ${currentUserId} (${currentUserType})...`);

            // Fetch both direct and group unread message counts
            Promise.all([
                    // Direct messages
                    fetch('../../ajax/messages_handler.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            action: 'get_unread_counts',
                            user_id: currentUserId,
                            user_type: currentUserType
                        })
                    }).then(res => res.json()),
                    // Group messages
                    fetch('../../ajax/messages_handler.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            action: 'get_group_unread_counts',
                            user_id: currentUserId
                        })
                    }).then(res => res.json())
                ])
                .then(([directData, groupData]) => {
                    let totalUnreadCount = 0;

                    console.log('📨 Direct messages response:', directData);
                    console.log('👥 Group messages response:', groupData);

                    // Calculate direct message count
                    if (directData.success && directData.counts) {
                        const directCount = Object.values(directData.counts).reduce((sum, count) => sum + count, 0);
                        totalUnreadCount += directCount;
                        console.log(`📨 Direct unread count: ${directCount}`);
                    }

                    // Calculate group message count
                    if (groupData.success && groupData.counts) {
                        const groupCount = Object.values(groupData.counts).reduce((sum, count) => sum + count, 0);
                        totalUnreadCount += groupCount;
                        console.log(`👥 Group unread count: ${groupCount}`);
                    }

                    console.log(`📊 Total unread count: ${totalUnreadCount}, Last count: ${lastMessageCount}`);

                    if (totalUnreadCount > lastMessageCount && lastMessageCount > 0) {
                        // New messages received
                        const newMessagesCount = totalUnreadCount - lastMessageCount;
                        console.log(`🎉 New messages detected: ${newMessagesCount}`);

                        // Play notification sound
                        playNotificationSound();

                        // Show notification toast if function exists
                        if (typeof showToast === 'function') {
                            showToast(`You have ${newMessagesCount} new message${newMessagesCount > 1 ? 's' : ''}`, 'info');
                        }

                        lastMessageCount = totalUnreadCount;
                    } else if (directData.success || groupData.success) {
                        lastMessageCount = totalUnreadCount;
                    }
                })
                .catch(error => {
                    console.log('❌ Error checking for new messages:', error);
                });
        }

        // Start checking for new messages every 5 seconds
        messageNotificationInterval = setInterval(checkForNewMessages, 5000);

        // Also check once on page load
        setTimeout(checkForNewMessages, 1000);

        // Test buttons (invisible, development only)
        const isDevelopment = window.location.hostname === 'localhost' || 
                            window.location.hostname === '127.0.0.1' || 
                            window.location.hostname.includes('test');
        
        if (isDevelopment) {
            // Add test sound button
            const testSoundBtn = document.createElement('button');
            testSoundBtn.innerHTML = '🔊';
            testSoundBtn.title = 'Test Sound (Ctrl+Shift+S)';
            testSoundBtn.style.cssText = `
                position: fixed; top: 10px; right: 10px; z-index: 9999;
                opacity: 0.1; color: transparent; background: transparent;
                border: none; font-size: 12px; cursor: pointer;
                transition: opacity 0.3s;
            `;
            testSoundBtn.onmouseenter = () => testSoundBtn.style.opacity = '0.8';
            testSoundBtn.onmouseleave = () => testSoundBtn.style.opacity = '0.1';
            testSoundBtn.onclick = playNotificationSound;
            document.body.appendChild(testSoundBtn);

            // Add test message check button
            const testMsgBtn = document.createElement('button');
            testMsgBtn.innerHTML = '📨';
            testMsgBtn.title = 'Test Message Check (Ctrl+Shift+M)';
            testMsgBtn.style.cssText = `
                position: fixed; top: 30px; right: 10px; z-index: 9999;
                opacity: 0.1; color: transparent; background: transparent;
                border: none; font-size: 12px; cursor: pointer;
                transition: opacity 0.3s;
            `;
            testMsgBtn.onmouseenter = () => testMsgBtn.style.opacity = '0.8';
            testMsgBtn.onmouseleave = () => testMsgBtn.style.opacity = '0.1';
            testMsgBtn.onclick = checkForNewMessages;
            document.body.appendChild(testMsgBtn);

            // Keyboard shortcuts
            document.addEventListener('keydown', (e) => {
                if (e.ctrlKey && e.shiftKey && e.key === 'S') {
                    e.preventDefault();
                    playNotificationSound();
                }
                if (e.ctrlKey && e.shiftKey && e.key === 'M') {
                    e.preventDefault();
                    checkForNewMessages();
                }
            });
        }
    </script>
</body>
</html>


