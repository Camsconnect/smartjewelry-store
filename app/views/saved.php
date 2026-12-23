<section class="wrap shoppage"><h1>Saved pieces</h1><div class="grid" data-saved><?php foreach ($all as $p) echo view('views/card', ['p' => $p]) ?></div>
<div class="empty" data-nosaved hidden><h2>Nothing saved yet</h2><p>Tap the heart on a piece to keep it here.</p><a class="btn line" href="<?= url('shop') ?>">Browse the shop</a></div></section>
<section class="wrap" id="orders"><h2>Your orders</h2><ul class="mine" data-mine></ul><p class="hint" data-nomine>Orders you place on this phone are listed here.</p></section>
