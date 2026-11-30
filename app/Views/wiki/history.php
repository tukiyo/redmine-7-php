<?php
$ident = rawurlencode((string)$project['identifier']);
$slug = rawurlencode((string)$page['title']);
?>
<h2><a href="/projects/<?= $ident ?>/wiki/<?= $slug ?>"><?= h($page['title']) ?></a> » <?= h(l('label_history')) ?></h2>

<form action="/projects/<?= $ident ?>/wiki/<?= $slug ?>/diff" method="get">
  <table class="list wiki-page-versions">
    <thead>
      <tr><th>#</th><th>From</th><th>To</th><th><?= h(l('field_updated_on')) ?></th><th><?= h(l('field_author')) ?></th><th><?= h(l('field_comments')) ?></th></tr>
    </thead>
    <tbody>
      <?php foreach ($versions as $idx => $v): ?>
        <tr>
          <td><a href="/projects/<?= $ident ?>/wiki/<?= $slug ?>/<?= (int)$v['version'] ?>">v<?= (int)$v['version'] ?></a></td>
          <td><input type="radio" name="version_from" value="<?= (int)$v['version'] ?>"<?= $idx === 1 ? ' checked' : '' ?> /></td>
          <td><input type="radio" name="version" value="<?= (int)$v['version'] ?>"<?= $idx === 0 ? ' checked' : '' ?> /></td>
          <td><?= h(format_time($v['updated_on'])) ?></td>
          <td><?= h(user_full_name($v)) ?></td>
          <td><?= h($v['comments']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (count($versions) > 1): ?>
    <p><input type="submit" value="<?= h(l('button_view_diff')) ?>" /></p>
  <?php endif; ?>
</form>
