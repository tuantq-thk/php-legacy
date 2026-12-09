<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="/" aria-label="<?= $escape($appName) ?> - Trang chủ">
            <span class="brand-mark" aria-hidden="true">P</span>
            <span><?= $escape($appName) ?></span>
        </a>
        <nav aria-label="Điều hướng chính">
            <a class="nav-link" href="/">Đăng ký</a>
            <a class="nav-link" href="/contact">Liên hệ</a>
            <?php if (str_starts_with($currentPath, '/admin')): ?>
                <a class="nav-link" href="/admin">Quản trị</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
