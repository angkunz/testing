<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();

$pdo = get_pdo();
$current = current_user();

if (is_post()) {
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            case 'create':
                $stmt = $pdo->prepare('INSERT INTO users(email, password_hash, full_name, phone, role, status, created_at, updated_at)
                    VALUES(:email, :password_hash, :full_name, :phone, :role, :status, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)');
                $stmt->execute([
                    ':email' => strtolower(sanitize($_POST['email'] ?? '')),
                    ':password_hash' => password_hash($_POST['password'] ?? 'changeme', PASSWORD_DEFAULT),
                    ':full_name' => sanitize($_POST['full_name'] ?? ''),
                    ':phone' => sanitize($_POST['phone'] ?? ''),
                    ':role' => $_POST['role'] ?? 'student',
                    ':status' => $_POST['status'] ?? 'active',
                ]);
                flash('success', 'สร้างผู้ใช้ใหม่เรียบร้อยแล้ว');
                break;
            case 'update':
                $userId = (int)($_POST['user_id'] ?? 0);
                if ($userId) {
                    $fields = [
                        'full_name' => sanitize($_POST['full_name'] ?? ''),
                        'email' => strtolower(sanitize($_POST['email'] ?? '')),
                        'phone' => sanitize($_POST['phone'] ?? ''),
                        'role' => $_POST['role'] ?? 'student',
                        'status' => $_POST['status'] ?? 'active',
                    ];
                    if (!empty($_POST['password'])) {
                        $fields['password_hash'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    }
                    $setClauses = [];
                    $params = [];
                    foreach ($fields as $column => $value) {
                        if ($column === 'password_hash' && empty($_POST['password'])) {
                            continue;
                        }
                        $setClauses[] = "$column = :$column";
                        $params[":$column"] = $value;
                    }
                    $params[':id'] = $userId;
                    $sql = 'UPDATE users SET ' . implode(', ', $setClauses) . ', updated_at = CURRENT_TIMESTAMP WHERE id = :id';
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    if ($current['id'] === $userId) {
                        $_SESSION['user'] = array_merge($current, array_intersect_key($fields, ['full_name'=>1,'email'=>1,'phone'=>1,'role'=>1,'status'=>1]));
                    }
                    flash('success', 'บันทึกข้อมูลผู้ใช้แล้ว');
                }
                break;
            case 'approve':
                $userId = (int)($_POST['user_id'] ?? 0);
                if ($userId) {
                    $stmt = $pdo->prepare("UPDATE users SET status = 'active', updated_at = CURRENT_TIMESTAMP WHERE id = :id");
                    $stmt->execute([':id' => $userId]);
                    flash('success', 'อนุมัติผู้ใช้แล้ว');
                }
                break;
            case 'deactivate':
                $userId = (int)($_POST['user_id'] ?? 0);
                if ($userId && $userId !== $current['id']) {
                    $stmt = $pdo->prepare("UPDATE users SET status = 'disabled', updated_at = CURRENT_TIMESTAMP WHERE id = :id");
                    $stmt->execute([':id' => $userId]);
                    flash('success', 'ปิดการใช้งานผู้ใช้แล้ว');
                }
                break;
            case 'delete':
                $userId = (int)($_POST['user_id'] ?? 0);
                if ($userId && $userId !== $current['id']) {
                    $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
                    $stmt->execute([':id' => $userId]);
                    flash('success', 'ลบผู้ใช้เรียบร้อยแล้ว');
                }
                break;
        }
    } catch (PDOException $e) {
        flash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    }
    redirect('/admin/users.php');
}

