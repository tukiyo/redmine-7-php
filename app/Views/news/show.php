<div class="contextual">
  <?php if (can('manage_news', $project)): ?>
    <a class="icon icon-edit" href="/news/<?= (int)$item['id'] ?>/edit"><?= sprite_icon('edit', l('button_edit')) ?></a>
    <form class="inline-form" action="/news/<?= (int)$item['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
      <?= csrf_field() ?><button type="submit" class="link-btn"><?= sprite_icon('del', l('button_delete')) ?></button>
    </form>
  <?php endif; ?>
</div>
<h2><?= h($item['title']) ?></h2>
<?php if (!empty($item['summary'])): ?><p><em><?= h($item['summary']) ?></em></p><?php endif; ?>
<p class="author"><?= link_to_user(['id' => $item['author_id'], 'login' => $item['login'], 'firstname' => $item['firstname'], 'lastname' => $item['lastname']]) ?> - <?= h(format_time($item['created_on'])) ?></p>
<div class="wiki"><?= format_text($item['description'], $project) ?></div>

<div id="comments" style="margin-top:20px;">
  <h3><?= h(l('label_comment_plural')) ?> (<?= count($comments) ?>)</h3>
  <?php foreach ($comments as $c): ?>
    <div class="box" style="margin-bottom:8px;">
      <div style="display:flex;justify-content:space-between;">
        <strong><?= link_to_user(['id' => $c['author_id'], 'login' => $c['login'], 'firstname' => $c['firstname'], 'lastname' => $c['lastname']]) ?> - <?= h(format_time($c['created_on'])) ?></strong>
        <?php if (can('manage_news', $project)): ?>
          <form class="inline-form" action="/news/<?= (int)$item['id'] ?>/comments/<?= (int)$c['id'] ?>/delete" method="post">
            <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
          </form>
        <?php endif; ?>
      </div>
      <?= format_text($c['content'], $project) ?>
    </div>
  <?php endforeach; ?>

  <?php if (can('comment_news', $project)): ?>
    <form action="/news/<?= (int)$item['id'] ?>/comments" method="post">
      <?= csrf_field() ?>
      <p><textarea name="content" rows="4" cols="70" required placeholder="<?= h(l('label_comment_add')) ?>"></textarea></p>
      <input type="submit" value="<?= h(l('button_add')) ?>" />
    </form>
  <?php endif; ?>
</div>
