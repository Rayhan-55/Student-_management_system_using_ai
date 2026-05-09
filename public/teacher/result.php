<?php
require_once '../../backend/includes/auth.php';
requireRole('teacher');

$user = getCurrentUser();
$db = getDBConnection();
$teacher_id = $user['id'];

$db->query("CREATE TABLE IF NOT EXISTS exam_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    roll_no VARCHAR(30),
    class_name VARCHAR(50),
    exam_name VARCHAR(100) DEFAULT 'Final Exam',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$db->query("CREATE TABLE IF NOT EXISTS result_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    result_id INT NOT NULL,
    subject VARCHAR(100) NOT NULL,
    mark DECIMAL(5,2) NOT NULL,
    total_mark DECIMAL(5,2) DEFAULT 100,
    grade VARCHAR(5),
    FOREIGN KEY (result_id) REFERENCES exam_results(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

function autoGrade($mark, $total) {
    $pct = ($total > 0) ? ($mark / $total) * 100 : 0;
    if ($pct >= 80) return 'A+';
    if ($pct >= 70) return 'A';
    if ($pct >= 60) return 'B';
    if ($pct >= 50) return 'C';
    if ($pct >= 40) return 'D';
    return 'F';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_result') {
        $student_name = trim($_POST['student_name'] ?? '');
        $roll_no      = trim($_POST['roll_no'] ?? '');
        $class_name   = trim($_POST['class_name'] ?? '');
        $exam_name    = trim($_POST['exam_name'] ?? '') ?: 'Final Exam';
        $subjects     = $_POST['subject'] ?? [];
        $marks        = $_POST['mark'] ?? [];
        $totals       = $_POST['total_mark'] ?? [];

        if ($student_name !== '' && count($subjects) > 0) {
            $stmt = $db->prepare("INSERT INTO exam_results (teacher_id, student_name, roll_no, class_name, exam_name) VALUES (?,?,?,?,?)");
            $stmt->bind_param("issss", $teacher_id, $student_name, $roll_no, $class_name, $exam_name);
            $stmt->execute();
            $result_id = $db->insert_id;

            foreach ($subjects as $i => $sub) {
                $sub = trim($sub);
                if ($sub === '') continue;
                $m = isset($marks[$i]) ? floatval($marks[$i]) : 0;
                $t = isset($totals[$i]) && floatval($totals[$i]) > 0 ? floatval($totals[$i]) : 100;
                $g = autoGrade($m, $t);
                $s = $db->prepare("INSERT INTO result_subjects (result_id, subject, mark, total_mark, grade) VALUES (?,?,?,?,?)");
                $s->bind_param("isdds", $result_id, $sub, $m, $t, $g);
                $s->execute();
            }
        }
        header("Location: result.php?success=1");
        exit();
    }

    if ($_POST['action'] === 'delete_result') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM exam_results WHERE id = ? AND teacher_id = ?");
        $stmt->bind_param("ii", $id, $teacher_id);
        $stmt->execute();
        header("Location: result.php?deleted=1");
        exit();
    }
}

$results_raw = $db->query("
    SELECT r.*, 
           GROUP_CONCAT(s.subject ORDER BY s.id SEPARATOR '||') AS subjects,
           GROUP_CONCAT(s.mark ORDER BY s.id SEPARATOR '||') AS marks,
           GROUP_CONCAT(s.total_mark ORDER BY s.id SEPARATOR '||') AS totals,
           GROUP_CONCAT(s.grade ORDER BY s.id SEPARATOR '||') AS grades,
           COUNT(s.id) AS subject_count,
           SUM(s.mark) AS total_obtained,
           SUM(s.total_mark) AS grand_total
    FROM exam_results r
    LEFT JOIN result_subjects s ON r.id = s.result_id
    WHERE r.teacher_id = $teacher_id
    GROUP BY r.id
    ORDER BY r.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

$total_students = count($results_raw);
$total_subjects = array_sum(array_column($results_raw, 'subject_count'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Results - AI LMS</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
:root {
    --result-primary:#4f46e5; --result-primary-light:#eef2ff;
    --result-success:#16a34a; --result-danger:#dc2626;
    --result-gray:#6b7280; --result-border:#e5e7eb; --result-bg:#f9fafb;
}
body{background:var(--result-bg);}
.page-wrap{max-width:1100px;margin:2rem auto;padding:0 1rem;}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:2rem;}
.stat-mini{background:white;border-radius:14px;padding:1.25rem;border:1px solid var(--result-border);text-align:center;box-shadow:0 2px 8px rgba(0,0,0,.05);}
.stat-mini .num{font-size:1.9rem;font-weight:800;color:var(--result-primary);}
.stat-mini .lbl{font-size:.9rem;color:var(--result-gray);margin-top:.2rem;}
.form-row{display:grid;grid-template-columns:repeat(4,1fr);gap:.9rem;margin-bottom:1rem;}
.form-group{display:flex;flex-direction:column;gap:.35rem;}
.form-group label{font-size:.84rem;font-weight:600;color:#374151;}
.form-group input{border:1px solid var(--result-border);border-radius:10px;padding:.7rem .8rem;font-size:.92rem;outline:none;}
.form-group input:focus,.subject-row input:focus{border-color:var(--result-primary);box-shadow:0 0 0 3px rgba(79,70,229,.08);}
.subject-rows{border:1px solid var(--result-border);border-radius:12px;overflow:hidden;margin-bottom:1rem;background:white;}
.subject-header,.subject-row{display:grid;grid-template-columns:2fr 1fr 1fr 44px;gap:.6rem;align-items:center;}
.subject-header{background:var(--result-primary-light);padding:.75rem 1rem;font-size:.83rem;font-weight:700;color:var(--result-primary);}
.subject-row{padding:.7rem 1rem;border-top:1px solid var(--result-border);}
.subject-row input{border:1px solid var(--result-border);border-radius:8px;padding:.55rem .65rem;font-size:.9rem;outline:none;}
.remove-row{background:none;border:none;color:var(--result-danger);font-size:1.15rem;cursor:pointer;}
.btn-add-row{width:100%;padding:.7rem 1rem;border:1px dashed #9ca3af;background:#f9fafb;border-radius:10px;font-weight:600;cursor:pointer;}
.btn-add-row:hover{background:#eef2ff;}
.result-card{border:1px solid var(--result-border);border-radius:14px;overflow:hidden;margin-bottom:1rem;background:white;}
.result-card-header{background:var(--result-primary-light);padding:1rem 1.2rem;display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap;}
.result-card-header h3{margin:0;color:#111827;font-size:1rem;}
.result-card-header span{color:var(--result-gray);font-size:.82rem;}
.summary{display:flex;gap:.6rem;flex-wrap:wrap;align-items:center;}
.summary-badge{background:white;border:1px solid var(--result-border);border-radius:999px;padding:.35rem .8rem;font-size:.82rem;font-weight:700;}
.summary-badge.pass{background:#dcfce7;color:#166534;border-color:#86efac;}
.summary-badge.fail{background:#fee2e2;color:#991b1b;border-color:#fca5a5;}
.sub-table{width:100%;border-collapse:collapse;}
.sub-table th,.sub-table td{padding:.72rem 1rem;border-bottom:1px solid #f1f5f9;text-align:left;font-size:.9rem;}
.sub-table th{background:#f8fafc;font-size:.83rem;color:#475569;}
.grade-badge{display:inline-block;padding:.22rem .65rem;border-radius:999px;font-size:.8rem;font-weight:700;}
.gA\+{background:#dcfce7;color:#166534;} .gA{background:#d1fae5;color:#047857;} .gB{background:#dbeafe;color:#1d4ed8;} .gC{background:#fef9c3;color:#854d0e;} .gD{background:#ffedd5;color:#c2410c;} .gF{background:#fee2e2;color:#b91c1c;}
.alert-box{padding:.85rem 1rem;border-radius:10px;margin-bottom:1rem;font-weight:600;}
.alert-success{background:#dcfce7;border:1px solid #86efac;color:#166534;} .alert-info{background:#eff6ff;border:1px solid #93c5fd;color:#1d4ed8;}
.header-row{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;}
.empty-state{text-align:center;padding:2.6rem 1rem;color:var(--result-gray);}
.empty-state .icon{font-size:3rem;margin-bottom:.75rem;}
@media(max-width:800px){.form-row{grid-template-columns:1fr 1fr;} .stats{grid-template-columns:1fr;} .subject-header,.subject-row{grid-template-columns:2fr 1fr 1fr 36px;}}
@media(max-width:520px){.form-row{grid-template-columns:1fr;}}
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
        <div class="alert-box alert-success">✅ Student result added successfully.</div>
    <?php elseif (isset($_GET['deleted'])): ?>
        <div class="alert-box alert-info">🗑 Result deleted successfully.</div>
    <?php endif; ?>

    <div class="card">
        <div class="header-row">
            <div>
                <h1 class="card-header" style="margin-bottom:.4rem;">📊 Student Results</h1>
                <p class="card-subtitle" style="margin-bottom:0;">Add subject-wise marks, calculate grades, and keep all results in one place.</p>
            </div>
            <?php if ($total_students > 0): ?>
                <a href="generate_pdf.php" class="btn btn-primary">📄 Download PDF</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="stats">
        <div class="stat-mini"><div class="num"><?= $total_students ?></div><div class="lbl">Total Result Cards</div></div>
        <div class="stat-mini"><div class="num"><?= $total_subjects ?></div><div class="lbl">Total Subject Entries</div></div>
        <div class="stat-mini"><div class="num"><?= count(array_unique(array_filter(array_column($results_raw, 'class_name')))) ?></div><div class="lbl">Classes</div></div>
    </div>

    <div class="card">
        <h2 class="card-header">➕ Add Student Result</h2>
        <form method="POST" id="resultForm">
            <input type="hidden" name="action" value="add_result">
            <div class="form-row">
                <div class="form-group">
                    <label>Student Name *</label>
                    <input type="text" name="student_name" placeholder="e.g. Rahim Uddin" required>
                </div>
                <div class="form-group">
                    <label>Roll No</label>
                    <input type="text" name="roll_no" placeholder="e.g. 12">
                </div>
                <div class="form-group">
                    <label>Class</label>
                    <input type="text" name="class_name" placeholder="e.g. Class 10">
                </div>
                <div class="form-group">
                    <label>Exam Name</label>
                    <input type="text" name="exam_name" placeholder="e.g. Half-Yearly" value="Final Exam">
                </div>
            </div>

            <div class="subject-rows">
                <div class="subject-header">
                    <span>Subject</span>
                    <span>Mark Obtained</span>
                    <span>Total Mark</span>
                    <span></span>
                </div>
                <div id="subjectList">
                    <?php foreach (['Bangla', 'English', 'Mathematics', 'Science', 'Social Science'] as $ds): ?>
                    <div class="subject-row">
                        <input type="text" name="subject[]" placeholder="Subject" value="<?= htmlspecialchars($ds) ?>">
                        <input type="number" name="mark[]" placeholder="0" min="0" step="0.5">
                        <input type="number" name="total_mark[]" placeholder="100" min="1" value="100">
                        <button type="button" class="remove-row" onclick="removeRow(this)">✕</button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="button" class="btn-add-row" onclick="addRow()">＋ Add Subject</button>
            <div style="margin-top:1rem; display:flex; gap:.75rem; flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary">💾 Save Result</button>
                <a href="dashboard.php" class="btn btn-secondary">← Back Dashboard</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="header-row" style="margin-bottom:1rem;">
            <h2 class="card-header" style="margin:0;">📋 All Student Results</h2>
        </div>

        <?php if (empty($results_raw)): ?>
            <div class="empty-state">
                <div class="icon">📝</div>
                <p>No results added yet. Use the form above to add the first result.</p>
            </div>
        <?php else: ?>
            <?php foreach ($results_raw as $r):
                $subs   = explode('||', $r['subjects'] ?? '');
                $mrks   = explode('||', $r['marks'] ?? '');
                $tots   = explode('||', $r['totals'] ?? '');
                $grds   = explode('||', $r['grades'] ?? '');
                $obtained = (float)($r['total_obtained'] ?? 0);
                $grand    = (float)($r['grand_total'] ?? 0);
                $pct      = $grand > 0 ? round(($obtained / $grand) * 100, 1) : 0;
                $passed   = $pct >= 40;
            ?>
            <div class="result-card">
                <div class="result-card-header">
                    <div>
                        <h3>👤 <?= htmlspecialchars($r['student_name']) ?></h3>
                        <span>
                            <?= $r['roll_no'] ? 'Roll: '.htmlspecialchars($r['roll_no']).' &nbsp;|&nbsp; ' : '' ?>
                            <?= $r['class_name'] ? htmlspecialchars($r['class_name']).' &nbsp;|&nbsp; ' : '' ?>
                            <?= htmlspecialchars($r['exam_name']) ?>
                            &nbsp;|&nbsp; <?= date('d M Y', strtotime($r['created_at'])) ?>
                        </span>
                    </div>
                    <div class="summary">
                        <span class="summary-badge">📊 <?= $obtained ?> / <?= $grand ?></span>
                        <span class="summary-badge">📈 <?= $pct ?>%</span>
                        <span class="summary-badge <?= $passed ? 'pass' : 'fail' ?>"><?= $passed ? '✅ Pass' : '❌ Fail' ?></span>
                        <form method="POST" style="margin:0;" onsubmit="return confirm('Delete this result?')">
                            <input type="hidden" name="action" value="delete_result">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </div>
                </div>
                <table class="sub-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Subject</th>
                            <th>Mark</th>
                            <th>Percentage</th>
                            <th>Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($subs as $i => $sub):
                        if (!$sub) continue;
                        $sm  = (float)($mrks[$i] ?? 0);
                        $st  = (float)($tots[$i] ?? 0);
                        $sg  = $grds[$i] ?? 'F';
                        $sp  = $st > 0 ? round(($sm / $st) * 100, 1) : 0;
                    ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><strong><?= htmlspecialchars($sub) ?></strong></td>
                            <td><?= $sm ?> / <?= $st ?></td>
                            <td><?= $sp ?>%</td>
                            <td><span class="grade-badge g<?= htmlspecialchars($sg) ?>"><?= htmlspecialchars($sg) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function addRow() {
    const row = document.createElement('div');
    row.className = 'subject-row';
    row.innerHTML = `
        <input type="text" name="subject[]" placeholder="Subject name">
        <input type="number" name="mark[]" placeholder="0" min="0" step="0.5">
        <input type="number" name="total_mark[]" placeholder="100" min="1" value="100">
        <button type="button" class="remove-row" onclick="removeRow(this)">✕</button>
    `;
    document.getElementById('subjectList').appendChild(row);
    row.querySelector('input').focus();
}

function removeRow(btn) {
    const rows = document.querySelectorAll('#subjectList .subject-row');
    if (rows.length > 1) btn.closest('.subject-row').remove();
}
</script>
</body>
</html>
