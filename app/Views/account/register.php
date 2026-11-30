<?php use Redmine\Core\I18n; ?>
<h2><?= h(l('label_register')) ?></h2>

<?php if (!empty($errors)): ?>
  <div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form action="/account/register" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label for="login"><?= h(l('field_login')) ?> <span class="required">*</span></label>
      <input type="text" name="login" id="login" value="<?= h($data['login'] ?? '') ?>" required /></p>
    <p><label for="password"><?= h(l('field_password')) ?> <span class="required">*</span></label>
      <input type="password" name="password" id="password" required /></p>
    <p><label for="password_confirmation"><?= h(l('field_password_confirmation')) ?> <span class="required">*</span></label>
      <input type="password" name="password_confirmation" id="password_confirmation" required /></p>
    <p><label for="lastname"><?= h(l('field_lastname')) ?> <span class="required">*</span></label>
      <input type="text" name="lastname" id="lastname" value="<?= h($data['lastname'] ?? '') ?>" required /></p>
    <p><label for="firstname"><?= h(l('field_firstname')) ?> <span class="required">*</span></label>
      <input type="text" name="firstname" id="firstname" value="<?= h($data['firstname'] ?? '') ?>" required /></p>
    <p><label for="mail"><?= h(l('field_mail')) ?> <span class="required">*</span></label>
      <input type="email" name="mail" id="mail" value="<?= h($data['mail'] ?? '') ?>" required /></p>
    <p><label for="language"><?= h(l('field_language')) ?></label>
      <select name="language" id="language">
        <?php foreach (I18n::availableLanguages() as $code => $label): ?>
          <option value="<?= h($code) ?>"<?= ($data['language'] ?? 'ja') === $code ? ' selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
      </select>
    </p>
  </div>
  <input type="submit" value="<?= h(l('button_submit')) ?>" />
</form>
