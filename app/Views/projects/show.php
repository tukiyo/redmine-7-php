<?php $ident = rawurlencode((string)$project['identifier']); ?>
<div class="contextual">
  <?php if (can('add_subprojects', $project)): ?>
    <a class="icon icon-add" href="/projects/new?parent_id=<?= (int)$project['id'] ?>"><?= sprite_icon('add', l('label_subproject_plural')) ?></a>
  <?php endif; ?>
  <?php if (can('close_project', $project)): ?>
    <?php if ((int)$project['status'] === 1): ?>
      <form class="inline-form" action="/projects/<?= $ident ?>/close" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
        <?= csrf_field() ?><button type="submit" class="link-btn"><?= sprite_icon('lock', l('button_close')) ?></button>
      </form>
    <?php elseif ((int)$project['status'] === 5): ?>
      <form class="inline-form" action="/projects/<?= $ident ?>/reopen" method="post">
        <?= csrf_field() ?><button type="submit" class="link-btn"><?= sprite_icon('unlock', l('button_reopen')) ?></button>
      </form>
    <?php endif; ?>
  <?php endif; ?>
</div>

<h2><?= h(l('label_overview')) ?></h2>

<div class="splitcontent">
  <div class="splitcontentleft">
    <?php if (!empty($project['description'])): ?>
      <div class="wiki"><?= format_text($project['description'], $project) ?></div>
    <?php endif; ?>

    <?php if (!empty($project['homepage']) || !empty($customFields)): ?>
      <ul>
        <?php if (!empty($project['homepage'])): ?>
          <li><?= h(l('field_homepage')) ?>: <a href="<?= h($project['homepage']) ?>" target="_blank" rel="noopener"><?= h($project['homepage']) ?></a></li>
        <?php endif; ?>
        <?php foreach ($customFields as $cf): ?>
          <?php if (($customValues[$cf['id']] ?? '') !== ''): ?>
            <li><?= h($cf['name']) ?>: <?= h($customValues[$cf['id']]) ?></li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <div class="issues box">
      <h3><?= sprite_icon('issue', l('label_issue_tracking')) ?></h3>
      <table class="list issue-report">
        <thead>
          <tr><th><?= h(l('field_tracker')) ?></th><th><?= h(l('label_open_issues')) ?></th><th><?= h(l('label_closed_issues')) ?></th><th><?= h(l('label_total')) ?></th></tr>
        </thead>
        <tbody>
          <?php foreach ($trackerStats as $ts): ?>
            <tr>
              <td class="name"><a href="/projects/<?= $ident ?>/issues?tracker_id=<?= (int)$ts['id'] ?>"><?= h($ts['name']) ?></a></td>
              <td><?= (int)$ts['open_count'] ?></td>
              <td><?= (int)$ts['closed_count'] ?></td>
              <td><strong><?= (int)$ts['total_count'] ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <p>
        <a href="/projects/<?= $ident ?>/issues"><?= h(l('label_issue_plural')) ?></a> |
        <a href="/projects/<?= $ident ?>/issues/report"><?= h(l('label_summary')) ?></a> |
        <a href="/projects/<?= $ident ?>/issues/calendar"><?= h(l('label_calendar')) ?></a> |
        <a href="/projects/<?= $ident ?>/issues/gantt"><?= h(l('label_gantt')) ?></a>
      </p>
    </div>

    <div class="spent_time box">
      <h3><?= sprite_icon('time', l('label_spent_time')) ?></h3>
      <ul>
        <li><?= h(l('field_estimated_hours')) ?>: <strong><?= number_format($totalEstimatedHours, 2) ?> h</strong></li>
        <li><?= h(l('field_spent_hours')) ?>: <strong><?= number_format($totalSpentHours, 2) ?> h</strong></li>
      </ul>
      <p>
        <?php if (can('log_time', $project)): ?>
          <a href="/projects/<?= $ident ?>/time_entries/new"><?= h(l('label_log_time')) ?></a> |
        <?php endif; ?>
        <a href="/projects/<?= $ident ?>/time_entries"><?= h(l('label_spent_time')) ?></a> |
        <a href="/projects/<?= $ident ?>/time_entries/report"><?= h(l('label_report_plural')) ?></a>
      </p>
    </div>
  </div>

  <div class="splitcontentright">
    <div class="members box">
      <h3><?= sprite_icon('group', l('label_member_plural')) ?></h3>
      <?php if (empty($membersByRole)): ?>
        <p class="nodata"><?= h(l('label_no_data')) ?></p>
      <?php else: ?>
        <?php foreach ($membersByRole as $roleName => $roleMembers): ?>
          <p><strong><?= h($roleName) ?></strong>:
            <?= implode(', ', array_map(fn($m) => link_to_user(['id' => $m['user_id'], 'login' => $m['login'], 'firstname' => $m['firstname'], 'lastname' => $m['lastname'], 'type' => $m['type']]), $roleMembers)) ?>
          </p>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <?php if (!empty($latestNews)): ?>
      <div class="news box">
        <h3><?= sprite_icon('news', l('label_news_latest')) ?></h3>
        <?php foreach ($latestNews as $n): ?>
          <p><a href="/news/<?= (int)$n['id'] ?>"><?= h($n['title']) ?></a><br>
            <span class="author"><?= h(user_full_name($n)) ?> - <?= h(time_ago($n['created_on'])) ?></span></p>
        <?php endforeach; ?>
        <p><a href="/projects/<?= $ident ?>/news"><?= h(l('label_news_plural')) ?></a></p>
      </div>
    <?php endif; ?>

    <?php if (!empty($subprojects)): ?>
      <div class="projects box">
        <h3><?= h(l('label_subproject_plural')) ?></h3>
        <ul>
          <?php foreach ($subprojects as $sp): ?>
            <li><a href="/projects/<?= rawurlencode((string)$sp['identifier']) ?>"><?= h($sp['name']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </div>
</div>
