<h3><?= h(l('label_administration')) ?></h3>
<div id="admin-menu">
  <ul>
    <li><a class="projects" href="/admin/projects"><?= sprite_icon('projects', l('label_project_plural')) ?></a></li>
    <li><a class="users" href="/users"><?= sprite_icon('user', l('label_user_plural')) ?></a></li>
    <li><a class="groups" href="/groups"><?= sprite_icon('group', l('label_group_plural')) ?></a></li>
    <li><a class="roles" href="/roles"><?= sprite_icon('roles', l('label_role_plural')) ?></a></li>
    <li><a class="trackers" href="/trackers"><?= sprite_icon('tracker', l('label_tracker_plural')) ?></a></li>
    <li><a class="issue_statuses" href="/issue_statuses"><?= sprite_icon('issue-statuses', l('label_issue_status_plural')) ?></a></li>
    <li><a class="workflows" href="/workflows/edit"><?= sprite_icon('workflows', l('label_workflow')) ?></a></li>
    <li><a class="custom_fields" href="/custom_fields"><?= sprite_icon('custom-fields', l('label_custom_field_plural')) ?></a></li>
    <li><a class="enumerations" href="/enumerations"><?= sprite_icon('list', l('label_enumerations')) ?></a></li>
    <li><a class="settings" href="/settings"><?= sprite_icon('settings', l('label_settings')) ?></a></li>
    <li><a class="webhooks" href="/webhooks"><?= sprite_icon('webhooks', l('label_webhook_plural')) ?></a></li>
    <li><a class="info" href="/admin/info"><?= sprite_icon('info', l('label_information_plural')) ?></a></li>
  </ul>
</div>
