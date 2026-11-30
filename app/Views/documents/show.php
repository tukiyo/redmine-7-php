<div class="contextual">
  <?php if (can('edit_documents', $project)): ?>
    <a class="icon icon-edit" href="/documents/<?= (int)$doc['id'] ?>/edit"><?= sprite_icon('edit', l('button_edit')) ?></a>
  <?php endif; ?>
  <?php if (can('delete_documents', $project)): ?>
    <form class="inline-form" action="/documents/<?= (int)$doc['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
      <?= csrf_field() ?><button type="submit" class="link-btn"><?= sprite_icon('del', l('button_delete')) ?></button>
    </form>
  <?php endif; ?>
</div>
<h2><?= h($doc['title']) ?></h2>
<p><em><?= h($doc['category_name']) ?></em> | <?= h(format_date($doc['created_on'])) ?></p>
<div class="wiki"><?= format_text($doc['description'], $project) ?></div>

<h3><?= h(l('label_attachment_plural')) ?></h3>
<?php foreach ($attachments as $att): ?>
  <p><a href="/attachments/download/<?= (int)$att['id'] ?>/<?= rawurlencode((string)$att['filename']) ?>"><?= h($att['filename']) ?></a>
     (<?= h(format_filesize((int)$att['filesize'])) ?>)</p>
<?php endforeach; ?>
<?php if (can('edit_documents', $project)): ?>
  <form action="/documents/<?= (int)$doc['id'] ?>/add_attachment" method="post" enctype="multipart/form-data" class="box">
    <?= csrf_field() ?>
    <input type="file" name="attachments[]" multiple required />
    <input type="submit" value="<?= h(l('button_add')) ?>" />
  </form>
<?php endif; ?>
