<div class="contextual">
  <?php if (can('add_documents', $project)): ?>
    <a class="icon icon-add" href="/projects/<?= rawurlencode((string)$project['identifier']) ?>/documents/new"><?= sprite_icon('add', l('label_document_new')) ?></a>
  <?php endif; ?>
</div>
<h2><?= h(l('label_document_plural')) ?></h2>
<?php if (empty($grouped)): ?>
  <p class="nodata"><?= h(l('label_no_data')) ?></p>
<?php else: ?>
  <?php foreach ($grouped as $cat => $docs): ?>
    <h3><?= h($cat) ?></h3>
    <?php foreach ($docs as $d): ?>
      <div class="box" style="margin-bottom:8px;">
        <h4><a href="/documents/<?= (int)$d['id'] ?>"><?= h($d['title']) ?></a></h4>
        <p class="author"><?= h(format_time($d['created_on'])) ?></p>
        <?= format_text($d['description'], $project) ?>
      </div>
    <?php endforeach; ?>
  <?php endforeach; ?>
<?php endif; ?>
