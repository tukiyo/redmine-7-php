<?php use Redmine\Core\I18n; ?>
<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<h2><?= h($pageTitle) ?></h2>
<?php if (!empty($errors)): ?><div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="<?= $user ? '/users/' . (int)$user['id'] : '/users' ?>" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label><?= h(l('field_login')) ?> <span class="required">*</span></label><input type="text" name="login" value="<?= h($data['login'] ?? '') ?>" required /></p>
    <p><label><?= h(l('field_lastname')) ?> <span class="required">*</span></label><input type="text" name="lastname" value="<?= h($data['lastname'] ?? '') ?>" required /></p>
    <p><label><?= h(l('field_firstname')) ?> <span class="required">*</span></label><input type="text" name="firstname" value="<?= h($data['firstname'] ?? '') ?>" required /></p>
    <p><label><?= h(l('field_mail')) ?></label><input type="email" name="mail" value="<?= h($data['mail'] ?? '') ?>" /></p>
    <p><label><?= h(l('field_language')) ?></label>
      <select name="language">
        <?php foreach (I18n::availableLanguages() as $code => $label): ?>
          <option value="<?= h($code) ?>"<?= ($data['language'] ?? 'ja') === $code ? ' selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
      </select></p>
    <p><label><?= h(l('field_admin')) ?></label><input type="checkbox" name="admin" value="1"<?= !empty($data['admin']) ? ' checked' : '' ?> /></p>
    <?php if ($user): ?>
      <p><label><?= h(l('field_status')) ?></label>
        <select name="status">
          <option value="1"<?= (int)($data['status'] ?? 1) === 1 ? ' selected' : '' ?>><?= h(l('status_active')) ?></option>
          <option value="2"<?= (int)($data['status'] ?? 1) === 2 ? ' selected' : '' ?>><?= h(l('status_registered')) ?></option>
          <option value="3"<?= (int)($data['status'] ?? 1) === 3 ? ' selected' : '' ?>><?= h(l('status_locked')) ?></option>
        </select></p>
    <?php endif; ?>
    <p><label><?= h(l('field_password')) ?><?= !$user ? ' <span class="required">*</span>' : '' ?></label>
      <input type="password" name="password"<?= !$user ? ' required' : '' ?> /></p>
  </div>
  <input type="submit" value="<?= h($user ? l('button_save') : l('button_create')) ?>" />
</form>
