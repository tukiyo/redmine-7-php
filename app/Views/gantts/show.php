<?php
$basePath = $project ? '/projects/' . rawurlencode((string)$project['identifier']) . '/issues/gantt' : '/issues/gantt';
$totalDays = max(1, (int)$startDate->diff($endDate)->days + 1);
$dayWidth = match ($zoom) { 1 => 6, 2 => 12, 3 => 20, default => 28 };
$timelineWidth = $totalDays * $dayWidth;

$monthHeaders = [];
$cursor = $startDate;
while ($cursor <= $endDate) {
    $mKey = $cursor->format('Y-m');
    $monthHeaders[$mKey] = ($monthHeaders[$mKey] ?? 0) + 1;
    $cursor = $cursor->modify('+1 day');
}

$today = new \DateTimeImmutable('today');
$todayOffset = null;
if ($today >= $startDate && $today <= $endDate) {
    $todayOffset = (int)$startDate->diff($today)->days * $dayWidth;
}
?>
<h2><?= h(l('label_gantt')) ?></h2>

<form action="<?= h($basePath) ?>" method="get" class="box" style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
  <label>Year: <input type="number" name="year" value="<?= $year ?>" style="width:70px;" /></label>
  <label>Month: <input type="number" name="month" min="1" max="12" value="<?= $month ?>" style="width:55px;" /></label>
  <label>Months: <input type="number" name="months" min="1" max="12" value="<?= $months ?>" style="width:55px;" /></label>
  <label>Zoom:
    <select name="zoom">
      <?php for ($z = 1; $z <= 4; $z++): ?>
        <option value="<?= $z ?>"<?= $zoom === $z ? ' selected' : '' ?>><?= $z ?>x</option>
      <?php endfor; ?>
    </select>
  </label>
  <label><?= h(l('field_status')) ?>:
    <select name="status_id">
      <option value="open"<?= $statusFilter === 'open' ? ' selected' : '' ?>><?= h(l('label_open_issues')) ?></option>
      <option value="all"<?= $statusFilter === 'all' ? ' selected' : '' ?>><?= h(l('label_all')) ?></option>
    </select>
  </label>
  <input type="submit" value="<?= h(l('button_apply')) ?>" />
</form>

<div class="gantt-wrap">
  <table class="gantt-table">
    <thead>
      <tr>
        <th class="gantt-subject-col"><?= h(l('field_subject')) ?></th>
        <th><?= h(l('field_start_date')) ?></th>
        <th><?= h(l('field_due_date')) ?></th>
        <th style="width:<?= $timelineWidth ?>px;padding:0;">
          <div style="display:flex;width:<?= $timelineWidth ?>px;">
            <?php foreach ($monthHeaders as $ym => $daysInMonth): ?>
              <div style="width:<?= $daysInMonth * $dayWidth ?>px;border-right:1px solid #ced4da;text-align:center;padding:3px 0;font-weight:600;box-sizing:border-box;">
                <?= h($ym) ?>
              </div>
            <?php endforeach; ?>
          </div>
        </th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($issues)): ?>
        <tr><td colspan="4" class="nodata"><?= h(l('label_no_data')) ?></td></tr>
      <?php else: ?>
        <?php foreach ($issues as $i): ?>
          <?php
          $iStart = !empty($i['start_date']) ? new \DateTimeImmutable($i['start_date']) : null;
          $iEnd = !empty($i['due_date']) ? new \DateTimeImmutable($i['due_date']) : $iStart;
          if (!$iStart && $iEnd) $iStart = $iEnd;
          $barHtml = '';
          if ($iStart && $iEnd && $iEnd >= $startDate && $iStart <= $endDate) {
              $clampedStart = $iStart < $startDate ? $startDate : $iStart;
              $clampedEnd = $iEnd > $endDate ? $endDate : $iEnd;
              $left = (int)$startDate->diff($clampedStart)->days * $dayWidth;
              $width = max($dayWidth, ((int)$clampedStart->diff($clampedEnd)->days + 1) * $dayWidth);
              $overdue = (int)$i['status_is_closed'] === 0 && $iEnd < $today;
              $pct = (int)$i['done_ratio'];
              $barHtml = sprintf(
                  '<div class="gantt-bar%s" style="left:%dpx;width:%dpx;" title="%s (%d%%)"><div class="gantt-bar-done" style="width:%d%%;"></div></div>',
                  $overdue ? ' overdue' : '',
                  $left,
                  $width,
                  h($i['subject']),
                  $pct,
                  $pct
              );
          }
          ?>
          <tr>
            <td class="gantt-subject-col">
              <a href="/issues/<?= (int)$i['id'] ?>"><?= h($i['tracker_name']) ?> #<?= (int)$i['id'] ?>: <?= h($i['subject']) ?></a>
            </td>
            <td style="white-space:nowrap;"><?= h(format_date($i['start_date'])) ?></td>
            <td style="white-space:nowrap;"><?= h(format_date($i['due_date'])) ?></td>
            <td class="gantt-bar-cell" style="width:<?= $timelineWidth ?>px;">
              <?php if ($todayOffset !== null): ?>
                <div class="gantt-today-line" style="left:<?= $todayOffset ?>px;"></div>
              <?php endif; ?>
              <?= $barHtml ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>
