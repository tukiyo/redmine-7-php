<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<div class="contextual">
  <a class="icon icon-add" href="/trackers/new"><?= sprite_icon('add', l('label_tracker_new')) ?></a>
</div>
<h2><?= h(l('label_tracker_plural')) ?></h2>
<table class="list trackers">
  <thead><tr><th><?= h(l('label_tracker')) ?></th><th><?= h(l('field_default_status')) ?></th><th><?= h(l('field_is_in_roadmap')) ?></th><th></th></tr></thead>
  <tbody>
    <?php foreach ($trackers as $t): ?>
      <tr>
        <td class="name"><a href="/trackers/<?= (int)$t['id'] ?>/edit"><?= h($t['name']) ?></a></td>
        <td><?= h($t['default_status_name'] ?? '') ?></td>
        <td><?= (int)$t['is_in_roadmap'] === 1 ? '✓' : '' ?></td>
        <td class="buttons">
          <form class="inline-form" action="/trackers/<?= (int)$t['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
            <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
