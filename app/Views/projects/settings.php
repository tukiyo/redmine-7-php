<?php use Redmine\Core\Permission; $ident = rawurlencode((string)$project['identifier']); ?>
<h2><?= h(l('label_settings')) ?></h2>

<div class="tabs">
  <ul>
    <li><a href="/projects/<?= $ident ?>/settings/info" class="<?= $tab === 'info' ? 'selected' : '' ?>"><?= h(l('label_information_plural')) ?></a></li>
    <li><a href="/projects/<?= $ident ?>/settings/members" class="<?= $tab === 'members' ? 'selected' : '' ?>"><?= h(l('label_member_plural')) ?></a></li>
    <li><a href="/projects/<?= $ident ?>/settings/versions" class="<?= $tab === 'versions' ? 'selected' : '' ?>"><?= h(l('label_version_plural')) ?></a></li>
    <li><a href="/projects/<?= $ident ?>/settings/categories" class="<?= $tab === 'categories' ? 'selected' : '' ?>"><?= h(l('label_issue_category_plural')) ?></a></li>
    <li><a href="/projects/<?= $ident ?>/settings/boards" class="<?= $tab === 'boards' ? 'selected' : '' ?>"><?= h(l('label_board_plural')) ?></a></li>
    <li><a href="/projects/<?= $ident ?>/settings/modules" class="<?= $tab === 'modules' ? 'selected' : '' ?>"><?= h(l('label_module_plural')) ?></a></li>
  </ul>
</div>

<?php if ($tab === 'info'): ?>
  <form action="/projects/<?= $ident ?>" method="post">
    <?= csrf_field() ?>
    <div class="box tabular">
      <p><label for="project_name"><?= h(l('field_name')) ?> <span class="required">*</span></label>
        <input type="text" name="name" id="project_name" size="60" value="<?= h($project['name']) ?>" required /></p>
      <p><label for="project_description"><?= h(l('field_description')) ?></label>
        <textarea name="description" id="project_description" rows="6" cols="60"><?= h($project['description']) ?></textarea></p>
      <p><label><?= h(l('field_identifier')) ?></label><strong><?= h($project['identifier']) ?></strong></p>
      <p><label for="project_homepage"><?= h(l('field_homepage')) ?></label>
        <input type="url" name="homepage" id="project_homepage" size="60" value="<?= h($project['homepage']) ?>" /></p>
      <p><label for="project_is_public"><?= h(l('field_is_public')) ?></label>
        <input type="checkbox" name="is_public" id="project_is_public" value="1"<?= (int)$project['is_public'] === 1 ? ' checked' : '' ?> /></p>
      <p><label for="project_parent_id"><?= h(l('field_parent')) ?></label>
        <select name="parent_id" id="project_parent_id">
          <option value=""></option>
          <?php foreach ($parentProjects as $pp): ?>
            <option value="<?= (int)$pp['id'] ?>"<?= (int)$project['parent_id'] === (int)$pp['id'] ? ' selected' : '' ?>><?= h($pp['name']) ?></option>
          <?php endforeach; ?>
        </select></p>
      <?php foreach ($customFields as $cf): ?>
        <p><label><?= h($cf['name']) ?></label>
          <input type="text" name="custom_field_values[<?= (int)$cf['id'] ?>]" value="<?= h($customValues[$cf['id']] ?? '') ?>" /></p>
      <?php endforeach; ?>
    </div>
    <fieldset class="box tabular"><legend><?= h(l('label_tracker_plural')) ?></legend>
      <?php foreach ($allTrackers as $t): ?>
        <label style="display:inline-block;margin-right:16px;">
          <input type="checkbox" name="tracker_ids[]" value="<?= (int)$t['id'] ?>"<?= in_array($t['id'], $projectTrackerIds, false) ? ' checked' : '' ?> />
          <?= h($t['name']) ?>
        </label>
      <?php endforeach; ?>
    </fieldset>
    <input type="submit" value="<?= h(l('button_save')) ?>" />
  </form>

