<?php
require_once '../../backend/includes/auth.php';
requireRole('teacher');

$user = getCurrentUser();
$db = getDBConnection();
$teacher_id = $user['id'];

// Handle Add Mark
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $student_name = trim($_POST['student_name']);
        $subject = trim($_POST['subject']);
        $mark = floatval($_POST['mark']);
        $total_mark = floatval($_POST['total_mark']);
        $exam_date = $_POST['exam_date'];
        $remarks = trim($_POST['remarks']);

        // Auto grade
        $pct = ($total_mark > 0) ? ($mark / $total_mark) * 100 : 0;
        $grade = 'F';
        if ($pct >= 80) $grade = 'A+';
        elseif ($pct >= 70) $grade = 'A';
        elseif ($pct >= 60) $grade = 'B';
        elseif ($pct >= 50) $grade = 'C';
        elseif ($pct >= 40) $grade = 'D';

        $stmt = $db->prepare("INSERT INTO student_marks (teacher_id, student_name, subject, mark, total_mark, grade, remarks, exam_date) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->bind_param("issddsss", $teacher_id, $student_name, $subject, $mark, $total_mark, $grade, $remarks, $exam_date);
        $stmt->execute();
        header("Location: dashboard.php?success=1");
        exit();
    }

    if ($_POST['action'] === 'delete') {
        $id = intval($_POST['id']);
        $stmt = $db->prepare("DELETE FROM student_marks WHERE id=? AND teacher_id=?");
        $stmt->bind_param("ii", $id, $teacher_id);
        $stmt->execute();
        header("Location: dashboard.php");
        exit();
    }
}

// Fetch all marks for this teacher
$result = $db->query("SELECT * FROM student_marks WHERE teacher_id=$teacher_id ORDER BY created_at DESC");
$marks = $result->fetch_all(MYSQLI_ASSOC);

