<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();

$pdo = get_pdo();
$examId = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : 0;
if (!$examId) {
    flash('error', 'ไม่พบการสอบที่ต้องการกำหนดสิทธิ์');
    redirect('/admin/exams.php');
}

$stmt = $pdo->prepare('SELECT e.*, c.name AS category_name, s.name AS subject_name FROM exams e
    JOIN exam_categories c ON c.id = e.category_id
    LEFT JOIN exam_subjects s ON s.id = e.subject_id
    WHERE e.id = :id');
$stmt->execute([':id' => $examId]);
$exam = $stmt->fetch();
if (!$exam) {
    flash('error', 'ไม่พบการสอบที่ต้องการกำหนดสิทธิ์');
    redirect('/admin/exams.php');
}

if (is_post()) {
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            case 'assign_user':
                $stmt = $pdo->prepare('INSERT OR IGNORE INTO exam_assignments(exam_id, user_id) VALUES(:exam_id, :user_id)');
                try {
                    $stmt->execute([':exam_id' => $examId, ':user_id' => (int)$_POST['user_id']]);
                } catch (PDOException $e) {
                    // For MySQL compatibility
                    if (stripos($e->getMessage(), 'syntax error') !== false) {
                        $stmt = $pdo->prepare('INSERT INTO exam_assignments(exam_id, user_id) VALUES(:exam_id, :user_id)
                            ON DUPLICATE KEY UPDATE assigned_at = CURRENT_TIMESTAMP');
                        $stmt->execute([':exam_id' => $examId, ':user_id' => (int)$_POST['user_id']]);
                    } else {
                        throw $e;
                    }
                }
                flash('success', 'กำหนดสิทธิ์ให้ผู้ใช้แล้ว');
                break;
            case 'remove_assignment':
                $stmt = $pdo->prepare('DELETE FROM exam_assignments WHERE id = :id');
                $stmt->execute([':id' => (int)$_POST['assignment_id']]);
                flash('success', 'ยกเลิกสิทธิ์การเข้าถึงแล้ว');
                break;
        }
    } catch (PDOException $e) {
        flash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    }
    redirect('/admin/assignments.php?exam_id=' . $examId);
}

$assignedUsers = $pdo->prepare('SELECT a.id, u.full_name, u.email, u.status, a.assigned_at
    FROM exam_assignments a
    JOIN users u ON u.id = a.user_id
    WHERE a.exam_id = :exam_id
    ORDER BY u.full_name');
$assignedUsers->execute([':exam_id' => $examId]);
$assigned = $assignedUsers->fetchAll();

$eligibleStmt = $pdo->prepare('SELECT id, full_name, email FROM users
    WHERE role = "student" AND status = "active" AND id NOT IN (SELECT user_id FROM exam_assignments WHERE exam_id = :exam_id)
    ORDER BY full_name');
$eligibleStmt->execute([':exam_id' => $examId]);
$eligibleUsers = $eligibleStmt->fetchAll();

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/header.php';
?>
<main class="container">
    <h1 class="section-title">กำหนดสิทธิ์การเข้าถึง: <?= h($exam['title']) ?></h1>
    <p>หมวดหมู่: <?= h($exam['category_name']) ?> • วิชา: <?= h($exam['subject_name'] ?? 'ไม่ระบุ') ?> • การมองเห็นทั่วไป: <?= $exam['allow_all'] ? 'ทุกคน' : 'เฉพาะที่กำหนด' ?></p>

    <section class="card">
        <h3>เพิ่มผู้ใช้ให้เข้าถึงการสอบนี้</h3>
        <?php if ($exam['allow_all']): ?>
            <p class="alert alert-success">การสอบนี้เปิดให้ผู้ใช้ทุกคนเห็นอยู่แล้ว หากต้องการจำกัดเฉพาะ ให้ยกเลิกการเลือก "ผู้ใช้ทุกคนมองเห็น" ในหน้าจัดการการสอบ</p>
        <?php endif; ?>
        <form method="post" class="flex align-center" style="gap:1rem; flex-wrap:wrap;">
            <input type="hidden" name="action" value="assign_user">
            <select name="user_id" required style="min-width:220px;">
                <option value="">เลือกผู้ใช้</option>
                <?php foreach ($eligibleUsers as $user): ?>
                    <option value="<?= (int)$user['id'] ?>"><?= h($user['full_name']) ?> (<?= h($user['email']) ?>)</option>
                <?php endforeach; ?>
            </select>
            <button class="button primary" type="submit">กำหนดสิทธิ์</button>
        </form>
        <?php if (!$eligibleUsers): ?>
            <p class="meta">ไม่มีผู้ใช้ที่ยังไม่ถูกกำหนดสิทธิ์</p>
        <?php endif; ?>
    </section>

    <section class="card" style="margin-top:2rem;">
        <h3>ผู้ใช้ที่ได้รับสิทธิ์ (<?= count($assigned) ?> คน)</h3>
        <div class="table-wrapper" style="box-shadow:none; padding:0;">
            <table>
                <thead>
                    <tr>
                        <th>ชื่อ</th>
                        <th>อีเมล</th>
                        <th>สถานะ</th>
                        <th>วันที่กำหนด</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assigned as $row): ?>
                        <tr>
                            <td><?= h($row['full_name']) ?></td>
                            <td><?= h($row['email']) ?></td>
                            <td><?= h($row['status']) ?></td>
                            <td><?= format_datetime($row['assigned_at']) ?></td>
                            <td>
                                <form method="post" onsubmit="return confirm('ยกเลิกสิทธิ์ผู้ใช้นี้?');">
                                    <input type="hidden" name="action" value="remove_assignment">
                                    <input type="hidden" name="assignment_id" value="<?= (int)$row['id'] ?>">
                                    <button class="button" style="background:rgba(220,38,38,0.15);color:#b91c1c;" type="submit">ลบ</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$assigned): ?>
                        <tr><td colspan="5">ยังไม่มีการกำหนดสิทธิ์เฉพาะบุคคล</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
