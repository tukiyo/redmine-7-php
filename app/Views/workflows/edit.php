<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<h2><?= h(l('label_workflow')) ?></h2>

<form action="/workflows/edit" method="get" class="box" style="margin-bottom:12px;">
  <label><?= h(l('label_role')) ?>:
    <select name="role_id">
      <?php foreach ($roles as $r): ?>
        <option value="<?= (int)$r['id'] ?>"<?= $roleId === (int)$r['id'] ? ' selected' : '' ?>><?= h($r['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label style="margin-left:10px;"><?= h(l('label_tracker')) ?>:
    <select name="tracker_id">
      <?php foreach ($trackers as $t): ?>
        <option value="<?= (int)$t['id'] ?>"<?= $trackerId === (int)$t['id'] ? ' selected' : '' ?>><?= h($t['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <input type="submit" value="<?= h(l('button_edit')) ?>" />
</form>

<?php if ($roleId > 0 && $trackerId > 0): ?>
  <form action="/workflows/update" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="role_id" value="<?= $roleId ?>" />
    <input type="hidden" name="tracker_id" value="<?= $trackerId ?>" />
    <div class="autoscroll">
      <table class="list transitions">
        <thead>
          <tr>
            <th>Current \ New</th>
            <?php foreach ($statuses as $ns): ?>
              <th><?= h($ns['name']) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($statuses as $os): ?>
            <tr>
              <td class="name"><strong><?= h($os['name']) ?></strong></td>
              <?php foreach ($statuses as $ns): ?>
                <td style="text-align:center;">
                  <?php if ((int)$os['id'] === (int)$ns['id']): ?>
                    -
                  <?php else: ?>
                    <input type="checkbox" name="transitions[<?= (int)$os['id'] ?>][<?= (int)$ns['id'] ?>]" value="1"<?= !empty($transitions[(int)$os['id']][(int)$ns['id']]) ? ' checked' : '' ?> />
                  <?php endif; ?>
                </td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p><input type="submit" value="<?= h(l('button_save')) ?>" /></p>
  </form>
<?php endif; ?>
