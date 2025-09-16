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

$sql = 'SELECT e.*, c.name AS category_name, s.name AS subject_name
    FROM exams e
    JOIN exam_categories c ON c.id = e.category_id
    LEFT JOIN exam_subjects s ON s.id = e.subject_id
    WHERE e.id = :exam_id AND e.is_open = 1 AND e.is_active = 1 AND (
        e.allow_all = 1 OR EXISTS (SELECT 1 FROM exam_assignments ea WHERE ea.exam_id = e.id AND ea.user_id = :user_id)
    )';
$stmt = $pdo->prepare($sql);
$stmt->execute([':exam_id' => $examId, ':user_id' => $user['id']]);
$exam = $stmt->fetch();
if (!$exam) {
    flash('error', 'คุณไม่มีสิทธิ์เข้าถึงการสอบนี้');
    redirect('/user/exams.php');
}

$questionStmt = $pdo->prepare('SELECT * FROM questions WHERE exam_id = :exam_id ORDER BY order_no, id');
$questionStmt->execute([':exam_id' => $examId]);
$questions = $questionStmt->fetchAll();

if (!$questions) {
    flash('error', 'ยังไม่มีการสร้างข้อสอบสำหรับชุดนี้');
    redirect('/user/exam_detail.php?exam_id=' . $examId);
}

$questionIds = array_column($questions, 'id');
$in = implode(',', array_fill(0, count($questionIds), '?'));
$optionStmt = $pdo->prepare("SELECT * FROM question_options WHERE question_id IN ($in) ORDER BY question_id, order_no");
$optionStmt->execute($questionIds);
$options = $optionStmt->fetchAll();
$optionMap = [];
foreach ($options as $option) {
    $optionMap[$option['question_id']][] = $option;
}
foreach ($questions as &$question) {
    $question['options'] = $optionMap[$question['id']] ?? [];
}
unset($question);

$result = null;

if (is_post()) {
    $answers = $_POST['answers'] ?? [];
    $score = calculate_score($questions, $answers);

    $attemptStmt = $pdo->prepare('INSERT INTO user_exam_attempts(user_id, exam_id, score, max_score, status, started_at, completed_at, duration_seconds)
        VALUES(:user_id, :exam_id, :score, :max_score, :status, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, :duration_seconds)');
    $attemptStmt->execute([
        ':user_id' => $user['id'],
        ':exam_id' => $examId,
        ':score' => $score['score'],
        ':max_score' => $score['max_score'],
        ':status' => 'completed',
        ':duration_seconds' => 0,
    ]);
    $attemptId = (int)$pdo->lastInsertId();

    $answerStmt = $pdo->prepare('INSERT INTO user_exam_answers(attempt_id, question_id, option_id, is_correct)
        VALUES(:attempt_id, :question_id, :option_id, :is_correct)');
    foreach ($score['details'] as $detail) {
        $answerStmt->execute([
            ':attempt_id' => $attemptId,
            ':question_id' => $detail['question_id'],
            ':option_id' => $detail['selected_option'] ?? null,
            ':is_correct' => $detail['is_correct'] ? 1 : 0,
        ]);
    }

    $result = $score;
    flash('success', 'บันทึกผลการทำข้อสอบแล้ว');
}

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/header.php';
?>
<main class="container">
    <section class="card">
        <h1><?= h($exam['title']) ?></h1>
        <p class="meta">หมวดหมู่: <?= h($exam['category_name']) ?> • วิชา: <?= h($exam['subject_name'] ?? 'ไม่ระบุ') ?> • เวลา: <?= $exam['duration_minutes'] ?: 'ไม่จำกัด' ?> นาที</p>

        <?php if ($result): ?>
            <div class="alert alert-success">คุณทำได้ <?= $result['score'] ?> / <?= $result['max_score'] ?> คะแนน (<?= $result['max_score'] > 0 ? round($result['score'] / $result['max_score'] * 100, 2) : 0 ?>%)</div>
        <?php endif; ?>

        <form method="post">
            <?php foreach ($questions as $index => $question): ?>
                <article class="exam-card" style="margin-bottom:1.5rem;">
                    <h3>ข้อที่ <?= $index + 1 ?> (<?= $question['points'] ?> คะแนน)</h3>
                    <p><?= nl2br(h($question['question_text'])) ?></p>
                    <?php foreach ($question['options'] as $option): ?>
                        <label style="display:block; margin-bottom:0.5rem;">
                            <input type="radio" name="answers[<?= (int)$question['id'] ?>]" value="<?= (int)$option['id'] ?>" required>
                            <?= h($option['option_text']) ?>
                        </label>
                    <?php endforeach; ?>
                </article>
            <?php endforeach; ?>
            <button class="button primary" type="submit">ส่งคำตอบ</button>
        </form>
    </section>

    <?php if ($result): ?>
        <section class="card" style="margin-top:2rem;">
            <h3>เฉลยและคำอธิบาย</h3>
            <?php foreach ($questions as $question):
                $detail = null;
                foreach ($result['details'] as $d) {
                    if ($d['question_id'] == $question['id']) {
                        $detail = $d;
                        break;
                    }
                }
            ?>
                <article class="exam-card" style="margin-bottom:1rem;">
                    <h4><?= h($question['question_text']) ?></h4>
                    <p>ผลลัพธ์: <?= $detail && $detail['is_correct'] ? 'ตอบถูก ✅' : 'ตอบผิด ❌' ?></p>
                    <ul>
                        <?php foreach ($question['options'] as $option): ?>
                            <li><?= $option['is_correct'] ? '✅' : '•' ?> <?= h($option['option_text']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if (!empty($question['explanation'])): ?>
                        <p><?= nl2br(h($question['explanation'])) ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
            <a class="button secondary" href="/user/history.php">ดูประวัติทั้งหมด</a>
        </section>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