<?php elseif ($tab === 'members'): ?>
  <div class="splitcontent">
    <div class="splitcontentleft">
      <table class="list members">
        <thead><tr><th><?= h(l('label_user')) ?> / <?= h(l('label_group')) ?></th><th><?= h(l('label_role_plural')) ?></th><th></th></tr></thead>
        <tbody>
          <?php foreach ($members as $m): ?>
            <tr>
              <td><?= link_to_user(['id' => $m['user_id'], 'login' => $m['login'], 'firstname' => $m['firstname'], 'lastname' => $m['lastname'], 'type' => $m['type']]) ?></td>
              <td><?= h(implode(', ', array_column($m['roles'], 'name'))) ?></td>
              <td class="buttons">
                <form class="inline-form" action="/projects/<?= $ident ?>/members/<?= (int)$m['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
                  <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="splitcontentright">
      <form action="/projects/<?= $ident ?>/members" method="post" class="box">
        <?= csrf_field() ?>
        <h3><?= h(l('label_member_new')) ?></h3>
        <p><label><?= h(l('label_user_plural')) ?>:</label><br>
          <select name="user_ids[]" multiple size="8" style="width:100%;">
            <?php foreach ($availableUsers as $u): ?>
              <option value="<?= (int)$u['id'] ?>"><?= h(user_full_name($u)) ?><?= $u['type'] === 'Group' ? ' [Group]' : " ({$u['login']})" ?></option>
            <?php endforeach; ?>
          </select></p>
        <p><label><?= h(l('label_role_plural')) ?>:</label><br>
          <?php foreach ($roles as $r): ?>
            <label style="display:inline-block;margin-right:10px;"><input type="checkbox" name="role_ids[]" value="<?= (int)$r['id'] ?>" /> <?= h($r['name']) ?></label>
          <?php endforeach; ?>
        </p>
        <input type="submit" value="<?= h(l('button_add')) ?>" />
      </form>
    </div>
  </div>

<?php elseif ($tab === 'versions'): ?>
  <p><a class="icon icon-add" href="/projects/<?= $ident ?>/versions/new"><?= sprite_icon('add', l('label_version_new')) ?></a></p>
  <table class="list versions">
    <thead><tr><th><?= h(l('label_version')) ?></th><th><?= h(l('field_effective_date')) ?></th><th><?= h(l('field_description')) ?></th><th><?= h(l('field_status')) ?></th><th></th></tr></thead>
    <tbody>
      <?php foreach ($versions as $v): ?>
        <tr>
          <td><a href="/versions/<?= (int)$v['id'] ?>"><?= h($v['name']) ?></a></td>
          <td><?= h(format_date($v['effective_date'])) ?></td>
          <td><?= h($v['description']) ?></td>
          <td><?= h(l('version_status_' . $v['status'])) ?></td>
          <td class="buttons">
            <a href="/versions/<?= (int)$v['id'] ?>/edit"><?= h(l('button_edit')) ?></a>
            <form class="inline-form" action="/versions/<?= (int)$v['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
              <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

<?php elseif ($tab === 'categories'): ?>
  <table class="list">
    <thead><tr><th><?= h(l('field_category')) ?></th><th><?= h(l('field_assigned_to')) ?></th><th></th></tr></thead>
    <tbody>
      <?php foreach ($categories as $c): ?>
        <tr>
          <td><?= h($c['name']) ?></td>
          <td><?= $c['assigned_to_id'] ? h(user_full_name($c)) : '' ?></td>
          <td class="buttons">
            <form class="inline-form" action="/projects/<?= $ident ?>/categories/<?= (int)$c['id'] ?>/delete" method="post">
              <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <form action="/projects/<?= $ident ?>/categories" method="post" class="box" style="margin-top:12px;">
    <?= csrf_field() ?>
    <label><?= h(l('field_name')) ?>: <input type="text" name="name" required /></label>
    <label style="margin-left:10px;"><?= h(l('field_assigned_to')) ?>:
      <select name="assigned_to_id">
        <option value=""></option>
        <?php foreach ($availableUsers as $u): if ($u['type'] === 'User'): ?>
          <option value="<?= (int)$u['id'] ?>"><?= h(user_full_name($u)) ?></option>
        <?php endif; endforeach; ?>
      </select>
    </label>
    <input type="submit" value="<?= h(l('button_add')) ?>" />
  </form>

<?php elseif ($tab === 'boards'): ?>
  <p><a class="icon icon-add" href="/projects/<?= $ident ?>/boards/new"><?= sprite_icon('add', l('label_board_new')) ?></a></p>
  <table class="list">
    <thead><tr><th><?= h(l('label_board')) ?></th><th><?= h(l('field_description')) ?></th><th><?= h(l('label_topic_plural')) ?></th><th></th></tr></thead>
    <tbody>
      <?php foreach ($boards as $b): ?>
        <tr>
          <td><a href="/projects/<?= $ident ?>/boards/<?= (int)$b['id'] ?>"><?= h($b['name']) ?></a></td>
          <td><?= h($b['description']) ?></td>
          <td><?= (int)$b['topics_count'] ?></td>
          <td class="buttons">
            <form class="inline-form" action="/projects/<?= $ident ?>/boards/<?= (int)$b['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
              <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

<?php elseif ($tab === 'modules'): ?>
  <form action="/projects/<?= $ident ?>/modules" method="post">
    <?= csrf_field() ?>
    <div class="box">
      <?php foreach (Permission::PROJECT_MODULES as $mod): ?>
        <p><label><input type="checkbox" name="enabled_module_names[]" value="<?= h($mod) ?>"<?= in_array($mod, $enabledModules, true) ? ' checked' : '' ?> />
          <?= h(l('project_module_' . $mod)) ?></label></p>
      <?php endforeach; ?>
    </div>
    <input type="submit" value="<?= h(l('button_save')) ?>" />
  </form>
<?php endif; ?>
