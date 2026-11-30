<?php
$basePath = $project ? '/projects/' . rawurlencode((string)$project['identifier']) . '/issues' : '/issues';
$sortLink = function (string $col, string $label) use ($basePath, $filters): string {
    $nextDir = ($filters['sort'] === $col && $filters['dir'] === 'asc') ? 'desc' : 'asc';
    $q = array_merge($filters, ['sort' => $col, 'dir' => $nextDir]);
    unset($q['project_id']);
    $arrow = $filters['sort'] === $col ? ($filters['dir'] === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a href="' . h($basePath . '?' . http_build_query($q)) . '">' . h($label) . $arrow . '</a>';
};
?>
<?php start_section('sidebar'); ?>
<h3><?= h(l('label_issue_plural')) ?></h3>
<ul>
  <li><a href="<?= h($basePath) ?>?status_id=all"><?= h(l('label_all')) ?></a></li>
  <li><a href="<?= h($basePath) ?>?status_id=open"><?= h(l('label_open_issues')) ?></a></li>
  <li><a href="<?= h($basePath) ?>?status_id=closed"><?= h(l('label_closed_issues')) ?></a></li>
  <?php if ($project): ?>
    <li><a href="/projects/<?= rawurlencode((string)$project['identifier']) ?>/issues/report"><?= h(l('label_summary')) ?></a></li>
  <?php endif; ?>
  <li><a href="<?= $project ? '/projects/' . rawurlencode((string)$project['identifier']) : '' ?>/issues/calendar"><?= h(l('label_calendar')) ?></a></li>
  <li><a href="<?= $project ? '/projects/' . rawurlencode((string)$project['identifier']) : '' ?>/issues/gantt"><?= h(l('label_gantt')) ?></a></li>
</ul>
<?php end_section(); ?>

<div class="contextual">
  <?php if (can('add_issues', $project)): ?>
    <a class="icon icon-add" href="<?= h($basePath) ?>/new"><?= sprite_icon('add', l('label_issue_new')) ?></a>
  <?php endif; ?>
</div>

<h2><?= h(l('label_issue_plural')) ?></h2>

<form action="<?= h($basePath) ?>" method="get" id="query_form">
  <fieldset id="filters" class="collapsible">
    <legend><?= h(l('label_filter_plural')) ?></legend>
    <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
      <label><?= h(l('field_status')) ?>:
        <select name="status_id">
          <option value="open"<?= $filters['status_id'] === 'open' ? ' selected' : '' ?>><?= h(l('label_open_issues')) ?></option>
          <option value="all"<?= $filters['status_id'] === 'all' ? ' selected' : '' ?>><?= h(l('label_all')) ?></option>
          <option value="closed"<?= $filters['status_id'] === 'closed' ? ' selected' : '' ?>><?= h(l('label_closed_issues')) ?></option>
          <?php foreach ($statuses as $s): ?>
            <option value="<?= (int)$s['id'] ?>"<?= $filters['status_id'] === (string)$s['id'] ? ' selected' : '' ?>><?= h($s['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label><?= h(l('field_tracker')) ?>:
        <select name="tracker_id">
          <option value=""><?= h(l('label_all')) ?></option>
          <?php foreach ($trackers as $t): ?>
            <option value="<?= (int)$t['id'] ?>"<?= $filters['tracker_id'] === (string)$t['id'] ? ' selected' : '' ?>><?= h($t['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label><?= h(l('field_priority')) ?>:
        <select name="priority_id">
          <option value=""><?= h(l('label_all')) ?></option>
          <?php foreach ($priorities as $p): ?>
            <option value="<?= (int)$p['id'] ?>"<?= $filters['priority_id'] === (string)$p['id'] ? ' selected' : '' ?>><?= h($p['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label><?= h(l('field_assigned_to')) ?>:
        <select name="assigned_to_id">
          <option value=""><?= h(l('label_all')) ?></option>
          <?php if ($currentUser): ?><option value="me"<?= $filters['assigned_to_id'] === 'me' ? ' selected' : '' ?>>&lt;&lt; me &gt;&gt;</option><?php endif; ?>
          <option value="none"<?= $filters['assigned_to_id'] === 'none' ? ' selected' : '' ?>>&lt;&lt; none &gt;&gt;</option>
          <?php foreach ($assignees as $u): ?>
            <option value="<?= (int)$u['id'] ?>"<?= $filters['assigned_to_id'] === (string)$u['id'] ? ' selected' : '' ?>><?= h(user_full_name($u)) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php if (!empty($versions)): ?>
        <label><?= h(l('field_fixed_version')) ?>:
          <select name="fixed_version_id">
            <option value=""><?= h(l('label_all')) ?></option>
            <?php foreach ($versions as $v): ?>
              <option value="<?= (int)$v['id'] ?>"<?= $filters['fixed_version_id'] === (string)$v['id'] ? ' selected' : '' ?>><?= h($v['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      <?php endif; ?>
      <label><?= h(l('label_search')) ?>: <input type="text" name="q" value="<?= h($filters['q']) ?>" size="18" /></label>
      <input type="submit" value="<?= h(l('button_apply')) ?>" />
      <a href="<?= h($basePath) ?>"><?= h(l('button_clear')) ?></a>
    </div>
  </fieldset>
</form>

<?php if (empty($issues)): ?>
  <p class="nodata"><?= h(l('label_no_data')) ?></p>
<?php else: ?>
  <div class="autoscroll">
    <table class="list issues">
      <thead>
        <tr>
          <th><?= $sortLink('id', '#') ?></th>
          <?php if (!$project): ?><th><?= $sortLink('project', l('label_project')) ?></th><?php endif; ?>
          <th><?= $sortLink('tracker', l('field_tracker')) ?></th>
          <th><?= $sortLink('status', l('field_status')) ?></th>
          <th><?= $sortLink('priority', l('field_priority')) ?></th>
          <th><?= $sortLink('subject', l('field_subject')) ?></th>
          <th><?= $sortLink('assigned_to', l('field_assigned_to')) ?></th>
          <th><?= $sortLink('due_date', l('field_due_date')) ?></th>
          <th><?= $sortLink('done_ratio', l('field_done_ratio')) ?></th>
          <th><?= $sortLink('updated_on', l('field_updated_on')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($issues as $idx => $i): ?>
          <tr class="issue <?= $idx % 2 === 0 ? 'odd' : 'even' ?> <?= (int)$i['status_is_closed'] === 1 ? 'closed' : '' ?> priority-<?= (int)$i['priority_position'] ?>">
            <td class="id"><a href="/issues/<?= (int)$i['id'] ?>"><?= (int)$i['id'] ?></a></td>
            <?php if (!$project): ?>
              <td class="project"><a href="/projects/<?= rawurlencode((string)$i['project_identifier']) ?>"><?= h($i['project_name']) ?></a></td>
            <?php endif; ?>
            <td class="tracker"><?= h($i['tracker_name']) ?></td>
            <td class="status"><span class="badge-status<?= (int)$i['status_is_closed'] === 1 ? ' closed' : '' ?>"><?= h($i['status_name']) ?></span></td>
            <td class="priority"><?= h($i['priority_name']) ?></td>
            <td class="subject"><a href="/issues/<?= (int)$i['id'] ?>"><?= h($i['subject']) ?></a></td>
            <td class="assigned_to">
              <?= $i['assigned_to_id'] ? link_to_user(['id' => $i['assigned_to_id'], 'login' => $i['assigned_login'], 'firstname' => $i['assigned_firstname'], 'lastname' => $i['assigned_lastname'], 'type' => $i['assigned_type']]) : '' ?>
            </td>
            <td class="due_date"><?= h(format_date($i['due_date'])) ?></td>
            <td class="done_ratio"><?= progress_bar((int)$i['done_ratio'], '60px') ?></td>
            <td class="updated_on"><?= h(format_time($i['updated_on'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?= pagination_links($page, $perPage, $total, $basePath, $request->query) ?>

  <p class="other-formats">
    Export:
    <a href="<?= h($basePath . '.csv?' . http_build_query($request->query)) ?>">CSV</a> |
    <a href="<?= h($basePath . '.json?' . http_build_query($request->query)) ?>">JSON</a>
  </p>
<?php endif; ?>
