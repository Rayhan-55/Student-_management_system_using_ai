<?php
require_once '../../backend/includes/auth.php';
require_once '../../backend/includes/functions.php';

requireRole('student');

$user = getCurrentUser();
$courses = getUserCourses($user['id'], 'student');

// Get AI usage stats
$db = getDBConnection();
$stats_query = $db->prepare("SELECT ai_feature, COUNT(*) as count FROM ai_logs WHERE user_id = ? GROUP BY ai_feature");
$stats_query->bind_param("i", $user['id']);
$stats_query->execute();
$ai_stats = $stats_query->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - AI LMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="logo">🎓 AI LMS</div>
            <ul class="nav-links">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="chatbot.php">AI Tutor</a></li>
                <li><a href="pdf_summarizer.php">PDF Summarizer</a></li>
                <li><a href="mcq_generator.php">MCQ Generator</a></li>
                <li><a href="../../backend/api/logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <!-- Welcome Card -->
        <div class="card">
            <h1 class="card-header">👋 Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>!</h1>
            <p class="card-subtitle">Ready to learn something new today?</p>
        </div>

        <!-- Stats Cards -->
        <div class="dashboard-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($courses); ?></div>
                <div class="stat-label">Enrolled Courses</div>
            </div>

            <div class="stat-card">
                <div class="stat-number">
                    <?php 
                    $total_ai = array_sum(array_column($ai_stats, 'count'));
                    echo $total_ai;
                    ?>
                </div>
                <div class="stat-label">AI Queries Used</div>
            </div>

            <div class="stat-card">
                <div class="stat-number">
                    <?php 
                    $avg_progress = 0;
                    if (count($courses) > 0) {
                        $progress_sum = array_sum(array_column($courses, 'completion_percentage'));
                        $avg_progress = round($progress_sum / count($courses));
                    }
                    echo $avg_progress;
                    ?>%
                </div>
                <div class="stat-label">Avg Progress</div>
            </div>

            <div class="stat-card">
                <div class="stat-number">A+</div>
                <div class="stat-label">Target Grade</div>
            </div>
        </div>

        <!-- AI Tools -->
        <div class="card">
            <h2 class="card-header">🤖 AI Learning Tools</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">💬</div>
                    <h3>AI Chatbot Tutor</h3>
                    <p>Ask questions and get instant answers from your AI tutor</p>
                    <a href="chatbot.php" class="btn btn-primary btn-sm" style="margin-top: 1rem;">Start Chat</a>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">📄</div>
                    <h3>PDF Summarizer</h3>
                    <p>Upload PDFs and get AI-generated summaries</p>
                    <a href="pdf_summarizer.php" class="btn btn-primary btn-sm" style="margin-top: 1rem;">Upload PDF</a>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">❓</div>
                    <h3>MCQ Generator</h3>
                    <p>Generate practice questions from any text</p>
                    <a href="mcq_generator.php" class="btn btn-primary btn-sm" style="margin-top: 1rem;">Generate Quiz</a>
                </div>
            </div>
        </div>

        <!-- My Courses -->
        <div class="card">
            <h2 class="card-header">📚 My Courses</h2>
            
            <?php if (count($courses) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Teacher</th>
                            <th>Progress</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $course): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($course['title']); ?></strong><br>
                                <small style="color: var(--gray);">
                                    <?php echo substr(htmlspecialchars($course['description']), 0, 50); ?>...
                                </small>
                            </td>
                            <td><?php echo htmlspecialchars($course['teacher_name']); ?></td>
                            <td>
                                <div class="progress">
                                    <div class="progress-bar" style="width: <?php echo $course['completion_percentage'] ?? 0; ?>%"></div>
                                </div>
                                <small><?php echo $course['completion_percentage'] ?? 0; ?>% Complete</small>
                            </td>
                            <td>
                                <a href="course_view.php?id=<?php echo $course['id']; ?>" class="btn btn-primary btn-sm">View</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-info">
                    You are not enrolled in any courses yet.
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent AI Activity -->
        <?php if (count($ai_stats) > 0): ?>
        <div class="card">
            <h2 class="card-header">📊 Your AI Usage</h2>
            <div class="dashboard-grid">
                <?php foreach ($ai_stats as $stat): ?>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stat['count']; ?></div>
                    <div class="stat-label">
                        <?php 
                        echo ucwords(str_replace('_', ' ', $stat['ai_feature']));
                        ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
