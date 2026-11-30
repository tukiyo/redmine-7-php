<div class="contextual">
  <?php if ($project && can('manage_news', $project)): ?>
    <a class="icon icon-add" href="/projects/<?= rawurlencode((string)$project['identifier']) ?>/news/new"><?= sprite_icon('add', l('label_news_new')) ?></a>
  <?php endif; ?>
</div>
<h2><?= h(l('label_news_plural')) ?></h2>

<?php if (empty($newsList)): ?>
  <p class="nodata"><?= h(l('label_no_data')) ?></p>
<?php else: ?>
  <?php foreach ($newsList as $n): ?>
    <article class="news-article" style="margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid #e9ecef;">
      <h3>
        <?php if (!$project): ?>
          <a href="/projects/<?= rawurlencode((string)$n['project_identifier']) ?>"><?= h($n['project_name']) ?></a>:
        <?php endif; ?>
        <a href="/news/<?= (int)$n['id'] ?>"><?= h($n['title']) ?></a>
        <?php if ((int)$n['comments_count'] > 0): ?><span style="font-size:0.85rem;color:#868e96;">(<?= (int)$n['comments_count'] ?>)</span><?php endif; ?>
      </h3>
      <p class="author"><?= link_to_user(['id' => $n['author_id'], 'login' => $n['login'], 'firstname' => $n['firstname'], 'lastname' => $n['lastname']]) ?> - <?= h(format_time($n['created_on'])) ?></p>
      <?php if (!empty($n['summary'])): ?><p><em><?= h($n['summary']) ?></em></p><?php endif; ?>
      <?= format_text($n['description'], $project) ?>
    </article>
  <?php endforeach; ?>
<?php endif; ?>
