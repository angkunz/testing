<?php
require_once __DIR__ . '/../includes/helpers.php';
$siteName = get_setting('site_name', APP_NAME);
$heroImage = get_setting('landing_image', 'https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&w=1600&q=80');
$favicon = get_setting('app_icon', 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#2563eb">
    <title><?= h($siteName) ?> - ระบบสอบออนไลน์</title>
    <link rel="icon" href="<?= h($favicon) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= urlencode(APP_VERSION) ?>">
    <script defer src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script defer src="/assets/js/app.js?v=<?= urlencode(APP_VERSION) ?>"></script>
</head>
<body data-hero="<?= h($heroImage) ?>">
