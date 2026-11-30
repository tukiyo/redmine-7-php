<?php
$renderTable = function (string $title, array $rows): void {
    echo '<h3>' . h($title) . '</h3>';
    if (empty($rows)) {
        echo '<p class="nodata">' . h(l('label_no_data')) . '</p>';
        return;
    }
    echo '<table class="list issue-report"><thead><tr><th></th><th>' . h(l('label_open_issues')) . '</th><th>' . h(l('label_closed_issues')) . '</th><th>' . h(l('label_total')) . '</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr><td class="name">' . h($r['name']) . '</td><td>' . (int)$r['open_cnt'] . '</td><td>' . (int)$r['closed_cnt'] . '</td><td><strong>' . (int)$r['total_cnt'] . '</strong></td></tr>';
    }
    echo '</tbody></table>';
};
?>
<h2><?= h(l('label_summary')) ?></h2>
<div class="splitcontent">
  <div class="splitcontentleft">
    <?php $renderTable(l('field_tracker'), $byTracker); ?>
    <?php $renderTable(l('field_priority'), $byPriority); ?>
    <?php $renderTable(l('field_assigned_to'), $byAssignee); ?>
  </div>
  <div class="splitcontentright">
    <?php $renderTable(l('field_fixed_version'), $byVersion); ?>
    <?php $renderTable(l('field_category'), $byCategory); ?>
  </div>
</div>
