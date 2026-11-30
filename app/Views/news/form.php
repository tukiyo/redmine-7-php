<?php $action = $item ? '/news/' . (int)$item['id'] : '/projects/' . rawurlencode((string)$project['identifier']) . '/news'; ?>
<h2><?= h($pageTitle) ?></h2>
<?php if (!empty($errors)): ?><div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="<?= h($action) ?>" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label><?= h(l('field_title')) ?> <span class="required">*</span></label><input type="text" name="title" size="60" value="<?= h($data['title'] ?? '') ?>" required /></p>
    <p><label><?= h(l('field_summary')) ?></label><textarea name="summary" rows="2" cols="60"><?= h($data['summary'] ?? '') ?></textarea></p>
    <p><label><?= h(l('field_description')) ?></label><textarea name="description" rows="10" cols="70"><?= h($data['description'] ?? '') ?></textarea></p>
  </div>
  <input type="submit" value="<?= h($item ? l('button_save') : l('button_create')) ?>" />
</form>
