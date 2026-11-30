<?php
$basePath = $project ? '/projects/' . rawurlencode((string)$project['identifier']) . '/activity' : '/activity';
$prevFrom = date('Y-m-d', strtotime($fromDate . ' -1 day'));
?>
<?php start_section('sidebar'); ?>
<h3><?= h(l('label_activity')) ?></h3>
<form action="<?= h($basePath) ?>" method="get">
  <input type="hidden" name="from" value="<?= h($toDate) ?>" />
  <ul style="list-style:none;padding:0;">
    <?php foreach ($allTypes as $t): ?>
      <li><label>
        <input type="hidden" name="show_<?= h($t) ?>" value="0" />
        <input type="checkbox" name="show_<?= h($t) ?>" value="1"<?= in_array($t, $selectedTypes, true) ? ' checked' : '' ?> />
        <?= h($t) ?>
      </label></li>
    <?php endforeach; ?>
  </ul>
  <p><input type="submit" value="<?= h(l('button_apply')) ?>" /></p>
</form>
<?php end_section(); ?>

<h2><?= h(l('label_activity')) ?></h2>
<p class="subtitle"><?= h(format_date($fromDate)) ?> - <?= h(format_date($toDate)) ?></p>

<div id="activity">
  <?php if (empty($grouped)): ?>
    <p class="nodata"><?= h(l('label_no_data')) ?></p>
  <?php else: ?>
    <?php foreach ($grouped as $day => $items): ?>
      <h3><?= h(format_date($day)) ?></h3>
      <dl>
        <?php foreach ($items as $ev): ?>
          <dt class="<?= h($ev['type']) ?>">
            <span class="time"><?= h(substr($ev['datetime'], 11, 5)) ?></span>
            <?php if (!$project): ?><span class="project"><?= h($ev['project_name']) ?></span> - <?php endif; ?>
            <a href="<?= h($ev['url']) ?>"><?= h($ev['title']) ?></a>
          </dt>
          <dd>
            <?php if ($ev['description'] !== ''): ?>
              <span class="description"><?= h($ev['description']) ?></span><br>
            <?php endif; ?>
            <?php if ($ev['user']): ?>
              <span class="author"><?= link_to_user($ev['user']) ?></span>
            <?php endif; ?>
          </dd>
        <?php endforeach; ?>
      </dl>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<p style="margin-top:16px;">
  <a href="<?= h($basePath . '?from=' . $prevFrom) ?>">« <?= h(l('label_previous')) ?></a>
</p>
