<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<h2><?= h(l('label_enumerations')) ?></h2>

<?php foreach ($types as $type => $labelKey): ?>
  <h3><?= h(l($labelKey)) ?></h3>
  <p><a class="icon icon-add" href="/enumerations/new?type=<?= rawurlencode($type) ?>"><?= sprite_icon('add', l('label_enumeration_new')) ?></a></p>
  <table class="list enumerations">
    <thead><tr><th><?= h(l('field_name')) ?></th><th><?= h(l('field_is_default')) ?></th><th><?= h(l('field_active')) ?></th><th></th></tr></thead>
    <tbody>
      <?php foreach ($grouped[$type] as $e): ?>
        <tr>
          <td class="name"><a href="/enumerations/<?= (int)$e['id'] ?>/edit"><?= h($e['name']) ?></a></td>
          <td><?= (int)$e['is_default'] === 1 ? '✓' : '' ?></td>
          <td><?= (int)$e['active'] === 1 ? '✓' : '' ?></td>
          <td class="buttons">
            <form class="inline-form" action="/enumerations/<?= (int)$e['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
              <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endforeach; ?>
