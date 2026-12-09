<section class="registration-screen" aria-labelledby="registration-title">
    <div class="registration-intro">
        <p class="eyebrow">Đăng ký tham gia</p>
        <h1 id="registration-title">Giữ chỗ của bạn trong danh sách.</h1>
        <p class="lede">Chỉ cần họ tên và email. Chúng tôi sẽ dùng thông tin này để chuẩn bị và liên hệ khi cần.</p>
    </div>
    <div class="form-panel registration-panel">
        <?php require __DIR__ . '/partials/flash.php'; ?>
        <form id="registration-form" method="post" action="/" novalidate>
            <input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
            <div class="field"><label for="registration-name">Họ tên <span aria-hidden="true">*</span></label><input id="registration-name" name="name" type="text" value="<?= $escape($data['name'] ?? '') ?>" required maxlength="120" autocomplete="name"></div>
            <div class="field"><label for="registration-email">Email <span aria-hidden="true">*</span></label><input id="registration-email" name="email" type="email" value="<?= $escape($data['email'] ?? '') ?>" required maxlength="255" autocomplete="email"></div>
            <div id="registration-status" class="form-status" role="status" aria-live="polite" aria-atomic="true"></div>
            <button class="button" type="submit">Đăng ký tham gia</button>
        </form>
        <p class="form-hint">Bằng việc đăng ký, bạn đồng ý để chúng tôi lưu thông tin tham gia của mình.</p>
    </div>
</section>
<script src="/assets/js/registration.js" defer></script>
