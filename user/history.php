<?php
require_once __DIR__ . '/../includes/helpers.php';
require_login();
if (is_admin()) {
    redirect('/admin/dashboard.php');
}

$pdo = get_pdo();
$user = current_user();
$selectedExam = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : 0;

$examStmt = $pdo->prepare('SELECT DISTINCT e.id, e.title FROM user_exam_attempts a
    JOIN exams e ON e.id = a.exam_id
    WHERE a.user_id = :user_id ORDER BY e.title');
$examStmt->execute([':user_id' => $user['id']]);
$exams = $examStmt->fetchAll();

$params = [':user_id' => $user['id']];
$sql = 'SELECT a.*, e.title FROM user_exam_attempts a
    JOIN exams e ON e.id = a.exam_id
    WHERE a.user_id = :user_id';
if ($selectedExam) {
    $sql .= ' AND a.exam_id = :exam_id';
    $params[':exam_id'] = $selectedExam;
}
$sql .= ' ORDER BY a.completed_at DESC';
$attemptStmt = $pdo->prepare($sql);
$attemptStmt->execute($params);
$attempts = $attemptStmt->fetchAll();

$summarySql = 'SELECT e.title, AVG(CASE WHEN a.max_score > 0 THEN (a.score / a.max_score) * 100 END) AS avg_percent,
    COUNT(*) AS total_attempts
    FROM user_exam_attempts a
    JOIN exams e ON e.id = a.exam_id
    WHERE a.user_id = :user_id
    GROUP BY e.id, e.title
    ORDER BY avg_percent DESC';
$summaryStmt = $pdo->prepare($summarySql);
$summaryStmt->execute([':user_id' => $user['id']]);
$summaryRows = $summaryStmt->fetchAll();

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/header.php';
?>
<main class="container">
    <h1 class="section-title">ประวัติการทำข้อสอบ</h1>
    <form method="get" class="flex align-center" data-autosubmit style="gap:1rem; margin-bottom:1rem;">
        <label for="exam_id">เลือกการสอบ:</label>
        <select id="exam_id" name="exam_id">
            <option value="">ทั้งหมด</option>
            <?php foreach ($exams as $exam): ?>
                <option value="<?= (int)$exam['id'] ?>" <?= $selectedExam === (int)$exam['id'] ? 'selected' : '' ?>><?= h($exam['title']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <section class="card">
        <div class="table-wrapper" style="box-shadow:none; padding:0;">
            <table>
                <thead>
                    <tr>
                        <th>การสอบ</th>
                        <th>คะแนน</th>
                        <th>สถานะ</th>
                        <th>วันที่ทำ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attempts as $attempt): ?>
                        <tr>
                            <td><?= h($attempt['title']) ?></td>
                            <td><?= $attempt['max_score'] > 0 ? round($attempt['score'] / $attempt['max_score'] * 100, 2) . '%' : '-' ?></td>
                            <td><?= h($attempt['status']) ?></td>
                            <td><?= format_datetime($attempt['completed_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$attempts): ?>
                        <tr><td colspan="4">ยังไม่มีข้อมูลการทำข้อสอบ</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card" style="margin-top:2rem;">
        <h3>ภาพรวมคะแนนรายวิชา</h3>
        <canvas data-chart='<?= json_encode([
            'type' => 'bar',
            'data' => [
                'labels' => array_column($summaryRows, 'title'),
                'datasets' => [[
                    'label' => 'คะแนนเฉลี่ย (%)',
                    'data' => array_map(fn($row) => $row['avg_percent'] ? round($row['avg_percent'], 2) : 0, $summaryRows),
                    'backgroundColor' => 'rgba(59,130,246,0.3)',
                    'borderColor' => '#2563eb',
                    'borderWidth' => 1,
                ]],
            ],
            'options' => [
                'scales' => [
                    'y' => ['beginAtZero' => true, 'max' => 100],
                ],
                'plugins' => ['legend' => ['display' => false]],
            ],
        ]) ?>'></canvas>
    </section>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
