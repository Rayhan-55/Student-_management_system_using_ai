<?php
require_once '../../backend/includes/auth.php';
requireRole('teacher');

$user = getCurrentUser();
$db = getDBConnection();
$teacher_id = $user['id'];

$db->query("CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    roll_no VARCHAR(30) NOT NULL,
    class_name VARCHAR(50) NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('present', 'absent') NOT NULL DEFAULT 'present',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_teacher (teacher_id),
    INDEX idx_class (class_name),
    INDEX idx_date (attendance_date),
    INDEX idx_roll (roll_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_attendance') {
        $class_name = trim($_POST['class_name'] ?? '');
        $attendance_date = trim($_POST['attendance_date'] ?? date('Y-m-d'));
        $names = $_POST['student_name'] ?? [];
        $rolls = $_POST['roll_no'] ?? [];
        $statuses = $_POST['status'] ?? [];

        if ($class_name !== '' && !empty($names)) {
            $stmt = $db->prepare("INSERT INTO attendance (teacher_id, student_name, roll_no, class_name, attendance_date, status) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($names as $i => $name) {
                $student_name = trim($name);
                $roll_no = trim($rolls[$i] ?? '');
                $status = ($statuses[$i] ?? 'present') === 'absent' ? 'absent' : 'present';
                if ($student_name === '' || $roll_no === '') continue;
                $stmt->bind_param("isssss", $teacher_id, $student_name, $roll_no, $class_name, $attendance_date, $status);
                $stmt->execute();
            }
        }
        header('Location: attendance.php?success=1');
        exit();
    }

    if ($_POST['action'] === 'delete_entry') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM attendance WHERE id = ? AND teacher_id = ?");
        $stmt->bind_param("ii", $id, $teacher_id);
        $stmt->execute();
        header('Location: attendance.php?deleted=1');
        exit();
    }
}

$filter_class = trim($_GET['class_name'] ?? '');
$where = "WHERE teacher_id = $teacher_id";
if ($filter_class !== '') {
    $safe_class = $db->real_escape_string($filter_class);
    $where .= " AND class_name = '{$safe_class}'";
}