// Stats
$total_entries = count($marks);
$subjects = array_unique(array_column($marks, 'subject'));
$students = array_unique(array_column($marks, 'student_name'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - AI LMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --primary: #4f46e5;
            --primary-light: #eef2ff;
            --success: #16a34a;
            --danger: #dc2626;
            --warning: #d97706;
            --gray: #6b7280;
            --border: #e5e7eb;
            --bg: #f9fafb;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', sans-serif; background: var(--bg); }
        
        .topbar {
            background: white;
            border-bottom: 1px solid var(--border);
            padding: 1rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky; top: 0; z-index: 100;
            box-shadow: 0 1px 4px rgba(0,0,0,0.06);
        }
        .topbar .logo { font-size: 1.3rem; font-weight: 700; color: var(--primary); }
        .topbar .user-info { display: flex; align-items: center; gap: 1rem; }
        .topbar .user-info span { color: var(--gray); font-size: 0.9rem; }
        .logout-btn {
            background: none; border: 1px solid var(--border); padding: 0.4rem 1rem;
            border-radius: 6px; cursor: pointer; color: var(--danger); font-size: 0.85rem;
            text-decoration: none;
        }
        .logout-btn:hover { background: #fef2f2; }

        .main { max-width: 1100px; margin: 2rem auto; padding: 0 1.5rem; }

        .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 2rem; }
        .stat-card {
            background: white; border-radius: 12px; padding: 1.5rem;
            border: 1px solid var(--border); text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .stat-card .num { font-size: 2rem; font-weight: 700; color: var(--primary); }
        .stat-card .lbl { color: var(--gray); font-size: 0.85rem; margin-top: 0.3rem; }

        .section-title {
            font-size: 1.2rem; font-weight: 700; color: #1f2937;
            margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;
        }

        .card {
            background: white; border-radius: 12px; padding: 1.5rem;
            border: 1px solid var(--border); margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .form-group { display: flex; flex-direction: column; gap: 0.3rem; }
        .form-group label { font-size: 0.85rem; font-weight: 600; color: #374151; }
        .form-group input, .form-group select, .form-group textarea {
            border: 1px solid var(--border); border-radius: 8px;
            padding: 0.6rem 0.8rem; font-size: 0.9rem; outline: none;
            transition: border-color 0.2s;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: var(--primary);
        }
        .form-group.full { grid-column: 1 / -1; }
        
        .btn {
            padding: 0.6rem 1.4rem; border: none; border-radius: 8px;
            cursor: pointer; font-size: 0.9rem; font-weight: 600;
            transition: all 0.2s; text-decoration: none; display: inline-block;
        }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #4338ca; }
        .btn-danger { background: var(--danger); color: white; font-size: 0.8rem; padding: 0.35rem 0.8rem; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-success { background: var(--success); color: white; }
        .btn-success:hover { background: #15803d; }
        .btn-pdf {
            background: linear-gradient(135deg, #7c3aed, #4f46e5);
            color: white; padding: 0.7rem 1.5rem; font-size: 0.95rem;
            box-shadow: 0 3px 10px rgba(79,70,229,0.3);
        }
        .btn-pdf:hover { transform: translateY(-1px); box-shadow: 0 5px 15px rgba(79,70,229,0.4); }

        .actions-row {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 1rem; flex-wrap: wrap; gap: 1rem;
        }

        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        thead th {
            background: var(--primary-light); color: var(--primary);
            padding: 0.75rem 1rem; text-align: left; font-weight: 600;
            border-bottom: 2px solid var(--primary);
        }
        tbody tr { border-bottom: 1px solid var(--border); transition: background 0.15s; }
        tbody tr:hover { background: #fafafa; }
        tbody td { padding: 0.75rem 1rem; }

        .grade-badge {
            display: inline-block; padding: 0.2rem 0.6rem; border-radius: 999px;
            font-size: 0.8rem; font-weight: 700;
        }
        .grade-A\+ { background: #dcfce7; color: #16a34a; }
        .grade-A  { background: #d1fae5; color: #059669; }
        .grade-B  { background: #dbeafe; color: #2563eb; }
        .grade-C  { background: #fef9c3; color: #854d0e; }
        .grade-D  { background: #ffedd5; color: #c2410c; }
        .grade-F  { background: #fee2e2; color: #dc2626; }

        .alert-success {
            background: #dcfce7; border: 1px solid #86efac; color: #16a34a;
            padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1rem;
        }
        .empty-state {
            text-align: center; padding: 3rem; color: var(--gray);
        }
        .empty-state .icon { font-size: 3rem; margin-bottom: 1rem; }

        .filter-row { display: flex; gap: 0.75rem; margin-bottom: 1rem; flex-wrap: wrap; }
        .filter-row input, .filter-row select {
            border: 1px solid var(--border); border-radius: 8px;
            padding: 0.5rem 0.8rem; font-size: 0.85rem; outline: none;
        }

        @media (max-width: 600px) {
            .form-grid { grid-template-columns: 1fr; }
            .stats { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="topbar">
    <div class="logo">🎓 AI LMS — Teacher Panel</div>
    <div class="user-info">
        <span>👤 <?= htmlspecialchars($user['full_name']) ?></span>
        <a href="../../backend/api/logout.php" class="logout-btn">Logout</a>
    </div>
</div>

<div class="main">

    <?php if (isset($_GET['success'])): ?>
    <div class="alert-success">✅ Student mark added successfully!</div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats">
        <div class="stat-card">
            <div class="num"><?= $total_entries ?></div>
            <div class="lbl">Total Entries</div>
        </div>
        <div class="stat-card">
            <div class="num"><?= count($students) ?></div>
            <div class="lbl">Total Students</div>
        </div>
        <div class="stat-card">
            <div class="num"><?= count($subjects) ?></div>
            <div class="lbl">Total Subjects</div>
        </div>
    </div>

    <!-- Add Mark Form -->
    <div class="card">
        <div class="section-title">➕ Add Student Mark</div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-grid">
                <div class="form-group">
                    <label>Student Name *</label>
                    <input type="text" name="student_name" placeholder="e.g. Rahim Uddin" required>
                </div>
                <div class="form-group">
                    <label>Subject *</label>
                    <input type="text" name="subject" placeholder="e.g. Mathematics" required>
                </div>
                <div class="form-group">
                    <label>Mark Obtained *</label>
                    <input type="number" name="mark" step="0.01" min="0" placeholder="75" required>
                </div>
                <div class="form-group">
                    <label>Total Mark</label>
                    <input type="number" name="total_mark" step="0.01" min="1" value="100">
                </div>
                <div class="form-group">
                    <label>Exam Date</label>
                    <input type="date" name="exam_date" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label>Remarks</label>
                    <input type="text" name="remarks" placeholder="Optional comment">
                </div>
            </div>
            <div style="margin-top: 1rem;">
                <button type="submit" class="btn btn-primary">💾 Save Mark</button>
            </div>
        </form>
    </div>

    <!-- Marks Table -->
    <div class="card">
        <div class="actions-row">
            <div class="section-title" style="margin:0">📋 All Student Marks</div>
            <?php if ($total_entries > 0): ?>
            <a href="generate_pdf.php" class="btn btn-pdf" target="_blank">📄 Download PDF Report</a>
            <?php endif; ?>
        </div>

        <?php if ($total_entries > 0): ?>
        <div class="filter-row">
            <input type="text" id="filterName" placeholder="🔍 Filter by student name" onkeyup="filterTable()">
            <input type="text" id="filterSubject" placeholder="🔍 Filter by subject" onkeyup="filterTable()">
        </div>
        <table id="marksTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student Name</th>
                    <th>Subject</th>
                    <th>Mark</th>
                    <th>Grade</th>
                    <th>Exam Date</th>
                    <th>Remarks</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($marks as $i => $m): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><strong><?= htmlspecialchars($m['student_name']) ?></strong></td>
                    <td><?= htmlspecialchars($m['subject']) ?></td>
                    <td><?= $m['mark'] ?> / <?= $m['total_mark'] ?></td>
                    <td>
                        <span class="grade-badge grade-<?= htmlspecialchars($m['grade']) ?>">
                            <?= htmlspecialchars($m['grade']) ?>
                        </span>
                    </td>
                    <td><?= $m['exam_date'] ? date('d M Y', strtotime($m['exam_date'])) : '—' ?></td>
                    <td><?= htmlspecialchars($m['remarks'] ?: '—') ?></td>
                    <td>
                        <form method="POST" onsubmit="return confirm('Delete this entry?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $m['id'] ?>">
                            <button type="submit" class="btn btn-danger">🗑</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <div class="icon">📝</div>
            <p>No marks added yet. Use the form above to add student marks.</p>
        </div>
        <?php endif; ?>
    </div>

</div>

<script>
function filterTable() {
    const nameFilter = document.getElementById('filterName').value.toLowerCase();
    const subjectFilter = document.getElementById('filterSubject').value.toLowerCase();
    const rows = document.querySelectorAll('#marksTable tbody tr');
    rows.forEach(row => {
        const name = row.cells[1].textContent.toLowerCase();
        const subject = row.cells[2].textContent.toLowerCase();
        row.style.display = (name.includes(nameFilter) && subject.includes(subjectFilter)) ? '' : 'none';
    });
}
</script>

</body>
</html>
