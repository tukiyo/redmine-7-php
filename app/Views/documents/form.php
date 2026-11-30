<?php $action = $doc ? '/documents/' . (int)$doc['id'] : '/projects/' . rawurlencode((string)$project['identifier']) . '/documents'; ?>
<h2><?= h($pageTitle) ?></h2>
<?php if (!empty($errors)): ?><div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="<?= h($action) ?>" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label><?= h(l('field_category')) ?></label>
      <select name="category_id">
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>"<?= (string)($data['category_id'] ?? '') === (string)$c['id'] ? ' selected' : '' ?>><?= h($c['name']) ?></option>
        <?php endforeach; ?>
      </select></p>
    <p><label><?= h(l('field_title')) ?> <span class="required">*</span></label><input type="text" name="title" size="60" value="<?= h($data['title'] ?? '') ?>" required /></p>
    <p><label><?= h(l('field_description')) ?></label><textarea name="description" rows="8" cols="70"><?= h($data['description'] ?? '') ?></textarea></p>
    <?php if (!$doc): ?>
      <p><label><?= h(l('label_attachment_plural')) ?></label><input type="file" name="attachments[]" multiple /></p>
    <?php endif; ?>
  </div>
  <input type="submit" value="<?= h($doc ? l('button_save') : l('button_create')) ?>" />
</form>
