<?php
// IT Department Dashboard
// Technology: PHP (PDO MySQL), TailwindCSS (CDN), Chart.js (CDN)

require_once __DIR__ . '/../../config/database.php';
if (session_status() === PHP_SESSION_NONE) { @session_start(); }

// Resolve current user's display name and profile image
$__itDisplayName = isset($_SESSION['admin_name']) ? (string)$_SESSION['admin_name'] : 'User';
$__itProfileImg = '';
try {
    $uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : (isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : 0);
    if ($uid > 0) {
        $s = $pdo->prepare('SELECT name, profile_photo FROM users WHERE id = ?');
        $s->execute([$uid]);
        if ($r = $s->fetch(PDO::FETCH_ASSOC)) {
            if (!empty($r['name'])) { $__itDisplayName = (string)$r['name']; }
            $photo = (string)($r['profile_photo'] ?? '');
            if ($photo !== '') {
                $__itProfileImg = (preg_match('/^(\.\.\/|\/)/', $photo)) ? $photo : ('../../uploads/profile_photos/' . $photo);
            }
        }
    }
} catch (Throwable $e) {}
if ($__itProfileImg === '') {
    $__itProfileImg = 'https://ui-avatars.com/api/?background=E2F7E1&color=2E7D32&name=' . urlencode($__itDisplayName);
}

// Helper to run COUNT queries safely
function fetchCount(PDO $pdo, string $sql, array $params = []): int {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

// Overview metrics
$totalUsers = fetchCount($pdo, 'SELECT COUNT(*) FROM users');
$totalTickets = fetchCount($pdo, 'SELECT COUNT(*) FROM tickets');
$totalServers = fetchCount($pdo, 'SELECT COUNT(*) FROM servers');

// Best effort active sessions (optional sessions table)
$activeSessions = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM sessions WHERE last_activity >= (NOW() - INTERVAL 15 MINUTE)");
    $activeSessions = (int) $stmt->fetchColumn();
} catch (Throwable $e) {
    $activeSessions = 0; // Fallback if sessions table does not exist
}

// Tickets status distribution (Resolved vs Pending)
$resolvedCount = 0; $pendingCount = 0;
try {
    $stmt = $pdo->query("SELECT status, COUNT(*) as c FROM tickets GROUP BY status");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $status = strtolower((string)($row['status'] ?? ''));
        $count = (int) $row['c'];
        if (in_array($status, ['resolved', 'closed', 'done', 'completed'], true)) {
            $resolvedCount += $count;
        } else {
            // Treat everything else as pending/open
            $pendingCount += $count;
        }
    }
} catch (Throwable $e) {
    // leave defaults
}

// Server resource usage (labels + cpu + memory)
$serverLabels = [];
$serverCpu = [];
$serverMem = [];
try {
    $stmt = $pdo->query("SELECT name, cpu_usage, memory_usage FROM servers ORDER BY name LIMIT 10");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $serverLabels[] = (string) $row['name'];
        $serverCpu[] = (float) $row['cpu_usage'];
        $serverMem[] = (float) $row['memory_usage'];
    }
} catch (Throwable $e) {
}

// User distribution by department
$deptLabels = [];
$deptCounts = [];
try {
    $stmt = $pdo->query("SELECT department, COUNT(*) as c FROM users GROUP BY department ORDER BY c DESC LIMIT 10");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $deptLabels[] = (string) ($row['department'] ?: 'Unknown');
        $deptCounts[] = (int) $row['c'];
    }
} catch (Throwable $e) {
}