$users = $pdo->query('SELECT * FROM users ORDER BY created_at DESC')->fetchAll();
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : null;
$editUser = null;
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
    $stmt->execute([':id' => $editId]);
    $editUser = $stmt->fetch();
}

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/header.php';
?>
<main class="container">
    <h1 class="section-title">จัดการผู้ใช้</h1>
    <div class="grid-two">
        <section class="card">
            <h3><?= $editUser ? 'แก้ไขข้อมูลผู้ใช้' : 'เพิ่มผู้ใช้ใหม่' ?></h3>
            <form method="post">
                <input type="hidden" name="action" value="<?= $editUser ? 'update' : 'create' ?>">
                <?php if ($editUser): ?>
                    <input type="hidden" name="user_id" value="<?= (int)$editUser['id'] ?>">
                <?php endif; ?>
                <div>
                    <label for="full_name">ชื่อ-นามสกุล</label>
                    <input type="text" id="full_name" name="full_name" value="<?= h($editUser['full_name'] ?? '') ?>" required>
                </div>
                <div>
                    <label for="email">อีเมล</label>
                    <input type="email" id="email" name="email" value="<?= h($editUser['email'] ?? '') ?>" required>
                </div>
                <div>
                    <label for="phone">เบอร์โทรศัพท์</label>
                    <input type="text" id="phone" name="phone" value="<?= h($editUser['phone'] ?? '') ?>">
                </div>
                <div>
                    <label for="role">สิทธิ์การใช้งาน</label>
                    <select id="role" name="role">
                        <option value="student" <?= isset($editUser['role']) && $editUser['role'] === 'student' ? 'selected' : '' ?>>ผู้เรียน</option>
                        <option value="admin" <?= isset($editUser['role']) && $editUser['role'] === 'admin' ? 'selected' : '' ?>>ผู้ดูแลระบบ</option>
                    </select>
                </div>
                <div>
                    <label for="status">สถานะ</label>
                    <select id="status" name="status">
                        <option value="pending" <?= isset($editUser['status']) && $editUser['status'] === 'pending' ? 'selected' : '' ?>>รออนุมัติ</option>
                        <option value="active" <?= !isset($editUser['status']) || $editUser['status'] === 'active' ? 'selected' : '' ?>>ใช้งานได้</option>
                        <option value="disabled" <?= isset($editUser['status']) && $editUser['status'] === 'disabled' ? 'selected' : '' ?>>ปิดใช้งาน</option>
                    </select>
                </div>
                <div>
                    <label for="password">รหัสผ่าน <?= $editUser ? '(เว้นว่างหากไม่เปลี่ยน)' : '' ?></label>
                    <input type="password" id="password" name="password" <?= $editUser ? '' : 'required' ?>>
                </div>
                <button class="button primary" type="submit"><?= $editUser ? 'บันทึกการแก้ไข' : 'สร้างผู้ใช้' ?></button>
                <?php if ($editUser): ?>
                    <a class="button secondary" href="/admin/users.php">ยกเลิก</a>
                <?php endif; ?>
            </form>
        </section>

        <section class="card">
            <h3>ผู้ใช้ทั้งหมด</h3>
            <div class="table-wrapper" style="box-shadow:none; padding:0;">
                <table>
                    <thead>
                        <tr>
                            <th>ชื่อ</th>
                            <th>อีเมล</th>
                            <th>สิทธิ์</th>
                            <th>สถานะ</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= h($user['full_name']) ?></td>
                                <td><?= h($user['email']) ?></td>
                                <td><?= $user['role'] === 'admin' ? 'ผู้ดูแล' : 'ผู้เรียน' ?></td>
                                <td>
                                    <span class="badge <?= $user['status'] === 'active' ? 'success' : ($user['status'] === 'pending' ? '' : 'danger') ?>">
                                        <?= $user['status'] === 'active' ? 'ใช้งานได้' : ($user['status'] === 'pending' ? 'รออนุมัติ' : 'ปิดใช้งาน') ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a class="button secondary" href="/admin/users.php?edit=<?= (int)$user['id'] ?>">แก้ไข</a>
                                        <?php if ($user['status'] === 'pending'): ?>
                                            <form method="post" style="display:inline;">
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
                                                <button class="button primary" type="submit">อนุมัติ</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($user['status'] === 'active' && $user['id'] !== $current['id']): ?>
                                            <form method="post" style="display:inline;">
                                                <input type="hidden" name="action" value="deactivate">
                                                <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
                                                <button class="button secondary" type="submit">ปิดใช้งาน</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($user['id'] !== $current['id']): ?>
                                            <form method="post" style="display:inline;" onsubmit="return confirm('ยืนยันการลบผู้ใช้นี้?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
                                                <button class="button" style="background:rgba(220,38,38,0.15);color:#b91c1c;" type="submit">ลบ</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
