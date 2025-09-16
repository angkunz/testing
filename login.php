<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(is_admin() ? '/admin/dashboard.php' : '/user/dashboard.php');
}

if (is_post()) {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (login_user($email, $password)) {
        flash('success', 'ยินดีต้อนรับกลับ');
        redirect(is_admin() ? '/admin/dashboard.php' : '/user/dashboard.php');
    } else {
        flash('error', 'อีเมลหรือรหัสผ่านไม่ถูกต้อง');
    }
}

include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
?>
<main>
    <section class="form-card">
        <h2 class="section-title">เข้าสู่ระบบ KruTiw-Test</h2>
        <form method="post" autocomplete="on">
            <div>
                <label for="email">อีเมล</label>
                <input type="email" id="email" name="email" placeholder="name@example.com" required>
            </div>
            <div>
                <label for="password">รหัสผ่าน</label>
                <input type="password" id="password" name="password" placeholder="รหัสผ่าน" required>
            </div>
            <button class="button primary" type="submit">เข้าสู่ระบบ</button>
            <p>ยังไม่มีบัญชี? <a href="/register.php">สมัครใช้งาน</a></p>
        </form>
    </section>
</main>
<?php include __DIR__ . '/partials/footer.php'; ?>
