<?php
require_once '../../backend/includes/auth.php';
requireRole('teacher');

$user = getCurrentUser();
$db = getDBConnection();
$teacher_id = $user['id'];

// Fetch marks
$result = $db->query("SELECT * FROM student_marks WHERE teacher_id=$teacher_id ORDER BY student_name, subject");
$marks = $result->fetch_all(MYSQLI_ASSOC);

if (empty($marks)) {
    echo "<script>alert('No marks to export!'); window.history.back();</script>";
    exit();
}

// Build HTML for PDF
$teacher_name = htmlspecialchars($user['full_name']);
$date = date('d F Y');
$time = date('h:i A');

$rows = '';
foreach ($marks as $i => $m) {
    $pct = ($m['total_mark'] > 0) ? round(($m['mark'] / $m['total_mark']) * 100, 1) : 0;
    $grade_colors = [
        'A+' => '#16a34a', 'A' => '#059669', 'B' => '#2563eb',
        'C' => '#854d0e', 'D' => '#c2410c', 'F' => '#dc2626'
    ];
    $grade_bgs = [
        'A+' => '#dcfce7', 'A' => '#d1fae5', 'B' => '#dbeafe',
        'C' => '#fef9c3', 'D' => '#ffedd5', 'F' => '#fee2e2'
    ];
    $gc = $grade_colors[$m['grade']] ?? '#374151';
    $gb = $grade_bgs[$m['grade']] ?? '#f3f4f6';
    $bg = ($i % 2 === 0) ? '#ffffff' : '#f9fafb';

    $rows .= "<tr style='background:{$bg}'>
        <td style='padding:10px 12px;border-bottom:1px solid #e5e7eb;'>" . ($i+1) . "</td>
        <td style='padding:10px 12px;border-bottom:1px solid #e5e7eb;font-weight:600;'>".htmlspecialchars($m['student_name'])."</td>
        <td style='padding:10px 12px;border-bottom:1px solid #e5e7eb;'>".htmlspecialchars($m['subject'])."</td>
        <td style='padding:10px 12px;border-bottom:1px solid #e5e7eb;text-align:center;'>{$m['mark']} / {$m['total_mark']}</td>
        <td style='padding:10px 12px;border-bottom:1px solid #e5e7eb;text-align:center;'>{$pct}%</td>
        <td style='padding:10px 12px;border-bottom:1px solid #e5e7eb;text-align:center;'>
            <span style='background:{$gb};color:{$gc};padding:3px 10px;border-radius:999px;font-weight:700;font-size:0.85rem;'>{$m['grade']}</span>
        </td>
        <td style='padding:10px 12px;border-bottom:1px solid #e5e7eb;'>".($m['exam_date'] ? date('d M Y', strtotime($m['exam_date'])) : '—')."</td>
        <td style='padding:10px 12px;border-bottom:1px solid #e5e7eb;color:#6b7280;font-size:0.85rem;'>".htmlspecialchars($m['remarks'] ?: '—')."</td>
    </tr>";
}

