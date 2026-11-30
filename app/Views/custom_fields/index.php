<?php use Redmine\Models\CustomField; ?>
<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<div class="contextual">
  <a class="icon icon-add" href="/custom_fields/new?type=<?= rawurlencode($tab) ?>"><?= sprite_icon('add', l('label_custom_field_new')) ?></a>
</div>
<h2><?= h(l('label_custom_field_plural')) ?></h2>

<div class="tabs">
  <ul>
    <?php foreach (CustomField::TYPES as $type => $labelKey): ?>
      <li><a href="/custom_fields?tab=<?= rawurlencode($type) ?>" class="<?= $tab === $type ? 'selected' : '' ?>"><?= h(l($labelKey)) ?></a></li>
    <?php endforeach; ?>
  </ul>
</div>

<?php if (empty($fields)): ?>
  <p class="nodata"><?= h(l('label_no_data')) ?></p>
<?php else: ?>
  <table class="list custom_fields">
    <thead><tr><th><?= h(l('field_name')) ?></th><th><?= h(l('field_format')) ?></th><th><?= h(l('field_is_required')) ?></th><th></th></tr></thead>
    <tbody>
      <?php foreach ($fields as $f): ?>
        <tr>
          <td class="name"><a href="/custom_fields/<?= (int)$f['id'] ?>/edit"><?= h($f['name']) ?></a></td>
          <td><?= h($f['field_format']) ?></td>
          <td><?= (int)$f['is_required'] === 1 ? '✓' : '' ?></td>
          <td class="buttons">
            <form class="inline-form" action="/custom_fields/<?= (int)$f['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
              <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
