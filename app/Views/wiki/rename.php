<?php
$ident = rawurlencode((string)$project['identifier']);
$slug = rawurlencode((string)$page['title']);
?>
<h2><?= h(l('button_rename')) ?>: <?= h($page['title']) ?></h2>
<form action="/projects/<?= $ident ?>/wiki/<?= $slug ?>/rename" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label><?= h(l('field_title')) ?> <span class="required">*</span></label>
      <input type="text" name="new_title" size="50" value="<?= h($page['title']) ?>" required /></p>
  </div>
  <input type="submit" value="<?= h(l('button_rename')) ?>" />
</form>
