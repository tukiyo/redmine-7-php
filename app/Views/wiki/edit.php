<?php
$ident = rawurlencode((string)$project['identifier']);
$slug = rawurlencode((string)$title);
?>
<h2><?= h($title) ?></h2>

<form action="/projects/<?= $ident ?>/wiki/<?= $slug ?>" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><textarea name="text" rows="20" cols="95" class="wiki-edit" style="width:98%;font-family:monospace;"><?= h($contentText) ?></textarea></p>
    <p><label><?= h(l('field_comments')) ?></label><input type="text" name="comments" size="70" value="<?= h($comments) ?>" /></p>
    <p><label><?= h(l('label_attachment_plural')) ?></label><input type="file" name="attachments[]" multiple /></p>
  </div>
  <input type="submit" value="<?= h(l('button_save')) ?>" />
  <a href="/projects/<?= $ident ?>/wiki/<?= $slug ?>"><?= h(l('button_cancel')) ?></a>
</form>
