<p class="breadcrumb"><a href="/projects/<?= rawurlencode((string)$project['identifier']) ?>/boards/<?= (int)$board['id'] ?>"><?= h($board['name']) ?></a> »</p>
<div class="contextual">
  <?php if ($currentUser && ((int)$currentUser['admin'] === 1 || (int)$topic['author_id'] === (int)$currentUser['id'] || can('edit_messages', $project))): ?>
    <a href="/boards/<?= (int)$board['id'] ?>/topics/<?= (int)$topic['id'] ?>/edit"><?= h(l('button_edit')) ?></a>
    <form class="inline-form" action="/boards/<?= (int)$board['id'] ?>/topics/<?= (int)$topic['id'] ?>/destroy" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
      <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
    </form>
  <?php endif; ?>
</div>
<h2><?= h($topic['subject']) ?></h2>

<div class="message box">
  <p class="author"><?= link_to_user(['id' => $topic['author_id'], 'login' => $topic['login'], 'firstname' => $topic['firstname'], 'lastname' => $topic['lastname']]) ?> - <?= h(format_time($topic['created_on'])) ?></p>
  <div class="wiki"><?= format_text($topic['content'], $project) ?></div>
</div>

<?php if (!empty($replies)): ?>
  <h3><?= h(l('label_reply_plural')) ?> (<?= count($replies) ?>)</h3>
  <?php foreach ($replies as $rep): ?>
    <div class="message reply box" style="margin-bottom:8px;">
      <div style="display:flex;justify-content:space-between;">
        <strong><?= h($rep['subject']) ?></strong>
        <span class="author"><?= link_to_user(['id' => $rep['author_id'], 'login' => $rep['login'], 'firstname' => $rep['firstname'], 'lastname' => $rep['lastname']]) ?> - <?= h(format_time($rep['created_on'])) ?></span>
      </div>
      <div class="wiki"><?= format_text($rep['content'], $project) ?></div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php if ((int)$topic['locked'] === 0 && can('add_messages', $project)): ?>
  <div id="reply" style="margin-top:16px;">
    <h3><?= h(l('button_reply')) ?></h3>
    <form action="/boards/<?= (int)$board['id'] ?>/topics/<?= (int)$topic['id'] ?>/replies" method="post">
      <?= csrf_field() ?>
      <div class="box tabular">
        <p><label><?= h(l('field_subject')) ?></label><input type="text" name="subject" size="60" value="RE: <?= h($topic['subject']) ?>" /></p>
        <p><label><?= h(l('field_content')) ?></label><textarea name="content" rows="6" cols="75" required></textarea></p>
      </div>
      <input type="submit" value="<?= h(l('button_submit')) ?>" />
    </form>
  </div>
<?php endif; ?>
