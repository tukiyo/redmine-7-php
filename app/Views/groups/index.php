<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<div class="contextual">
  <a class="icon icon-add" href="/groups/new"><?= sprite_icon('add', l('label_group_new')) ?></a>
</div>
<h2><?= h(l('label_group_plural')) ?></h2>
<?php if (empty($groups)): ?>
  <p class="nodata"><?= h(l('label_no_data')) ?></p>
<?php else: ?>
  <table class="list groups">
    <thead><tr><th><?= h(l('label_group')) ?></th><th><?= h(l('label_user_plural')) ?></th><th></th></tr></thead>
    <tbody>
      <?php foreach ($groups as $g): ?>
        <tr>
          <td><a href="/groups/<?= (int)$g['id'] ?>/edit"><?= h($g['lastname']) ?></a></td>
          <td><?= (int)$g['users_count'] ?></td>
          <td class="buttons">
            <form class="inline-form" action="/groups/<?= (int)$g['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
              <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
