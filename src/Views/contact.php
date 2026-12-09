<section class="page-heading"><p class="eyebrow">Hỗ trợ</p><h1>Liên hệ với chúng tôi</h1><p>Gửi câu hỏi hoặc thông tin cần hỗ trợ.</p></section>
<div class="form-panel narrow-panel">
    <?php require __DIR__ . '/partials/flash.php'; ?>
    <form method="post" action="/contact">
        <input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
        <div class="field"><label for="contact-name">Tên <span aria-hidden="true">*</span></label><input id="contact-name" name="name" type="text" value="<?= $escape($name) ?>" required autocomplete="name"></div>
        <div class="field"><label for="contact-email">Email <span aria-hidden="true">*</span></label><input id="contact-email" name="email" type="email" value="<?= $escape($email) ?>" required autocomplete="email"></div>
        <div class="field"><label for="contact-message">Lời nhắn <span aria-hidden="true">*</span></label><textarea id="contact-message" name="message" rows="6" required><?= $escape($message) ?></textarea></div>
        <button class="button" type="submit">Gửi lời nhắn</button>
    </form>
</div>
