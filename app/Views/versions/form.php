<?php
$action = $version ? '/versions/' . (int)$version['id'] : '/projects/' . rawurlencode((string)$project['identifier']) . '/versions';
?>
<h2><?= h($pageTitle) ?></h2>
<?php if (!empty($errors)): ?><div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="<?= h($action) ?>" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label><?= h(l('field_name')) ?> <span class="required">*</span></label><input type="text" name="name" size="50" value="<?= h($data['name'] ?? '') ?>" required /></p>
    <p><label><?= h(l('field_description')) ?></label><input type="text" name="description" size="60" value="<?= h($data['description'] ?? '') ?>" /></p>
    <p><label><?= h(l('field_status')) ?></label>
      <select name="status">
        <?php foreach (['open', 'locked', 'closed'] as $st): ?>
          <option value="<?= $st ?>"<?= ($data['status'] ?? 'open') === $st ? ' selected' : '' ?>><?= h(l('version_status_' . $st)) ?></option>
        <?php endforeach; ?>
      </select></p>
    <p><label><?= h(l('field_effective_date')) ?></label><input type="date" name="effective_date" value="<?= h($data['effective_date'] ?? '') ?>" /></p>
    <p><label>Wiki page</label><input type="text" name="wiki_page_title" size="40" value="<?= h($data['wiki_page_title'] ?? '') ?>" /></p>
  </div>
  <input type="submit" value="<?= h($version ? l('button_save') : l('button_create')) ?>" />
</form>
