<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#153e5c">
    <title><?= $escape($title) ?> · <?= $escape($appName) ?></title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<a class="skip-link" href="#main-content">Đi tới nội dung chính</a>
<div class="site-shell">
    <?php require __DIR__ . '/partials/header.php'; ?>
    <main id="main-content" class="page-wrap" tabindex="-1">
        <?= $content ?>
    </main>
    <?php require __DIR__ . '/partials/footer.php'; ?>
</div>
</body>
</html>
