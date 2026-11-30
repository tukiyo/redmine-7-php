<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<div class="contextual">
  <a class="icon icon-add" href="/issue_statuses/new"><?= sprite_icon('add', l('label_issue_status_new')) ?></a>
</div>
<h2><?= h(l('label_issue_status_plural')) ?></h2>
<table class="list issue_statuses">
  <thead><tr><th><?= h(l('field_status')) ?></th><th><?= h(l('field_is_closed')) ?></th><th><?= h(l('field_done_ratio')) ?></th><th></th></tr></thead>
  <tbody>
    <?php foreach ($statuses as $s): ?>
      <tr>
        <td class="name"><a href="/issue_statuses/<?= (int)$s['id'] ?>/edit"><?= h($s['name']) ?></a></td>
        <td><?= (int)$s['is_closed'] === 1 ? '✓' : '' ?></td>
        <td><?= $s['default_done_ratio'] !== null ? (int)$s['default_done_ratio'] . '%' : '' ?></td>
        <td class="buttons">
          <form class="inline-form" action="/issue_statuses/<?= (int)$s['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
            <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
