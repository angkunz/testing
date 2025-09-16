<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();

$pdo = get_pdo();

if (is_post()) {
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            case 'create_category':
                $stmt = $pdo->prepare('INSERT INTO exam_categories(name, description) VALUES(:name, :description)');
                $stmt->execute([
                    ':name' => sanitize($_POST['name'] ?? ''),
                    ':description' => sanitize($_POST['description'] ?? ''),
                ]);
                flash('success', 'เพิ่มหมวดหมู่เรียบร้อยแล้ว');
                break;
            case 'update_category':
                $stmt = $pdo->prepare('UPDATE exam_categories SET name = :name, description = :description WHERE id = :id');
                $stmt->execute([
                    ':name' => sanitize($_POST['name'] ?? ''),
                    ':description' => sanitize($_POST['description'] ?? ''),
                    ':id' => (int)$_POST['category_id'],
                ]);
                flash('success', 'แก้ไขหมวดหมู่เรียบร้อยแล้ว');
                break;
            case 'delete_category':
                $stmt = $pdo->prepare('DELETE FROM exam_categories WHERE id = :id');
                $stmt->execute([':id' => (int)$_POST['category_id']]);
                flash('success', 'ลบหมวดหมู่แล้ว');
                break;
            case 'create_subject':
                $stmt = $pdo->prepare('INSERT INTO exam_subjects(category_id, name, description) VALUES(:category_id, :name, :description)');
                $stmt->execute([
                    ':category_id' => (int)$_POST['category_id'],
                    ':name' => sanitize($_POST['name'] ?? ''),
                    ':description' => sanitize($_POST['description'] ?? ''),
                ]);
                flash('success', 'เพิ่มวิชาเรียบร้อยแล้ว');
                break;
            case 'update_subject':
                $stmt = $pdo->prepare('UPDATE exam_subjects SET category_id = :category_id, name = :name, description = :description WHERE id = :id');
                $stmt->execute([
                    ':category_id' => (int)$_POST['category_id'],
                    ':name' => sanitize($_POST['name'] ?? ''),
                    ':description' => sanitize($_POST['description'] ?? ''),
                    ':id' => (int)$_POST['subject_id'],
                ]);
                flash('success', 'บันทึกวิชาแล้ว');
                break;
            case 'delete_subject':
                $stmt = $pdo->prepare('DELETE FROM exam_subjects WHERE id = :id');
                $stmt->execute([':id' => (int)$_POST['subject_id']]);
                flash('success', 'ลบวิชาแล้ว');
                break;
            case 'create_exam':
                $stmt = $pdo->prepare('INSERT INTO exams(category_id, subject_id, title, set_label, description, instructions, duration_minutes, is_open, is_active, allow_all)
                    VALUES(:category_id, :subject_id, :title, :set_label, :description, :instructions, :duration_minutes, :is_open, :is_active, :allow_all)');
                $stmt->execute([
                    ':category_id' => (int)$_POST['category_id'],
                    ':subject_id' => !empty($_POST['subject_id']) ? (int)$_POST['subject_id'] : null,
                    ':title' => sanitize($_POST['title'] ?? ''),
                    ':set_label' => sanitize($_POST['set_label'] ?? ''),
                    ':description' => sanitize($_POST['description'] ?? ''),
                    ':instructions' => sanitize($_POST['instructions'] ?? ''),
                    ':duration_minutes' => (int)($_POST['duration_minutes'] ?? 0),
                    ':is_open' => isset($_POST['is_open']) ? 1 : 0,
                    ':is_active' => isset($_POST['is_active']) ? 1 : 0,
                    ':allow_all' => isset($_POST['allow_all']) ? 1 : 0,
                ]);
                flash('success', 'สร้างการสอบใหม่เรียบร้อยแล้ว');
                break;
            case 'update_exam':
                $stmt = $pdo->prepare('UPDATE exams SET category_id = :category_id, subject_id = :subject_id, title = :title, set_label = :set_label, description = :description, instructions = :instructions, duration_minutes = :duration_minutes, is_open = :is_open, is_active = :is_active, allow_all = :allow_all, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
                $stmt->execute([
                    ':category_id' => (int)$_POST['category_id'],
                    ':subject_id' => !empty($_POST['subject_id']) ? (int)$_POST['subject_id'] : null,
                    ':title' => sanitize($_POST['title'] ?? ''),
                    ':set_label' => sanitize($_POST['set_label'] ?? ''),
                    ':description' => sanitize($_POST['description'] ?? ''),
                    ':instructions' => sanitize($_POST['instructions'] ?? ''),
                    ':duration_minutes' => (int)($_POST['duration_minutes'] ?? 0),
                    ':is_open' => isset($_POST['is_open']) ? 1 : 0,
                    ':is_active' => isset($_POST['is_active']) ? 1 : 0,
                    ':allow_all' => isset($_POST['allow_all']) ? 1 : 0,
                    ':id' => (int)$_POST['exam_id'],
                ]);
                flash('success', 'บันทึกข้อมูลการสอบแล้ว');
                break;
            case 'delete_exam':
                $stmt = $pdo->prepare('DELETE FROM exams WHERE id = :id');
                $stmt->execute([':id' => (int)$_POST['exam_id']]);
                flash('success', 'ลบการสอบแล้ว');
                break;
        }
    } catch (PDOException $e) {
        flash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    }
    redirect('/admin/exams.php');
}

