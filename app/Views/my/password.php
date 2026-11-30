<h2><?= h(l('button_change_password')) ?></h2>
<?php if (!empty($errors)): ?>
  <div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form action="/my/password" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label for="password"><?= h(l('field_password')) ?> <span class="required">*</span></label>
      <input type="password" name="password" id="password" required /></p>
    <p><label for="new_password"><?= h(l('field_new_password')) ?> <span class="required">*</span></label>
      <input type="password" name="new_password" id="new_password" required /></p>
    <p><label for="new_password_confirmation"><?= h(l('field_password_confirmation')) ?> <span class="required">*</span></label>
      <input type="password" name="new_password_confirmation" id="new_password_confirmation" required /></p>
  </div>
  <input type="submit" value="<?= h(l('button_apply')) ?>" />
  <a href="/my/account"><?= h(l('button_cancel')) ?></a>
</form>
