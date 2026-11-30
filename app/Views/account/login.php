<div id="login-form">
  <?php if (!empty($error)): ?>
    <div class="flash error"><?= h($error) ?></div>
  <?php endif; ?>
  <form action="/login" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="back_url" value="<?= h($backUrl) ?>" />
    <label for="username"><?= h(l('field_login')) ?></label>
    <input type="text" name="username" id="username" value="<?= h($username) ?>" tabindex="1" autofocus required />

    <label for="password"><?= h(l('field_password')) ?></label>
    <input type="password" name="password" id="password" tabindex="2" required />

    <input type="submit" name="login" value="<?= h(l('label_login')) ?>" tabindex="3" id="login-submit" />
  </form>
</div>
