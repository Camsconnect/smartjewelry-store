<?php $o = sold_out($p); $opts = options($p); $i = $p['img']; ?>
<div class="pdp wrap"><section class="shot<?= $i['cutout'] ? ' cut' : ' photo' ?>" style="--t:<?= e($i['tint']) ?>" data-shot>
    <a class="round glass back" href="<?= url('shop') ?>" data-back aria-label="Back"><?= icon('back') ?></a><button class="round glass heart" type="button" data-save="<?= $p['id'] ?>" aria-pressed="false" aria-label="Save <?= e($p['name']) ?>"><?= icon('heart') ?></button>
    <?= bezel() ?><img class="main" src="<?= url($i['path']) ?>" alt="<?= e($p['name']) ?>" width="900" height="900" fetchpriority="high" draggable="false">
    <?php if (count($p['images']) > 1): ?><div class="thumbs"><?php foreach ($p['images'] as $k => $x): ?><button type="button" data-src="<?= url($x['path']) ?>" data-cut="<?= $x['cutout'] ?>" data-t="<?= e($x['tint']) ?>" aria-label="Photo <?= $k + 1 ?>"<?= $k ? '' : ' aria-current="true"' ?>><img src="<?= url($x['path']) ?>" alt=""></button><?php endforeach ?></div><?php endif ?></section>
  <section class="info"><div class="head"><h1 data-pname><?= e($p['name']) ?></h1><p class="price"><?= money($p['price']) ?><?php if ($p['old_price'] > $p['price']): ?> <s><?= money($p['old_price']) ?></s><?php endif ?></p></div>
    <p class="desc"><?= nl2br(e($p['description'])) ?></p>
    <?php if (!$o && $p['stock'] !== null && $p['stock'] <= 3): ?><p class="few">Only <?= (int)$p['stock'] ?> left</p><?php endif ?>
    <?php if ($opts): ?><fieldset class="opts"><legend><?= e($p['option_name'] ?: 'Option') ?></legend><?php foreach ($opts as $v): ?><label><input type="radio" name="opt" value="<?= e($v) ?>"><span><?= e($v) ?></span></label><?php endforeach ?><p class="ferr" data-opterr hidden>Choose a <?= e(strtolower($p['option_name'] ?: 'option')) ?> first.</p></fieldset><?php endif ?>
    <?php if (!$o && ($c = chat('product'))): ?><section class="ask"><h2>Order by message</h2><?= $c ?></section><?php endif ?>
    <section class="ship"><h2>Shipping</h2><dl class="sum"><?php if ($p['weight']): ?><div><dt><?= icon('scale') ?>Weight</dt><dd><?= kg($p['weight']) ?></dd></div><?php endif ?>
      <?php foreach ($areas as $a): ?><div><dt><?= icon('truck') ?><?= e($a['name']) ?><?php if ($a['eta']): ?><small><?= e($a['eta']) ?></small><?php endif ?></dt><dd><?= money(fee($a, (float)$p['weight'])) ?></dd></div><?php endforeach ?></dl>
      <p class="hint"><?= e($p['shipping_note'] ?: (setting('shipping_confirmed') === '1' ? 'For one piece. Ordering more together costs less to ship.' : 'Estimated fee for one piece. The shop confirms it with you before sending.')) ?></p></section>
  </section></div>
<?php if ($more): ?><section class="wrap more"><h2>More <?= e(strtolower($p['category'] ?: 'pieces')) ?></h2><div class="grid"><?php foreach ($more as $m) echo view('views/card', ['p' => $m]) ?></div></section><?php endif ?>
<div class="buy"><?php if ($o): ?><button class="btn" disabled>Sold out</button><?php else: ?><div class="step" data-step><button type="button" aria-label="One less"><?= icon('minus') ?></button><output>1</output><button type="button" aria-label="One more"><?= icon('plus') ?></button></div>
  <button class="btn" type="button" data-add="<?= $p['id'] ?>" data-main data-max="<?= $p['stock'] ?? 99 ?>" data-price="<?= e($p['price']) ?>"><span>Add to bag</span><b><?= money($p['price']) ?></b></button><?php endif ?></div>
