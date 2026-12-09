<div class="admin-heading">
	<div>
		<p class="eyebrow">Quản trị</p>
		<h1>Người tham gia</h1>
	</div><a class="button" href="/admin/participants/create">Thêm người tham gia</a>
</div>
<div class="table-panel">
	<?php if ($participants === []): ?><p class="empty-state">Chưa có ai đăng ký. Bạn có thể thêm người tham gia thủ công.</p><?php else: ?>
		<div class="table-wrap">
			<table class="data-table">
				<caption class="visually-hidden">Danh sách người tham gia</caption>
				<thead>
					<tr>
						<th>Họ tên</th>
						<th>Email</th>
						<th>Thao tác</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($participants as $participant): ?><tr>
							<td data-label="Họ tên"><?= $escape($participant['name']) ?></td>
							<td data-label="Email"><?= $escape($participant['email']) ?></td>
							<td data-label="Thao tác">
								<div class="table-actions"><a href="/admin/participants/edit?id=<?= (int) $participant['id'] ?>">Sửa</a>
									<form method="post" action="/admin/participants/delete"><input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>"><input type="hidden" name="id" value="<?= (int) $participant['id'] ?>"><button class="button-link" type="submit" onclick="return confirm('Xóa người tham gia này?')">Xóa</button></form>
								</div>
							</td>
						</tr><?php endforeach; ?></tbody>
			</table>
		</div>
	<?php endif; ?>
</div>