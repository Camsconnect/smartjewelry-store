<?php $n = count($dial); $h = hours(); $counts = array_count_values(array_filter(array_column($all, 'cat_slug'))); $areas = areas(); ?>
<?php if ($n): ?>
<section class="hero" style="--n:<?= $n ?>" data-hero aria-label="Featured pieces"><div class="stage" style="--t:<?= e($dial[0]['img']['tint']) ?>">
  <h1><?= e(setting('hero_title', 'Watches, bags and shades')) ?> <span><?= e(setting('hero_sub', 'Delivered to your door')) ?></span></h1>
  <div class="dial"><?= bezel() ?>
    <?php foreach ($dial as $k => $p): ?><a class="piece<?= $p['img']['cutout'] ? '' : ' disc' ?>" href="<?= url('product/' . $p['slug']) ?>" data-tint="<?= e($p['img']['tint']) ?>" data-label="<?= e($p['name']) ?>" data-money="<?= money($p['price']) ?>"<?= $k ? ' tabindex="-1" aria-hidden="true"' : '' ?>><img src="<?= url($p['img']['path']) ?>" alt="<?= e($p['name']) ?>" <?= $k > 1 ? 'loading="lazy"' : 'fetchpriority="high"' ?> width="700" height="700"></a><?php endforeach ?>
    <div class="tag name" aria-hidden="true"><svg viewBox="0 0 60 40"><path d="M58 38 30 2H2" pathLength="1"/></svg><b><?= e($dial[0]['name']) ?></b></div>
    <div class="tag cost" aria-hidden="true"><svg viewBox="0 0 60 40"><path d="M2 2 30 38H58" pathLength="1"/></svg><b><?= money($dial[0]['price']) ?></b></div>
  </div>
  <div class="arc" role="group" aria-label="Choose a featured piece"><?php foreach ($dial as $k => $p): ?><button type="button"<?= $p['img']['cutout'] ? '' : ' class="disc"' ?> style="--t:<?= e($p['img']['tint']) ?>" aria-label="Show <?= e($p['name']) ?>"<?= $k ? '' : ' aria-current="true"' ?>><img src="<?= url($p['img']['path']) ?>" alt="" width="90" height="90"></button><?php endforeach ?></div>
</div></section>
<?php else: ?><section class="plainhero wrap"><h1><?= e(setting('hero_title', 'Watches, bags and shades')) ?> <span><?= e(setting('hero_sub', 'Delivered to your door')) ?></span></h1></section><?php endif ?>

<section class="wrap cats" aria-labelledby="ct"><div class="row"><h2 id="ct">Shop by category</h2><a href="<?= url('shop') ?>">See all</a></div>
  <div class="rail"><?php foreach ($cats as $c): $k = $counts[$c['slug']] ?? 0; $f = null; foreach ($all as $x) if ($x['cat_slug'] === $c['slug'] && (!$f || [$x['featured'], $x['price']] > [$f['featured'], $f['price']])) $f = $x; ?>
    <?php if ($k): ?><a class="cat" href="<?= url('shop') ?>#<?= e($c['slug']) ?>"><figure class="<?= $f['img']['cutout'] ? 'cut' : 'photo' ?>" style="--t:<?= e($f['img']['tint']) ?>"><img src="<?= url($f['img']['path']) ?>" alt="" loading="lazy" width="200" height="200"></figure><span><b><?= e($c['name']) ?></b><?= $k ?> <?= $k === 1 ? 'piece' : 'pieces' ?></span></a>
    <?php else: ?><div class="cat soon"><figure><?= icon(cat_icon($c['slug'])) ?></figure><span><b><?= e($c['name']) ?></b>Coming soon</span></div><?php endif ?><?php endforeach ?></div></section>

<?php if ($deck): $d0 = $deck[0]; ?><section class="wall" data-wall style="--n:<?= count($deck) ?>;--t:<?= e($d0['img']['tint']) ?>" aria-labelledby="wallt"><div class="pin"><h2 id="wallt">Take a closer look</h2>
  <div class="curve" data-curve><?php foreach ($deck as $k => $p): ?><a class="pane<?= $k ? '' : ' on' ?><?= $p['img']['cutout'] ? ' cut' : '' ?>" style="--c:<?= e($p['img']['tint']) ?>" href="<?= url('product/' . $p['slug']) ?>" data-id="<?= $p['id'] ?>" data-label="<?= e($p['name']) ?>" data-money="<?= money($p['price']) ?>" data-tint="<?= e($p['img']['tint']) ?>"<?= options($p) ? ' data-opt' : '' ?> aria-label="<?= e($p['name']) ?>, <?= money($p['price']) ?>"><img src="<?= url($p['img']['path']) ?>" alt="" loading="lazy" width="600" height="800" draggable="false"></a><?php endforeach ?></div>
  <div class="cap"><button class="round" type="button" data-turn="-1" aria-label="Previous"><?= icon('back') ?></button><p data-cap><b><?= e($d0['name']) ?></b><span><?= money($d0['price']) ?></span></p><button class="round" type="button" data-turn="1" aria-label="Next"><?= icon('next') ?></button></div>
  <button class="btn" type="button" data-wallbuy <?= options($d0) ? 'data-go="' . url('product/' . $d0['slug']) . '"' : 'data-add="' . $d0['id'] . '"' ?>><?= icon('bag') ?>Add to bag</button></div></section><?php endif ?>

<section class="wrap" aria-labelledby="new"><div class="row"><h2 id="new">Just in</h2><a href="<?= url('shop') ?>">See all <?= count($all) ?></a></div>
  <div class="grid"><?php foreach (array_slice($all, 0, 8) as $p) echo view('views/card', ['p' => $p]) ?></div></section>

<section class="way" data-way aria-labelledby="wayt"><div class="wrap"><h2 id="wayt">How delivery works</h2>
  <ol><li><?= icon('bag') ?><div><h3>Fill your bag</h3><p>Pick your pieces and check out as a guest. You don't need an account.</p></div></li>
  <li><?= icon('truck') ?><div><h3>Give us your address</h3><p>Shipping is worked out from your area and the weight of your order, so you see the full total before you order.</p></div></li>
  <li><?= icon('check') ?><div><h3>We confirm and send it</h3><p>The shop contacts you to confirm. Follow each step on your order page.</p></div></li></ol></div></section>
