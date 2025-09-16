<?php
require_once __DIR__ . '/../includes/helpers.php';
require_login();
if (is_admin()) {
    redirect('/admin/dashboard.php');
}

$pdo = get_pdo();
$user = current_user();

if (is_post()) {
    $fullName = sanitize($_POST['full_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $bio = sanitize($_POST['bio'] ?? '');
    $avatar = sanitize($_POST['avatar_url'] ?? '');
    $password = $_POST['password'] ?? '';

    $fields = [
        'full_name' => $fullName,
        'phone' => $phone,
        'bio' => $bio,
        'avatar_url' => $avatar,
    ];
    $setParts = [];
    $params = [];
    foreach ($fields as $key => $value) {
        $setParts[] = "$key = :$key";
        $params[":$key"] = $value;
    }
    if ($password !== '') {
        $setParts[] = 'password_hash = :password_hash';
        $params[':password_hash'] = password_hash($password, PASSWORD_DEFAULT);
    }
    $params[':id'] = $user['id'];
    $sql = 'UPDATE users SET ' . implode(', ', $setParts) . ', updated_at = CURRENT_TIMESTAMP WHERE id = :id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $_SESSION['user'] = array_merge($user, $fields);
    flash('success', 'อัปเดตโปรไฟล์เรียบร้อยแล้ว');
    redirect('/user/profile.php');
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute([':id' => $user['id']]);
$profile = $stmt->fetch();

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/header.php';
?>
<main class="container">
    <section class="card" style="max-width:640px; margin:0 auto;">
        <h1 class="section-title">โปรไฟล์ของฉัน</h1>
        <form method="post">
            <div>
                <label for="full_name">ชื่อ-นามสกุล</label>
                <input type="text" id="full_name" name="full_name" value="<?= h($profile['full_name']) ?>" required>
            </div>
            <div>
                <label for="phone">เบอร์โทรศัพท์</label>
                <input type="text" id="phone" name="phone" value="<?= h($profile['phone']) ?>">
            </div>
            <div>
                <label for="avatar_url">ลิงก์รูปโปรไฟล์ (ถ้ามี)</label>
                <input type="text" id="avatar_url" name="avatar_url" value="<?= h($profile['avatar_url']) ?>">
            </div>
            <div>
                <label for="bio">แนะนำตัว</label>
                <textarea id="bio" name="bio" rows="4"><?= h($profile['bio']) ?></textarea>
            </div>
            <div>
                <label for="password">รหัสผ่านใหม่ (ถ้าต้องการเปลี่ยน)</label>
                <input type="password" id="password" name="password" minlength="6">
            </div>
            <button class="button primary" type="submit">บันทึกการเปลี่ยนแปลง</button>
        </form>
    </section>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
