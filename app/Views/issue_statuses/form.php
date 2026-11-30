<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<h2><?= h($pageTitle) ?></h2>
<?php if (!empty($errors)): ?><div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="<?= $statusItem ? '/issue_statuses/' . (int)$statusItem['id'] : '/issue_statuses' ?>" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label><?= h(l('field_name')) ?> <span class="required">*</span></label>
      <input type="text" name="name" size="40" value="<?= h($statusItem['name'] ?? '') ?>" required /></p>
    <p><label><?= h(l('field_is_closed')) ?></label>
      <input type="checkbox" name="is_closed" value="1"<?= !empty($statusItem['is_closed']) ? ' checked' : '' ?> /></p>
    <p><label><?= h(l('field_done_ratio')) ?></label>
      <input type="number" name="default_done_ratio" min="0" max="100" step="10" value="<?= h($statusItem['default_done_ratio'] ?? '') ?>" /> %</p>
    <p><label><?= h(l('field_description')) ?></label>
      <textarea name="description" rows="4" cols="60"><?= h($statusItem['description'] ?? '') ?></textarea></p>
  </div>
  <input type="submit" value="<?= h($statusItem ? l('button_save') : l('button_create')) ?>" />
</form>
