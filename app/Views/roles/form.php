<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<h2><?= h($pageTitle) ?></h2>
<?php if (!empty($errors)): ?><div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="<?= $role ? '/roles/' . (int)$role['id'] : '/roles' ?>" method="post">
  <?= csrf_field() ?>
  <?php if (!$role || (int)$role['builtin'] === 0): ?>
    <div class="box tabular">
      <p><label><?= h(l('field_name')) ?> <span class="required">*</span></label>
        <input type="text" name="name" size="40" value="<?= h($role['name'] ?? '') ?>" required /></p>
      <p><label><?= h(l('field_assignable')) ?></label>
        <input type="checkbox" name="assignable" value="1"<?= (!$role || (int)$role['assignable'] === 1) ? ' checked' : '' ?> /></p>
    </div>
  <?php endif; ?>

  <h3>Permissions</h3>
  <div class="box">
    <?php
    $byGroup = [];
    foreach ($allPermissions as $perm => $group) {
        $byGroup[$group][] = $perm;
    }
    foreach ($byGroup as $group => $perms):
    ?>
      <fieldset style="margin-bottom:10px;"><legend><?= h($group) ?></legend>
        <?php foreach ($perms as $p): ?>
          <label style="display:inline-block;min-width:210px;margin:2px 8px;">
            <input type="checkbox" name="permissions[]" value="<?= h($p) ?>"<?= in_array($p, $rolePerms, true) ? ' checked' : '' ?> />
            <?= h($p) ?>
          </label>
        <?php endforeach; ?>
      </fieldset>
    <?php endforeach; ?>
  </div>
  <input type="submit" value="<?= h($role ? l('button_save') : l('button_create')) ?>" />
</form>
