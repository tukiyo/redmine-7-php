<h2><?= h(l('label_administration')) ?></h2>

<?php if ($noConfigurationData): ?>
  <div class="nodata">
    <p><?= h(l('text_no_configuration_data')) ?></p>
    <form action="/admin/default_configuration" method="post">
      <?= csrf_field() ?>
      <select name="lang">
        <option value="ja">日本語</option>
        <option value="en">English</option>
      </select>
      <input type="submit" value="<?= h(l('label_default_configuration')) ?>" />
    </form>
  </div>
<?php endif; ?>

<div id="admin-index">
  <?= render_partial('layouts/admin_sidebar') ?>
</div>
