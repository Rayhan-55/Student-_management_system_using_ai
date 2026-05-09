<?php
require_once '../backend/includes/auth.php';

$error = '';

// If already logged in → redirect properly
if (isLoggedIn()) {
    $role = $_SESSION['role'];

    if ($role === "admin") {
        header("Location: admin/dashboard.php");
    } elseif ($role === "teacher") {
        header("Location: teacher/dashboard.php");
    } else {
        header("Location: student/dashboard.php");
    }
    exit();
}

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        var_dump(login($username, $password));
            exit();

        if (login($username, $password)) {

            $role = $_SESSION['role'];

            if ($role === "admin") {
                header("Location: admin/dashboard.php");
            } elseif ($role === "teacher") {
                header("Location: teacher/dashboard.php");
            } else {
                header("Location: student/dashboard.php");
            }
            exit();

        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AI LMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="logo">🎓 AI LMS</div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="register.php">Register</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <div class="card" style="max-width: 500px; margin: 4rem auto;">
            <h2 class="card-header">🔐 Login to Your Account</h2>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required autofocus>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    Login
                </button>
            </form>

            <div style="margin-top: 1.5rem; text-align: center;">
                <p>
                    Don't have an account?
                    <a href="register.php" style="color: var(--primary); font-weight: 600;">
                        Register here
                    </a>
                </p>
            </div>

            <div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid var(--border);">
                <p style="text-align: center; color: var(--gray); font-size: 0.875rem;">
                    <strong>Demo Accounts:</strong><br>
                    Admin: admin / admin123<br>
                    Teacher: teacher1 / teacher123<br>
                    Student: student1 / student123
                </p>
            </div>

        </div>
    </div>
</body>
</html>