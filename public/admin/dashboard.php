<?php
require_once '../../backend/includes/auth.php';
require_once '../../backend/includes/functions.php';

requireRole('admin');

$user = getCurrentUser();
$db = getDBConnection();

// Get statistics
$total_users = $db->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_courses = $db->query("SELECT COUNT(*) as count FROM courses")->fetch_assoc()['count'];
$total_ai_queries = $db->query("SELECT COUNT(*) as count FROM ai_logs")->fetch_assoc()['count'];
$active_students = $db->query("SELECT COUNT(*) as count FROM users WHERE role='student' AND status='active'")->fetch_assoc()['count'];

// Get all users
$users = $db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);

// Get recent AI activity
$recent_ai = $db->query("
    SELECT al.*, u.username, u.full_name 
    FROM ai_logs al 
    JOIN users u ON al.user_id = u.id 
    ORDER BY al.created_at DESC 
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Get AI usage by feature
$ai_by_feature = $db->query("
    SELECT ai_feature, COUNT(*) as count 
    FROM ai_logs 
    GROUP BY ai_feature
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - AI LMS</title>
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
        <!-- Welcome -->
        <div class="card">
            <h1 class="card-header">⚙️ Admin Dashboard</h1>
            <p class="card-subtitle">Welcome, <?php echo htmlspecialchars($user['full_name']); ?></p>
        </div>

        <!-- Statistics -->
        <div class="dashboard-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_users; ?></div>
                <div class="stat-label">Total Users</div>
            </div>

            <div class="stat-card">
                <div class="stat-number"><?php echo $active_students; ?></div>
                <div class="stat-label">Active Students</div>
            </div>

            <div class="stat-card">
                <div class="stat-number"><?php echo $total_courses; ?></div>
                <div class="stat-label">Total Courses</div>
            </div>

            <div class="stat-card">
                <div class="stat-number"><?php echo $total_ai_queries; ?></div>
                <div class="stat-label">AI Queries</div>
            </div>
        </div>

        <!-- AI Usage by Feature -->
        <div class="card">
            <h2 class="card-header">📊 AI Usage Statistics</h2>
            <div class="dashboard-grid">
                <?php foreach ($ai_by_feature as $feature): ?>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $feature['count']; ?></div>
                    <div class="stat-label">
                        <?php echo ucwords(str_replace('_', ' ', $feature['ai_feature'])); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Recent Users -->
        <div class="card">
            <h2 class="card-header">👥 Recent Users</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?php echo $u['id']; ?></td>
                        <td><?php echo htmlspecialchars($u['full_name']); ?></td>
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
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <a href="manage_users.php" class="btn btn-primary">View All Users</a>
        </div>

        <!-- Recent AI Activity -->
        <div class="card">
            <h2 class="card-header">🤖 Recent AI Activity</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Feature</th>
                        <th>Timestamp</th>
                        <th>Tokens</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_ai as $log): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($log['full_name']); ?></td>
                        <td>
                            <span class="badge badge-primary">
                                <?php echo ucwords(str_replace('_', ' ', $log['ai_feature'])); ?>
                            </span>
                        </td>
                        <td><?php echo formatDate($log['created_at']); ?></td>
                        <td><?php echo $log['tokens_used']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
