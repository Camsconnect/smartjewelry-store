<section class="wrap co"><div class="cohead"><a class="round" href="<?= url('shop') ?>" data-back aria-label="Back"><?= icon('back') ?></a><h1>Checkout</h1></div>
<div class="empty" data-coempty hidden><h2>Your bag is empty</h2><p>Add a piece, then come back to check out.</p><a class="btn" href="<?= url('shop') ?>">Browse the shop</a></div>
<form id="order" novalidate hidden<?php if ($me): ?> data-me="<?= e(json_encode(['name' => $me['name'], 'email' => $me['email'], 'phone' => $me['phone'], 'address' => $me['address'], 'suburb' => $me['suburb'], 'city' => $me['city'], 'area' => $me['area_id']])) ?>"<?php endif ?>><div class="fields">
  <?php if (!$me): ?><div class="who" data-who><p><b>Have an account?</b> Log in and we fill this in for you.</p><a class="btn line" href="<?= url('account/login?next=checkout') ?>">Log in</a><button class="btn" type="button" data-skip>Skip and order as a guest</button></div><?php endif ?>
  <fieldset><legend>Your details</legend>
    <label for="f-name">Full name</label><input id="f-name" name="name" autocomplete="name" required>
    <label for="f-phone">Phone or WhatsApp number</label><input id="f-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" required>
    <label for="f-email">Email <i>optional</i></label><input id="f-email" name="email" type="email" autocomplete="email"></fieldset>
  <fieldset><legend>Delivery address</legend>
    <label for="f-address">House number and street</label><input id="f-address" name="address" autocomplete="address-line1" required>
    <div class="two"><div><label for="f-suburb">Suburb</label><input id="f-suburb" name="suburb" autocomplete="address-line2" required></div><div><label for="f-city">Town or city</label><input id="f-city" name="city" autocomplete="address-level2" required></div></div>
    <p class="lab" id="arealab">Delivery area</p><div class="picks" role="radiogroup" aria-labelledby="arealab" data-field="area"><?php foreach ($areas as $a): ?><label><input type="radio" name="area" value="<?= $a['id'] ?>"><span><b><?= e($a['name']) ?></b><?= fee_text($a) ?><?= $a['eta'] ? ', ' . e($a['eta']) : '' ?></span></label><?php endforeach ?></div>
    <label for="f-notes">Directions or notes <i>optional</i></label><textarea id="f-notes" name="notes" rows="2"></textarea></fieldset>
  <?php if ($pays): ?><fieldset><legend>Payment</legend><div class="picks" role="radiogroup" aria-label="Payment" data-field="payment"><?php foreach ($pays as $v): ?><label><input type="radio" name="payment" value="<?= e($v) ?>"><span><b><?= e($v) ?></b></span></label><?php endforeach ?></div></fieldset><?php endif ?></div>
  <aside><h2>Order summary</h2><div class="lines small" data-lines></div>
    <dl class="sum"><div><dt>Product quantity</dt><dd data-s="count"></dd></div><div><dt>Total weight</dt><dd data-s="weight"></dd></div><div><dt>Subtotal</dt><dd data-s="subtotal"></dd></div><div><dt data-shiplab>Shipping fee</dt><dd data-s="shipping"></dd></div><div class="tot"><dt>Total</dt><dd data-s="total"></dd></div></dl>
    <p class="hint"><?= $pays ? 'The shop contacts you to confirm your order before sending it.' : 'You pay nothing now. The shop contacts you to confirm your order and arrange payment.' ?></p><p class="ferr" role="alert" data-err hidden></p></aside>
  <div class="buy"><p><span>Total</span><b data-s="total"></b></p><button class="btn" type="submit">Place order</button></div></form></section>
