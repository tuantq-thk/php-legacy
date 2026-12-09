<?php if (($error ?? '') !== ''): ?>
    <div class="alert alert-error" role="alert"><strong>Có một vấn đề:</strong> <?= $escape($error) ?></div>
<?php endif; ?>
<?php if (($success ?? '') !== ''): ?>
    <div class="alert alert-success" role="status"><?= $escape($success) ?></div>
<?php endif; ?>
