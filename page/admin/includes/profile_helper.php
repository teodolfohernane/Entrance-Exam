<?php
// Profile helper function for admin pages
function getProfileData($pdo) {
    $displayName = $_SESSION['name'] ?? 'Admin';
    $profileImg = '';
    
    try {
        $uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : (isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : 0);
        if ($uid > 0) {
            $s = $pdo->prepare('SELECT name, profile_photo FROM users WHERE id = ?');
            $s->execute([$uid]);
            if ($r = $s->fetch(PDO::FETCH_ASSOC)) {
                if (!empty($r['name'])) { $displayName = (string)$r['name']; }
                $photo = (string)($r['profile_photo'] ?? '');
                if ($photo !== '') {
                    $profileImg = (preg_match('/^(\.\.\/|\/)/', $photo)) ? $photo : ('../../uploads/profile_photos/' . $photo);
                }
            }
        }
    } catch (PDOException $e) {
        // Use default if database error
    }
    
    return ['name' => $displayName, 'image' => $profileImg];
}

function renderProfilePicture($profileData) {
    if (!empty($profileData['image'])) {
        return '<div class="h-10 w-10 rounded-full overflow-hidden border-2 border-white shadow-sm">
                    <img src="' . htmlspecialchars($profileData['image']) . '" 
                         alt="Profile" class="w-full h-full object-cover">
                </div>';
    } else {
        return '<div class="h-10 w-10 rounded-full bg-gradient-to-br from-green-500 to-green-600 flex items-center justify-center text-white font-medium shadow-sm">
                    ' . strtoupper(substr($profileData['name'], 0, 1)) . '
                </div>';
    }
}
?>
