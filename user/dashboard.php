<?php
require_once __DIR__ . '/../includes/helpers.php';
require_login();
if (is_admin()) {
    redirect('/admin/dashboard.php');
}

$pdo = get_pdo();
$user = current_user();

$summaryStmt = $pdo->prepare('SELECT COUNT(*) AS total_attempts,
    SUM(score) AS total_score,
    SUM(max_score) AS total_max,
    AVG(CASE WHEN max_score > 0 THEN (CAST(score AS REAL) / max_score) * 100 END) AS avg_percent
    FROM user_exam_attempts WHERE user_id = :user_id');
$summaryStmt->execute([':user_id' => $user['id']]);
$summary = $summaryStmt->fetch();

$recentAttempts = $pdo->prepare('SELECT a.*, e.title FROM user_exam_attempts a
    JOIN exams e ON e.id = a.exam_id
    WHERE a.user_id = :user_id AND a.completed_at IS NOT NULL
    ORDER BY a.completed_at DESC
    LIMIT 6');
$recentAttempts->execute([':user_id' => $user['id']]);
$attemptRows = $recentAttempts->fetchAll();

$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
if ($driver === 'mysql') {
    $chartSql = "SELECT DATE_FORMAT(completed_at, '%Y-%m-%d') AS period,
        CASE WHEN max_score > 0 THEN (score / max_score) * 100 ELSE NULL END AS percent
        FROM user_exam_attempts WHERE user_id = :user_id AND completed_at IS NOT NULL
        ORDER BY completed_at DESC LIMIT 10";
} else {
    $chartSql = "SELECT strftime('%Y-%m-%d', completed_at) AS period,
        CASE WHEN max_score > 0 THEN (CAST(score AS REAL) / max_score) * 100 ELSE NULL END AS percent
        FROM user_exam_attempts WHERE user_id = :user_id AND completed_at IS NOT NULL
        ORDER BY completed_at DESC LIMIT 10";
}
$chartStmt = $pdo->prepare($chartSql);
$chartStmt->execute([':user_id' => $user['id']]);
$chartRows = array_reverse($chartStmt->fetchAll());

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/header.php';
?>
<main class="container">
    <h1 class="section-title">สวัสดี <?= h($user['full_name']) ?></h1>
    <p>ตรวจสอบความก้าวหน้าและเริ่มทำข้อสอบเพื่อพัฒนาตนเอง</p>

    <div class="stats">
        <div class="stat-card">
            <span class="label">จำนวนครั้งที่ทำข้อสอบ</span>
            <span class="value"><?= number_format($summary['total_attempts'] ?? 0) ?></span>
        </div>
        <div class="stat-card">
            <span class="label">คะแนนรวม</span>
            <span class="value"><?= number_format($summary['total_score'] ?? 0) ?> / <?= number_format($summary['total_max'] ?? 0) ?></span>
        </div>
        <div class="stat-card">
            <span class="label">คะแนนเฉลี่ย</span>
            <span class="value"><?= $summary['avg_percent'] ? round($summary['avg_percent'], 2) . '%' : '-' ?></span>
        </div>
    </div>

    <section class="grid-two" style="margin-top:2rem;">
        <div class="card">
            <h3>พัฒนาการคะแนน</h3>
            <canvas data-chart='<?= json_encode([
                'type' => 'line',
                'data' => [
                    'labels' => array_column($chartRows, 'period'),
                    'datasets' => [[
                        'label' => 'คะแนน (%)',
                        'data' => array_map(fn($row) => $row['percent'] ? round($row['percent'], 2) : null, $chartRows),
                        'borderColor' => '#22c55e',
                        'backgroundColor' => 'rgba(34,197,94,0.2)',
                        'tension' => 0.35,
                        'spanGaps' => true,
                        'fill' => true,
                    ]],
                ],
                'options' => [
                    'scales' => [
                        'y' => ['beginAtZero' => true, 'max' => 100],
                    ],
                    'plugins' => ['legend' => ['display' => false]],
                ],
            ]) ?>'></canvas>
        </div>
        <div class="card">
            <h3>เริ่มทำข้อสอบ</h3>
            <p>เลือกชุดข้อสอบเพื่อฝึกฝนได้ทันที ระบบรองรับทั้งมือถือและคอมพิวเตอร์</p>
            <a class="button primary" href="/user/exams.php">ดูรายการข้อสอบ</a>
        </div>
    </section>

    <section class="card" style="margin-top:2rem;">
        <h3>ประวัติการทำข้อสอบล่าสุด</h3>
        <div class="table-wrapper" style="box-shadow:none; padding:0;">
            <table>
                <thead>
                    <tr>
                        <th>การสอบ</th>
                        <th>คะแนน</th>
                        <th>วันที่ทำ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attemptRows as $attempt): ?>
                        <tr>
                            <td><?= h($attempt['title']) ?></td>
                            <td><?= $attempt['max_score'] > 0 ? round($attempt['score'] / $attempt['max_score'] * 100, 2) . '%' : '-' ?></td>
                            <td><?= format_datetime($attempt['completed_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$attemptRows): ?>
                        <tr><td colspan="3">ยังไม่มีประวัติการทำข้อสอบ ลองเริ่มทำข้อสอบชุดแรกดู!</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
