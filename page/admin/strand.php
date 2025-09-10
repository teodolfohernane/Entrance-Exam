<?php
session_start();
require_once '../../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

$__itDisplayName = $_SESSION['name'] ?? 'Admin';
$__itProfileImg = '';

// Fetch user profile picture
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
} catch (PDOException $e) {
    // Use default if database error
}

// Create strands table if it doesn't exist
try {
    $create_table = "
        CREATE TABLE IF NOT EXISTS strands (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL UNIQUE,
            description TEXT,
            code VARCHAR(10) NOT NULL UNIQUE,
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ";
    $pdo->exec($create_table);
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_strand'])) {
        $name = trim($_POST['name']);
        $code = strtoupper(trim($_POST['code']));
        
        if (empty($name) || empty($code)) {
            $error = "Name and code are required.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO strands (name, code) VALUES (?, ?)");
                if ($stmt->execute([$name, $code])) {
                    $success = "Strand added successfully!";
                } else {
                    $error = "Failed to add strand.";
                }
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = "Strand name or code already exists.";
                } else {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        }
    }
    
    if (isset($_POST['edit_strand'])) {
        $id = $_POST['strand_id'];
        $name = trim($_POST['edit_name']);
        $code = strtoupper(trim($_POST['edit_code']));
        
        if (empty($name) || empty($code)) {
            $error = "Name and code are required.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE strands SET name = ?, code = ? WHERE id = ?");
                if ($stmt->execute([$name, $code, $id])) {
                    $success = "Strand updated successfully!";
                } else {
                    $error = "Failed to update strand.";
                }
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = "Strand name or code already exists.";
                } else {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        }
    }
    
    if (isset($_POST['delete_strand'])) {
        $id = $_POST['strand_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM strands WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success = "Strand deleted successfully!";
            } else {
                $error = "Failed to delete strand.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['toggle_status'])) {
        $id = $_POST['strand_id'];
        try {
            $stmt = $pdo->prepare("UPDATE strands SET is_active = NOT is_active WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success = "Strand status updated successfully!";
            } else {
                $error = "Failed to update strand status.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch all strands
try {
    $stmt = $pdo->query("SELECT * FROM strands ORDER BY name ASC");
    $strands = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $strands = [];
    $error = "Failed to fetch strands: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Strand Management - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="flex-1 flex flex-col bg-gray-50">
            <!-- Top Navigation -->
            <header class="sticky top-0 z-20 bg-white border-b border-gray-200">
                <div class="px-6 py-4 flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <button id="sidebarToggle" class="md:hidden inline-flex items-center justify-center h-10 w-10 rounded-lg bg-gray-100 text-gray-600">≡</button>
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900">Strand Management</h1>
                            <p class="text-gray-600">Manage academic strands and tracks</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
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

            <!-- Content -->
            <div class="px-6 py-6">
                <?php
                $hero_title = 'Strand Management';
                $hero_subtitle = 'Manage academic strands and tracks';
                $hero_right_image_src = '../../assets/gif/Angry Inside Out GIF by Disney Pixar.gif';
                include __DIR__ . '/includes/hero_banner.php';
                ?>
                <!-- Alerts -->
                <?php if ($success): ?>
                    <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle mr-2"></i>
                            <?php echo htmlspecialchars($success); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Add Strand Form -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200 mb-6">
                    <h2 class="text-xl font-semibold text-gray-900 mb-4">Add New Strand</h2>
                    <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Strand Name</label>
                            <input type="text" id="name" name="name" required 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                        </div>
                        <div>
                            <label for="code" class="block text-sm font-medium text-gray-700 mb-2">Strand Code</label>
                            <input type="text" id="code" name="code" required maxlength="10"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" name="add_strand" 
                                    class="w-full bg-green-500 text-white px-4 py-2 rounded-lg hover:bg-green-600 transition-colors font-medium">
                                <i class="fas fa-plus mr-2"></i>Add Strand
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Strands List -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-900">All Strands</h2>
                        <p class="text-gray-600 mt-1">Manage existing academic strands</p>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Strand</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($strands)): ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                            <i class="fas fa-graduation-cap text-4xl mb-4 text-gray-300"></i>
                                            <p class="text-lg">No strands found</p>
                                            <p class="text-sm">Add your first strand using the form above</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($strands as $strand): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($strand['name']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                    <?php echo htmlspecialchars($strand['code']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="strand_id" value="<?php echo $strand['id']; ?>">
                                                    <button type="submit" name="toggle_status" 
                                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $strand['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                        <?php echo $strand['is_active'] ? 'Active' : 'Inactive'; ?>
                                                    </button>
                                                </form>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo date('M j, Y', strtotime($strand['created_at'])); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex items-center gap-2">
                                                    <button onclick="editStrand(<?php echo htmlspecialchars(json_encode($strand)); ?>)" 
                                                            class="text-blue-600 hover:text-blue-900">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button onclick="deleteStrand(<?php echo $strand['id']; ?>, '<?php echo htmlspecialchars($strand['name']); ?>')" 
                                                            class="text-red-600 hover:text-red-900">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-md w-full">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Edit Strand</h3>
                    <form method="POST" id="editForm">
                        <input type="hidden" name="strand_id" id="edit_strand_id">
                        <div class="space-y-4">
                            <div>
                                <label for="edit_name" class="block text-sm font-medium text-gray-700 mb-2">Strand Name</label>
                                <input type="text" id="edit_name" name="edit_name" required 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                            </div>
                            <div>
                                <label for="edit_code" class="block text-sm font-medium text-gray-700 mb-2">Strand Code</label>
                                <input type="text" id="edit_code" name="edit_code" required maxlength="10"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                            </div>
                        </div>
                        <div class="flex justify-end gap-3 mt-6">
                            <button type="button" onclick="closeEditModal()" 
                                    class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                                Cancel
                            </button>
                            <button type="submit" name="edit_strand" 
                                    class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors">
                                Update Strand
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-md w-full">
                <div class="p-6">
                    <div class="flex items-center mb-4">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle text-red-500 text-2xl"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-lg font-semibold text-gray-900">Delete Strand</h3>
                        </div>
                    </div>
                    <p class="text-gray-600 mb-6">Are you sure you want to delete the strand "<span id="deleteStrandName"></span>"? This action cannot be undone.</p>
                    <form method="POST" id="deleteForm">
                        <input type="hidden" name="strand_id" id="delete_strand_id">
                        <div class="flex justify-end gap-3">
                            <button type="button" onclick="closeDeleteModal()" 
                                    class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                                Cancel
                            </button>
                            <button type="submit" name="delete_strand" 
                                    class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors">
                                Delete Strand
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Sidebar toggle
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('-translate-x-full');
        });

        // Edit strand function
        function editStrand(strand) {
            document.getElementById('edit_strand_id').value = strand.id;
            document.getElementById('edit_name').value = strand.name;
            document.getElementById('edit_code').value = strand.code;
            document.getElementById('editModal').classList.remove('hidden');
        }

        // Close edit modal
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }

        // Delete strand function
        function deleteStrand(id, name) {
            document.getElementById('delete_strand_id').value = id;
            document.getElementById('deleteStrandName').textContent = name;
            document.getElementById('deleteModal').classList.remove('hidden');
        }

        // Close delete modal
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }

        // Close modals when clicking outside
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        });

        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeDeleteModal();
            }
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.bg-green-50, .bg-red-50');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>
