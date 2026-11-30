<?php
$action = $entry
    ? '/time_entries/' . (int)$entry['id']
    : ($project ? '/projects/' . rawurlencode((string)$project['identifier']) . '/time_entries' : '/time_entries');
?>
<h2><?= h(l('label_log_time')) ?></h2>
<?php if (!empty($errors)): ?><div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<form action="<?= h($action) ?>" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <?php if (!$project): ?>
      <p><label><?= h(l('label_project')) ?> <span class="required">*</span></label>
        <select name="project_id" required>
          <?php foreach ($projects as $p): ?>
            <option value="<?= (int)$p['id'] ?>"<?= (string)($data['project_id'] ?? '') === (string)$p['id'] ? ' selected' : '' ?>><?= h($p['name']) ?></option>
          <?php endforeach; ?>
        </select></p>
    <?php endif; ?>
    <p><label><?= h(l('label_issue')) ?> #</label>
      <input type="number" name="issue_id" value="<?= h($data['issue_id'] ?? '') ?>" size="10" />
      <?php if ($issue): ?> <span><?= h($issue['subject']) ?></span><?php endif; ?></p>
    <p><label><?= h(l('field_spent_on')) ?> <span class="required">*</span></label>
      <input type="date" name="spent_on" value="<?= h($data['spent_on'] ?? date('Y-m-d')) ?>" required /></p>
    <p><label><?= h(l('field_hours')) ?> <span class="required">*</span></label>
      <input type="number" step="0.25" min="0.01" name="hours" value="<?= h($data['hours'] ?? '') ?>" size="8" required /></p>
    <p><label><?= h(l('field_comments')) ?></label>
      <input type="text" name="comments" size="70" value="<?= h($data['comments'] ?? '') ?>" /></p>
    <p><label><?= h(l('field_activity')) ?> <span class="required">*</span></label>
      <select name="activity_id" required>
        <?php foreach ($activities as $a): ?>
          <option value="<?= (int)$a['id'] ?>"<?= (string)($data['activity_id'] ?? '') === (string)$a['id'] ? ' selected' : '' ?>><?= h($a['name']) ?></option>
        <?php endforeach; ?>
      </select></p>
  </div>
  <input type="submit" value="<?= h($entry ? l('button_save') : l('button_create')) ?>" />
</form>
