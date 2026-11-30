<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<div class="contextual">
  <a class="icon icon-add" href="/projects/new"><?= sprite_icon('add', l('label_project_new')) ?></a>
</div>
<h2><?= h(l('label_project_plural')) ?></h2>

<form action="/admin/projects" method="get" class="box" style="margin-bottom:10px;">
  <label><?= h(l('field_status')) ?>:
    <select name="status">
      <option value="all"<?= $statusFilter === 'all' ? ' selected' : '' ?>><?= h(l('label_all')) ?></option>
      <option value="1"<?= $statusFilter === '1' ? ' selected' : '' ?>><?= h(l('project_status_active')) ?></option>
      <option value="5"<?= $statusFilter === '5' ? ' selected' : '' ?>><?= h(l('project_status_closed')) ?></option>
      <option value="9"<?= $statusFilter === '9' ? ' selected' : '' ?>><?= h(l('project_status_archived')) ?></option>
    </select>
  </label>
  <label style="margin-left:10px;"><?= h(l('label_project')) ?>: <input type="text" name="q" value="<?= h($searchQuery) ?>" /></label>
  <input type="submit" value="<?= h(l('button_apply')) ?>" />
</form>

<table class="list projects">
  <thead><tr><th><?= h(l('label_project')) ?></th><th><?= h(l('field_identifier')) ?></th><th><?= h(l('field_is_public')) ?></th><th><?= h(l('field_status')) ?></th><th><?= h(l('field_created_on')) ?></th><th></th></tr></thead>
  <tbody>
    <?php foreach ($projects as $p): $ident = rawurlencode((string)$p['identifier']); ?>
      <tr>
        <td class="name"><a href="/projects/<?= $ident ?>/settings"><?= h($p['name']) ?></a></td>
        <td><?= h($p['identifier']) ?></td>
        <td><?= (int)$p['is_public'] === 1 ? '✓' : '' ?></td>
        <td><?= (int)$p['status'] === 1 ? h(l('project_status_active')) : ((int)$p['status'] === 5 ? h(l('project_status_closed')) : h(l('project_status_archived'))) ?></td>
        <td><?= h(format_date($p['created_on'])) ?></td>
        <td class="buttons">
          <?php if ((int)$p['status'] === 9): ?>
            <form class="inline-form" action="/projects/<?= $ident ?>/unarchive" method="post"><?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_unarchive')) ?></button></form>
          <?php else: ?>
            <form class="inline-form" action="/projects/<?= $ident ?>/archive" method="post"><?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_archive')) ?></button></form>
          <?php endif; ?>
          <form class="inline-form" action="/projects/<?= $ident ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
            <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