// Latest tickets (table)
$latestTickets = [];
try {
    $stmt = $pdo->query(
        "SELECT t.id, u.name AS user_name, t.issue, t.status, t.created_at
         FROM tickets t
         LEFT JOIN users u ON u.id = t.user_id
         ORDER BY t.created_at DESC, t.id DESC
         LIMIT 10"
    );
    $latestTickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $latestTickets = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpg">
    <title>IT Department Dashboard</title>
    <!-- TailwindCSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {}
            }
        };
    </script>
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        /* Light palette to closely match provided screenshot */
        :root { --bg: #f6f9fc; --surface: #ffffff; --text: #1f2937; --muted: #8a94a6; --accent: #43a047; }

        /* Scrollbar (subtle) */
        ::-webkit-scrollbar { width: 10px; height: 10px; }
        ::-webkit-scrollbar-thumb { background: rgba(100,116,139,.35); border-radius: 9999px; }
        ::-webkit-scrollbar-track { background: transparent; }
    </style>
</head>
<body class="min-h-screen bg-[#f5f7fb] text-[#0f172a]">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <!-- Main -->
        <main class="flex-1 flex flex-col bg-gray-50">
            <!-- Topbar -->
            <header class="sticky top-0 z-20 bg-white border-b border-gray-200">
                <div class="px-6 py-4 flex items-center justify-between">
                    <button id="sidebarToggle" class="md:hidden inline-flex items-center justify-center h-10 w-10 rounded-lg bg-gray-100 text-gray-600">≡</button>
                    <div class="ml-auto flex items-center gap-3">
                        <button class="h-10 w-10 rounded-full bg-white border border-gray-200 flex items-center justify-center text-yellow-500 shadow-sm relative">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><path d="M12 2a6 6 0 00-6 6v3.586l-.707.707A1 1 0 006 14h12a1 1 0 00.707-1.707L18 11.586V8a6 6 0 00-6-6zm0 20a3 3 0 01-3-3h6a3 3 0 01-3 3z"/></svg>
                            <span class="absolute -top-1 -right-1 h-4 w-4 bg-yellow-500 rounded-full text-xs text-white flex items-center justify-center">2</span>
                        </button>
                        <?php if (!empty($__itProfileImg)): ?>
                            <div class="h-10 w-10 rounded-full overflow-hidden border-2 border-white shadow-sm">
                                <img src="<?php echo htmlspecialchars($__itProfileImg); ?>" 
                                     alt="Profile" class="w-full h-full object-cover">
                            </div>
                        <?php else: ?>
                            <div class="h-10 w-10 rounded-full bg-gradient-to-br from-green-500 to-green-600 flex items-center justify-center text-white font-medium shadow-sm">
                                <?php echo strtoupper(substr($__itDisplayName, 0, 1)); ?>
                </div>
                        <?php endif; ?>
                </div>
                </div>
            </header>

            <div class="px-6 py-6">
                <?php
                $hero_title = 'Welcome, ' . htmlspecialchars($__itDisplayName);
                $hero_subtitle = 'Manage Your Dashboard';
                $hero_actions_html = '<button class="bg-white text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-50 transition-colors">View All Exam</button>';
                $hero_right_image_src = '../../assets/gif/Angry Inside Out GIF by Disney Pixar.gif';
                include __DIR__ . '/includes/hero_banner.php';
                ?>
                <!-- Overview Cards: Total Feedback, Total Messages, Total Notes -->
                <?php
                    // Attempt to pull live counts; fallback to 0 if tables unavailable
                    $totalFeedback = fetchCount($pdo, 'SELECT COUNT(*) FROM feedback');
                    if ($totalFeedback === 0) {
                        try { $totalFeedback = (int)$pdo->query('SELECT COUNT(*) FROM feedbacks')->fetchColumn(); } catch (Throwable $e) {}
                    }
                    $totalMessages = 0;
                    try { $totalMessages = (int)$pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn(); } catch (Throwable $e) {}
                    $totalNotes = 0;
                    try { $totalNotes = (int)$pdo->query('SELECT COUNT(*) FROM notes')->fetchColumn(); } catch (Throwable $e) {}
                ?>
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <!-- Total Feedback -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                </div>
                                <span class="text-sm text-gray-600">Total Feedback</span>
                            </div>
                            <button class="text-gray-400 hover:text-gray-600">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"></path>
                                </svg>
                            </button>
                        </div>
                        <div class="text-3xl font-bold text-gray-900"><?php echo number_format($totalFeedback); ?></div>
                        <div class="text-sm text-gray-500 mt-1">All time</div>
                </div>
                
                    <!-- Total Messages -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                                    </svg>
                        </div>
                                <span class="text-sm text-gray-600">Total Messages</span>
                            </div>
                            <button class="text-gray-400 hover:text-gray-600">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"></path>
                                </svg>
                            </button>
                        </div>
                        <div class="text-3xl font-bold text-gray-900"><?php echo number_format($totalMessages); ?></div>
                        <div class="text-sm text-gray-500 mt-1">All time</div>
                    </div>

                    <!-- Total Notes -->
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                                    </svg>
                </div>
                                <span class="text-sm text-gray-600">Total Notes</span>
            </div>
                            <button class="text-gray-400 hover:text-gray-600">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"></path>
                                </svg>
                            </button>
                        </div>
                        <div class="text-3xl font-bold text-gray-900"><?php echo number_format($totalNotes); ?></div>
                        <div class="text-sm text-gray-500 mt-1">All time</div>
                        </div>
                </section>

                <!-- Notes Section -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Notes</h3>
                        </div>
                    <div class="text-gray-500 mb-6">
                        <?php
                        $notes = [];
                        try {
                            $notesStmt = $pdo->query("SELECT issue FROM tickets ORDER BY created_at DESC, id DESC LIMIT 7");
                            while ($r = $notesStmt->fetch(PDO::FETCH_ASSOC)) {
                                $notes[] = (string) $r['issue'];
                            }
                        } catch (Throwable $e) {}
                        if (empty($notes)) {
                            echo 'No notes yet.';
                        } else {
                            foreach ($notes as $n) {
                                echo '<div class="mb-2">• ' . htmlspecialchars($n) . '</div>';
                            }
                        }
                        ?>
                    </div>
                    <button class="bg-green-500 text-white px-6 py-2 rounded-lg font-medium hover:bg-green-600 transition-colors">
                        Add Note
                    </button>
                </div>

                <!-- Removed: Latest IT Support Tickets -->
            </div>
        </main>
    </div>
    
    <script>
        // Theme Toggle with persistence
        const THEMES = ['theme-light', 'theme-dark', 'theme-yellowgreen'];
        const themeToggleBtn = document.getElementById('themeToggle');
        const themeLabel = document.getElementById('themeLabel');

        function setTheme(theme) {
            const html = document.documentElement;
            THEMES.forEach(t => html.classList.remove(t));
            html.classList.add(theme);
            try { localStorage.setItem('it_theme', theme); } catch (e) {}
            if (themeLabel) {
                themeLabel.textContent = theme === 'theme-dark' ? 'Dark' : (theme === 'theme-yellowgreen' ? 'YellowGreen' : 'Light');
            }
        }

        (function initTheme() {
            const saved = localStorage.getItem('it_theme');
            setTheme(saved && THEMES.includes(saved) ? saved : 'theme-light');
        })();

        if (themeToggleBtn) {
            themeToggleBtn.addEventListener('click', () => {
                const html = document.documentElement;
                const current = THEMES.find(t => html.classList.contains(t)) || 'theme-light';
                const nextIndex = (THEMES.indexOf(current) + 1) % THEMES.length;
                setTheme(THEMES[nextIndex]);
            });
        }

        // Charts data from PHP
        const ticketsResolved = <?php echo json_encode($resolvedCount); ?>;
        const ticketsPending = <?php echo json_encode($pendingCount); ?>;
        const serverLabels = <?php echo json_encode($serverLabels); ?>;
        const serverCpu = <?php echo json_encode($serverCpu); ?>;
        const serverMem = <?php echo json_encode($serverMem); ?>;
        const deptLabels = <?php echo json_encode($deptLabels); ?>;
        const deptCounts = <?php echo json_encode($deptCounts); ?>;

        // Tickets Bar Chart (guarded)
        const ticketsBarEl = document.getElementById('ticketsBar');
        if (ticketsBarEl) {
        const ticketsBarCtx = ticketsBarEl.getContext('2d');
        new Chart(ticketsBarCtx, {
            type: 'bar',
            data: {
                labels: ['Resolved', 'Pending'],
                datasets: [{
                    label: 'Tickets',
                    data: [ticketsResolved, ticketsPending],
                    backgroundColor: ['rgba(34,197,94,0.6)', 'rgba(234,179,8,0.6)'],
                    borderColor: ['rgb(22,163,74)', 'rgb(202,138,4)'],
                    borderWidth: 1,
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(100,116,139,.15)' } },
                    x: { grid: { display: false } }
                },
                plugins: { legend: { display: false } }
            }
        });
        }

        // Server Line Chart (removed chart, guard in case canvas missing)
        const serverLineEl = document.getElementById('serverLine');
        if (serverLineEl) {
            const serverLineCtx = serverLineEl.getContext('2d');
            new Chart(serverLineCtx, {
                type: 'line',
                data: {
                    labels: serverLabels.length ? serverLabels : ['No data'],
                    datasets: [
                        {
                            label: 'CPU %',
                            data: serverCpu.length ? serverCpu : [0],
                            borderColor: 'rgb(59,130,246)',
                            backgroundColor: 'rgba(59,130,246,0.2)',
                            tension: 0.35,
                            fill: true,
                        },
                        {
                            label: 'Memory %',
                            data: serverMem.length ? serverMem : [0],
                            borderColor: 'rgb(16,185,129)',
                            backgroundColor: 'rgba(16,185,129,0.2)',
                            tension: 0.35,
                            fill: true,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, max: 100, grid: { color: 'rgba(100,116,139,.15)' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        }

        // Department Pie Chart (guarded)
        const deptPieEl = document.getElementById('deptPie');
        if (deptPieEl) {
        const deptPieCtx = deptPieEl.getContext('2d');
        new Chart(deptPieCtx, {
            type: 'pie',
            data: {
                labels: deptLabels.length ? deptLabels : ['No data'],
                datasets: [{
                    label: 'Users',
                    data: deptCounts.length ? deptCounts : [1],
                    backgroundColor: [
                        'rgba(59,130,246,0.7)',
                        'rgba(234,179,8,0.7)',
                        'rgba(16,185,129,0.7)',
                        'rgba(244,63,94,0.7)',
                        'rgba(168,85,247,0.7)',
                        'rgba(20,184,166,0.7)',
                        'rgba(251,113,133,0.7)',
                        'rgba(132,204,22,0.7)'
                    ],
                    borderColor: 'rgba(15,23,42,0.05)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
        }
    </script>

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