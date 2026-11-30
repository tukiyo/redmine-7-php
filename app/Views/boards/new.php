<h2><?= h(l('label_board_new')) ?></h2>
<?php if (!empty($errors)): ?><div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="/projects/<?= rawurlencode((string)$project['identifier']) ?>/boards" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label><?= h(l('field_name')) ?> <span class="required">*</span></label><input type="text" name="name" size="50" required /></p>
    <p><label><?= h(l('field_description')) ?></label><input type="text" name="description" size="70" /></p>
  </div>
  <input type="submit" value="<?= h(l('button_create')) ?>" />
</form>