$total = count($marks);
$avg = round(array_sum(array_column($marks, 'mark')) / $total, 2);
$pass = count(array_filter($marks, fn($m) => $m['grade'] !== 'F'));
$fail = $total - $pass;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Marks Report - AI LMS</title>
<style>
    @media print {
        .no-print { display: none !important; }
        body { margin: 0; }
    }
    body { font-family: 'Segoe UI', Arial, sans-serif; margin: 0; background: #f0f4ff; }
    .page { max-width: 900px; margin: 20px auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
    
    .header {
        background: linear-gradient(135deg, #4f46e5, #7c3aed);
        color: white; padding: 2rem 2.5rem;
    }
    .header h1 { font-size: 1.8rem; margin: 0 0 0.3rem; }
    .header p { opacity: 0.85; margin: 0.2rem 0; font-size: 0.95rem; }
    
    .meta { padding: 1.5rem 2.5rem; background: #f8faff; border-bottom: 1px solid #e5e7eb; display: flex; gap: 2rem; flex-wrap: wrap; }
    .meta-item { display: flex; flex-direction: column; }
    .meta-item .label { font-size: 0.75rem; color: #6b7280; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; }
    .meta-item .value { font-size: 1.1rem; font-weight: 700; color: #1f2937; }

    .summary { display: grid; grid-template-columns: repeat(4,1fr); gap: 1rem; padding: 1.5rem 2.5rem; }
    .sum-card { border-radius: 10px; padding: 1rem; text-align: center; border: 1px solid #e5e7eb; }
    .sum-card .n { font-size: 1.8rem; font-weight: 800; }
    .sum-card .l { font-size: 0.78rem; color: #6b7280; margin-top: 0.2rem; }

    .table-wrap { padding: 0 2.5rem 2rem; }
    table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
    thead th {
        background: #4f46e5; color: white;
        padding: 11px 12px; text-align: left; font-weight: 600;
    }
    
    .footer { background: #f9fafb; border-top: 1px solid #e5e7eb; padding: 1.2rem 2.5rem; text-align: center; color: #9ca3af; font-size: 0.8rem; }

    .print-btn {
        display: block; max-width: 900px; margin: 0 auto 20px;
        text-align: right; padding: 0 20px;
    }
    .print-btn button {
        background: linear-gradient(135deg, #4f46e5, #7c3aed);
        color: white; border: none; padding: 0.7rem 1.5rem;
        border-radius: 8px; font-size: 0.95rem; font-weight: 600; cursor: pointer;
        box-shadow: 0 3px 10px rgba(79,70,229,0.3);
    }
    .print-btn button:hover { transform: translateY(-1px); }
    .back-btn {
        background: white; color: #4f46e5; border: 1px solid #4f46e5;
        padding: 0.7rem 1.5rem; border-radius: 8px; font-size: 0.95rem;
        font-weight: 600; cursor: pointer; margin-right: 0.5rem; text-decoration: none;
        display: inline-block;
    }
</style>
</head>
<body>

<div class="print-btn no-print">
    <a href="dashboard.php" class="back-btn">← Back</a>
    <button onclick="window.print()">🖨️ Print / Save PDF</button>
</div>

<div class="page">
    <div class="header">
        <h1>📊 Student Marks Report</h1>
        <p>AI Learning Management System</p>
        <p>Generated on <?= $date ?> at <?= $time ?></p>
    </div>

    <div class="meta">
        <div class="meta-item">
            <span class="label">Teacher</span>
            <span class="value"><?= $teacher_name ?></span>
        </div>
        <div class="meta-item">
            <span class="label">Report Date</span>
            <span class="value"><?= $date ?></span>
        </div>
        <div class="meta-item">
            <span class="label">Total Records</span>
            <span class="value"><?= $total ?></span>
        </div>
    </div>

    <div class="summary">
        <div class="sum-card" style="background:#eef2ff;border-color:#c7d2fe;">
            <div class="n" style="color:#4f46e5;"><?= $total ?></div>
            <div class="l">Total Entries</div>
        </div>
        <div class="sum-card" style="background:#dcfce7;border-color:#86efac;">
            <div class="n" style="color:#16a34a;"><?= $pass ?></div>
            <div class="l">Passed</div>
        </div>
        <div class="sum-card" style="background:#fee2e2;border-color:#fca5a5;">
            <div class="n" style="color:#dc2626;"><?= $fail ?></div>
            <div class="l">Failed</div>
        </div>
        <div class="sum-card" style="background:#fef3c7;border-color:#fcd34d;">
            <div class="n" style="color:#b45309;"><?= $avg ?></div>
            <div class="l">Average Mark</div>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student Name</th>
                    <th>Subject</th>
                    <th>Mark</th>
                    <th>Percentage</th>
                    <th>Grade</th>
                    <th>Exam Date</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?= $rows ?>
            </tbody>
        </table>
    </div>

    <div class="footer">
        AI LMS — Auto-generated report • <?= $date ?> • Teacher: <?= $teacher_name ?>
    </div>
</div>

</body>
</html>
