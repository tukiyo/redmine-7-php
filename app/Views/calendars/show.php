<?php
$basePath = $project ? '/projects/' . rawurlencode((string)$project['identifier']) . '/issues/calendar' : '/issues/calendar';
$prev = $firstOfMonth->modify('-1 month');
$next = $firstOfMonth->modify('+1 month');
$todayStr = date('Y-m-d');
?>
<h2><?= h(l('label_calendar')) ?> (<?= sprintf('%04d-%02d', $year, $month) ?>)</h2>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
  <div>
    <a href="<?= h($basePath . '?year=' . $prev->format('Y') . '&month=' . $prev->format('n')) ?>">« <?= h($prev->format('Y-m')) ?></a>
  </div>
  <form action="<?= h($basePath) ?>" method="get">
    <input type="number" name="year" value="<?= $year ?>" style="width:70px;" />
    <input type="number" name="month" min="1" max="12" value="<?= $month ?>" style="width:50px;" />
    <input type="submit" value="<?= h(l('button_apply')) ?>" />
  </form>
  <div>
    <a href="<?= h($basePath . '?year=' . $next->format('Y') . '&month=' . $next->format('n')) ?>"><?= h($next->format('Y-m')) ?> »</a>
  </div>
</div>

<table class="cal">
  <thead>
    <tr>
      <th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th><th>Sun</th>
    </tr>
  </thead>
  <tbody>
    <?php
    $day = $gridStart;
    while ($day <= $gridEnd):
    ?>
      <tr>
        <?php for ($i = 0; $i < 7; $i++):
          $dateStr = $day->format('Y-m-d');
          $isOtherMonth = (int)$day->format('n') !== $month;
          $isToday = $dateStr === $todayStr;
          $cls = trim(($isOtherMonth ? 'odd ' : '') . ($isToday ? 'today' : ''));
        ?>
          <td class="<?= $cls ?>">
            <div class="day-num"><?= (int)$day->format('j') ?></div>
            <?php foreach ($eventsByDate[$dateStr] ?? [] as $ev): ?>
              <?php if ($ev['type'] === 'version'): ?>
                <div class="cal-event version">🏁 <a href="/versions/<?= (int)$ev['version']['id'] ?>"><?= h($ev['version']['name']) ?></a></div>
              <?php else: $iss = $ev['issue']; ?>
                <div class="cal-event <?= h($ev['type']) ?>" title="<?= h($iss['subject']) ?>">
                  <?= $ev['type'] === 'start' ? '▶' : '⏹' ?>
                  <a href="/issues/<?= (int)$iss['id'] ?>">#<?= (int)$iss['id'] ?> <?= h($iss['subject']) ?></a>
                </div>
              <?php endif; ?>
            <?php endforeach; ?>
          </td>
        <?php $day = $day->modify('+1 day'); endfor; ?>
      </tr>
    <?php endwhile; ?>
  </tbody>
</table>
