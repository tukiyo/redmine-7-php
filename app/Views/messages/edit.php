<h2><?= h(l('button_edit')) ?>: <?= h($message['subject']) ?></h2>
<form action="/boards/<?= (int)$board['id'] ?>/topics/<?= (int)$message['id'] ?>/edit" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label><?= h(l('field_subject')) ?></label><input type="text" name="subject" size="70" value="<?= h($message['subject']) ?>" required /></p>
    <p><label><?= h(l('field_content')) ?></label><textarea name="content" rows="10" cols="80"><?= h($message['content']) ?></textarea></p>
  </div>
  <input type="submit" value="<?= h(l('button_save')) ?>" />
</form>
