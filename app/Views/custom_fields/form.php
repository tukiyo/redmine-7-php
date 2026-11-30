<?php use Redmine\Models\CustomField; ?>
<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<h2><?= h($pageTitle) ?></h2>
<?php if (!empty($errors)): ?><div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="<?= $field ? '/custom_fields/' . (int)$field['id'] : '/custom_fields' ?>" method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="type" value="<?= h($data['type'] ?? 'IssueCustomField') ?>" />
  <div class="box tabular">
    <p><label><?= h(l('field_name')) ?> <span class="required">*</span></label>
      <input type="text" name="name" size="50" value="<?= h($data['name'] ?? '') ?>" required /></p>
    <p><label><?= h(l('field_format')) ?></label>
      <select name="field_format">
        <?php foreach (CustomField::FORMATS as $fmt): ?>
          <option value="<?= h($fmt) ?>"<?= ($data['field_format'] ?? 'string') === $fmt ? ' selected' : '' ?>><?= h($fmt) ?></option>
        <?php endforeach; ?>
      </select></p>
    <p><label><?= h(l('field_possible_values')) ?></label>
      <textarea name="possible_values" rows="5" cols="50"><?= h($data['possible_values'] ?? '') ?></textarea></p>
    <p><label><?= h(l('field_default_value')) ?></label>
      <input type="text" name="default_value" size="40" value="<?= h($data['default_value'] ?? '') ?>" /></p>
    <p><label><?= h(l('field_is_required')) ?></label>
      <input type="checkbox" name="is_required" value="1"<?= !empty($data['is_required']) ? ' checked' : '' ?> /></p>
    <p><label><?= h(l('field_description')) ?></label>
      <textarea name="description" rows="3" cols="50"><?= h($data['description'] ?? '') ?></textarea></p>
  </div>
  <input type="submit" value="<?= h($field ? l('button_save') : l('button_create')) ?>" />
</form>
