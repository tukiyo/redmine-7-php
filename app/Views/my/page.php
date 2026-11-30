<h2><?= h(l('label_my_page')) ?></h2>

<div class="splitcontent">
  <div class="splitcontentleft">
    <div class="mypage-box">
      <h3><a href="/issues?assigned_to_id=me"><?= h(l('label_assigned_to_me_issues')) ?></a> (<?= count($assignedIssues) ?>)</h3>
      <?php if (empty($assignedIssues)): ?>
        <p class="nodata"><?= h(l('label_no_data')) ?></p>
      <?php else: ?>
        <table class="list issues">
          <thead><tr><th>#</th><th><?= h(l('label_project')) ?></th><th><?= h(l('field_tracker')) ?></th><th><?= h(l('field_subject')) ?></th><th><?= h(l('field_status')) ?></th></tr></thead>
          <tbody>
            <?php foreach ($assignedIssues as $i): ?>
              <tr>
                <td class="id"><a href="/issues/<?= (int)$i['id'] ?>"><?= (int)$i['id'] ?></a></td>
                <td><a href="/projects/<?= rawurlencode((string)$i['project_identifier']) ?>"><?= h($i['project_name']) ?></a></td>
                <td><?= h($i['tracker_name']) ?></td>
                <td class="subject"><a href="/issues/<?= (int)$i['id'] ?>"><?= h($i['subject']) ?></a></td>
                <td><?= h($i['status_name']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="mypage-box">
      <h3><a href="/issues?author_id=me"><?= h(l('label_reported_issues')) ?></a> (<?= count($reportedIssues) ?>)</h3>
      <?php if (empty($reportedIssues)): ?>
        <p class="nodata"><?= h(l('label_no_data')) ?></p>
      <?php else: ?>
        <table class="list issues">
          <thead><tr><th>#</th><th><?= h(l('label_project')) ?></th><th><?= h(l('field_tracker')) ?></th><th><?= h(l('field_subject')) ?></th><th><?= h(l('field_status')) ?></th></tr></thead>
          <tbody>
            <?php foreach ($reportedIssues as $i): ?>
              <tr>
                <td class="id"><a href="/issues/<?= (int)$i['id'] ?>"><?= (int)$i['id'] ?></a></td>
                <td><a href="/projects/<?= rawurlencode((string)$i['project_identifier']) ?>"><?= h($i['project_name']) ?></a></td>
                <td><?= h($i['tracker_name']) ?></td>
                <td class="subject"><a href="/issues/<?= (int)$i['id'] ?>"><?= h($i['subject']) ?></a></td>
                <td><?= h($i['status_name']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <div class="splitcontentright">
    <div class="mypage-box">
      <h3><?= h(l('label_watched_issues')) ?> (<?= count($watchedIssues) ?>)</h3>
      <?php if (empty($watchedIssues)): ?>
        <p class="nodata"><?= h(l('label_no_data')) ?></p>
      <?php else: ?>
        <table class="list issues">
          <thead><tr><th>#</th><th><?= h(l('label_project')) ?></th><th><?= h(l('field_subject')) ?></th><th><?= h(l('field_status')) ?></th></tr></thead>
          <tbody>
            <?php foreach ($watchedIssues as $i): ?>
              <tr>
                <td class="id"><a href="/issues/<?= (int)$i['id'] ?>"><?= (int)$i['id'] ?></a></td>
                <td><a href="/projects/<?= rawurlencode((string)$i['project_identifier']) ?>"><?= h($i['project_name']) ?></a></td>
                <td class="subject"><a href="/issues/<?= (int)$i['id'] ?>"><?= h($i['subject']) ?></a></td>
                <td><?= h($i['status_name']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="mypage-box">
      <h3><a href="/time_entries"><?= h(l('label_spent_time')) ?></a> (<?= number_format($totalRecentHours, 2) ?> h)</h3>
      <?php if (empty($recentTime)): ?>
        <p class="nodata"><?= h(l('label_no_data')) ?></p>
      <?php else: ?>
        <table class="list time-entries">
          <thead><tr><th><?= h(l('field_spent_on')) ?></th><th><?= h(l('label_project')) ?></th><th><?= h(l('field_activity')) ?></th><th><?= h(l('field_hours')) ?></th></tr></thead>
          <tbody>
            <?php foreach ($recentTime as $te): ?>
              <tr>
                <td><?= h(format_date($te['spent_on'])) ?></td>
                <td><a href="/projects/<?= rawurlencode((string)$te['project_identifier']) ?>"><?= h($te['project_name']) ?></a></td>
                <td><?= h($te['activity_name']) ?></td>
                <td class="hours"><?= number_format((float)$te['hours'], 2) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>
</div>
