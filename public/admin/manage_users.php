<?php
require_once '../../backend/includes/auth.php';
require_once '../../backend/includes/functions.php';

requireRole('admin');

$user = getCurrentUser();
$db = getDBConnection();

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = $_POST['user_id'] ?? 0;
    
    if ($action === 'delete' && $user_id > 0) {
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $message = 'User deleted successfully';
    } elseif ($action === 'toggle_status' && $user_id > 0) {
        $stmt = $db->prepare("UPDATE users SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $message = 'User status updated';
    }
}

// Get all users
$users = $db->query("SELECT * FROM users ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - AI LMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="logo">🎓 AI LMS</div>
            <ul class="nav-links">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="manage_users.php">Manage Users</a></li>
                <li><a href="../../backend/api/logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <h1 class="card-header">👥 User Management</h1>
            
            <?php if (isset($message)): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?php echo $u['id']; ?></td>
                        <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($u['username']); ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td>
                            <span class="badge badge-primary">
                                <?php echo ucfirst($u['role']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $u['status'] === 'active' ? 'success' : 'danger'; ?>">
                                <?php echo ucfirst($u['status']); ?>
                            </span>
                        </td>
                        <td><?php echo formatDate($u['created_at']); ?></td>
                        <td>
                            <?php if ($u['id'] !== $user['id']): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                <button type="submit" name="action" value="toggle_status" class="btn btn-<?php echo $u['status'] === 'active' ? 'warning' : 'success'; ?> btn-sm">
                                    <?php echo $u['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                                </button>
                                <button type="submit" name="action" value="delete" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">
                                    Delete
                                </button>
                            </form>
                            <?php else: ?>
                            <span style="color: var(--gray);">Current User</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- User Statistics -->
        <div class="card">
            <h2 class="card-header">📊 User Statistics</h2>
            <div class="dashboard-grid">
                <div class="stat-card">
                    <div class="stat-number">
                        <?php 
                        $students = array_filter($users, fn($u) => $u['role'] === 'student');
                        echo count($students);
                        ?>
                    </div>
                    <div class="stat-label">Students</div>
                </div>

                <div class="stat-card">
                    <div class="stat-number">
                        <?php 
                        $teachers = array_filter($users, fn($u) => $u['role'] === 'teacher');
                        echo count($teachers);
                        ?>
                    </div>
                    <div class="stat-label">Teachers</div>
                </div>

                <div class="stat-card">
                    <div class="stat-number">
                        <?php 
                        $admins = array_filter($users, fn($u) => $u['role'] === 'admin');
                        echo count($admins);
                        ?>
                    </div>
                    <div class="stat-label">Admins</div>
                </div>

                <div class="stat-card">
                    <div class="stat-number">
                        <?php 
                        $active = array_filter($users, fn($u) => $u['status'] === 'active');
                        echo count($active);
                        ?>
                    </div>
                    <div class="stat-label">Active Users</div>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
