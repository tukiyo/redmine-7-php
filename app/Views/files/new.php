<h2><?= h(l('label_attachment_new')) ?></h2>
<form action="/projects/<?= rawurlencode((string)$project['identifier']) ?>/files" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="box tabular">
    <?php if (!empty($versions)): ?>
      <p><label><?= h(l('label_version')) ?></label>
        <select name="version_id">
          <option value="0"></option>
          <?php foreach ($versions as $v): ?>
            <option value="<?= (int)$v['id'] ?>"><?= h($v['name']) ?></option>
          <?php endforeach; ?>
        </select></p>
    <?php endif; ?>
    <p><label><?= h(l('label_attachment_plural')) ?> <span class="required">*</span></label>
      <input type="file" name="attachments[]" multiple required /></p>
    <p><label><?= h(l('field_description')) ?></label><input type="text" name="description" size="60" /></p>
  </div>
  <input type="submit" value="<?= h(l('button_add')) ?>" />
</form>
