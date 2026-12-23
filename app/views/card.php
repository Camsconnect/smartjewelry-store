<?php $o = sold_out($p); $i = $p['img']; ?>
<article class="card<?= $o ? ' out' : '' ?>" data-cat="<?= e($p['cat_slug']) ?>" data-id="<?= $p['id'] ?>" data-name="<?= e(strtolower($p['name'] . ' ' . $p['category'])) ?>" data-price="<?= e($p['price']) ?>">
  <a href="<?= url('product/' . $p['slug']) ?>"><figure class="<?= $i['cutout'] ? 'cut' : 'photo' ?>" style="--t:<?= e($i['tint']) ?>"><img src="<?= url($i['path']) ?>" alt="" loading="lazy" width="500" height="600"></figure>
  <h3><?= e($p['name']) ?></h3><p class="price"><?= money($p['price']) ?><?php if ($p['old_price'] > $p['price']): ?> <s><?= money($p['old_price']) ?></s><?php endif ?><?php if ($o): ?> <em>Sold out</em><?php endif ?></p></a>
  <button class="round heart" type="button" data-save="<?= $p['id'] ?>" aria-pressed="false" aria-label="Save <?= e($p['name']) ?>"><?= icon('heart') ?></button>
  <?php if (!$o): ?><button class="round add" type="button" <?= options($p) ? 'data-go="' . url('product/' . $p['slug']) . '"' : 'data-add="' . $p['id'] . '"' ?> aria-label="Add <?= e($p['name']) ?> to bag"><?= icon('plus') ?></button><?php endif ?>
</article>
