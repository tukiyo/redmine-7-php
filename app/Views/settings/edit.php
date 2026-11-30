<?php use Redmine\Core\I18n; ?>
<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<h2><?= h(l('label_settings')) ?></h2>

<div class="tabs">
  <ul>
    <li><a href="/settings?tab=general" class="<?= $tab === 'general' ? 'selected' : '' ?>"><?= h(l('label_general')) ?></a></li>
    <li><a href="/settings?tab=display" class="<?= $tab === 'display' ? 'selected' : '' ?>"><?= h(l('label_display')) ?></a></li>
    <li><a href="/settings?tab=authentication" class="<?= $tab === 'authentication' ? 'selected' : '' ?>"><?= h(l('label_authentication')) ?></a></li>
    <li><a href="/settings?tab=projects" class="<?= $tab === 'projects' ? 'selected' : '' ?>"><?= h(l('label_project_plural')) ?></a></li>
    <li><a href="/settings?tab=api" class="<?= $tab === 'api' ? 'selected' : '' ?>"><?= h(l('label_api')) ?></a></li>
  </ul>
</div>

<form action="/settings/edit" method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="tab" value="<?= h($tab) ?>" />
  <div class="box tabular settings">
    <?php if ($tab === 'general'): ?>
      <p><label><?= h(l('setting_app_title')) ?></label>
        <input type="text" name="settings[app_title]" size="50" value="<?= h($settings['app_title'] ?? 'Redmine') ?>" /></p>
      <p><label><?= h(l('setting_welcome_text')) ?></label>
        <textarea name="settings[welcome_text]" rows="6" cols="60"><?= h($settings['welcome_text'] ?? '') ?></textarea></p>
      <p><label><?= h(l('setting_reactions_enabled')) ?></label>
        <input type="checkbox" name="settings[reactions_enabled]" value="1"<?= ($settings['reactions_enabled'] ?? '1') === '1' ? ' checked' : '' ?> /></p>
      <p><label><?= h(l('setting_webhooks_enabled')) ?></label>
        <input type="checkbox" name="settings[webhooks_enabled]" value="1"<?= ($settings['webhooks_enabled'] ?? '1') === '1' ? ' checked' : '' ?> /></p>
      <p><label>Host name</label>
        <input type="text" name="settings[host_name]" size="40" value="<?= h($settings['host_name'] ?? 'localhost:8080') ?>" /></p>

    <?php elseif ($tab === 'display'): ?>
      <p><label><?= h(l('setting_default_language')) ?></label>
        <select name="settings[default_language]">
          <?php foreach (I18n::availableLanguages() as $code => $label): ?>
            <option value="<?= h($code) ?>"<?= ($settings['default_language'] ?? 'ja') === $code ? ' selected' : '' ?>><?= h($label) ?></option>
          <?php endforeach; ?>
        </select></p>
      <p><label>Activity days default</label>
        <input type="number" name="settings[activity_days_default]" value="<?= h($settings['activity_days_default'] ?? '30') ?>" size="6" /></p>

    <?php elseif ($tab === 'authentication'): ?>
      <p><label><?= h(l('setting_login_required')) ?></label>
        <input type="checkbox" name="settings[login_required]" value="1"<?= ($settings['login_required'] ?? '0') === '1' ? ' checked' : '' ?> /></p>
      <p><label><?= h(l('setting_self_registration')) ?></label>
        <select name="settings[self_registration]">
          <option value="0"<?= ($settings['self_registration'] ?? '3') === '0' ? ' selected' : '' ?>>Disabled</option>
          <option value="2"<?= ($settings['self_registration'] ?? '3') === '2' ? ' selected' : '' ?>>Manual activation</option>
          <option value="3"<?= ($settings['self_registration'] ?? '3') === '3' ? ' selected' : '' ?>>Automatic activation</option>
        </select></p>
      <p><label>Minimum password length</label>
        <input type="number" name="settings[password_min_length]" min="4" max="64" value="<?= h($settings['password_min_length'] ?? '4') ?>" /></p>

    <?php elseif ($tab === 'projects'): ?>
      <p><label><?= h(l('setting_default_projects_public')) ?></label>
        <input type="checkbox" name="settings[default_projects_public]" value="1"<?= ($settings['default_projects_public'] ?? '1') === '1' ? ' checked' : '' ?> /></p>

    <?php elseif ($tab === 'api'): ?>
      <p><label><?= h(l('setting_rest_api_enabled')) ?></label>
        <input type="checkbox" name="settings[rest_api_enabled]" value="1"<?= ($settings['rest_api_enabled'] ?? '1') === '1' ? ' checked' : '' ?> /></p>
    <?php endif; ?>
  </div>
  <input type="submit" value="<?= h(l('button_save')) ?>" />
</form>