$summary_rows = $db->query("
    SELECT 
        student_name,
        roll_no,
        class_name,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) AS present_days,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent_days,
        COUNT(*) AS total_days,
        ROUND((SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) AS attendance_percentage
    FROM attendance
    $where
    GROUP BY student_name, roll_no, class_name
    ORDER BY class_name, roll_no, student_name
")->fetch_all(MYSQLI_ASSOC);

$recent_entries = $db->query("
    SELECT * FROM attendance
    $where
    ORDER BY attendance_date DESC, id DESC
    LIMIT 50
")->fetch_all(MYSQLI_ASSOC);

$class_options = $db->query("SELECT DISTINCT class_name FROM attendance WHERE teacher_id = $teacher_id ORDER BY class_name ASC")->fetch_all(MYSQLI_ASSOC);
$total_present = array_sum(array_map(fn($r) => (int)$r['present_days'], $summary_rows));
$total_absent = array_sum(array_map(fn($r) => (int)$r['absent_days'], $summary_rows));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Attendance - AI LMS</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
:root{--att-primary:#2563eb;--att-primary-light:#eff6ff;--att-success:#16a34a;--att-danger:#dc2626;--att-border:#e5e7eb;--att-bg:#f8fafc;--att-gray:#64748b;}
body{background:var(--att-bg);}
.page-wrap{max-width:1120px;margin:2rem auto;padding:0 1rem;}
.top-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:2rem;}
.mini{background:white;border:1px solid var(--att-border);border-radius:14px;padding:1.2rem;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,.05);}
.mini .n{font-size:1.9rem;font-weight:800;color:var(--att-primary);} .mini .l{font-size:.9rem;color:var(--att-gray);margin-top:.2rem;}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;}
.form-group{display:flex;flex-direction:column;gap:.35rem;} .form-group label{font-size:.84rem;font-weight:600;color:#334155;}
.form-group input,.form-group select{border:1px solid var(--att-border);border-radius:10px;padding:.72rem .85rem;font-size:.92rem;outline:none;background:white;}
.form-group input:focus,.form-group select:focus,.student-row input:focus,.student-row select:focus{border-color:var(--att-primary);box-shadow:0 0 0 3px rgba(37,99,235,.08);}
.student-box{border:1px solid var(--att-border);border-radius:12px;overflow:hidden;background:white;margin-bottom:1rem;}
.student-head,.student-row{display:grid;grid-template-columns:2fr 1fr 1fr 46px;gap:.75rem;align-items:center;}
.student-head{background:var(--att-primary-light);padding:.8rem 1rem;font-weight:700;font-size:.84rem;color:var(--att-primary);} .student-row{padding:.75rem 1rem;border-top:1px solid var(--att-border);}
.student-row input,.student-row select{border:1px solid var(--att-border);border-radius:8px;padding:.58rem .7rem;font-size:.9rem;}
.remove-row{background:none;border:none;color:var(--att-danger);font-size:1.15rem;cursor:pointer;}
.btn-dashed{width:100%;padding:.75rem 1rem;border:1px dashed #94a3b8;background:#f8fafc;border-radius:10px;font-weight:700;cursor:pointer;}
.btn-dashed:hover{background:#eff6ff;}
.table-wrap{overflow:auto;}
.table-clean{width:100%;border-collapse:collapse;background:white;border-radius:12px;overflow:hidden;}
.table-clean th,.table-clean td{padding:.78rem 1rem;border-bottom:1px solid #eef2f7;text-align:left;font-size:.9rem;white-space:nowrap;}
.table-clean th{background:#f8fafc;color:#475569;font-size:.82rem;}
.badge-pill{display:inline-block;padding:.26rem .7rem;border-radius:999px;font-size:.8rem;font-weight:700;}
.badge-present{background:#dcfce7;color:#166534;} .badge-absent{background:#fee2e2;color:#991b1b;}
.header-row{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;}
.alert-box{padding:.85rem 1rem;border-radius:10px;margin-bottom:1rem;font-weight:600;}
.alert-success{background:#dcfce7;border:1px solid #86efac;color:#166534;} .alert-info{background:#eff6ff;border:1px solid #93c5fd;color:#1d4ed8;}
.empty-state{text-align:center;padding:2.5rem 1rem;color:var(--att-gray);}
@media(max-width:840px){.top-grid{grid-template-columns:1fr;} .form-row{grid-template-columns:1fr;} .student-head,.student-row{grid-template-columns:2fr 1fr 1fr 38px;}}
</style>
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

<div class="page-wrap">
    <?php if (isset($_GET['success'])): ?>
        <div class="alert-box alert-success">✅ Attendance saved successfully.</div>
    <?php elseif (isset($_GET['deleted'])): ?>
        <div class="alert-box alert-info">🗑 Attendance entry deleted successfully.</div>
    <?php endif; ?>

    <div class="card">
        <div class="header-row">
            <div>
                <h1 class="card-header" style="margin-bottom:.4rem;">📅 Attendance Manager</h1>
                <p class="card-subtitle" style="margin-bottom:0;">Take attendance by class, then see total present, absent, and percentage for each student.</p>
            </div>
            <a href="dashboard.php" class="btn btn-secondary">← Back Dashboard</a>
        </div>
    </div>

    <div class="top-grid">
        <div class="mini"><div class="n"><?= count($summary_rows) ?></div><div class="l">Students in Report</div></div>
        <div class="mini"><div class="n"><?= $total_present ?></div><div class="l">Total Present Marks</div></div>
        <div class="mini"><div class="n"><?= $total_absent ?></div><div class="l">Total Absent Marks</div></div>
    </div>

    <div class="card">
        <h2 class="card-header">➕ Take Attendance</h2>
        <form method="POST">
            <input type="hidden" name="action" value="save_attendance">
            <div class="form-row">
                <div class="form-group">
                    <label>Class Name *</label>
                    <input type="text" name="class_name" placeholder="e.g. Class 10" required>
                </div>
                <div class="form-group">
                    <label>Date *</label>
                    <input type="date" name="attendance_date" value="<?= date('Y-m-d') ?>" required>
                </div>
            </div>

            <div class="student-box">
                <div class="student-head">
                    <span>Student Name</span>
                    <span>Roll No</span>
                    <span>Status</span>
                    <span></span>
                </div>
                <div id="studentList">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                    <div class="student-row">
                        <input type="text" name="student_name[]" placeholder="Student name">
                        <input type="text" name="roll_no[]" placeholder="Roll">
                        <select name="status[]">
                            <option value="present">Present</option>
                            <option value="absent">Absent</option>
                        </select>
                        <button type="button" class="remove-row" onclick="removeStudentRow(this)">✕</button>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>

            <button type="button" class="btn-dashed" onclick="addStudentRow()">＋ Add Student Row</button>
            <div style="margin-top:1rem; display:flex; gap:.75rem; flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary">💾 Save Attendance</button>
                <a href="result.php" class="btn btn-secondary">Go to Results</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="header-row" style="margin-bottom:1rem;">
            <h2 class="card-header" style="margin:0;">📊 Attendance Summary</h2>
            <form method="GET" style="display:flex; gap:.75rem; flex-wrap:wrap; align-items:end;">
                <div class="form-group" style="margin:0; min-width:220px;">
                    <label>Filter by Class</label>
                    <select name="class_name">
                        <option value="">All Classes</option>
                        <?php foreach ($class_options as $option): ?>
                            <option value="<?= htmlspecialchars($option['class_name']) ?>" <?= $filter_class === $option['class_name'] ? 'selected' : '' ?>><?= htmlspecialchars($option['class_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="attendance.php" class="btn btn-secondary btn-sm">Reset</a>
            </form>
        </div>

        <?php if (empty($summary_rows)): ?>
            <div class="empty-state">
                <div style="font-size:3rem; margin-bottom:.75rem;">🗂️</div>
                <p>No attendance summary yet. Save attendance first.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table-clean">
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Roll</th>
                            <th>Class</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Total Days</th>
                            <th>Attendance %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($summary_rows as $row): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($row['student_name']) ?></strong></td>
                            <td><?= htmlspecialchars($row['roll_no']) ?></td>
                            <td><?= htmlspecialchars($row['class_name']) ?></td>
                            <td><span class="badge-pill badge-present"><?= (int)$row['present_days'] ?></span></td>
                            <td><span class="badge-pill badge-absent"><?= (int)$row['absent_days'] ?></span></td>
                            <td><?= (int)$row['total_days'] ?></td>
                            <td><?= (float)$row['attendance_percentage'] ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2 class="card-header">🕘 Recent Attendance Entries</h2>
        <?php if (empty($recent_entries)): ?>
            <div class="empty-state">
                <div style="font-size:3rem; margin-bottom:.75rem;">📭</div>
                <p>No attendance entries found.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table-clean">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Student Name</th>
                            <th>Roll</th>
                            <th>Class</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_entries as $entry): ?>
                        <tr>
                            <td><?= htmlspecialchars($entry['attendance_date']) ?></td>
                            <td><strong><?= htmlspecialchars($entry['student_name']) ?></strong></td>
                            <td><?= htmlspecialchars($entry['roll_no']) ?></td>
                            <td><?= htmlspecialchars($entry['class_name']) ?></td>
                            <td>
                                <span class="badge-pill <?= $entry['status'] === 'present' ? 'badge-present' : 'badge-absent' ?>">
                                    <?= ucfirst(htmlspecialchars($entry['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" onsubmit="return confirm('Delete this attendance entry?')" style="margin:0;">
                                    <input type="hidden" name="action" value="delete_entry">
                                    <input type="hidden" name="id" value="<?= (int)$entry['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function addStudentRow() {
    const row = document.createElement('div');
    row.className = 'student-row';
    row.innerHTML = `
        <input type="text" name="student_name[]" placeholder="Student name">
        <input type="text" name="roll_no[]" placeholder="Roll">
        <select name="status[]">
            <option value="present">Present</option>
            <option value="absent">Absent</option>
        </select>
        <button type="button" class="remove-row" onclick="removeStudentRow(this)">✕</button>
    `;
    document.getElementById('studentList').appendChild(row);
    row.querySelector('input').focus();
}

function removeStudentRow(btn) {
    const rows = document.querySelectorAll('#studentList .student-row');
    if (rows.length > 1) btn.closest('.student-row').remove();
}
</script>
</body>
</html>
