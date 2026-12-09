<section class="page-heading auth-panel">
	<p class="eyebrow">Khu vực quản trị</p>
	<h1>Đăng nhập</h1>
	<p>Đăng nhập để quản lý danh sách người tham gia.</p>
</section>
<div class="form-panel auth-panel">
	<?php require __DIR__ . '/../partials/flash.php'; ?>
	<form method="post" action="/admin/login">
		<input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
		<div class="field"><label for="admin-username">Tên đăng nhập</label><input id="admin-username" name="username" value="<?= $escape($username ?? '') ?>" required autocomplete="username"></div>
		<div class="field"><label for="admin-password">Mật khẩu</label><input id="admin-password" name="password" type="password" required autocomplete="current-password"></div>
		<button class="button" type="submit">Đăng nhập</button>
	</form>
</div>