$categories = $pdo->query('SELECT * FROM exam_categories ORDER BY name')->fetchAll();
$subjects = $pdo->query('SELECT s.*, c.name AS category_name FROM exam_subjects s JOIN exam_categories c ON c.id = s.category_id ORDER BY c.name, s.name')->fetchAll();
$exams = $pdo->query('SELECT e.*, c.name AS category_name, s.name AS subject_name,
    (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) AS question_count
    FROM exams e
    JOIN exam_categories c ON c.id = e.category_id
    LEFT JOIN exam_subjects s ON s.id = e.subject_id
    ORDER BY c.name, s.name, e.title')->fetchAll();

$editExam = null;
if (isset($_GET['edit_exam'])) {
    $stmt = $pdo->prepare('SELECT * FROM exams WHERE id = :id');
    $stmt->execute([':id' => (int)$_GET['edit_exam']]);
    $editExam = $stmt->fetch();
}

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/header.php';
?>
<main class="container">
    <h1 class="section-title">จัดการการสอบ</h1>
    <div class="card-grid">
        <section class="card">
            <h3><?= $editExam ? 'แก้ไขการสอบ' : 'สร้างการสอบใหม่' ?></h3>
            <form method="post">
                <input type="hidden" name="action" value="<?= $editExam ? 'update_exam' : 'create_exam' ?>">
                <?php if ($editExam): ?>
                    <input type="hidden" name="exam_id" value="<?= (int)$editExam['id'] ?>">
                <?php endif; ?>
                <div>
                    <label for="category_id">หมวดหมู่</label>
                    <select id="category_id" name="category_id" required>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int)$category['id'] ?>" <?= $editExam && $editExam['category_id'] == $category['id'] ? 'selected' : '' ?>><?= h($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="subject_id">วิชา</label>
                    <select id="subject_id" name="subject_id">
                        <option value="">- ไม่ระบุ -</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?= (int)$subject['id'] ?>" <?= $editExam && $editExam['subject_id'] == $subject['id'] ? 'selected' : '' ?>><?= h($subject['category_name'] . ' • ' . $subject['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="title">ชื่อการสอบ</label>
                    <input type="text" id="title" name="title" value="<?= h($editExam['title'] ?? '') ?>" required>
                </div>
                <div>
                    <label for="set_label">ชื่อชุดข้อสอบ</label>
                    <input type="text" id="set_label" name="set_label" value="<?= h($editExam['set_label'] ?? '') ?>">
                </div>
                <div>
                    <label for="description">คำอธิบาย</label>
                    <textarea id="description" name="description" rows="3"><?= h($editExam['description'] ?? '') ?></textarea>
                </div>
                <div>
                    <label for="instructions">คำชี้แจงก่อนสอบ</label>
                    <textarea id="instructions" name="instructions" rows="4"><?= h($editExam['instructions'] ?? '') ?></textarea>
                </div>
                <div>
                    <label for="duration_minutes">เวลาที่ใช้ (นาที)</label>
                    <input type="number" id="duration_minutes" name="duration_minutes" min="0" value="<?= h($editExam['duration_minutes'] ?? 0) ?>">
                </div>
                <div class="flex" style="gap:1rem;">
                    <label><input type="checkbox" name="is_open" <?= !$editExam || $editExam['is_open'] ? 'checked' : '' ?>> เปิดให้ทำข้อสอบ</label>
                    <label><input type="checkbox" name="is_active" <?= !$editExam || $editExam['is_active'] ? 'checked' : '' ?>> แสดงในการสอบ</label>
                    <label><input type="checkbox" name="allow_all" <?= !$editExam || $editExam['allow_all'] ? 'checked' : '' ?>> ผู้ใช้ทุกคนมองเห็น</label>
                </div>
                <button class="button primary" type="submit"><?= $editExam ? 'บันทึกการสอบ' : 'สร้างการสอบ' ?></button>
                <?php if ($editExam): ?>
                    <a class="button secondary" href="/admin/exams.php">ยกเลิก</a>
                <?php endif; ?>
            </form>
        </section>

        <section class="card">
            <h3>หมวดหมู่ &amp; วิชา</h3>
            <div class="grid-two">
                <form method="post">
                    <input type="hidden" name="action" value="create_category">
                    <h4>เพิ่มหมวดหมู่</h4>
                    <label for="category_name">ชื่อหมวดหมู่</label>
                    <input type="text" id="category_name" name="name" required>
                    <label for="category_description">คำอธิบาย</label>
                    <textarea id="category_description" name="description"></textarea>
                    <button class="button primary" type="submit">เพิ่มหมวดหมู่</button>
                </form>
                <form method="post">
                    <input type="hidden" name="action" value="create_subject">
                    <h4>เพิ่มวิชา</h4>
                    <label for="subject_category">เลือกหมวดหมู่</label>
                    <select id="subject_category" name="category_id" required>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int)$category['id'] ?>"><?= h($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="subject_name">ชื่อวิชา</label>
                    <input type="text" id="subject_name" name="name" required>
                    <label for="subject_description">คำอธิบาย</label>
                    <textarea id="subject_description" name="description"></textarea>
                    <button class="button secondary" type="submit">เพิ่มวิชา</button>
                </form>
            </div>
            <div class="table-wrapper" style="margin-top:1.5rem;">
                <table>
                    <thead>
                        <tr>
                            <th>หมวดหมู่</th>
                            <th>วิชา</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><strong><?= h($category['name']) ?></strong></td>
                                <td>
                                    <?php foreach ($subjects as $subject): ?>
                                        <?php if ($subject['category_id'] == $category['id']): ?>
                                            <div class="flex between align-center" style="margin-bottom:0.35rem;">
                                                <span><?= h($subject['name']) ?></span>
                                                <form method="post" style="display:inline-flex; gap:0.35rem;">
                                                    <input type="hidden" name="subject_id" value="<?= (int)$subject['id'] ?>">
                                                    <input type="hidden" name="action" value="delete_subject">
                                                    <button class="button" style="background:rgba(220,38,38,0.15);color:#b91c1c;" type="submit" onclick="return confirm('ลบวิชานี้?')">ลบ</button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <form method="post" style="display:inline-flex; gap:0.35rem;">
                                        <input type="hidden" name="action" value="delete_category">
                                        <input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>">
                                        <button class="button" style="background:rgba(220,38,38,0.15);color:#b91c1c;" type="submit" onclick="return confirm('ลบหมวดหมู่นี้?')">ลบ</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="card" style="margin-top:2rem;">
        <h3>รายการการสอบทั้งหมด</h3>
        <div class="table-wrapper" style="box-shadow:none; padding:0;">
            <table>
                <thead>
                    <tr>
                        <th>ชื่อการสอบ</th>
                        <th>หมวดหมู่</th>
                        <th>วิชา</th>
                        <th>ชุด</th>
                        <th>ข้อสอบ</th>
                        <th>สถานะ</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($exams as $exam): ?>
                        <tr>
                            <td><?= h($exam['title']) ?></td>
                            <td><?= h($exam['category_name']) ?></td>
                            <td><?= h($exam['subject_name'] ?? '-') ?></td>
                            <td><?= h($exam['set_label'] ?? '-') ?></td>
                            <td><?= number_format($exam['question_count']) ?> ข้อ</td>
                            <td>
                                <span class="badge <?= $exam['is_active'] ? 'success' : 'danger' ?>"><?= $exam['is_open'] ? 'เปิด' : 'ปิด' ?></span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button secondary" href="/admin/exams.php?edit_exam=<?= (int)$exam['id'] ?>">แก้ไข</a>
                                    <a class="button primary" href="/admin/questions.php?exam_id=<?= (int)$exam['id'] ?>">จัดการข้อสอบ</a>
                                    <a class="button secondary" href="/admin/assignments.php?exam_id=<?= (int)$exam['id'] ?>">การเข้าถึง</a>
                                    <form method="post" onsubmit="return confirm('ลบการสอบนี้?');">
                                        <input type="hidden" name="action" value="delete_exam">
                                        <input type="hidden" name="exam_id" value="<?= (int)$exam['id'] ?>">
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
