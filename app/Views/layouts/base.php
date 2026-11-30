<?php
use Redmine\Core\Auth;
use Redmine\Core\I18n;
use Redmine\Core\Setting;
use Redmine\Core\View;
use Redmine\Models\Project;

$project = $project ?? null;
$currentUser = $currentUser ?? Auth::user();
$currentMenuItem = $currentMenuItem ?? '';
$request = $request ?? null;
$flashes = $flashes ?? [];
$allProjects = $allProjects ?? Project::visibleForUser($currentUser);

$appTitle = (string)Setting::get('app_title', 'Redmine');
$htmlTitle = isset($pageTitle) && $pageTitle !== ''
    ? ($project ? "{$pageTitle} - {$project['name']} - {$appTitle}" : "{$pageTitle} - {$appTitle}")
    : $appTitle;
$hasSidebar = View::hasSection('sidebar');
$enabledModules = $project ? Project::enabledModules((int)$project['id']) : [];
$projIdent = $project ? rawurlencode((string)$project['identifier']) : '';
$bodyClasses = [];
if ($project) {
    $bodyClasses[] = 'project-' . $project['identifier'];
    $bodyClasses[] = 'has-main-menu';
}
$bodyClassAttr = implode(' ', $bodyClasses);
?>
<!DOCTYPE html>
<html lang="<?= h(I18n::getLocale()) ?>" dir="<?= h(l('direction')) ?>">
<head>
<meta charset="utf-8" />
<title><?= h($htmlTitle) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Redmine 7.0.3 PHP 8" />
<meta name="csrf-token" content="<?= h(csrf_token()) ?>" />
<link rel="icon" href="/favicon.ico" />
<link rel="stylesheet" href="/assets/stylesheets/application.css" media="all" />
<link rel="stylesheet" href="/assets/stylesheets/dropdown.css" media="all" />
<link rel="stylesheet" href="/assets/stylesheets/responsive.css" media="all" />
<link rel="stylesheet" href="/assets/stylesheets/gantt.css" media="all" />
<style>
  /* Clean adjustments for PHP 8 port compatibility */
  .dropdown-content.hidden { display: none !important; }
  #header h1 { color: var(--oc-white); margin-block: 0; }
  #quick-search select#project_quick_jump_box {
    block-size: 24px;
    padding: 0 22px 0 6px;
    font-size: 0.8125rem;
    border: 1px solid var(--oc-gray-4);
    border-radius: 3px;
    background-color: var(--oc-white);
    color: var(--oc-gray-9);
    max-width: 220px;
  }
  .inline-form { display: inline; margin: 0; padding: 0; }
  .inline-form button.link-btn {
    background: none; border: none; padding: 0; color: #169; cursor: pointer;
    font: inherit; text-decoration: none;
  }
  .inline-form button.link-btn:hover { text-decoration: underline; color: #c61a1a; }
  .reaction-btn {
    display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px;
    border: 1px solid #ced4da; border-radius: 12px; background: #f8f9fa; cursor: pointer; font-size: 0.8rem;
  }
  .reaction-btn.active { background: #e7f5ff; border-color: #339af0; color: #1971c2; font-weight: 600; }
  .badge-status { display: inline-block; padding: 2px 6px; border-radius: 3px; font-size: 0.78rem; font-weight: 600; background: #e9ecef; color: #495057; }
  .badge-status.closed { background: #d3f9d8; color: #2b8a3e; }
  .badge-priority-high { color: #d9480f; font-weight: 600; }
  .badge-priority-urgent, .badge-priority-immediate { color: #c92a2a; font-weight: 700; }
  table.cal { width: 100%; border-collapse: collapse; table-layout: fixed; }
  table.cal th { background: #f1f3f5; padding: 6px; border: 1px solid #dee2e6; text-align: center; }
  table.cal td { border: 1px solid #dee2e6; vertical-align: top; height: 95px; padding: 4px; background: #fff; }
  table.cal td.odd { background: #f8f9fa; color: #868e96; }
  table.cal td.today { background: #fff9db; }
  table.cal .day-num { font-weight: 600; font-size: 0.82rem; margin-bottom: 4px; text-align: right; }
  table.cal .cal-event { font-size: 0.75rem; padding: 2px 4px; margin-bottom: 2px; border-radius: 2px; background: #e7f5ff; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  table.cal .cal-event.due { background: #fff0f6; border-left: 3px solid #e64980; }
  table.cal .cal-event.start { background: #ebfbee; border-left: 3px solid #40c057; }
  table.cal .cal-event.version { background: #fff3bf; border-left: 3px solid #fab005; font-weight: 600; }
  .gantt-wrap { overflow-x: auto; border: 1px solid #dee2e6; background: #fff; }
  .gantt-table { border-collapse: collapse; width: max-content; min-width: 100%; font-size: 0.8rem; }
  .gantt-table th, .gantt-table td { border: 1px solid #e9ecef; padding: 3px 6px; }
  .gantt-table th { background: #f1f3f5; position: sticky; top: 0; }
  .gantt-subject-col { min-width: 260px; max-width: 320px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; position: sticky; left: 0; background: #fff; z-index: 2; }
  .gantt-bar-cell { position: relative; padding: 0 !important; height: 24px; }
  .gantt-bar { position: absolute; top: 5px; height: 14px; background: #adb5bd; border-radius: 2px; overflow: hidden; }
  .gantt-bar-done { height: 100%; background: #40c057; }
  .gantt-bar.overdue { background: #fa5252; }
  .gantt-today-line { position: absolute; top: 0; bottom: 0; width: 2px; background: #fa5252; z-index: 1; opacity: 0.7; }
</style>
<script src="/assets/javascripts/app.js" defer></script>
</head>
<body class="<?= h($bodyClassAttr) ?>" data-text-formatting="common_mark">
<div id="wrapper">

<nav class="top-menu" id="top-menu">
  <div class="general-menu">
    <div class="top-menu__links">
      <ul>
        <li><a class="home" href="/"><?= h(l('label_home')) ?></a></li>
        <?php if ($currentUser): ?>
          <li><a class="my-page" href="/my/page"><?= h(l('label_my_page')) ?></a></li>
        <?php endif; ?>
        <li><a class="projects" href="/projects"><?= h(l('label_project_plural')) ?></a></li>
        <li><a class="issues" href="/issues"><?= h(l('label_issue_plural')) ?></a></li>
        <li><a class="activity" href="/activity"><?= h(l('label_activity')) ?></a></li>
        <?php if ($currentUser && (int)$currentUser['admin'] === 1): ?>
          <li><a class="administration" href="/admin"><?= h(l('label_administration')) ?></a></li>
        <?php endif; ?>
        <li><a class="help" href="https://www.redmine.org/guide" target="_blank" rel="noopener"><?= h(l('label_help')) ?></a></li>
      </ul>
    </div>
  </div>

  <div class="profile-menu">
    <?php if ($currentUser): ?>
      <div id="account" class="dropdown">
        <a href="#" class="dropdown-trigger" data-dropdown-toggle>
          <?= user_avatar($currentUser, 20) ?>
          <span style="margin-left:4px;"><?= h($currentUser['login']) ?></span>
          <?= sprite_icon('angle-down', null, 14) ?>
        </a>
        <div class="dropdown-content hidden">
          <div class="user-info">
            <span class="user-name"><?= h(user_full_name($currentUser)) ?></span>
            <span class="user-login">@<?= h($currentUser['login']) ?></span>
          </div>
          <div class="dropdown-divider"></div>
          <ul>
            <li><a href="/my/account"><?= h(l('label_my_account')) ?></a></li>
            <li><a href="/webhooks"><?= h(l('label_webhook_plural')) ?></a></li>
            <li><a href="/logout"><?= h(l('label_logout')) ?></a></li>
          </ul>
        </div>
      </div>
    <?php else: ?>
      <div id="account" class="top-menu__links">
        <ul>
          <li><a class="login" href="/login"><?= h(l('label_login')) ?></a></li>
          <?php if (Setting::get('self_registration', '3') !== '0'): ?>
            <li><a class="register" href="/account/register"><?= h(l('label_register')) ?></a></li>
          <?php endif; ?>
        </ul>
      </div>
    <?php endif; ?>
  </div>
</nav>

<div id="header">
  <div id="quick-search">
    <form action="<?= $project ? "/projects/{$projIdent}/search" : '/search' ?>" method="get">
      <label for="q"><a href="<?= $project ? "/projects/{$projIdent}/search" : '/search' ?>"><?= h(l('label_search')) ?></a>:</label>
      <input type="text" name="q" id="q" size="20" class="small" value="<?= h($request ? $request->get('q', '') : '') ?>" />
    </form>
    <?php if (!empty($allProjects)): ?>
      <select id="project_quick_jump_box">
        <option value=""><?= h(l('label_jump_to_a_project')) ?></option>
        <option value="" disabled>---</option>
        <?php foreach ($allProjects as $p): ?>
          <option value="/projects/<?= rawurlencode((string)$p['identifier']) ?>"<?= ($project && (int)$project['id'] === (int)$p['id']) ? ' selected' : '' ?>>
            <?= h($p['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    <?php endif; ?>
  </div>

  <h1>
    <?php if ($project): ?>
      <span class="current-project"><?= h($project['name']) ?></span>
    <?php else: ?>
      <?= h($appTitle) ?>
    <?php endif; ?>
  </h1>

  <?php if ($project): ?>
    <div id="main-menu" class="tabs">
      <ul>
        <li><a class="overview<?= $currentMenuItem === 'overview' ? ' selected' : '' ?>" href="/projects/<?= $projIdent ?>"><?= h(l('label_overview')) ?></a></li>
        <li><a class="activity<?= $currentMenuItem === 'activity' ? ' selected' : '' ?>" href="/projects/<?= $projIdent ?>/activity"><?= h(l('label_activity')) ?></a></li>
        <?php if (in_array('issue_tracking', $enabledModules, true)): ?>
          <li><a class="roadmap<?= $currentMenuItem === 'roadmap' ? ' selected' : '' ?>" href="/projects/<?= $projIdent ?>/roadmap"><?= h(l('label_roadmap')) ?></a></li>
          <li><a class="issues<?= $currentMenuItem === 'issues' ? ' selected' : '' ?>" href="/projects/<?= $projIdent ?>/issues"><?= h(l('label_issue_plural')) ?></a></li>
          <?php if (can('add_issues', $project)): ?>
            <li><a class="new-issue<?= $currentMenuItem === 'new_issue' ? ' selected' : '' ?>" href="/projects/<?= $projIdent ?>/issues/new">+ <?= h(l('label_issue_new')) ?></a></li>
          <?php endif; ?>
        <?php endif; ?>
        <?php if (in_array('time_tracking', $enabledModules, true)): ?>
          <li><a class="time-entries<?= $currentMenuItem === 'time_entries' ? ' selected' : '' ?>" href="/projects/<?= $projIdent ?>/time_entries"><?= h(l('label_spent_time')) ?></a></li>
        <?php endif; ?>
        <?php if (in_array('gantt', $enabledModules, true)): ?>
          <li><a class="gantt<?= $currentMenuItem === 'gantt' ? ' selected' : '' ?>" href="/projects/<?= $projIdent ?>/issues/gantt"><?= h(l('label_gantt')) ?></a></li>
        <?php endif; ?>
        <?php if (in_array('calendar', $enabledModules, true)): ?>
          <li><a class="calendar<?= $currentMenuItem === 'calendar' ? ' selected' : '' ?>" href="/projects/<?= $projIdent ?>/issues/calendar"><?= h(l('label_calendar')) ?></a></li>
        <?php endif; ?>
        <?php if (in_array('news', $enabledModules, true)): ?>
          <li><a class="news<?= $currentMenuItem === 'news' ? ' selected' : '' ?>" href="/projects/<?= $projIdent ?>/news"><?= h(l('label_news_plural')) ?></a></li>
        <?php endif; ?>
        <?php if (in_array('documents', $enabledModules, true)): ?>
          <li><a class="documents<?= $currentMenuItem === 'documents' ? ' selected' : '' ?>" href="/projects/<?= $projIdent ?>/documents"><?= h(l('label_document_plural')) ?></a></li>
        <?php endif; ?>
        <?php if (in_array('wiki', $enabledModules, true)): ?>
          <li><a class="wiki<?= $currentMenuItem === 'wiki' ? ' selected' : '' ?>" href="/projects/<?= $projIdent ?>/wiki"><?= h(l('label_wiki')) ?></a></li>
        <?php endif; ?>
        <?php if (in_array('boards', $enabledModules, true)): ?>
          <li><a class="boards<?= $currentMenuItem === 'boards' ? ' selected' : '' ?>" href="/projects/<?= $projIdent ?>/boards"><?= h(l('label_board_plural')) ?></a></li>
        <?php endif; ?>
        <?php if (in_array('files', $enabledModules, true)): ?>
          <li><a class="files<?= $currentMenuItem === 'files' ? ' selected' : '' ?>" href="/projects/<?= $projIdent ?>/files"><?= h(l('label_attachment_plural')) ?></a></li>
        <?php endif; ?>
        <?php if (can('edit_project', $project)): ?>
          <li><a class="settings<?= $currentMenuItem === 'settings' ? ' selected' : '' ?>" href="/projects/<?= $projIdent ?>/settings"><?= h(l('label_settings')) ?></a></li>
        <?php endif; ?>
      </ul>
    </div>
  <?php endif; ?>
</div>

<div id="main" class="<?= $hasSidebar ? '' : 'nosidebar' ?>">
  <?php if ($hasSidebar): ?>
    <div id="sidebar">
      <div id="sidebar-wrapper">
        <?= View::section('sidebar') ?>
      </div>
    </div>
  <?php endif; ?>

  <div id="content">
    <?php foreach ($flashes ?? [] as $type => $msg): ?>
      <div class="flash <?= h($type) ?>" id="flash_<?= h($type) ?>"><?= h($msg) ?></div>
    <?php endforeach; ?>
    <?php if ($project && (int)$project['status'] !== 1): ?>
      <p class="warning"><?= sprite_icon('lock', l('text_project_closed')) ?></p>
    <?php endif; ?>
    <?= $content ?>
    <div style="clear:both;"></div>
  </div>
</div>

<div id="footer">
  Powered by <a href="https://www.redmine.org/" target="_blank" rel="noopener">Redmine</a> 7.0.3 (PHP <?= h(PHP_VERSION) ?> + SQLite3 Port) &copy; 2006-2026 Jean-Philippe Lang
</div>

</div>
</body>
</html>
