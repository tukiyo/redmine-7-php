<?php if ($currentUser && (int)$currentUser['admin'] === 1) { start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); } ?>
<div class="contextual">
  <a class="icon icon-add" href="/webhooks/new"><?= sprite_icon('add', l('label_webhook_new')) ?></a>
</div>
<h2><?= h(l('label_webhook_plural')) ?></h2>

<?php if (empty($webhooks)): ?>
  <p class="nodata"><?= h(l('label_no_data')) ?></p>
<?php else: ?>
  <table class="list">
    <thead><tr><th>URL</th><th>Events</th><th><?= h(l('label_user')) ?></th><th><?= h(l('field_active')) ?></th><th></th></tr></thead>
    <tbody>
      <?php foreach ($webhooks as $w): $evts = json_decode((string)$w['events'], true) ?: []; ?>
        <tr>
          <td><a href="/webhooks/<?= (int)$w['id'] ?>/edit"><?= h($w['url']) ?></a></td>
          <td><?= h(implode(', ', $evts)) ?></td>
          <td><?= h($w['login']) ?></td>
          <td><?= (int)$w['active'] === 1 ? '✓' : '' ?></td>
          <td class="buttons">
            <form class="inline-form" action="/webhooks/<?= (int)$w['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
              <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
