<?php use Redmine\Core\Setting; ?>
<h2><?= h(l('label_home')) ?></h2>

<div class="splitcontent">
  <div class="splitcontentleft">
    <?php $welcomeText = (string)Setting::get('welcome_text', ''); ?>
    <?php if (trim($welcomeText) !== ''): ?>
      <div class="box"><?= format_text($welcomeText) ?></div>
    <?php else: ?>
      <div class="box">
        <p><strong>Redmine 7.0.3 (PHP 8 + SQLite3 Port)</strong></p>
        <p>プロジェクト管理・チケット管理・ガントチャート・カレンダー・Wiki・工数管理・フォーラムを備えたオープンソースのプロジェクト管理ソフトウェアです。</p>
      </div>
    <?php endif; ?>

    <?php if (!empty($latestNews)): ?>
      <div class="news box">
        <h3><?= h(l('label_news_latest')) ?></h3>
        <?php foreach ($latestNews as $n): ?>
          <p>
            <a href="/projects/<?= rawurlencode((string)$n['project_identifier']) ?>"><?= h($n['project_name']) ?></a>:
            <strong><a href="/news/<?= (int)$n['id'] ?>"><?= h($n['title']) ?></a></strong>
            <?php if ((int)$n['comments_count'] > 0): ?>
              (<?= (int)$n['comments_count'] ?> <?= h(l('label_comment_plural')) ?>)
            <?php endif; ?>
            <br>
            <?php if (!empty($n['summary'])): ?>
              <span class="summary"><?= h($n['summary']) ?></span><br>
            <?php endif; ?>
            <span class="author"><?= h(user_full_name($n)) ?> - <?= h(time_ago($n['created_on'])) ?></span>
          </p>
        <?php endforeach; ?>
        <p><a href="/news"><?= h(l('label_news_plural')) ?></a></p>
      </div>
    <?php endif; ?>
  </div>

  <div class="splitcontentright">
    <div class="projects box">
      <h3><?= h(l('label_project_latest')) ?></h3>
      <?php if (empty($latestProjects)): ?>
        <p class="nodata"><?= h(l('label_no_data')) ?></p>
      <?php else: ?>
        <ul>
          <?php foreach ($latestProjects as $p): ?>
            <li>
              <a href="/projects/<?= rawurlencode((string)$p['identifier']) ?>"><?= h($p['name']) ?></a>
              (<?= h(format_date($p['created_on'])) ?>)
              <?php if (!empty($p['description'])): ?>
                <div class="wiki"><p><?= h(mb_substr((string)$p['description'], 0, 120)) ?></p></div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <p>
        <a href="/projects"><?= h(l('label_project_plural')) ?></a>
        <?php if (can('add_project')): ?>
          | <a href="/projects/new"><?= h(l('label_project_new')) ?></a>
        <?php endif; ?>
      </p>
    </div>
  </div>
</div>
