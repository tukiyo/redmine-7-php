<?php
use Redmine\Core\Setting;
use Redmine\Models\Journal;

$ident = rawurlencode((string)$project['identifier']);
?>
<?php start_section('sidebar'); ?>
<h3><?= h(l('label_issue_watchers')) ?> (<?= count($watchers) ?>)</h3>
<?php if (empty($watchers)): ?>
  <p class="nodata">-</p>
<?php else: ?>
  <ul class="watchers">
    <?php foreach ($watchers as $w): ?>
      <li><?= user_avatar($w, 16) ?> <?= link_to_user($w) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
<?php end_section(); ?>

<div class="contextual">
  <?php if (can('edit_issues', $project) || can('add_issue_notes', $project)): ?>
    <a class="icon icon-edit" href="#update" data-toggle-target="update"><?= sprite_icon('edit', l('button_edit')) ?></a>
  <?php endif; ?>
  <?php if (can('log_time', $project)): ?>
    <a class="icon icon-time-add" href="/issues/<?= (int)$issue['id'] ?>/time_entries/new"><?= sprite_icon('time-add', l('label_log_time')) ?></a>
  <?php endif; ?>
  <?php if ($currentUser): ?>
    <form class="inline-form" action="/issues/<?= (int)$issue['id'] ?>/watch" method="post">
      <?= csrf_field() ?>
      <button type="submit" class="link-btn">
        <?= sprite_icon($isWatched ? 'fav' : 'fav-off', $isWatched ? l('button_unwatch') : l('button_watch')) ?>
      </button>
    </form>
  <?php endif; ?>
  <?php if (can('add_issues', $project)): ?>
    <a class="icon icon-copy" href="/issues/<?= (int)$issue['id'] ?>/copy"><?= sprite_icon('copy', l('button_copy')) ?></a>
  <?php endif; ?>
  <?php if (can('delete_issues', $project)): ?>
    <form class="inline-form" action="/issues/<?= (int)$issue['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="link-btn"><?= sprite_icon('del', l('button_delete')) ?></button>
    </form>
  <?php endif; ?>
</div>

<h2><?= h($issue['tracker_name']) ?> #<?= (int)$issue['id'] ?></h2>

