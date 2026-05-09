<?php
require_once '../../backend/includes/auth.php';
requireRole('teacher');

$user = getCurrentUser();
$db = getDBConnection();
$teacher_id = $user['id'];

$results_raw = $db->query("
    SELECT r.*,
           GROUP_CONCAT(s.subject    ORDER BY s.id SEPARATOR '||') AS subjects,
           GROUP_CONCAT(s.mark       ORDER BY s.id SEPARATOR '||') AS marks,
           GROUP_CONCAT(s.total_mark ORDER BY s.id SEPARATOR '||') AS totals,
           GROUP_CONCAT(s.grade      ORDER BY s.id SEPARATOR '||') AS grades,
           SUM(s.mark)       AS total_obtained,
           SUM(s.total_mark) AS grand_total
    FROM exam_results r
    LEFT JOIN result_subjects s ON r.id = s.result_id
    WHERE r.teacher_id = $teacher_id
    GROUP BY r.id
    ORDER BY r.class_name, r.roll_no, r.student_name
")->fetch_all(MYSQLI_ASSOC);

if (empty($results_raw)) {
    echo "<script>alert('No results to export!');window.history.back();</script>";
    exit();
}

$teacher_name = htmlspecialchars($user['full_name']);
$date = date('d F Y');

// build result cards HTML
$cards_html = '';
foreach ($results_raw as $idx => $r) {
    $subs = explode('||', $r['subjects'] ?? '');
    $mrks = explode('||', $r['marks']    ?? '');
    $tots = explode('||', $r['totals']   ?? '');
    $grds = explode('||', $r['grades']   ?? '');
    $obtained = $r['total_obtained'];
    $grand    = $r['grand_total'];
    $pct      = $grand > 0 ? round(($obtained / $grand) * 100, 1) : 0;
    $passed   = $pct >= 40;
    $status_color = $passed ? '#16a34a' : '#dc2626';
    $status_bg    = $passed ? '#dcfce7' : '#fee2e2';
    $status_text  = $passed ? 'PASS' : 'FAIL';

    $grade_colors = ['A+'=>'#16a34a','A'=>'#059669','B'=>'#2563eb','C'=>'#854d0e','D'=>'#c2410c','F'=>'#dc2626'];
    $grade_bgs    = ['A+'=>'#dcfce7','A'=>'#d1fae5','B'=>'#dbeafe','C'=>'#fef9c3','D'=>'#ffedd5','F'=>'#fee2e2'];

    $rows = '';
    foreach ($subs as $i => $sub) {
        if (!$sub) continue;
        $sm = $mrks[$i]; $st = $tots[$i]; $sg = $grds[$i];
        $sp = $st > 0 ? round(($sm/$st)*100,1) : 0;
        $gc = $grade_colors[$sg] ?? '#374151';
        $gb = $grade_bgs[$sg]    ?? '#f3f4f6';
        $bg = ($i % 2 === 0) ? '#fff' : '#f9fafb';
        $rows .= "<tr style='background:{$bg}'>
            <td style='padding:8px 12px;border-bottom:1px solid #e5e7eb;'>".($i+1)."</td>
            <td style='padding:8px 12px;border-bottom:1px solid #e5e7eb;font-weight:600;'>".htmlspecialchars($sub)."</td>
            <td style='padding:8px 12px;border-bottom:1px solid #e5e7eb;text-align:center;'>{$sm} / {$st}</td>
            <td style='padding:8px 12px;border-bottom:1px solid #e5e7eb;text-align:center;'>{$sp}%</td>
            <td style='padding:8px 12px;border-bottom:1px solid #e5e7eb;text-align:center;'>
                <span style='background:{$gb};color:{$gc};padding:2px 10px;border-radius:999px;font-weight:700;font-size:.82rem;'>{$sg}</span>
            </td>
        </tr>";
    }

    $page_break = ($idx > 0 && $idx % 3 === 0) ? 'page-break-before:always;' : '';

    $cards_html .= "
    <div style='border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;margin-bottom:1.5rem;{$page_break}'>
        <div style='background:linear-gradient(135deg,#4f46e5,#7c3aed);padding:1rem 1.5rem;display:flex;justify-content:space-between;align-items:center;'>
            <div>
                <div style='color:white;font-size:1.1rem;font-weight:700;'>👤 ".htmlspecialchars($r['student_name'])."</div>
                <div style='color:rgba(255,255,255,.8);font-size:.82rem;margin-top:.2rem;'>
                    ".($r['roll_no']    ? "Roll: {$r['roll_no']} &nbsp;|&nbsp;" : '')."
                    ".($r['class_name'] ? htmlspecialchars($r['class_name'])." &nbsp;|&nbsp;" : '')."
                    ".htmlspecialchars($r['exam_name'])."
                </div>
            </div>
            <div style='text-align:right;'>
                <div style='background:{$status_bg};color:{$status_color};padding:.3rem .9rem;border-radius:8px;font-weight:800;font-size:.9rem;'>{$status_text}</div>
                <div style='color:rgba(255,255,255,.9);font-size:.85rem;margin-top:.3rem;'>{$obtained} / {$grand} &nbsp;({$pct}%)</div>
            </div>
        </div>
        <table style='width:100%;border-collapse:collapse;font-size:.88rem;'>
            <thead>
                <tr style='background:#f3f4f6;'>
                    <th style='padding:8px 12px;text-align:left;font-weight:600;color:#374151;border-bottom:2px solid #e5e7eb;'>#</th>
                    <th style='padding:8px 12px;text-align:left;font-weight:600;color:#374151;border-bottom:2px solid #e5e7eb;'>Subject</th>
                    <th style='padding:8px 12px;text-align:center;font-weight:600;color:#374151;border-bottom:2px solid #e5e7eb;'>Mark</th>
                    <th style='padding:8px 12px;text-align:center;font-weight:600;color:#374151;border-bottom:2px solid #e5e7eb;'>Percentage</th>
                    <th style='padding:8px 12px;text-align:center;font-weight:600;color:#374151;border-bottom:2px solid #e5e7eb;'>Grade</th>
                </tr>
            </thead>
            <tbody>{$rows}</tbody>
        </table>
    </div>";
}

$total_students = count($results_raw);
$passed_count   = count(array_filter($results_raw, fn($r) => $r['grand_total'] > 0 && ($r['total_obtained']/$r['grand_total'])*100 >= 40));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Results Report - AI LMS</title>
<style>
    @media print { .no-print{display:none!important;} body{margin:0;} }
    body{font-family:'Segoe UI',Arial,sans-serif;margin:0;background:#f0f4ff;}
    .page{max-width:920px;margin:20px auto;background:white;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1);}
    .header{background:linear-gradient(135deg,#4f46e5,#7c3aed);color:white;padding:2rem 2.5rem;}
    .header h1{font-size:1.8rem;margin:0 0 .3rem;}
    .header p{opacity:.85;margin:.2rem 0;font-size:.95rem;}
    .summary{display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;padding:1.5rem 2.5rem;background:#f8faff;border-bottom:1px solid #e5e7eb;}
    .sum-card{border-radius:10px;padding:1rem;text-align:center;border:1px solid #e5e7eb;}
    .sum-card .n{font-size:1.8rem;font-weight:800;}
    .sum-card .l{font-size:.78rem;color:#6b7280;margin-top:.2rem;}
    .content{padding:1.5rem 2.5rem 2rem;}
    .footer{background:#f9fafb;border-top:1px solid #e5e7eb;padding:1.2rem 2.5rem;text-align:center;color:#9ca3af;font-size:.8rem;}
    .print-bar{max-width:920px;margin:0 auto 20px;text-align:right;padding:0 20px;}
    .print-bar button{background:linear-gradient(135deg,#4f46e5,#7c3aed);color:white;border:none;
        padding:.7rem 1.5rem;border-radius:8px;font-size:.95rem;font-weight:600;cursor:pointer;
        box-shadow:0 3px 10px rgba(79,70,229,.3);}
    .back-btn{background:white;color:#4f46e5;border:1px solid #4f46e5;padding:.7rem 1.5rem;
        border-radius:8px;font-size:.95rem;font-weight:600;cursor:pointer;margin-right:.5rem;text-decoration:none;display:inline-block;}
</style>
</head>
<body>

<div class="print-bar no-print">
    <a href="dashboard.php" class="back-btn">← Back</a>
    <button onclick="window.print()">🖨️ Print / Save PDF</button>
</div>

<div class="page">
    <div class="header">
        <h1>📊 Student Results Report</h1>
        <p>AI Learning Management System</p>
        <p>Generated on <?= $date ?> &nbsp;|&nbsp; Teacher: <?= $teacher_name ?></p>
    </div>

    <div class="summary">
        <div class="sum-card" style="background:#eef2ff;border-color:#c7d2fe;">
            <div class="n" style="color:#4f46e5;"><?= $total_students ?></div>
            <div class="l">Total Students</div>
        </div>
        <div class="sum-card" style="background:#dcfce7;border-color:#86efac;">
            <div class="n" style="color:#16a34a;"><?= $passed_count ?></div>
            <div class="l">Passed</div>
        </div>
        <div class="sum-card" style="background:#fee2e2;border-color:#fca5a5;">
            <div class="n" style="color:#dc2626;"><?= $total_students - $passed_count ?></div>
            <div class="l">Failed</div>
        </div>
        <div class="sum-card" style="background:#fef3c7;border-color:#fcd34d;">
            <div class="n" style="color:#b45309;"><?= $total_students > 0 ? round(($passed_count/$total_students)*100) : 0 ?>%</div>
            <div class="l">Pass Rate</div>
        </div>
    </div>

    <div class="content">
        <?= $cards_html ?>
    </div>

    <div class="footer">
        AI LMS — Auto-generated report &nbsp;|&nbsp; <?= $date ?> &nbsp;|&nbsp; Teacher: <?= $teacher_name ?>
    </div>
</div>

</body>
</html>
