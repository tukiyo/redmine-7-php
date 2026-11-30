<?php $basePath = $project ? '/projects/' . rawurlencode((string)$project['identifier']) . '/time_entries' : '/time_entries'; ?>
<h2><?= h(l('label_spent_time')) ?> - <?= h(l('label_report_plural')) ?></h2>

<div class="tabs">
  <ul>
    <li><a href="<?= h($basePath) ?>"><?= h(l('label_spent_time')) ?></a></li>
    <li><a href="<?= h($basePath) ?>/report" class="selected"><?= h(l('label_report_plural')) ?></a></li>
  </ul>
</div>

<form action="<?= h($basePath) ?>/report" method="get" class="box">
  <label>Group by:
    <select name="criteria" onchange="this.form.submit()">
      <option value="project"<?= $criteria === 'project' ? ' selected' : '' ?>><?= h(l('label_project')) ?></option>
      <option value="user"<?= $criteria === 'user' ? ' selected' : '' ?>><?= h(l('label_user')) ?></option>
      <option value="activity"<?= $criteria === 'activity' ? ' selected' : '' ?>><?= h(l('field_activity')) ?></option>
      <option value="issue"<?= $criteria === 'issue' ? ' selected' : '' ?>><?= h(l('label_issue')) ?></option>
    </select>
  </label>
</form>

<table class="list">
  <thead><tr><th><?= h(ucfirst($criteria)) ?></th><th>Entries</th><th><?= h(l('field_hours')) ?></th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['label']) ?></td>
        <td><?= (int)$r['entries_count'] ?></td>
        <td class="hours"><strong><?= number_format((float)$r['total_hours'], 2) ?></strong></td>
      </tr>
    <?php endforeach; ?>
    <tr class="total"><td><strong><?= h(l('label_total')) ?></strong></td><td></td><td class="hours"><strong><?= number_format($grandTotal, 2) ?></strong></td></tr>
  </tbody>
</table>
