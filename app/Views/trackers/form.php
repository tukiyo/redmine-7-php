<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<h2><?= h($pageTitle) ?></h2>
<?php if (!empty($errors)): ?><div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="<?= $tracker ? '/trackers/' . (int)$tracker['id'] : '/trackers' ?>" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label><?= h(l('field_name')) ?> <span class="required">*</span></label>
      <input type="text" name="name" size="40" value="<?= h($tracker['name'] ?? '') ?>" required /></p>
    <p><label><?= h(l('field_default_status')) ?></label>
      <select name="default_status_id">
        <?php foreach ($statuses as $s): ?>
          <option value="<?= (int)$s['id'] ?>"<?= (int)($tracker['default_status_id'] ?? 0) === (int)$s['id'] ? ' selected' : '' ?>><?= h($s['name']) ?></option>
        <?php endforeach; ?>
      </select></p>
    <p><label><?= h(l('field_is_in_roadmap')) ?></label>
      <input type="checkbox" name="is_in_roadmap" value="1"<?= (!$tracker || (int)$tracker['is_in_roadmap'] === 1) ? ' checked' : '' ?> /></p>
    <p><label><?= h(l('field_description')) ?></label>
      <textarea name="description" rows="4" cols="60"><?= h($tracker['description'] ?? '') ?></textarea></p>
  </div>
  <input type="submit" value="<?= h($tracker ? l('button_save') : l('button_create')) ?>" />
</form>