<div class="issue details">
  <div class="gravatar-with-child" style="display:flex;align-items:flex-start;gap:12px;">
    <?= user_avatar(['id' => $issue['author_id'], 'login' => $issue['author_login'], 'firstname' => $issue['author_firstname'], 'lastname' => $issue['author_lastname']], 42) ?>
    <div style="flex:1;">
      <?php if ($parent): ?>
        <p style="margin:0 0 4px;font-size:0.85rem;">
          <a href="/issues/<?= (int)$parent['id'] ?>"><?= h($parent['tracker_name']) ?> #<?= (int)$parent['id'] ?>: <?= h($parent['subject']) ?></a> »
        </p>
      <?php endif; ?>
      <div class="subject"><h3><?= h($issue['subject']) ?></h3></div>
      <p class="author">
        <?= link_to_user(['id' => $issue['author_id'], 'login' => $issue['author_login'], 'firstname' => $issue['author_firstname'], 'lastname' => $issue['author_lastname']]) ?>
        (<?= h(format_time($issue['created_on'])) ?>)
        <?php if ($issue['updated_on'] !== $issue['created_on']): ?>
          / <?= h(l('field_updated_on')) ?>: <?= h(time_ago($issue['updated_on'])) ?>
        <?php endif; ?>
      </p>
    </div>
  </div>

  <div class="attributes">
    <div class="splitcontent">
      <div class="splitcontentleft">
        <div class="attribute"><div class="label"><?= h(l('field_status')) ?>:</div><div class="value"><span class="badge-status<?= (int)$issue['status_is_closed'] === 1 ? ' closed' : '' ?>"><?= h($issue['status_name']) ?></span></div></div>
        <div class="attribute"><div class="label"><?= h(l('field_priority')) ?>:</div><div class="value"><?= h($issue['priority_name']) ?></div></div>
        <div class="attribute"><div class="label"><?= h(l('field_assigned_to')) ?>:</div><div class="value">
          <?= $issue['assigned_to_id'] ? link_to_user(['id' => $issue['assigned_to_id'], 'login' => $issue['assigned_login'], 'firstname' => $issue['assigned_firstname'], 'lastname' => $issue['assigned_lastname'], 'type' => $issue['assigned_type']]) : '-' ?>
        </div></div>
        <div class="attribute"><div class="label"><?= h(l('field_category')) ?>:</div><div class="value"><?= h($issue['category_name'] ?: '-') ?></div></div>
        <div class="attribute"><div class="label"><?= h(l('field_fixed_version')) ?>:</div><div class="value">
          <?php if ($issue['fixed_version_id']): ?>
            <a href="/versions/<?= (int)$issue['fixed_version_id'] ?>"><?= h($issue['version_name']) ?></a>
          <?php else: ?>-<?php endif; ?>
        </div></div>
      </div>

      <div class="splitcontentright">
        <div class="attribute"><div class="label"><?= h(l('field_start_date')) ?>:</div><div class="value"><?= h(format_date($issue['start_date']) ?: '-') ?></div></div>
        <div class="attribute"><div class="label"><?= h(l('field_due_date')) ?>:</div><div class="value"><?= h(format_date($issue['due_date']) ?: '-') ?></div></div>
        <div class="attribute"><div class="label"><?= h(l('field_done_ratio')) ?>:</div><div class="value"><?= progress_bar((int)$issue['done_ratio'], '80px', (int)$issue['done_ratio'] . '%') ?></div></div>
        <div class="attribute"><div class="label"><?= h(l('field_estimated_hours')) ?>:</div><div class="value"><?= $issue['estimated_hours'] !== null ? number_format((float)$issue['estimated_hours'], 2) . ' h' : '-' ?></div></div>
        <div class="attribute"><div class="label"><?= h(l('field_spent_hours')) ?>:</div><div class="value">
          <a href="/projects/<?= $ident ?>/time_entries"><?= number_format($spentHours, 2) ?> h</a>
        </div></div>
      </div>
    </div>

    <?php if (!empty($customFields)): ?>
      <div class="splitcontent">
        <?php foreach ($customFields as $cf): ?>
          <div class="attribute"><div class="label"><?= h($cf['name']) ?>:</div><div class="value"><?= h($customValues[$cf['id']] ?? '-') ?></div></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <?php if (trim((string)$issue['description']) !== ''): ?>
    <hr />
    <div class="description">
      <p><strong><?= h(l('field_description')) ?></strong></p>
      <?= format_text($issue['description'], $project) ?>
    </div>
  <?php endif; ?>

  <?php if (Setting::getBool('reactions_enabled')): ?>
    <div style="margin-top:10px;">
      <?php if ($currentUser): ?>
        <form class="inline-form" action="/reactions" method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="reactable_type" value="Issue" />
          <input type="hidden" name="reactable_id" value="<?= (int)$issue['id'] ?>" />
          <input type="hidden" name="back_url" value="/issues/<?= (int)$issue['id'] ?>" />
          <button type="submit" class="reaction-btn<?= $userReacted ? ' active' : '' ?>">👍 <?= (int)$reactionCount ?></button>
        </form>
      <?php else: ?>
        <span class="reaction-btn">👍 <?= (int)$reactionCount ?></span>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($attachments)): ?>
    <hr />
    <div class="attachments">
      <p><strong><?= h(l('label_attachment_plural')) ?></strong></p>
      <?php foreach ($attachments as $att): ?>
        <p>
          <a href="/attachments/<?= (int)$att['id'] ?>"><?= h($att['filename']) ?></a>
          (<a href="/attachments/download/<?= (int)$att['id'] ?>/<?= rawurlencode((string)$att['filename']) ?>">Download</a>,
          <?= h(format_filesize((int)$att['filesize'])) ?>)
          <span class="author"><?= h(user_full_name($att)) ?>, <?= h(format_time($att['created_on'])) ?></span>
        </p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <hr />
  <div id="issue_tree">
    <div class="contextual">
      <?php if (can('add_issues', $project)): ?>
        <a href="/projects/<?= $ident ?>/issues/new?parent_id=<?= (int)$issue['id'] ?>"><?= h(l('button_add')) ?></a>
      <?php endif; ?>
    </div>
    <p><strong><?= h(l('label_subtask_plural')) ?></strong></p>
    <?php if (!empty($children)): ?>
      <table class="list issues">
        <tbody>
          <?php foreach ($children as $ch): ?>
            <tr>
              <td class="subject"><a href="/issues/<?= (int)$ch['id'] ?>"><?= h($ch['tracker_name']) ?> #<?= (int)$ch['id'] ?>: <?= h($ch['subject']) ?></a></td>
              <td><?= h($ch['status_name']) ?></td>
              <td><?= $ch['assigned_to_id'] ? h(trim(($ch['assigned_lastname'] ?? '') . ' ' . ($ch['assigned_firstname'] ?? ''))) : '' ?></td>
              <td><?= progress_bar((int)$ch['done_ratio'], '60px') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <hr />
  <div id="relations">
    <p><strong><?= h(l('label_related_issues')) ?></strong></p>
    <?php if (!empty($relations)): ?>
      <table class="list issues">
        <tbody>
          <?php foreach ($relations as $rel): ?>
            <tr>
              <td><?= h($rel['relation_type']) ?></td>
              <td class="subject"><a href="/issues/<?= (int)$rel['other_issue_id'] ?>"><?= h($rel['other_tracker']) ?> #<?= (int)$rel['other_issue_id'] ?>: <?= h($rel['other_subject']) ?></a></td>
              <td><?= h($rel['other_status']) ?></td>
              <td class="buttons">
                <?php if (can('manage_issue_relations', $project)): ?>
                  <form class="inline-form" action="/issues/<?= (int)$issue['id'] ?>/relations/<?= (int)$rel['id'] ?>/delete" method="post">
                    <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
    <?php if (can('manage_issue_relations', $project)): ?>
      <form action="/issues/<?= (int)$issue['id'] ?>/relations" method="post" style="margin-top:6px;">
        <?= csrf_field() ?>
        <select name="relation_type">
          <option value="relates">relates to</option>
          <option value="duplicates">duplicates</option>
          <option value="blocks">blocks</option>
          <option value="precedes">precedes</option>
        </select>
        # <input type="number" name="issue_to_id" size="8" placeholder="Issue ID" required />
        <input type="submit" value="<?= h(l('button_add')) ?>" />
      </form>
    <?php endif; ?>
  </div>
