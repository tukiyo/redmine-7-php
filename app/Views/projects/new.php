<?php use Redmine\Core\Permission; use Redmine\Models\CustomField; ?>
<h2><?= h(l('label_project_new')) ?></h2>

<?php if (!empty($errors)): ?>
  <div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form action="/projects" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label for="project_name"><?= h(l('field_name')) ?> <span class="required">*</span></label>
      <input type="text" name="name" id="project_name" size="60" value="<?= h($data['name'] ?? '') ?>" required /></p>
    <p><label for="project_description"><?= h(l('field_description')) ?></label>
      <textarea name="description" id="project_description" rows="6" cols="60"><?= h($data['description'] ?? '') ?></textarea></p>
    <p><label for="project_identifier"><?= h(l('field_identifier')) ?> <span class="required">*</span></label>
      <input type="text" name="identifier" id="project_identifier" size="40" value="<?= h($data['identifier'] ?? '') ?>" required />
      <em class="info">a-z, 0-9, -, _</em></p>
    <p><label for="project_homepage"><?= h(l('field_homepage')) ?></label>
      <input type="url" name="homepage" id="project_homepage" size="60" value="<?= h($data['homepage'] ?? '') ?>" /></p>
    <p><label for="project_is_public"><?= h(l('field_is_public')) ?></label>
      <input type="checkbox" name="is_public" id="project_is_public" value="1"<?= !empty($data['is_public']) ? ' checked' : '' ?> /></p>
    <?php if (!empty($parentProjects)): ?>
      <p><label for="project_parent_id"><?= h(l('field_parent')) ?></label>
        <select name="parent_id" id="project_parent_id">
          <option value=""></option>
          <?php foreach ($parentProjects as $pp): ?>
            <option value="<?= (int)$pp['id'] ?>"<?= (string)($data['parent_id'] ?? '') === (string)$pp['id'] ? ' selected' : '' ?>><?= h($pp['name']) ?></option>
          <?php endforeach; ?>
        </select></p>
    <?php endif; ?>
    <?php foreach ($customFields ?? [] as $cf): ?>
      <p><label><?= h($cf['name']) ?><?= $cf['is_required'] ? ' <span class="required">*</span>' : '' ?></label>
        <input type="text" name="custom_field_values[<?= (int)$cf['id'] ?>]" value="<?= h($customValues[$cf['id']] ?? $cf['default_value'] ?? '') ?>" /></p>
    <?php endforeach; ?>
  </div>

  <fieldset class="box tabular"><legend><?= h(l('label_module_plural')) ?></legend>
    <?php $selMods = (array)($data['enabled_module_names'] ?? Permission::PROJECT_MODULES); ?>
    <?php foreach (Permission::PROJECT_MODULES as $mod): ?>
      <label class="floating" style="display:inline-block;margin-right:16px;">
        <input type="checkbox" name="enabled_module_names[]" value="<?= h($mod) ?>"<?= in_array($mod, $selMods, true) ? ' checked' : '' ?> />
        <?= h(l('project_module_' . $mod)) ?>
      </label>
    <?php endforeach; ?>
  </fieldset>

  <fieldset class="box tabular"><legend><?= h(l('label_tracker_plural')) ?></legend>
    <?php $selTrackers = array_map('intval', (array)($data['tracker_ids'] ?? array_column($allTrackers, 'id'))); ?>
    <?php foreach ($allTrackers as $t): ?>
      <label class="floating" style="display:inline-block;margin-right:16px;">
        <input type="checkbox" name="tracker_ids[]" value="<?= (int)$t['id'] ?>"<?= in_array((int)$t['id'], $selTrackers, true) ? ' checked' : '' ?> />
        <?= h($t['name']) ?>
      </label>
    <?php endforeach; ?>
  </fieldset>

  <input type="submit" value="<?= h(l('button_create')) ?>" />
  <a href="/projects"><?= h(l('button_cancel')) ?></a>
</form>
