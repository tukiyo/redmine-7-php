<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<h2><?= h($pageTitle) ?></h2>
<?php if (!empty($errors)): ?><div id="errorExplanation"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="<?= $group ? '/groups/' . (int)$group['id'] : '/groups' ?>" method="post">
  <?= csrf_field() ?>
  <div class="box tabular">
    <p><label><?= h(l('field_name')) ?> <span class="required">*</span></label>
      <input type="text" name="lastname" size="50" value="<?= h($group['lastname'] ?? '') ?>" required /></p>
  </div>
  <input type="submit" value="<?= h($group ? l('button_save') : l('button_create')) ?>" />
</form>

<?php if ($group): ?>
  <h3 style="margin-top:20px;"><?= h(l('label_user_plural')) ?></h3>
  <table class="list">
    <tbody>
      <?php foreach ($groupUsers as $u): ?>
        <tr>
          <td><?= link_to_user($u) ?> (<?= h($u['login']) ?>)</td>
          <td class="buttons">
            <form class="inline-form" action="/groups/<?= (int)$group['id'] ?>/users/<?= (int)$u['id'] ?>/delete" method="post">
              <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <form action="/groups/<?= (int)$group['id'] ?>/users" method="post" class="box" style="margin-top:10px;">
    <?= csrf_field() ?>
    <select name="user_ids[]" multiple size="6" style="width:300px;">
      <?php foreach ($allUsers as $u): ?>
        <option value="<?= (int)$u['id'] ?>"><?= h(user_full_name($u)) ?> (<?= h($u['login']) ?>)</option>
      <?php endforeach; ?>
    </select><br>
    <input type="submit" value="<?= h(l('button_add')) ?>" style="margin-top:6px;" />
  </form>
<?php endif; ?>
