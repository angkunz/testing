<?php
require_once __DIR__ . '/includes/auth.php';
logout_user();
flash('success', 'ออกจากระบบเรียบร้อยแล้ว');
redirect('/index.php');
