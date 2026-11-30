<?php
$ident = rawurlencode((string)$project['identifier']);
$slug = rawurlencode((string)$page['title']);
?>
<h2><a href="/projects/<?= $ident ?>/wiki/<?= $slug ?>"><?= h($page['title']) ?></a> (v<?= (int)$vFrom ?> → v<?= (int)$vTo ?>)</h2>

<div class="text-diff" style="font-family:monospace;white-space:pre-wrap;border:1px solid #dee2e6;padding:10px;background:#fff;">
<?php
$max = max(count($fromLines), count($toLines));
for ($i = 0; $i < $max; $i++) {
    $old = $fromLines[$i] ?? null;
    $new = $toLines[$i] ?? null;
    if ($old === $new) {
        echo '  ' . h($old) . "\n";
    } else {
        if ($old !== null) {
            echo '<span class="diff_out" style="background:#ffe3e3;display:block;">- ' . h($old) . '</span>';
        }
        if ($new !== null) {
            echo '<span class="diff_in" style="background:#d3f9d8;display:block;">+ ' . h($new) . '</span>';
        }
    }
}
?>
</div>
<p><a href="/projects/<?= $ident ?>/wiki/<?= $slug ?>/history"><?= h(l('button_back')) ?></a></p>
