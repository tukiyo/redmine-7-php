<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<h2><?= h($pageTitle) ?></h2>
<?php if (!empty($errors)): ?><div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="<?= $item ? '/enumerations/' . (int)$item['id'] : '/enumerations' ?>" method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="type" value="<?= h($data['type'] ?? 'IssuePriority') ?>" />
  <div class="box tabular">
    <p><label><?= h(l('field_name')) ?> <span class="required">*</span></label>
      <input type="text" name="name" size="40" value="<?= h($data['name'] ?? '') ?>" required /></p>
    <p><label><?= h(l('field_active')) ?></label>
      <input type="checkbox" name="active" value="1"<?= !empty($data['active']) ? ' checked' : '' ?> /></p>
    <p><label><?= h(l('field_is_default')) ?></label>
      <input type="checkbox" name="is_default" value="1"<?= !empty($data['is_default']) ? ' checked' : '' ?> /></p>
  </div>
  <input type="submit" value="<?= h($item ? l('button_save') : l('button_create')) ?>" />
</form>
