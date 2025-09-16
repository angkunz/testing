<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();

$settings = [
    'site_name' => get_setting('site_name', APP_NAME),
    'welcome_text' => get_setting('welcome_text', ''),
    'landing_image' => get_setting('landing_image', ''),
    'app_icon' => get_setting('app_icon', ''),
];

if (is_post()) {
    foreach ($settings as $key => $value) {
        $newValue = sanitize($_POST[$key] ?? '');
        set_setting($key, $newValue);
        $settings[$key] = $newValue;
    }
    flash('success', 'บันทึกการตั้งค่าเรียบร้อยแล้ว');
    redirect('/admin/settings.php');
}

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/header.php';
?>
<main class="container">
    <h1 class="section-title">ตั้งค่าระบบ</h1>
    <p>กำหนดภาพลักษณ์และข้อมูลของระบบ KruTiw-Test ให้เหมาะสมกับสถาบันของคุณ</p>
    <section class="form-card" style="max-width:720px;">
        <form method="post">
            <div>
                <label for="site_name">ชื่อระบบ</label>
                <input type="text" id="site_name" name="site_name" value="<?= h($settings['site_name']) ?>" required>
            </div>
            <div>
                <label for="welcome_text">ข้อความต้อนรับหน้าแรก</label>
                <textarea id="welcome_text" name="welcome_text" rows="3"><?= h($settings['welcome_text']) ?></textarea>
            </div>
            <div>
                <label for="landing_image">ลิงก์รูปภาพหน้าแรก</label>
                <input type="text" id="landing_image" name="landing_image" placeholder="https://..." value="<?= h($settings['landing_image']) ?>">
                <small>แนะนำใช้ภาพแนวนอนที่มีความละเอียดสูง</small>
            </div>
            <div>
                <label for="app_icon">ลิงก์ไอคอนแอป</label>
                <input type="text" id="app_icon" name="app_icon" placeholder="https://..." value="<?= h($settings['app_icon']) ?>">
            </div>
            <button class="button primary" type="submit">บันทึกการตั้งค่า</button>
        </form>
    </section>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
