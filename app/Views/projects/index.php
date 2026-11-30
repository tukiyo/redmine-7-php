<div class="contextual">
  <?php if (can('add_project')): ?>
    <a class="icon icon-add" href="/projects/new"><?= sprite_icon('add', l('label_project_new')) ?></a>
  <?php endif; ?>
</div>

<h2><?= h(l('label_project_plural')) ?></h2>

<form action="/projects" method="get" style="margin-bottom:12px;">
  <fieldset class="collapsible">
    <legend><?= h(l('label_filter_plural')) ?></legend>
    <div>
      <label><?= h(l('label_search')) ?>: <input type="text" name="q" value="<?= h($searchQuery) ?>" size="25" /></label>
      <label style="margin-left:10px;"><input type="checkbox" name="closed" value="1"<?= $includeClosed ? ' checked' : '' ?> /> <?= h(l('project_status_closed')) ?></label>
      <input type="submit" value="<?= h(l('button_apply')) ?>" />
      <a href="/projects"><?= h(l('button_clear')) ?></a>
    </div>
  </fieldset>
</form>

<?php if (empty($projects)): ?>
  <p class="nodata"><?= h(l('label_no_data')) ?></p>
<?php else: ?>
  <div id="projects-index">
    <ul class="projects root">
      <?php foreach ($projects as $p): ?>
        <li class="root">
          <div class="root">
            <a class="project<?= (int)$p['status'] !== 1 ? ' closed' : '' ?>" href="/projects/<?= rawurlencode((string)$p['identifier']) ?>"><?= h($p['name']) ?></a>
            <?php if ((int)$p['is_public'] === 0): ?>
              <span class="badge badge-private"><?= h(l('field_is_private')) ?></span>
            <?php endif; ?>
            <?php if ((int)$p['status'] === 5): ?>
              <span class="badge"><?= h(l('project_status_closed')) ?></span>
            <?php endif; ?>
            <?php if (!empty($p['description'])): ?>
              <div class="wiki description"><?= format_text($p['description'], $p) ?></div>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>
