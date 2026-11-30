<div class="contextual">
  <?php if (can('add_messages', $project)): ?>
    <a class="icon icon-add" href="/boards/<?= (int)$board['id'] ?>/topics/new"><?= sprite_icon('add', l('label_message_new')) ?></a>
  <?php endif; ?>
</div>
<h2><?= h($board['name']) ?></h2>
<p class="subtitle"><?= h($board['description']) ?></p>

<?php if (empty($topics)): ?>
  <p class="nodata"><?= h(l('label_no_data')) ?></p>
<?php else: ?>
  <table class="list messages">
    <thead>
      <tr><th><?= h(l('field_subject')) ?></th><th><?= h(l('field_author')) ?></th><th><?= h(l('field_created_on')) ?></th><th><?= h(l('label_reply_plural')) ?></th><th><?= h(l('field_updated_on')) ?></th></tr>
    </thead>
    <tbody>
      <?php foreach ($topics as $t): ?>
        <tr class="message <?= $t['sticky'] ? 'sticky' : '' ?> <?= $t['locked'] ? 'locked' : '' ?>">
          <td class="subject">
            <?= $t['sticky'] ? '📌 ' : '' ?><?= $t['locked'] ? '🔒 ' : '' ?>
            <a href="/boards/<?= (int)$board['id'] ?>/topics/<?= (int)$t['id'] ?>"><?= h($t['subject']) ?></a>
          </td>
          <td><?= link_to_user(['id' => $t['author_id'], 'login' => $t['login'], 'firstname' => $t['firstname'], 'lastname' => $t['lastname']]) ?></td>
          <td><?= h(format_time($t['created_on'])) ?></td>
          <td><?= (int)$t['replies_count'] ?></td>
          <td><?= h(format_time($t['updated_on'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
