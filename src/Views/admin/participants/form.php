<section class="page-heading">
	<p class="eyebrow">Quản trị</p>
	<h1><?= $escape($title) ?></h1>
	<p>Cập nhật thông tin người tham gia.</p>
</section>
<div class="form-panel narrow-panel">
	<?php require __DIR__ . '/../../partials/flash.php'; ?>
	<form method="post" action="<?= $escape($action) ?>">
		<input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
		<div class="field"><label for="participant-name">Họ tên <span aria-hidden="true">*</span></label><input id="participant-name" name="name" value="<?= $escape((string) ($data['name'] ?? '')) ?>" required maxlength="120"></div>
		<div class="field"><label for="participant-email">Email <span aria-hidden="true">*</span></label><input id="participant-email" name="email" type="email" value="<?= $escape((string) ($data['email'] ?? '')) ?>" required maxlength="255"></div>
		<div class="actions"><button class="button" type="submit">Lưu thông tin</button><a class="text-link" href="/admin">Hủy</a></div>
	</form>
</div>