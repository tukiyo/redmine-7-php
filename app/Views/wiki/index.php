<?php $ident = rawurlencode((string)$project['identifier']); ?>
<h2><?= h($pageTitle) ?></h2>
<p>
  <a href="/projects/<?= $ident ?>/wiki"><?= h($wiki['start_page']) ?></a> |
  <a href="/projects/<?= $ident ?>/wiki/index"><?= h(l('label_index_by_title')) ?></a> |
  <a href="/projects/<?= $ident ?>/wiki/date_index"><?= h(l('label_index_by_date')) ?></a>
</p>
<?php if (empty($pages)): ?>
  <p class="nodata"><?= h(l('label_no_data')) ?></p>
<?php else: ?>
  <table class="list">
    <thead><tr><th><?= h(l('field_title')) ?></th><th>Version</th><th><?= h(l('field_updated_on')) ?></th></tr></thead>
    <tbody>
      <?php foreach ($pages as $p): ?>
        <tr>
          <td><a href="/projects/<?= $ident ?>/wiki/<?= rawurlencode((string)$p['title']) ?>"><?= h($p['title']) ?></a></td>
          <td>v<?= (int)($p['version'] ?? 1) ?></td>
          <td><?= h(format_time($p['updated_on'] ?? $p['created_on'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
