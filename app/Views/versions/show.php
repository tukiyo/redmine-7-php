<div class="contextual">
  <?php if (can('manage_versions', $project)): ?>
    <a class="icon icon-edit" href="/versions/<?= (int)$version['id'] ?>/edit"><?= sprite_icon('edit', l('button_edit')) ?></a>
  <?php endif; ?>
</div>
<h2><?= h($version['name']) ?> <span class="badge"><?= h(l('version_status_' . $version['status'])) ?></span></h2>
<?php if ($version['effective_date']): ?><p><?= h(l('field_effective_date')) ?>: <strong><?= h(format_date($version['effective_date'])) ?></strong></p><?php endif; ?>
<?php if (!empty($version['description'])): ?><p><?= h($version['description']) ?></p><?php endif; ?>

<div class="box">
  <?= progress_bar($completedPercent, '40%', "{$completedPercent}% ({$closedIssues} / {$totalIssues})") ?>
  <p><?= h(l('field_estimated_hours')) ?>: <strong><?= number_format($estimatedHours, 2) ?> h</strong> |
     <?= h(l('field_spent_hours')) ?>: <strong><?= number_format($spentHours, 2) ?> h</strong></p>
</div>

<h3><?= h(l('label_issue_plural')) ?></h3>
<?php if (empty($issues)): ?>
  <p class="nodata"><?= h(l('label_no_data')) ?></p>
<?php else: ?>
  <table class="list issues">
    <thead><tr><th>#</th><th><?= h(l('field_tracker')) ?></th><th><?= h(l('field_subject')) ?></th><th><?= h(l('field_status')) ?></th></tr></thead>
    <tbody>
      <?php foreach ($issues as $i): ?>
        <tr>
          <td><a href="/issues/<?= (int)$i['id'] ?>"><?= (int)$i['id'] ?></a></td>
          <td><?= h($i['tracker_name']) ?></td>
          <td class="subject"><a href="/issues/<?= (int)$i['id'] ?>"><?= h($i['subject']) ?></a></td>
          <td><?= h($i['status_name']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
