<?php $ident = rawurlencode((string)$project['identifier']); ?>
<div class="contextual">
  <?php if (can('manage_versions', $project)): ?>
    <a class="icon icon-add" href="/projects/<?= $ident ?>/versions/new"><?= sprite_icon('add', l('label_version_new')) ?></a>
  <?php endif; ?>
</div>
<h2><?= h(l('label_roadmap')) ?></h2>

<p>
  <a href="/projects/<?= $ident ?>/roadmap?completed=<?= $showCompleted ? '0' : '1' ?>">
    <?= $showCompleted ? 'Hide closed versions' : 'Show closed versions' ?>
  </a>
</p>

<?php if (empty($versions)): ?>
  <p class="nodata"><?= h(l('label_no_data')) ?></p>
<?php else: ?>
  <div id="roadmap">
    <?php foreach ($versions as $v): ?>
      <article class="version-article">
        <header>
          <h3 class="icon icon-package"><a href="/versions/<?= (int)$v['id'] ?>"><?= h($v['name']) ?></a>
            <span class="badge"><?= h(l('version_status_' . $v['status'])) ?></span>
          </h3>
        </header>
        <?php if ($v['effective_date']): ?>
          <p><strong><?= h(format_date($v['effective_date'])) ?></strong></p>
        <?php endif; ?>
        <?php if (!empty($v['description'])): ?>
          <p><?= h($v['description']) ?></p>
        <?php endif; ?>
        <?= progress_bar($v['completed_percent'], '40%', $v['completed_percent'] . "% ({$v['closed_issues']} / {$v['total_issues']})") ?>
        <?php if (!empty($v['issues'])): ?>
          <table class="list related-issues">
            <tbody>
              <?php foreach ($v['issues'] as $i): ?>
                <tr class="<?= (int)$i['is_closed'] === 1 ? 'closed' : '' ?>">
                  <td class="subject">
                    <a href="/issues/<?= (int)$i['id'] ?>" style="<?= (int)$i['is_closed'] === 1 ? 'text-decoration:line-through;' : '' ?>">
                      <?= h($i['tracker_name']) ?> #<?= (int)$i['id'] ?>: <?= h($i['subject']) ?>
                    </a>
                  </td>
                  <td><?= h($i['status_name']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