</div>

<?php if (!empty($journals)): ?>
  <div id="history">
    <h3><?= h(l('label_history')) ?></h3>
    <?php foreach ($journals as $idx => $j): ?>
      <div id="note-<?= (int)$j['id'] ?>" class="journal <?= !empty($j['notes']) ? 'has-notes' : '' ?> <?= !empty($j['details']) ? 'has-details' : '' ?>">
        <div class="note-header" style="display:flex;justify-content:space-between;align-items:center;">
          <h4 class="note-header" style="border:none;margin:0;">
            <a href="#note-<?= (int)$j['id'] ?>" class="journal-link">#<?= $idx + 1 ?></a>
            <?= user_avatar(['id' => $j['user_id'], 'login' => $j['login'], 'firstname' => $j['firstname'], 'lastname' => $j['lastname']], 20) ?>
            <?= link_to_user(['id' => $j['user_id'], 'login' => $j['login'], 'firstname' => $j['firstname'], 'lastname' => $j['lastname']]) ?>
            - <?= h(format_time($j['created_on'])) ?>
            <?php if ((int)$j['private_notes'] === 1): ?>
              <span class="badge badge-private"><?= h(l('field_is_private')) ?></span>
            <?php endif; ?>
          </h4>
          <?php if ($currentUser && ((int)$currentUser['admin'] === 1 || (int)$j['user_id'] === (int)$currentUser['id'])): ?>
            <form class="inline-form" action="/issues/<?= (int)$issue['id'] ?>/journals/<?= (int)$j['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
              <?= csrf_field() ?><button type="submit" class="link-btn" style="font-size:0.78rem;"><?= h(l('button_delete')) ?></button>
            </form>
          <?php endif; ?>
        </div>
        <?php if (!empty($j['details'])): ?>
          <ul class="details">
            <?php foreach ($j['details'] as $d): ?>
              <li><?= Journal::describeDetail($d) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <?php if (trim((string)$j['notes']) !== ''): ?>
          <div class="wiki"><?= format_text($j['notes'], $project) ?></div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if (can('edit_issues', $project) || can('add_issue_notes', $project)): ?>
  <div id="update" style="display:none;margin-top:16px;">
    <h3><?= h(l('button_update')) ?></h3>
    <form action="/issues/<?= (int)$issue['id'] ?>" method="post" enctype="multipart/form-data" class="edit_issue">
      <?= csrf_field() ?>
      <div class="box">
        <?php if (can('edit_issues', $project)): ?>
          <fieldset class="tabular"><legend><?= h(l('button_edit')) ?></legend>
            <p><label><?= h(l('field_subject')) ?></label><input type="text" name="subject" size="70" value="<?= h($issue['subject']) ?>" /></p>
            <div class="splitcontent">
              <div class="splitcontentleft">
                <p><label><?= h(l('field_tracker')) ?></label>
                  <select name="tracker_id"><?php foreach ($trackers as $t): ?><option value="<?= (int)$t['id'] ?>"<?= (int)$issue['tracker_id'] === (int)$t['id'] ? ' selected' : '' ?>><?= h($t['name']) ?></option><?php endforeach; ?></select></p>
                <p><label><?= h(l('field_status')) ?></label>
                  <select name="status_id"><?php foreach ($statuses as $s): ?><option value="<?= (int)$s['id'] ?>"<?= (int)$issue['status_id'] === (int)$s['id'] ? ' selected' : '' ?>><?= h($s['name']) ?></option><?php endforeach; ?></select></p>
                <p><label><?= h(l('field_priority')) ?></label>
                  <select name="priority_id"><?php foreach ($priorities as $p): ?><option value="<?= (int)$p['id'] ?>"<?= (int)$issue['priority_id'] === (int)$p['id'] ? ' selected' : '' ?>><?= h($p['name']) ?></option><?php endforeach; ?></select></p>
                <p><label><?= h(l('field_assigned_to')) ?></label>
                  <select name="assigned_to_id"><option value=""></option><?php foreach ($assignees as $u): ?><option value="<?= (int)$u['id'] ?>"<?= (int)$issue['assigned_to_id'] === (int)$u['id'] ? ' selected' : '' ?>><?= h(user_full_name($u)) ?></option><?php endforeach; ?></select></p>
              </div>
              <div class="splitcontentright">
                <p><label><?= h(l('field_start_date')) ?></label><input type="date" name="start_date" value="<?= h($issue['start_date'] ?? '') ?>" /></p>
                <p><label><?= h(l('field_due_date')) ?></label><input type="date" name="due_date" value="<?= h($issue['due_date'] ?? '') ?>" /></p>
                <p><label><?= h(l('field_done_ratio')) ?></label>
                  <select name="done_ratio"><?php for ($r = 0; $r <= 100; $r += 10): ?><option value="<?= $r ?>"<?= (int)$issue['done_ratio'] === $r ? ' selected' : '' ?>><?= $r ?> %</option><?php endfor; ?></select></p>
                <p><label><?= h(l('field_fixed_version')) ?></label>
                  <select name="fixed_version_id"><option value=""></option><?php foreach ($versions as $v): ?><option value="<?= (int)$v['id'] ?>"<?= (int)$issue['fixed_version_id'] === (int)$v['id'] ? ' selected' : '' ?>><?= h($v['name']) ?></option><?php endforeach; ?></select></p>
              </div>
            </div>
          </fieldset>
        <?php endif; ?>

        <fieldset><legend><?= h(l('field_notes')) ?></legend>
          <textarea name="notes" rows="6" cols="80" class="wiki-edit" style="width:98%;"></textarea>
          <?php if (can('set_notes_private', $project)): ?>
            <p><label><input type="checkbox" name="private_notes" value="1" /> <?= h(l('field_private_notes')) ?></label></p>
          <?php endif; ?>
        </fieldset>

        <fieldset><legend><?= h(l('label_attachment_plural')) ?></legend>
          <input type="file" name="attachments[]" multiple />
        </fieldset>
      </div>
      <input type="submit" value="<?= h(l('button_submit')) ?>" />
    </form>
  </div>
<?php endif; ?>
