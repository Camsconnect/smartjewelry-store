<?php $counts = array_count_values(array_filter(array_column($all, 'cat_slug'))); ?>
<section class="wrap shoppage"><h1>Everything in the shop</h1>
  <label class="search"><?= icon('search') ?><input type="search" id="find" placeholder="Search watches, bags, shades" aria-label="Search the shop" autocomplete="off"></label>
  <div class="tools"><div class="seg" role="group" aria-label="Category" data-seg><button type="button" data-f="" aria-pressed="true">All</button><?php foreach ($cats as $c) if (isset($counts[$c['slug']])): ?><button type="button" data-f="<?= e($c['slug']) ?>" aria-pressed="false"><?= e($c['name']) ?></button><?php endif ?></div>
  <label class="sort"><span>Sort</span><select id="sort"><option value="new">Newest</option><option value="low">Price: low to high</option><option value="high">Price: high to low</option></select></label></div>
  <div class="grid" data-grid><?php foreach ($all as $p) echo view('views/card', ['p' => $p]) ?></div>
  <div class="empty" data-none hidden><h2>Nothing matches that</h2><p>Try a shorter word, or look at everything.</p><button class="btn line" type="button" data-reset>Show everything</button></div></section>
