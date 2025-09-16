<?php
require_once __DIR__ . '/../includes/helpers.php';
$user = current_user();
$siteName = get_setting('site_name', APP_NAME);
?>
<header class="site-header">
    <div class="container flex between align-center">
        <a class="brand" href="<?= $user ? (is_admin() ? '/admin/dashboard.php' : '/user/dashboard.php') : '/index.php' ?>">
            <span class="brand-icon">📝</span>
            <span><?= h($siteName) ?></span>
        </a>
        <button class="nav-toggle" id="navToggle" aria-label="สลับเมนู">
            <span></span><span></span><span></span>
        </button>
        <nav class="main-nav" id="mainNav">
            <ul>
                <?php if (!$user): ?>
                    <li><a href="/index.php">หน้าแรก</a></li>
                    <li><a href="/login.php">เข้าสู่ระบบ</a></li>
                    <li><a class="highlight" href="/register.php">สมัครใช้งาน</a></li>
                <?php else: ?>
                    <?php if (is_admin()): ?>
                        <li><a href="/admin/dashboard.php">แดชบอร์ด</a></li>
                        <li><a href="/admin/users.php">ผู้ใช้</a></li>
                        <li><a href="/admin/exams.php">การสอบ</a></li>
                        <li><a href="/admin/settings.php">ตั้งค่า</a></li>
                    <?php else: ?>
                        <li><a href="/user/dashboard.php">ภาพรวม</a></li>
                        <li><a href="/user/exams.php">ทำข้อสอบ</a></li>
                        <li><a href="/user/history.php">ประวัติ</a></li>
                        <li><a href="/user/profile.php">โปรไฟล์</a></li>
                    <?php endif; ?>
                    <li class="user-menu">
                        <span class="avatar" aria-hidden="true">👤</span>
                        <span class="user-name"><?= h($user['full_name'] ?? $user['email']) ?></span>
                        <a class="logout" href="/logout.php">ออกจากระบบ</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>
<?php if ($message = flash('error')): ?>
    <div class="alert alert-error"><?= h($message) ?></div>
<?php endif; ?>
<?php if ($message = flash('success')): ?>
    <div class="alert alert-success"><?= h($message) ?></div>
<?php endif; ?>
