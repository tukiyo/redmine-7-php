<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<div class="contextual">
  <a class="icon icon-add" href="/roles/new"><?= sprite_icon('add', l('label_role_new')) ?></a>
  <a class="icon icon-summary" href="/roles/permissions"><?= sprite_icon('summary', l('label_permissions_report')) ?></a>
</div>
<h2><?= h(l('label_role_plural')) ?></h2>

<table class="list roles">
  <thead><tr><th><?= h(l('label_role')) ?></th><th></th></tr></thead>
  <tbody>
    <?php foreach ($roles as $r): ?>
      <tr>
        <td class="name"><a href="/roles/<?= (int)$r['id'] ?>/edit"><?= h($r['name']) ?></a><?= (int)$r['builtin'] > 0 ? ' <em>(builtin)</em>' : '' ?></td>
        <td class="buttons">
          <?php if ((int)$r['builtin'] === 0): ?>
            <form class="inline-form" action="/roles/<?= (int)$r['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
              <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
