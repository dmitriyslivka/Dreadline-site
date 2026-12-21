<?php if ($success = flash('success')): ?><div class="notice notice-success" role="status"><?= e($success) ?></div><?php endif; ?>
<?php if ($error = flash('error')): ?><div class="notice notice-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($info = flash('info')): ?><div class="notice notice-info" role="status"><?= e($info) ?></div><?php endif; ?>
