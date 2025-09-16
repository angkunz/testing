<?php
require_once __DIR__ . '/../includes/helpers.php';
require_login();
if (is_admin()) {
    redirect('/admin/dashboard.php');
}

$pdo = get_pdo();
$user = current_user();
$examId = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : 0;
if (!$examId) {
    flash('error', 'ไม่พบการสอบ');
    redirect('/user/exams.php');
}

$sql = 'SELECT e.*, c.name AS category_name, s.name AS subject_name,
    (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) AS question_count
    FROM exams e
    JOIN exam_categories c ON c.id = e.category_id
    LEFT JOIN exam_subjects s ON s.id = e.subject_id
    WHERE e.id = :exam_id AND e.is_active = 1 AND e.is_open = 1 AND (
        e.allow_all = 1 OR EXISTS (SELECT 1 FROM exam_assignments ea WHERE ea.exam_id = e.id AND ea.user_id = :user_id)
    )';
$stmt = $pdo->prepare($sql);
$stmt->execute([':exam_id' => $examId, ':user_id' => $user['id']]);
$exam = $stmt->fetch();
if (!$exam) {
    flash('error', 'คุณไม่มีสิทธิ์เข้าถึงการสอบนี้');
    redirect('/user/exams.php');
}

$attemptsStmt = $pdo->prepare('SELECT score, max_score, completed_at FROM user_exam_attempts
    WHERE exam_id = :exam_id AND user_id = :user_id AND completed_at IS NOT NULL
    ORDER BY completed_at DESC');
$attemptsStmt->execute([':exam_id' => $examId, ':user_id' => $user['id']]);
$history = $attemptsStmt->fetchAll();

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/header.php';
?>
<main class="container">
    <section class="card">
        <h1><?= h($exam['title']) ?></h1>
        <p class="meta">หมวดหมู่: <?= h($exam['category_name']) ?> • วิชา: <?= h($exam['subject_name'] ?? 'ไม่ระบุ') ?> • ชุด: <?= h($exam['set_label'] ?: 'หลัก') ?></p>
        <p><?= nl2br(h($exam['description'])) ?></p>
        <h3>คำชี้แจงก่อนสอบ</h3>
        <p><?= nl2br(h($exam['instructions'])) ?></p>
        <ul>
            <li>จำนวนคำถามทั้งหมด <?= $exam['question_count'] ?> ข้อ</li>
            <li>เวลาที่กำหนด <?= $exam['duration_minutes'] ? $exam['duration_minutes'] . ' นาที' : 'ไม่จำกัดเวลา' ?></li>
        </ul>
        <a class="button primary" href="/user/take_exam.php?exam_id=<?= $examId ?>">เริ่มทำข้อสอบ</a>
    </section>

    <section class="card" style="margin-top:2rem;">
        <h3>ประวัติการทำข้อสอบชุดนี้</h3>
        <div class="table-wrapper" style="box-shadow:none; padding:0;">
            <table>
                <thead>
                    <tr>
                        <th>ครั้งที่</th>
                        <th>คะแนน</th>
                        <th>วันที่ทำ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $index => $item): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= $item['max_score'] > 0 ? round($item['score'] / $item['max_score'] * 100, 2) . '%' : '-' ?></td>
                            <td><?= format_datetime($item['completed_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$history): ?>
                        <tr><td colspan="3">ยังไม่มีประวัติการทำข้อสอบชุดนี้</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
