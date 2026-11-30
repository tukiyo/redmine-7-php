<?php use Redmine\Core\I18n; ?>
<?php start_section('sidebar'); ?>
<h3><?= h(l('label_my_account')) ?></h3>
<p><?= h(l('field_login')) ?>: <strong><?= h($user['login']) ?></strong><br>
   <?= h(l('field_created_on')) ?>: <?= h(format_date($user['created_on'])) ?></p>

<h4><?= h(l('label_api_access_key')) ?></h4>
<p><code style="word-break:break-all;font-size:0.8rem;"><?= h($apiKey) ?></code></p>
<form action="/my/api_key" method="post">
  <?= csrf_field() ?>
  <button type="submit"><?= h(l('button_reset')) ?></button>
</form>
<?php end_section(); ?>

<div class="contextual">
  <a class="icon icon-passwd" href="/my/password"><?= sprite_icon('key', l('button_change_password')) ?></a>
</div>

<h2><?= h(l('label_my_account')) ?></h2>

<?php if (!empty($errors)): ?>
  <div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form action="/my/account" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label for="lastname"><?= h(l('field_lastname')) ?> <span class="required">*</span></label>
      <input type="text" name="lastname" id="lastname" value="<?= h($user['lastname']) ?>" required /></p>
    <p><label for="firstname"><?= h(l('field_firstname')) ?> <span class="required">*</span></label>
      <input type="text" name="firstname" id="firstname" value="<?= h($user['firstname']) ?>" required /></p>
    <p><label for="mail"><?= h(l('field_mail')) ?> <span class="required">*</span></label>
      <input type="email" name="mail" id="mail" value="<?= h($user['mail']) ?>" required /></p>
    <p><label for="language"><?= h(l('field_language')) ?></label>
      <select name="language" id="language">
        <?php foreach (I18n::availableLanguages() as $code => $label): ?>
          <option value="<?= h($code) ?>"<?= ($user['language'] ?? 'ja') === $code ? ' selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
      </select></p>
    <p><label for="mail_notification"><?= h(l('field_mail_notification')) ?></label>
      <select name="mail_notification" id="mail_notification">
        <?php foreach (['all', 'only_my_events', 'only_assigned', 'only_owner', 'none'] as $opt): ?>
          <option value="<?= h($opt) ?>"<?= ($user['mail_notification'] ?? '') === $opt ? ' selected' : '' ?>><?= h($opt) ?></option>
        <?php endforeach; ?>
      </select></p>
  </div>
  <input type="submit" value="<?= h(l('button_save')) ?>" />
</form>
