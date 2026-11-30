<h2><?= h($title ?? 'Error') ?></h2>
<p id="errorExplanation"><?= h($message ?? 'An error occurred.') ?></p>
<p><a href="javascript:history.back()"><?= h(l('button_back')) ?></a> | <a href="/"><?= h(l('label_home')) ?></a></p>
