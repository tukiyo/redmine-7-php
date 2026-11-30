<?php $ident = rawurlencode((string)$project['identifier']); ?>
<div class="contextual">
  <?php if (can('manage_boards', $project)): ?>
    <a class="icon icon-add" href="/projects/<?= $ident ?>/boards/new"><?= sprite_icon('add', l('label_board_new')) ?></a>
  <?php endif; ?>
</div>
<h2><?= h(l('label_board_plural')) ?></h2>
<?php if (empty($boards)): ?>
  <p class="nodata"><?= h(l('label_no_data')) ?></p>
<?php else: ?>
  <table class="list boards">
    <thead><tr><th><?= h(l('label_board')) ?></th><th><?= h(l('label_topic_plural')) ?></th><th>Messages</th></tr></thead>
    <tbody>
      <?php foreach ($boards as $b): ?>
        <tr>
          <td>
            <a class="board" href="/projects/<?= $ident ?>/boards/<?= (int)$b['id'] ?>"><strong><?= h($b['name']) ?></strong></a>
            <p class="description"><?= h($b['description']) ?></p>
          </td>
          <td><?= (int)$b['topics_count'] ?></td>
          <td><?= (int)$b['messages_count'] ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
