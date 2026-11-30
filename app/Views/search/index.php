<?php $action = $project ? '/projects/' . rawurlencode((string)$project['identifier']) . '/search' : '/search'; ?>
<h2><?= h(l('label_search')) ?></h2>

<form action="<?= h($action) ?>" method="get" class="box">
  <input type="text" name="q" size="50" value="<?= h($query) ?>" autofocus />
  <input type="submit" value="<?= h(l('label_search')) ?>" />
</form>

<?php if ($query !== ''): ?>
  <h3>Results (<?= count($results) ?>)</h3>
  <?php if (empty($results)): ?>
    <p class="nodata"><?= h(l('label_no_data')) ?></p>
  <?php else: ?>
    <dl id="search-results">
      <?php foreach ($results as $r): ?>
        <dt class="<?= h($r['type']) ?>">
          <span class="badge"><?= h($r['type']) ?></span>
          <a href="<?= h($r['url']) ?>"><?= h($r['title']) ?></a>
        </dt>
        <dd>
          <span class="description"><?= h($r['description']) ?></span>
          <span class="author" style="color:#868e96;font-size:0.8rem;"> (<?= h(format_time($r['datetime'])) ?>)</span>
        </dd>
      <?php endforeach; ?>
    </dl>
  <?php endif; ?>
<?php endif; ?>
