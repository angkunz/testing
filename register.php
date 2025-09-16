<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(is_admin() ? '/admin/dashboard.php' : '/user/dashboard.php');
}

$message = null;
if (is_post()) {
    $result = register_user($_POST);
    if ($result['success']) {
        flash('success', $result['message']);
        redirect('/login.php');
    } else {
        $message = $result['message'];
    }
}

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
?>
<main>
    <section class="form-card">
        <h2 class="section-title">สมัครใช้งาน KruTiw-Test</h2>
        <p>กรอกข้อมูลเพื่อขออนุมัติใช้งานระบบจากผู้ดูแล</p>
        <?php if ($message): ?>
            <div class="alert alert-error"><?= h($message) ?></div>
        <?php endif; ?>
        <form method="post" autocomplete="on">
            <div>
                <label for="full_name">ชื่อ-นามสกุล</label>
                <input type="text" id="full_name" name="full_name" required>
            </div>
            <div>
                <label for="email">อีเมล</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div>
                <label for="phone">เบอร์โทรศัพท์ (ไม่บังคับ)</label>
                <input type="text" id="phone" name="phone">
            </div>
            <div>
                <label for="password">รหัสผ่าน</label>
                <input type="password" id="password" name="password" minlength="6" required>
            </div>
            <button class="button primary" type="submit">ส่งคำขอสมัครใช้งาน</button>
            <p>มีบัญชีอยู่แล้ว? <a href="/login.php">เข้าสู่ระบบ</a></p>
        </form>
    </section>
</main>
<?php include __DIR__ . '/partials/footer.php'; ?>
