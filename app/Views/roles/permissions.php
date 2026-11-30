<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<h2><?= h(l('label_permissions_report')) ?></h2>
<form action="/roles/permissions" method="post">
  <?= csrf_field() ?>
  <div class="autoscroll">
    <table class="list permissions">
      <thead>
        <tr>
          <th>Permission</th>
          <?php foreach ($roles as $r): ?>
            <th><?= h($r['name']) ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php $lastGroup = ''; foreach ($allPermissions as $perm => $group): ?>
          <?php if ($group !== $lastGroup): $lastGroup = $group; ?>
            <tr class="group"><td colspan="<?= count($roles) + 1 ?>"><strong><?= h($group) ?></strong></td></tr>
          <?php endif; ?>
          <tr>
            <td class="name"><?= h($perm) ?></td>
            <?php foreach ($roles as $r): ?>
              <td style="text-align:center;">
                <input type="checkbox" name="permissions[<?= (int)$r['id'] ?>][]" value="<?= h($perm) ?>"<?= in_array($perm, $r['perms'], true) ? ' checked' : '' ?> />
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p><input type="submit" value="<?= h(l('button_save')) ?>" /></p>
</form>
