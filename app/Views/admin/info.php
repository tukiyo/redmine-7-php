<?php start_section('sidebar'); echo render_partial('layouts/admin_sidebar'); end_section(); ?>
<h2><?= h(l('label_information_plural')) ?></h2>
<table class="list">
  <thead><tr><th>Item</th><th>Value</th></tr></thead>
  <tbody>
    <?php foreach ($checks as $c): ?>
      <tr><td><strong><?= h($c['label']) ?></strong></td><td><?= h($c['value']) ?></td></tr>
    <?php endforeach; ?>
  </tbody>
</table>
