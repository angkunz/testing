<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();

$pdo = get_pdo();
$counts = [
    'users' => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'pending_users' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn(),
    'exams' => (int)$pdo->query("SELECT COUNT(*) FROM exams")->fetchColumn(),
    'questions' => (int)$pdo->query("SELECT COUNT(*) FROM questions")->fetchColumn(),
    'attempts' => (int)$pdo->query("SELECT COUNT(*) FROM user_exam_attempts")->fetchColumn(),
];

$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
if ($driver === 'mysql') {
    $chartSql = "SELECT DATE_FORMAT(completed_at, '%Y-%m') AS period, 
        COUNT(*) AS total_attempts,
        AVG(CASE WHEN max_score > 0 THEN (score / max_score) * 100 ELSE NULL END) AS avg_score
        FROM user_exam_attempts
        WHERE completed_at IS NOT NULL
        GROUP BY period
        ORDER BY period DESC
        LIMIT 6";
} else {
    $chartSql = "SELECT strftime('%Y-%m', completed_at) AS period,
        COUNT(*) AS total_attempts,
        AVG(CASE WHEN max_score > 0 THEN (CAST(score AS REAL) / max_score) * 100 ELSE NULL END) AS avg_score
        FROM user_exam_attempts
        WHERE completed_at IS NOT NULL
        GROUP BY period
        ORDER BY period DESC
        LIMIT 6";
}
$progressRows = array_reverse($pdo->query($chartSql)->fetchAll());

$recentUsers = $pdo->query("SELECT id, full_name, email, status, created_at FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();

$recentAttempts = $pdo->query("SELECT a.id, u.full_name, e.title, a.score, a.max_score, a.completed_at
    FROM user_exam_attempts a
    JOIN users u ON u.id = a.user_id
    JOIN exams e ON e.id = a.exam_id
    WHERE a.completed_at IS NOT NULL
    ORDER BY a.completed_at DESC
    LIMIT 8")->fetchAll();

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/header.php';
?>
<main class="container">
    <h1 class="section-title">แดชบอร์ดผู้ดูแลระบบ</h1>
    <div class="stats">
        <div class="stat-card">
            <span class="label">ผู้ใช้ทั้งหมด</span>
            <span class="value"><?= number_format($counts['users']) ?></span>
            <span class="meta">รออนุมัติ <?= number_format($counts['pending_users']) ?> คน</span>
        </div>
        <div class="stat-card">
            <span class="label">จำนวนการสอบ</span>
            <span class="value"><?= number_format($counts['exams']) ?></span>
            <span class="meta">ข้อสอบทั้งหมด <?= number_format($counts['questions']) ?> ข้อ</span>
        </div>
        <div class="stat-card">
            <span class="label">การทดสอบ</span>
            <span class="value"><?= number_format($counts['attempts']) ?></span>
            <span class="meta">ความเคลื่อนไหวในระบบ</span>
        </div>
    </div>

    <section class="grid-two" style="margin-top:2.5rem;">
        <div class="card">
            <h3>แนวโน้มคะแนนเฉลี่ย</h3>
            <canvas data-chart='<?= json_encode([
                'type' => 'line',
                'data' => [
                    'labels' => array_column($progressRows, 'period'),
                    'datasets' => [[
                        'label' => 'คะแนนเฉลี่ย (%)',
                        'data' => array_map(fn($row) => round($row['avg_score'] ?? 0, 2), $progressRows),
                        'borderColor' => '#2563eb',
                        'backgroundColor' => 'rgba(37,99,235,0.15)',
                        'tension' => 0.35,
                        'fill' => true,
                    ]],
                ],
                'options' => [
                    'scales' => [
                        'y' => [
                            'beginAtZero' => true,
                            'max' => 100,
                        ],
                    ],
                    'plugins' => [
                        'legend' => ['display' => false],
                    ],
                ],
            ]) ?>'></canvas>
        </div>
        <div class="card">
            <h3>ผู้ใช้ใหม่ล่าสุด</h3>
            <ul>
                <?php foreach ($recentUsers as $user): ?>
                    <li style="margin-bottom:0.75rem;">
                        <strong><?= h($user['full_name']) ?></strong>
                        <div class="meta"><?= h($user['email']) ?> • <?= format_datetime($user['created_at']) ?></div>
                        <span class="badge <?= $user['status'] === 'active' ? 'success' : 'danger' ?>">
                            <?= $user['status'] === 'active' ? 'ใช้งานได้' : 'รออนุมัติ' ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <section style="margin-top:2.5rem;">
        <h3 class="section-title">ประวัติการทดสอบล่าสุด</h3>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ผู้ใช้</th>
                        <th>การสอบ</th>
                        <th>คะแนน</th>
                        <th>เวลาส่ง</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentAttempts as $attempt): ?>
                        <tr>
                            <td><?= h($attempt['full_name']) ?></td>
                            <td><?= h($attempt['title']) ?></td>
                            <td><?= $attempt['max_score'] > 0 ? round($attempt['score'] / $attempt['max_score'] * 100, 2) . '%' : '-' ?></td>
                            <td><?= format_datetime($attempt['completed_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recentAttempts): ?>
                        <tr><td colspan="4">ยังไม่มีข้อมูลการทำข้อสอบ</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
