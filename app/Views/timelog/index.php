<?php $basePath = $project ? '/projects/' . rawurlencode((string)$project['identifier']) . '/time_entries' : '/time_entries'; ?>
<div class="contextual">
  <?php if (can('log_time', $project)): ?>
    <a class="icon icon-time-add" href="<?= h($basePath) ?>/new"><?= sprite_icon('time-add', l('label_log_time')) ?></a>
  <?php endif; ?>
</div>
<h2><?= h(l('label_spent_time')) ?></h2>

<div class="tabs">
  <ul>
    <li><a href="<?= h($basePath) ?>" class="selected"><?= h(l('label_spent_time')) ?></a></li>
    <li><a href="<?= h($basePath) ?>/report"><?= h(l('label_report_plural')) ?></a></li>
  </ul>
</div>

<form action="<?= h($basePath) ?>" method="get" class="box" style="margin-bottom:10px;">
  <label>From: <input type="date" name="from" value="<?= h($from) ?>" /></label>
  <label style="margin-left:10px;">To: <input type="date" name="to" value="<?= h($to) ?>" /></label>
  <input type="submit" value="<?= h(l('button_apply')) ?>" />
  <a href="<?= h($basePath) ?>"><?= h(l('button_clear')) ?></a>
</form>

<p class="query-totals"><?= h(l('label_total')) ?>: <strong><?= number_format($totalHours, 2) ?> h</strong></p>

<?php if (empty($entries)): ?>
  <p class="nodata"><?= h(l('label_no_data')) ?></p>
<?php else: ?>
  <table class="list time-entries">
    <thead>
      <tr>
        <th><?= h(l('field_spent_on')) ?></th>
        <th><?= h(l('label_project')) ?></th>
        <th><?= h(l('label_user')) ?></th>
        <th><?= h(l('field_activity')) ?></th>
        <th><?= h(l('label_issue')) ?></th>
        <th><?= h(l('field_comments')) ?></th>
        <th><?= h(l('field_hours')) ?></th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($entries as $te): ?>
        <tr>
          <td><?= h(format_date($te['spent_on'])) ?></td>
          <td><a href="/projects/<?= rawurlencode((string)$te['project_identifier']) ?>"><?= h($te['project_name']) ?></a></td>
          <td><?= link_to_user(['id' => $te['user_id'], 'login' => $te['login'], 'firstname' => $te['firstname'], 'lastname' => $te['lastname']]) ?></td>
          <td><?= h($te['activity_name']) ?></td>
          <td>
            <?php if ($te['issue_id']): ?>
              <a href="/issues/<?= (int)$te['issue_id'] ?>"><?= h($te['tracker_name']) ?> #<?= (int)$te['issue_id'] ?>: <?= h($te['issue_subject']) ?></a>
            <?php endif; ?>
          </td>
          <td><?= h($te['comments']) ?></td>
          <td class="hours"><strong><?= number_format((float)$te['hours'], 2) ?></strong></td>
          <td class="buttons">
            <a href="/time_entries/<?= (int)$te['id'] ?>/edit"><?= h(l('button_edit')) ?></a>
            <form class="inline-form" action="/time_entries/<?= (int)$te['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
              <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
