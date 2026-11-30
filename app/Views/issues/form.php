<?php
use Redmine\Models\CustomField;
$action = $issue ? '/issues/' . (int)$issue['id'] : '/projects/' . rawurlencode((string)$project['identifier']) . '/issues';
?>
<h2><?= h($pageTitle) ?></h2>

<?php if (!empty($errors)): ?>
  <div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form action="<?= h($action) ?>" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label for="issue_tracker_id"><?= h(l('field_tracker')) ?> <span class="required">*</span></label>
      <select name="tracker_id" id="issue_tracker_id">
        <?php foreach ($trackers as $t): ?>
          <option value="<?= (int)$t['id'] ?>"<?= (string)($data['tracker_id'] ?? '') === (string)$t['id'] ? ' selected' : '' ?>><?= h($t['name']) ?></option>
        <?php endforeach; ?>
      </select></p>

    <p><label for="issue_subject"><?= h(l('field_subject')) ?> <span class="required">*</span></label>
      <input type="text" name="subject" id="issue_subject" size="80" value="<?= h($data['subject'] ?? '') ?>" required /></p>

    <p><label for="issue_description"><?= h(l('field_description')) ?></label>
      <textarea name="description" id="issue_description" rows="10" cols="80" class="wiki-edit"><?= h($data['description'] ?? '') ?></textarea></p>

    <div class="splitcontent">
      <div class="splitcontentleft">
        <p><label for="issue_status_id"><?= h(l('field_status')) ?></label>
          <select name="status_id" id="issue_status_id">
            <?php foreach ($statuses as $s): ?>
              <option value="<?= (int)$s['id'] ?>"<?= (string)($data['status_id'] ?? '') === (string)$s['id'] ? ' selected' : '' ?>><?= h($s['name']) ?></option>
            <?php endforeach; ?>
          </select></p>

        <p><label for="issue_priority_id"><?= h(l('field_priority')) ?></label>
          <select name="priority_id" id="issue_priority_id">
            <?php foreach ($priorities as $p): ?>
              <option value="<?= (int)$p['id'] ?>"<?= ((string)($data['priority_id'] ?? '') === (string)$p['id'] || (empty($data['priority_id']) && (int)$p['is_default'] === 1)) ? ' selected' : '' ?>><?= h($p['name']) ?></option>
            <?php endforeach; ?>
          </select></p>

        <p><label for="issue_assigned_to_id"><?= h(l('field_assigned_to')) ?></label>
          <select name="assigned_to_id" id="issue_assigned_to_id">
            <option value=""></option>
            <?php foreach ($assignees as $u): ?>
              <option value="<?= (int)$u['id'] ?>"<?= (string)($data['assigned_to_id'] ?? '') === (string)$u['id'] ? ' selected' : '' ?>><?= h(user_full_name($u)) ?></option>
            <?php endforeach; ?>
          </select></p>

        <?php if (!empty($categories)): ?>
          <p><label for="issue_category_id"><?= h(l('field_category')) ?></label>
            <select name="category_id" id="issue_category_id">
              <option value=""></option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>"<?= (string)($data['category_id'] ?? '') === (string)$c['id'] ? ' selected' : '' ?>><?= h($c['name']) ?></option>
              <?php endforeach; ?>
            </select></p>
        <?php endif; ?>

        <?php if (!empty($versions)): ?>
          <p><label for="issue_fixed_version_id"><?= h(l('field_fixed_version')) ?></label>
            <select name="fixed_version_id" id="issue_fixed_version_id">
              <option value=""></option>
              <?php foreach ($versions as $v): ?>
                <option value="<?= (int)$v['id'] ?>"<?= (string)($data['fixed_version_id'] ?? '') === (string)$v['id'] ? ' selected' : '' ?>><?= h($v['name']) ?></option>
              <?php endforeach; ?>
            </select></p>
        <?php endif; ?>
      </div>

      <div class="splitcontentright">
        <p><label for="issue_parent_id"><?= h(l('field_parent_issue')) ?></label>
          <input type="number" name="parent_id" id="issue_parent_id" value="<?= h($data['parent_id'] ?? '') ?>" /></p>

        <p><label for="issue_start_date"><?= h(l('field_start_date')) ?></label>
          <input type="date" name="start_date" id="issue_start_date" value="<?= h($data['start_date'] ?? '') ?>" /></p>

        <p><label for="issue_due_date"><?= h(l('field_due_date')) ?></label>
          <input type="date" name="due_date" id="issue_due_date" value="<?= h($data['due_date'] ?? '') ?>" /></p>

        <p><label for="issue_estimated_hours"><?= h(l('field_estimated_hours')) ?></label>
          <input type="number" step="0.25" min="0" name="estimated_hours" id="issue_estimated_hours" value="<?= h($data['estimated_hours'] ?? '') ?>" size="6" /> h</p>

        <p><label for="issue_done_ratio"><?= h(l('field_done_ratio')) ?></label>
          <select name="done_ratio" id="issue_done_ratio">
            <?php for ($r = 0; $r <= 100; $r += 10): ?>
              <option value="<?= $r ?>"<?= (int)($data['done_ratio'] ?? 0) === $r ? ' selected' : '' ?>><?= $r ?> %</option>
            <?php endfor; ?>
          </select></p>

        <p><label for="issue_is_private"><?= h(l('field_is_private')) ?></label>
          <input type="checkbox" name="is_private" id="issue_is_private" value="1"<?= !empty($data['is_private']) ? ' checked' : '' ?> /></p>
      </div>
    </div>

    <?php foreach ($customFields as $cf): ?>
      <?php $val = $customValues[$cf['id']] ?? $cf['default_value'] ?? ''; ?>
      <p><label><?= h($cf['name']) ?><?= $cf['is_required'] ? ' <span class="required">*</span>' : '' ?></label>
        <?php if ($cf['field_format'] === 'list'): ?>
          <select name="custom_field_values[<?= (int)$cf['id'] ?>]">
            <option value=""></option>
            <?php foreach (CustomField::possibleValuesList($cf) as $opt): ?>
              <option value="<?= h($opt) ?>"<?= $val === $opt ? ' selected' : '' ?>><?= h($opt) ?></option>
            <?php endforeach; ?>
          </select>
        <?php elseif ($cf['field_format'] === 'bool'): ?>
          <select name="custom_field_values[<?= (int)$cf['id'] ?>]">
            <option value="0"<?= $val !== '1' ? ' selected' : '' ?>><?= h(l('general_text_No')) ?></option>
            <option value="1"<?= $val === '1' ? ' selected' : '' ?>><?= h(l('general_text_Yes')) ?></option>
          </select>
        <?php elseif ($cf['field_format'] === 'date'): ?>
          <input type="date" name="custom_field_values[<?= (int)$cf['id'] ?>]" value="<?= h($val) ?>" />
        <?php elseif ($cf['field_format'] === 'text'): ?>
          <textarea name="custom_field_values[<?= (int)$cf['id'] ?>]" rows="3" cols="60"><?= h($val) ?></textarea>
        <?php else: ?>
          <input type="text" name="custom_field_values[<?= (int)$cf['id'] ?>]" value="<?= h($val) ?>" />
        <?php endif; ?>
      </p>
    <?php endforeach; ?>

    <?php if ($issue): ?>
      <p><label for="issue_notes"><?= h(l('field_notes')) ?></label>
        <textarea name="notes" id="issue_notes" rows="5" cols="80"></textarea></p>
    <?php endif; ?>

    <p><label for="attachments"><?= h(l('label_attachment_plural')) ?></label>
      <input type="file" name="attachments[]" id="attachments" multiple /></p>
  </div>

  <?php if ($issue): ?>
    <input type="submit" value="<?= h(l('button_submit')) ?>" />
    <a href="/issues/<?= (int)$issue['id'] ?>"><?= h(l('button_cancel')) ?></a>
  <?php else: ?>
    <input type="submit" value="<?= h(l('button_create')) ?>" />
    <input type="submit" name="continue" value="<?= h(l('button_create_and_continue')) ?>" />
  <?php endif; ?>
</form>
