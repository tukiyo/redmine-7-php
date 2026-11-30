<div class="contextual">
  <?php if ($currentUser && (int)$currentUser['admin'] === 1): ?>
    <a class="icon icon-edit" href="/users/<?= (int)$user['id'] ?>/edit"><?= sprite_icon('edit', l('button_edit')) ?></a>
  <?php endif; ?>
</div>
<h2><?= user_avatar($user, 32) ?> <?= h(user_full_name($user)) ?></h2>

<div class="splitcontent">
  <div class="splitcontentleft">
    <div class="box">
      <ul>
        <li><?= h(l('field_login')) ?>: <?= h($user['login']) ?></li>
        <li><?= h(l('field_created_on')) ?>: <?= h(format_date($user['created_on'])) ?></li>
        <li><?= h(l('field_last_login_on')) ?>: <?= h(format_time($user['last_login_on']) ?: '-') ?></li>
      </ul>
    </div>
    <h3><?= h(l('label_project_plural')) ?></h3>
    <?php if (empty($memberships)): ?>
      <p class="nodata"><?= h(l('label_no_data')) ?></p>
    <?php else: ?>
      <ul>
        <?php foreach ($memberships as $m): ?>
          <li><a href="/projects/<?= rawurlencode((string)$m['identifier']) ?>"><?= h($m['project_name']) ?></a> (<?= h($m['role_names']) ?>)</li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <div class="splitcontentright">
    <h3><?= h(l('label_issue_plural')) ?></h3>
    <p><?= h(l('label_reported_issues')) ?>: <strong><?= (int)$reportedCount ?></strong> | <?= h(l('label_assigned_to_me_issues')) ?>: <strong><?= (int)$assignedCount ?></strong></p>
    <?php if (!empty($recentIssues)): ?>
      <table class="list issues">
        <thead><tr><th>#</th><th><?= h(l('label_project')) ?></th><th><?= h(l('field_subject')) ?></th><th><?= h(l('field_status')) ?></th></tr></thead>
        <tbody>
          <?php foreach ($recentIssues as $i): ?>
            <tr>
              <td><a href="/issues/<?= (int)$i['id'] ?>"><?= (int)$i['id'] ?></a></td>
              <td><?= h($i['project_name']) ?></td>
              <td><a href="/issues/<?= (int)$i['id'] ?>"><?= h($i['subject']) ?></a></td>
              <td><?= h($i['status_name']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
