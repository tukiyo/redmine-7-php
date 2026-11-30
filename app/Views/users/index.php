<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<div class="contextual">
  <a class="icon icon-add" href="/users/new"><?= sprite_icon('add', l('label_user_new')) ?></a>
</div>
<h2><?= h(l('label_user_plural')) ?></h2>

<form action="/users" method="get" class="box" style="margin-bottom:10px;">
  <label><?= h(l('field_status')) ?>:
    <select name="status">
      <option value="all"<?= $statusFilter === 'all' ? ' selected' : '' ?>><?= h(l('label_all')) ?></option>
      <option value="1"<?= $statusFilter === '1' ? ' selected' : '' ?>><?= h(l('status_active')) ?></option>
      <option value="2"<?= $statusFilter === '2' ? ' selected' : '' ?>><?= h(l('status_registered')) ?></option>
      <option value="3"<?= $statusFilter === '3' ? ' selected' : '' ?>><?= h(l('status_locked')) ?></option>
    </select>
  </label>
  <label style="margin-left:10px;"><?= h(l('label_user')) ?>: <input type="text" name="name" value="<?= h($searchQuery) ?>" /></label>
  <input type="submit" value="<?= h(l('button_apply')) ?>" />
</form>

<table class="list users">
  <thead>
    <tr><th><?= h(l('field_login')) ?></th><th><?= h(l('field_lastname')) ?></th><th><?= h(l('field_firstname')) ?></th><th><?= h(l('field_mail')) ?></th><th><?= h(l('field_admin')) ?></th><th><?= h(l('field_created_on')) ?></th><th><?= h(l('field_last_login_on')) ?></th><th></th></tr>
  </thead>
  <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td class="username"><a href="/users/<?= (int)$u['id'] ?>/edit"><?= h($u['login']) ?></a></td>
        <td><?= h($u['lastname']) ?></td>
        <td><?= h($u['firstname']) ?></td>
        <td><?= h($u['mail'] ?? '') ?></td>
        <td><?= (int)$u['admin'] === 1 ? '✓' : '' ?></td>
        <td><?= h(format_date($u['created_on'])) ?></td>
        <td><?= h(format_time($u['last_login_on'])) ?></td>
        <td class="buttons">
          <form class="inline-form" action="/users/<?= (int)$u['id'] ?>/lock" method="post">
            <?= csrf_field() ?><button type="submit" class="link-btn"><?= (int)$u['status'] === 3 ? h(l('button_unlock')) : h(l('button_lock')) ?></button>
          </form>
          <form class="inline-form" action="/users/<?= (int)$u['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
            <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
