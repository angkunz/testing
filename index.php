<?php
require_once __DIR__ . '/includes/helpers.php';
$welcome = get_setting('welcome_text', 'แพลตฟอร์มฝึกทำข้อสอบออนไลน์ที่ออกแบบมาเพื่อครูและผู้เรียนยุคใหม่');
include __DIR__ . '/partials/head.php';
include __DIR__ . '/partials/header.php';
?>
<main>
    <section class="hero">
        <h1>ยกระดับการเรียนรู้ด้วยแพลตฟอร์ม <span class="badge">KruTiw-Test</span></h1>
        <p><?= h($welcome) ?></p>
        <div class="hero-actions">
            <a class="button primary" href="<?= is_logged_in() ? (is_admin() ? '/admin/dashboard.php' : '/user/exams.php') : '/register.php' ?>">
                <?= is_logged_in() ? 'เริ่มทำข้อสอบเลย' : 'สมัครใช้งานฟรี' ?>
            </a>
            <a class="button secondary" href="<?= is_logged_in() ? (is_admin() ? '/admin/users.php' : '/user/history.php') : '/login.php' ?>">
                <?= is_logged_in() ? 'ดูสถิติของฉัน' : 'เข้าสู่ระบบ' ?>
            </a>
        </div>
    </section>

    <section class="container">
        <h2 class="section-title">ทำไมต้อง KruTiw-Test?</h2>
        <div class="card-grid">
            <article class="card">
                <h3>จัดการระบบได้ครบวงจร</h3>
                <p>ผู้ดูแลสามารถตั้งค่าระบบ จัดการผู้ใช้ การสอบ และข้อสอบได้ง่าย ๆ ผ่านแดชบอร์ดเดียว</p>
            </article>
            <article class="card">
                <h3>วิเคราะห์ผลการสอบลึกซึ้ง</h3>
                <p>ติดตามความก้าวหน้า คะแนนย้อนหลัง และพัฒนาการของผู้เรียนแต่ละคนได้อย่างละเอียด</p>
            </article>
            <article class="card">
                <h3>รองรับทุกอุปกรณ์</h3>
                <p>ออกแบบด้วยแนวคิด Mobile First ใช้ได้ลื่นไหลทั้งบนคอมพิวเตอร์ แท็บเล็ต และสมาร์ตโฟน</p>
            </article>
            <article class="card">
                <h3>นำเข้าข้อสอบสะดวก</h3>
                <p>รองรับการนำเข้าข้อสอบจากไฟล์เอกสาร พร้อมจัดการตัวเลือก เฉลย และคำอธิบายอย่างครบถ้วน</p>
            </article>
        </div>
    </section>
</main>
<?php include __DIR__ . '/partials/footer.php'; ?>
