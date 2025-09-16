<?php
require_once __DIR__ . '/../includes/helpers.php';
require_login();
if (is_admin()) {
    redirect('/admin/dashboard.php');
}

$pdo = get_pdo();
$user = current_user();

$sql = 'SELECT e.*, c.name AS category_name, s.name AS subject_name,
    (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) AS question_count,
    (SELECT COUNT(*) FROM user_exam_attempts a WHERE a.exam_id = e.id AND a.user_id = :user_id) AS attempt_count
    FROM exams e
    JOIN exam_categories c ON c.id = e.category_id
    LEFT JOIN exam_subjects s ON s.id = e.subject_id
    WHERE e.is_active = 1 AND e.is_open = 1 AND (
        e.allow_all = 1 OR EXISTS (SELECT 1 FROM exam_assignments ea WHERE ea.exam_id = e.id AND ea.user_id = :user_id)
    )
    ORDER BY c.name, s.name, e.title';

$stmt = $pdo->prepare($sql);
$stmt->execute([':user_id' => $user['id']]);
$exams = $stmt->fetchAll();

$grouped = [];
foreach ($exams as $exam) {
    $category = $exam['category_name'];
    $subject = $exam['subject_name'] ?? 'ทั่วไป';
    $grouped[$category][$subject][] = $exam;
}

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/header.php';
?>
<main class="container">
    <h1 class="section-title">รายการการสอบที่พร้อมให้คุณทำ</h1>
    <p>การสอบถูกจัดตามหมวดหมู่ วิชา และชุดข้อสอบเพื่อให้ง่ายต่อการเลือกฝึกฝน</p>

    <?php if (!$exams): ?>
        <section class="card">
            <p>ยังไม่มีการสอบที่พร้อมให้ทำ กรุณาติดต่อผู้ดูแลระบบ</p>
        </section>
    <?php endif; ?>

    <?php foreach ($grouped as $category => $subjects): ?>
        <section class="card" style="margin-bottom:2rem;">
            <h2><?= h($category) ?></h2>
            <?php foreach ($subjects as $subject => $examList): ?>
                <h3 style="margin-top:1.5rem;">วิชา: <?= h($subject) ?></h3>
                <div class="card-grid">
                    <?php foreach ($examList as $exam): ?>
                        <article class="exam-card">
                            <h4><?= h($exam['title']) ?></h4>
                            <p class="meta">ชุด: <?= h($exam['set_label'] ?: 'หลัก') ?> • จำนวนข้อ <?= $exam['question_count'] ?> • เวลา <?= $exam['duration_minutes'] ?: 'ไม่จำกัด' ?> นาที</p>
                            <p><?= h($exam['description']) ?></p>
                            <div class="progress-bar"><span style="width: <?= min(100, ($exam['attempt_count'] > 0 ? 100 : 0)) ?>%"></span></div>
                            <a class="button primary" href="/user/exam_detail.php?exam_id=<?= (int)$exam['id'] ?>">รายละเอียด &amp; เริ่มทำ</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
