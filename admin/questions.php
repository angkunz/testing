<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();

$pdo = get_pdo();
$examId = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : 0;
if (!$examId) {
    flash('error', 'ไม่พบการสอบที่ต้องการจัดการ');
    redirect('/admin/exams.php');
}

$stmt = $pdo->prepare('SELECT e.*, c.name AS category_name, s.name AS subject_name
    FROM exams e
    JOIN exam_categories c ON c.id = e.category_id
    LEFT JOIN exam_subjects s ON s.id = e.subject_id
    WHERE e.id = :id');
$stmt->execute([':id' => $examId]);
$exam = $stmt->fetch();

if (!$exam) {
    flash('error', 'ไม่พบการสอบที่ต้องการจัดการ');
    redirect('/admin/exams.php');
}

if (is_post()) {
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            case 'create_question':
                $stmt = $pdo->prepare('INSERT INTO questions(exam_id, question_text, explanation, points, order_no)
                    VALUES(:exam_id, :question_text, :explanation, :points, :order_no)');
                $stmt->execute([
                    ':exam_id' => $examId,
                    ':question_text' => sanitize($_POST['question_text'] ?? ''),
                    ':explanation' => sanitize($_POST['explanation'] ?? ''),
                    ':points' => (int)($_POST['points'] ?? 1),
                    ':order_no' => (int)($_POST['order_no'] ?? 0),
                ]);
                $questionId = (int)$pdo->lastInsertId();
                $correctIndex = (int)($_POST['correct_option'] ?? -1);
                $options = $_POST['options'] ?? [];
                $optionStmt = $pdo->prepare('INSERT INTO question_options(question_id, option_text, is_correct, order_no)
                    VALUES(:question_id, :option_text, :is_correct, :order_no)');
                foreach ($options as $idx => $text) {
                    $text = sanitize($text);
                    if ($text === '') {
                        continue;
                    }
                    $optionStmt->execute([
                        ':question_id' => $questionId,
                        ':option_text' => $text,
                        ':is_correct' => $idx == $correctIndex ? 1 : 0,
                        ':order_no' => $idx,
                    ]);
                }
                flash('success', 'เพิ่มข้อสอบใหม่แล้ว');
                break;
            case 'update_question':
                $questionId = (int)$_POST['question_id'];
                $stmt = $pdo->prepare('UPDATE questions SET question_text = :question_text, explanation = :explanation, points = :points, order_no = :order_no, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND exam_id = :exam_id');
                $stmt->execute([
                    ':question_text' => sanitize($_POST['question_text'] ?? ''),
                    ':explanation' => sanitize($_POST['explanation'] ?? ''),
                    ':points' => (int)($_POST['points'] ?? 1),
                    ':order_no' => (int)($_POST['order_no'] ?? 0),
                    ':id' => $questionId,
                    ':exam_id' => $examId,
                ]);
                $pdo->prepare('DELETE FROM question_options WHERE question_id = :id')->execute([':id' => $questionId]);
                $options = $_POST['options'] ?? [];
                $correctIndex = (int)($_POST['correct_option'] ?? -1);
                $optionStmt = $pdo->prepare('INSERT INTO question_options(question_id, option_text, is_correct, order_no)
                    VALUES(:question_id, :option_text, :is_correct, :order_no)');
                foreach ($options as $idx => $text) {
                    $text = sanitize($text);
                    if ($text === '') {
                        continue;
                    }
                    $optionStmt->execute([
                        ':question_id' => $questionId,
                        ':option_text' => $text,
                        ':is_correct' => $idx == $correctIndex ? 1 : 0,
                        ':order_no' => $idx,
                    ]);
                }
                flash('success', 'บันทึกข้อสอบแล้ว');
                break;
            case 'delete_question':
                $stmt = $pdo->prepare('DELETE FROM questions WHERE id = :id AND exam_id = :exam_id');
                $stmt->execute([
                    ':id' => (int)$_POST['question_id'],
                    ':exam_id' => $examId,
                ]);
                flash('success', 'ลบข้อสอบแล้ว');
                break;
            case 'import_questions':
                $raw = trim($_POST['bulk_questions'] ?? '');
                if ($raw !== '') {
                    $blocks = preg_split('/\n\s*\n/', $raw);
                    $insertQuestion = $pdo->prepare('INSERT INTO questions(exam_id, question_text, explanation, points, order_no) VALUES(:exam_id, :question_text, :explanation, :points, :order_no)');
                    $insertOption = $pdo->prepare('INSERT INTO question_options(question_id, option_text, is_correct, order_no) VALUES(:question_id, :option_text, :is_correct, :order_no)');
                    $orderCounterStmt = $pdo->prepare('SELECT COALESCE(MAX(order_no),0) FROM questions WHERE exam_id = :exam_id');
                    $orderCounterStmt->execute([':exam_id' => $examId]);
                    $orderCounter = (int)$orderCounterStmt->fetchColumn();
                    foreach ($blocks as $block) {
                        $lines = array_values(array_filter(array_map('trim', explode("\n", $block))));
                        if (!$lines) {
                            continue;
                        }
                        $questionText = array_shift($lines);
                        $explanation = '';
                        $options = [];
                        $correctIndex = null;
                        foreach ($lines as $line) {
                            if (stripos($line, 'เฉลย:') === 0 || stripos($line, 'Explanation:') === 0) {
                                $explanation = trim(preg_replace('/^([^:]+):/u', '', $line));
                                continue;
                            }
                            $isCorrect = false;
                            if (mb_strpos($line, '*') === 0) {
                                $isCorrect = true;
                                $line = ltrim($line, '* ');
                            }
                            $options[] = ['text' => $line, 'correct' => $isCorrect];
                        }
                        if (!$options) {
                            continue;
                        }
                        $insertQuestion->execute([
                            ':exam_id' => $examId,
                            ':question_text' => $questionText,
                            ':explanation' => $explanation,
                            ':points' => 1,
                            ':order_no' => ++$orderCounter,
                        ]);
                        $newQuestionId = (int)$pdo->lastInsertId();
                        foreach ($options as $idx => $option) {
                            $insertOption->execute([
                                ':question_id' => $newQuestionId,
                                ':option_text' => $option['text'],
                                ':is_correct' => $option['correct'] ? 1 : 0,
                                ':order_no' => $idx,
                            ]);
                        }
                    }
                    flash('success', 'นำเข้าข้อสอบเรียบร้อยแล้ว');
                }
                break;
        }
    } catch (PDOException $e) {
        flash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    }
    redirect('/admin/questions.php?exam_id=' . $examId);
}

$questionStmt = $pdo->prepare('SELECT q.*, COUNT(o.id) AS option_count
    FROM questions q
    LEFT JOIN question_options o ON o.question_id = q.id
    WHERE q.exam_id = :exam_id
    GROUP BY q.id
    ORDER BY q.order_no, q.id');
$questionStmt->execute([':exam_id' => $examId]);
$questions = $questionStmt->fetchAll();

$questionOptions = [];
if ($questions) {
    $ids = array_column($questions, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $optStmt = $pdo->prepare("SELECT * FROM question_options WHERE question_id IN ($in) ORDER BY question_id, order_no");
    $optStmt->execute($ids);
    foreach ($optStmt->fetchAll() as $opt) {
        $questionOptions[$opt['question_id']][] = $opt;
    }
}

$editQuestion = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare('SELECT * FROM questions WHERE id = :id AND exam_id = :exam_id');
    $stmt->execute([':id' => $editId, ':exam_id' => $examId]);
    $editQuestion = $stmt->fetch();
    if ($editQuestion) {
        $editOptions = $pdo->prepare('SELECT * FROM question_options WHERE question_id = :id ORDER BY order_no');
        $editOptions->execute([':id' => $editId]);
        $editQuestion['options'] = $editOptions->fetchAll();
    }
}

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/header.php';
?>
<main class="container">
    <h1 class="section-title">จัดการข้อสอบ: <?= h($exam['title']) ?></h1>
    <p>หมวดหมู่: <?= h($exam['category_name']) ?> • วิชา: <?= h($exam['subject_name'] ?? 'ไม่ระบุ') ?></p>

    <section class="card">
        <h3><?= $editQuestion ? 'แก้ไขข้อสอบ' : 'เพิ่มข้อสอบใหม่' ?></h3>
        <form method="post">
            <input type="hidden" name="action" value="<?= $editQuestion ? 'update_question' : 'create_question' ?>">
            <?php if ($editQuestion): ?>
                <input type="hidden" name="question_id" value="<?= (int)$editQuestion['id'] ?>">
            <?php endif; ?>
            <div>
                <label for="question_text">โจทย์คำถาม</label>
                <textarea id="question_text" name="question_text" required><?= h($editQuestion['question_text'] ?? '') ?></textarea>
            </div>
            <div class="grid-two">
                <div>
                    <label for="points">คะแนนของข้อ</label>
                    <input type="number" id="points" name="points" min="1" value="<?= h($editQuestion['points'] ?? 1) ?>">
                </div>
                <div>
                    <label for="order_no">ลำดับ</label>
                    <input type="number" id="order_no" name="order_no" min="0" value="<?= h($editQuestion['order_no'] ?? 0) ?>">
                </div>
            </div>
            <div>
                <label for="explanation">คำอธิบายหลังเฉลย</label>
                <textarea id="explanation" name="explanation"><?= h($editQuestion['explanation'] ?? '') ?></textarea>
            </div>
            <fieldset>
                <legend>ตัวเลือกคำตอบ</legend>
                <?php
                $existingOptions = $editQuestion['options'] ?? [];
                $totalOptions = max(4, count($existingOptions));
                for ($i = 0; $i < $totalOptions; $i++):
                    $option = $existingOptions[$i] ?? ['option_text' => '', 'is_correct' => 0];
                ?>
                    <div class="flex align-center" style="gap:0.75rem; margin-bottom:0.75rem;">
                        <input type="radio" name="correct_option" value="<?= $i ?>" <?= $option['is_correct'] ? 'checked' : '' ?> required>
                        <input type="text" name="options[<?= $i ?>]" value="<?= h($option['option_text']) ?>" placeholder="ตัวเลือกที่ <?= $i + 1 ?>" style="flex:1;">
                    </div>
                <?php endfor; ?>
            </fieldset>
            <button class="button primary" type="submit"><?= $editQuestion ? 'บันทึกข้อสอบ' : 'เพิ่มข้อสอบ' ?></button>
            <?php if ($editQuestion): ?>
                <a class="button secondary" href="/admin/questions.php?exam_id=<?= $examId ?>">ยกเลิก</a>
            <?php endif; ?>
        </form>
    </section>

    <section class="card" style="margin-top:2rem;">
        <h3>นำเข้าข้อสอบจากเอกสาร</h3>
        <p>วางเนื้อหาตามรูปแบบตัวอย่าง: บรรทัดแรกเป็นคำถาม, ตัวเลือกขึ้นต้นด้วยเครื่องหมาย <code>*</code> หากเป็นคำตอบที่ถูกต้อง และวรรคใหม่เพื่อแยกแต่ละข้อ</p>
        <form method="post">
            <input type="hidden" name="action" value="import_questions">
            <textarea name="bulk_questions" rows="8" placeholder="ตัวอย่าง:\nจงหาคำตอบของ 2+2 คืออะไร?\n*4\n3\n5\nเฉลย: 2+2 เท่ากับ 4\n\nเมืองหลวงของประเทศไทยคือที่ใด?\nเชียงใหม่\nขอนแก่น\n*กรุงเทพมหานคร\nโคราช"></textarea>
            <button class="button secondary" type="submit">นำเข้าข้อสอบ</button>
        </form>
    </section>

    <section class="card" style="margin-top:2rem;">
        <h3>รายการข้อสอบ (<?= count($questions) ?> ข้อ)</h3>
        <div class="table-wrapper" style="box-shadow:none; padding:0;">
            <table>
                <thead>
                    <tr>
                        <th>ลำดับ</th>
                        <th>โจทย์</th>
                        <th>ตัวเลือก</th>
                        <th>คะแนน</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($questions as $question): ?>
                        <tr>
                            <td><?= (int)$question['order_no'] ?></td>
                            <td><?= h($question['question_text']) ?></td>
                            <td>
                                <?php foreach ($questionOptions[$question['id']] ?? [] as $option): ?>
                                    <div><?= $option['is_correct'] ? '✅' : '•' ?> <?= h($option['option_text']) ?></div>
                                <?php endforeach; ?>
                            </td>
                            <td><?= (int)$question['points'] ?></td>
                            <td>
                                <div class="actions">
                                    <a class="button secondary" href="/admin/questions.php?exam_id=<?= $examId ?>&edit=<?= (int)$question['id'] ?>">แก้ไข</a>
                                    <form method="post" onsubmit="return confirm('ลบข้อสอบนี้?');">
                                        <input type="hidden" name="action" value="delete_question">
                                        <input type="hidden" name="question_id" value="<?= (int)$question['id'] ?>">
                                        <button class="button" style="background:rgba(220,38,38,0.15);color:#b91c1c;" type="submit">ลบ</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
