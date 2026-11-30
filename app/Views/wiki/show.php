<?php
$ident = rawurlencode((string)$project['identifier']);
$slug = rawurlencode((string)$page['title']);
?>
<?php start_section('sidebar'); ?>
<h3><?= h(l('label_wiki')) ?></h3>
<ul>
  <li><a href="/projects/<?= $ident ?>/wiki"><?= h($wiki['start_page']) ?></a></li>
  <li><a href="/projects/<?= $ident ?>/wiki/index"><?= h(l('label_index_by_title')) ?></a></li>
  <li><a href="/projects/<?= $ident ?>/wiki/date_index"><?= h(l('label_index_by_date')) ?></a></li>
</ul>
<?php if (can('edit_wiki_pages', $project)): ?>
  <form action="/projects/<?= $ident ?>/wiki/new" method="post" style="margin-top:8px;">
    <?= csrf_field() ?>
    <input type="text" name="title" placeholder="New page title" size="16" required />
    <input type="submit" value="+" />
  </form>
<?php endif; ?>
<?php if (!empty($pages)): ?>
  <h4>Pages (<?= count($pages) ?>)</h4>
  <ul>
    <?php foreach ($pages as $p): ?>
      <li><a href="/projects/<?= $ident ?>/wiki/<?= rawurlencode((string)$p['title']) ?>"><?= h($p['title']) ?></a></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
<?php end_section(); ?>

<div class="contextual">
  <?php if (can('edit_wiki_pages', $project) && ((int)$page['protected'] === 0 || can('protect_wiki_pages', $project))): ?>
    <a class="icon icon-edit" href="/projects/<?= $ident ?>/wiki/<?= $slug ?>/edit"><?= sprite_icon('edit', l('button_edit')) ?></a>
  <?php endif; ?>
  <?php if (can('view_wiki_edits', $project)): ?>
    <a class="icon icon-history" href="/projects/<?= $ident ?>/wiki/<?= $slug ?>/history"><?= sprite_icon('history', l('label_history')) ?></a>
  <?php endif; ?>
  <?php if (can('protect_wiki_pages', $project)): ?>
    <form class="inline-form" action="/projects/<?= $ident ?>/wiki/<?= $slug ?>/protect" method="post">
      <?= csrf_field() ?>
      <button type="submit" class="link-btn"><?= sprite_icon((int)$page['protected'] ? 'unlock' : 'lock', (int)$page['protected'] ? l('button_unprotect') : l('button_protect')) ?></button>
    </form>
  <?php endif; ?>
  <?php if (can('rename_wiki_pages', $project)): ?>
    <a class="icon" href="/projects/<?= $ident ?>/wiki/<?= $slug ?>/rename"><?= h(l('button_rename')) ?></a>
  <?php endif; ?>
  <?php if (can('delete_wiki_pages', $project)): ?>
    <form class="inline-form" action="/projects/<?= $ident ?>/wiki/<?= $slug ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="link-btn"><?= sprite_icon('del', l('button_delete')) ?></button>
    </form>
  <?php endif; ?>
</div>

<?php if ($viewingVersion !== null): ?>
  <div class="flash warning">
    Version #<?= (int)$viewingVersion ?> — <a href="/projects/<?= $ident ?>/wiki/<?= $slug ?>">View latest</a>
  </div>
<?php endif; ?>

<div class="wiki wiki-page">
  <?= format_text($content['text'] ?? '', $project) ?>
</div>

<?php if ($content): ?>
  <p class="wiki-update-info" style="color:#868e96;font-size:0.8rem;margin-top:16px;">
    v<?= (int)$content['version'] ?> | <?= h(user_full_name($content)) ?> | <?= h(format_time($content['updated_on'])) ?>
  </p>
<?php endif; ?>

<?php if (!empty($attachments)): ?>
  <fieldset class="collapsible"><legend><?= h(l('label_attachment_plural')) ?> (<?= count($attachments) ?>)</legend>
    <div>
      <?php foreach ($attachments as $att): ?>
        <p><a href="/attachments/download/<?= (int)$att['id'] ?>/<?= rawurlencode((string)$att['filename']) ?>"><?= h($att['filename']) ?></a>
           (<?= h(format_filesize((int)$att['filesize'])) ?>)</p>
      <?php endforeach; ?>
    </div>
  </fieldset>
<?php endif; ?>
