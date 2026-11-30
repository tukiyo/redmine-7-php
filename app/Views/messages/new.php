<h2><?= h($board['name']) ?> » <?= h(l('label_message_new')) ?></h2>
<?php if (!empty($errors)): ?><div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="/boards/<?= (int)$board['id'] ?>/topics/new" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label><?= h(l('field_subject')) ?> <span class="required">*</span></label><input type="text" name="subject" size="70" required /></p>
    <p><label><?= h(l('field_content')) ?></label><textarea name="content" rows="10" cols="80"></textarea></p>
    <p><label>Sticky</label><input type="checkbox" name="sticky" value="1" /></p>
    <p><label>Locked</label><input type="checkbox" name="locked" value="1" /></p>
  </div>
  <input type="submit" value="<?= h(l('button_create')) ?>" />
</form>
