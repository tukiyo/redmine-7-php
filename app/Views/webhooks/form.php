<?php use Redmine\Controllers\WebhooksController; ?>
<h2><?= h($pageTitle) ?></h2>
<?php if (!empty($errors)): ?><div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="<?= $webhook ? '/webhooks/' . (int)$webhook['id'] : '/webhooks' ?>" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label>URL <span class="required">*</span></label>
      <input type="url" name="url" size="70" value="<?= h($data['url'] ?? '') ?>" required /></p>
    <p><label>Secret</label>
      <input type="text" name="secret" size="40" value="<?= h($data['secret'] ?? '') ?>" /></p>
    <p><label>Events</label>
      <?php $selEvents = (array)($data['events'] ?? []); ?>
      <?php foreach (WebhooksController::EVENTS as $ev): ?>
        <label style="display:inline-block;margin-right:12px;">
          <input type="checkbox" name="events[]" value="<?= h($ev) ?>"<?= in_array($ev, $selEvents, true) ? ' checked' : '' ?> /> <?= h($ev) ?>
        </label>
      <?php endforeach; ?>
    </p>
    <p><label><?= h(l('label_project_plural')) ?></label>
      <?php $selProjs = array_map('intval', (array)($data['project_ids'] ?? [])); ?>
      <select name="project_ids[]" multiple size="5">
        <?php foreach ($projects as $p): ?>
          <option value="<?= (int)$p['id'] ?>"<?= in_array((int)$p['id'], $selProjs, true) ? ' selected' : '' ?>><?= h($p['name']) ?></option>
        <?php endforeach; ?>
      </select></p>
    <p><label><?= h(l('field_active')) ?></label>
      <input type="checkbox" name="active" value="1"<?= !empty($data['active']) ? ' checked' : '' ?> /></p>
  </div>
  <input type="submit" value="<?= h($webhook ? l('button_save') : l('button_create')) ?>" />
</form>
