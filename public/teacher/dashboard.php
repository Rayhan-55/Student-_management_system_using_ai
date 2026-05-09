<?php
require_once '../../backend/includes/auth.php';
require_once '../../backend/includes/functions.php';

requireRole('teacher');

$user = getCurrentUser();
$courses = getUserCourses($user['id'], 'teacher');
$db = getDBConnection();

$total_students = $db->query("\n    SELECT COUNT(DISTINCT p.user_id) as count \n    FROM progress p \n    JOIN courses c ON p.course_id = c.id \n    WHERE c.teacher_id = {$user['id']}\n")->fetch_assoc()['count'] ?? 0;

$total_materials = $db->query("\n    SELECT COUNT(*) as count \n    FROM materials m \n    JOIN courses c ON m.course_id = c.id \n    WHERE c.teacher_id = {$user['id']}\n")->fetch_assoc()['count'] ?? 0;

$total_results = 0;
$result_check = $db->query("SHOW TABLES LIKE 'exam_results'");
if ($result_check && $result_check->num_rows > 0) {
    $total_results = $db->query("SELECT COUNT(*) AS count FROM exam_results WHERE teacher_id = {$user['id']}")->fetch_assoc()['count'] ?? 0;
}

$total_attendance = 0;
$attendance_check = $db->query("SHOW TABLES LIKE 'attendance'");
if ($attendance_check && $attendance_check->num_rows > 0) {
    $total_attendance = $db->query("SELECT COUNT(*) AS count FROM attendance WHERE teacher_id = {$user['id']}")->fetch_assoc()['count'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - AI LMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="logo">🎓 AI LMS</div>
            <ul class="nav-links">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="result.php">Results</a></li>
                <li><a href="attendance.php">Attendance</a></li>
                <li><a href="../../backend/api/logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <h1 class="card-header">👨‍🏫 Teacher Dashboard</h1>
            <p class="card-subtitle">Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>!</p>
        </div>

        <div class="dashboard-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($courses); ?></div>
                <div class="stat-label">My Courses</div>
            </div>

            <div class="stat-card">
                <div class="stat-number"><?php echo $total_students; ?></div>
                <div class="stat-label">Total Students</div>
            </div>

            <div class="stat-card">
                <div class="stat-number"><?php echo $total_materials; ?></div>
                <div class="stat-label">Study Materials</div>
            </div>

            <div class="stat-card">
                <div class="stat-number"><?php echo $total_results; ?></div>
                <div class="stat-label">Saved Results</div>
            </div>
        </div>

        <div class="card">
            <h2 class="card-header">⚡ Quick Actions</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">➕</div>
                    <h3>Create Course</h3>
                    <p>Start a new course for your students.</p>
                    <a href="create_course.php" class="btn btn-primary btn-sm" style="margin-top: 1rem;">Create</a>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">📤</div>
                    <h3>Upload Materials</h3>
                    <p>Add study materials to your courses.</p>
                    <a href="create_course.php" class="btn btn-primary btn-sm" style="margin-top: 1rem;">Upload</a>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">❓</div>
                    <h3>Generate Quiz</h3>
                    <p>Create AI-powered quizzes quickly.</p>
                    <a href="create_course.php" class="btn btn-primary btn-sm" style="margin-top: 1rem;">Generate</a>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">📊</div>
                    <h3>Student Results</h3>
                    <p>Manage exam results and download reports.</p>
                    <a href="result.php" class="btn btn-primary btn-sm" style="margin-top: 1rem;">Open Result</a>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">📅</div>
                    <h3>Attendance</h3>
                    <p>Take attendance and view total present/absent.</p>
                    <a href="attendance.php" class="btn btn-primary btn-sm" style="margin-top: 1rem;">Open Attendance</a>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="card" style="margin-bottom:0;">
                <h2 class="card-header">📌 Academic Tools</h2>
                <p class="card-subtitle">Use the teacher tools from one place.</p>
                <div style="display:flex; gap:1rem; flex-wrap:wrap;">
                    <a href="result.php" class="btn btn-primary">Manage Results</a>
                    <a href="attendance.php" class="btn btn-success">Take Attendance</a>
                </div>
            </div>

            <div class="card" style="margin-bottom:0;">
                <h2 class="card-header">📈 Activity Summary</h2>
                <p class="card-subtitle">Quick overview of your current records.</p>
                <div style="display:grid; gap:.75rem;">
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:.9rem 1rem; border:1px solid var(--border); border-radius:10px;">
                        <span>Saved Results</span>
                        <strong><?php echo $total_results; ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:.9rem 1rem; border:1px solid var(--border); border-radius:10px;">
                        <span>Attendance Entries</span>
                        <strong><?php echo $total_attendance; ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; gap:1rem; flex-wrap:wrap;">
                <h2 class="card-header" style="margin: 0;">📚 My Courses</h2>
                <a href="create_course.php" class="btn btn-primary btn-sm">+ New Course</a>
            </div>
            
            <?php if (count($courses) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Course Title</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $course): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($course['title']); ?></strong><br>
                                <small style="color: var(--gray);">
                                    <?php echo htmlspecialchars(substr($course['description'] ?? '', 0, 60)); ?><?php echo strlen($course['description'] ?? '') > 60 ? '...' : ''; ?>
                                </small>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo ($course['status'] ?? 'inactive') === 'active' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($course['status'] ?? 'inactive'); ?>
                                </span>
                            </td>
                            <td><?php echo formatDate($course['created_at']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-info">
                    <strong>No courses yet!</strong><br>
                    Get started by creating your first course.
                    <a href="create_course.php" class="btn btn-primary btn-sm" style="margin-left: 1rem;">Create Course</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
