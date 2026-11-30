<div class="contextual">
  <?php if (can('manage_files', $project)): ?>
    <a class="icon icon-add" href="/projects/<?= rawurlencode((string)$project['identifier']) ?>/files/new"><?= sprite_icon('add', l('label_attachment_new')) ?></a>
  <?php endif; ?>
</div>
<h2><?= h(l('label_attachment_plural')) ?></h2>

<table class="list files">
  <thead>
    <tr><th><?= h(l('field_filename')) ?></th><th><?= h(l('field_created_on')) ?></th><th><?= h(l('field_filesize')) ?></th><th><?= h(l('field_downloads')) ?></th><th>SHA-256</th><th></th></tr>
  </thead>
  <tbody>
    <?php foreach ($projectFiles as $f): ?>
      <tr>
        <td class="filename"><a href="/attachments/download/<?= (int)$f['id'] ?>/<?= rawurlencode((string)$f['filename']) ?>"><?= h($f['filename']) ?></a></td>
        <td><?= h(format_time($f['created_on'])) ?></td>
        <td><?= h(format_filesize((int)$f['filesize'])) ?></td>
        <td><?= (int)$f['downloads'] ?></td>
        <td><code style="font-size:0.72rem;"><?= h(substr((string)$f['digest'], 0, 12)) ?></code></td>
        <td class="buttons">
          <?php if (can('manage_files', $project)): ?>
            <form class="inline-form" action="/attachments/<?= (int)$f['id'] ?>/delete" method="post" data-confirm="<?= h(l('text_are_you_sure')) ?>">
              <?= csrf_field() ?><button type="submit" class="link-btn"><?= h(l('button_delete')) ?></button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php foreach ($versions as $v): if (empty($v['files'])) continue; ?>
      <tr class="group"><td colspan="6"><strong><?= h($v['name']) ?></strong></td></tr>
      <?php foreach ($v['files'] as $f): ?>
        <tr>
          <td class="filename"><a href="/attachments/download/<?= (int)$f['id'] ?>/<?= rawurlencode((string)$f['filename']) ?>"><?= h($f['filename']) ?></a></td>
          <td><?= h(format_time($f['created_on'])) ?></td>
          <td><?= h(format_filesize((int)$f['filesize'])) ?></td>
          <td><?= (int)$f['downloads'] ?></td>
          <td><code style="font-size:0.72rem;"><?= h(substr((string)$f['digest'], 0, 12)) ?></code></td>
          <td></td>
        </tr>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </tbody>
</table>
