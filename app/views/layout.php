<?php $h = hours(); $shop = setting('shop_name', 'Smartjewelry'); $on = fn($p) => $page === $p ? ' aria-current="page"' : ''; ?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e($title) ?><?= $page === 'home' ? '' : ' | ' . e($shop) ?></title>
<meta name="description" content="<?= e($desc ?? 'Shop watches, bags and sunglasses online. Add your address at checkout and we deliver to you.') ?>">
<meta name="theme-color" content="#FBEADD"><meta property="og:title" content="<?= e($title) ?>"><?php if (isset($p)): ?><meta property="og:image" content="<?= e((is_https() ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . url($p['img']['path'])) ?>"><?php endif ?>
<?php if (in_array($page, ['order', 'checkout', 'saved'])): ?><meta name="robots" content="noindex"><?php endif ?>
<link rel="icon" href="<?= asset('assets/icon.svg') ?>" type="image/svg+xml">
<link rel="preload" href="<?= url('assets/fonts/hanken.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('assets/shop.css') ?>">
<script>document.documentElement.classList.add('js')</script></head>
<body data-page="<?= e($page) ?>" data-base="<?= e(base()) ?>" data-csrf="<?= csrf() ?>" data-wa="<?= e(preg_replace('/\D/', '', setting('whatsapp'))) ?>" data-shop="<?= e($shop) ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="top"><a class="logo" href="<?= url() ?>"><?= e($shop) ?></a>
  <nav class="desk" aria-label="Main"><a href="<?= url() ?>"<?= $on('home') ?>>Home</a><a href="<?= url('shop') ?>"<?= $on('shop') ?>>Shop</a><a href="<?= url('saved') ?>"<?= $on('saved') ?>>Saved</a></nav>
  <span class="hrs<?= $h['open'] ? ' on' : '' ?>"><?= e($h['now']) ?></span>
  <button class="round bagbtn" type="button" data-bag aria-label="Open bag"><?= icon('bag') ?><b data-count hidden></b></button></header>
<main id="main"><?= $body ?></main>
<?php if ($page !== 'checkout'): ?>
<footer class="foot"><div class="wrap">
  <p class="big"><?= e($shop) ?></p>
  <dl><div><dt>Shop hours</dt><dd><?= e($h['days']) ?><br><?= e($h['time']) ?></dd></div>
  <?php if (setting('whatsapp') || ig() || setting('email')): ?><div><dt>Talk to us</dt><dd><?php if ($w = setting('whatsapp')): ?><a href="<?= e(wa($w)) ?>">WhatsApp <?= e($w) ?></a><br><?php endif ?><?php if ($g = ig()): ?><a href="https://instagram.com/<?= e($g) ?>" target="_blank" rel="noopener">Instagram @<?= e($g) ?></a><br><?php endif ?><?php if ($m = setting('email')): ?><a href="mailto:<?= e($m) ?>"><?= e($m) ?></a><?php endif ?></dd></div><?php endif ?>
  <div><dt>Your things</dt><dd><a href="<?= url('saved') ?>">Saved pieces</a><br><a href="<?= url('saved') ?>#orders">Your orders</a></dd></div></dl></div></footer>
<?php endif ?>
<?php if (!in_array($page, ['product', 'checkout'])): ?>
<nav class="dock" aria-label="Quick links"><i class="blob"></i>
  <a href="<?= url() ?>"<?= $on('home') ?>><?= icon('home') ?><span>Home</span></a><a href="<?= url('shop') ?>"<?= $on('shop') ?>><?= icon('grid') ?><span>Shop</span></a>
  <a href="<?= url('saved') ?>"<?= $on('saved') ?>><?= icon('heart') ?><span>Saved</span></a><button type="button" data-bag aria-label="Open bag"><?= icon('bag') ?><b data-count hidden></b></button></nav>
<?php endif ?>
<dialog class="sheet" id="bag" aria-labelledby="bagt"><div class="grab" aria-hidden="true"></div><header><h2 id="bagt">Your bag</h2><button class="round" type="button" data-close aria-label="Close bag"><?= icon('close') ?></button></header><div class="lines" data-lines></div>
  <footer data-bagfoot hidden><dl class="sum"><div><dt>Subtotal</dt><dd data-sub></dd></div></dl><p class="hint">Shipping is added at checkout, based on your area and the weight.</p><a class="btn" href="<?= url('checkout') ?>">Go to checkout</a><?php if ($c = chat('bag')): ?><p class="or">Or send your bag as a message</p><?= $c ?><?php endif ?></footer></dialog>
<?php if (setting('bot_on', '1') === '1' && $page !== 'checkout'): $bn = setting('bot_name', 'Ticky'); ?>
<button class="bot" type="button" data-bot aria-label="Chat with <?= e($bn) ?>, the shop helper"><?= ticky() ?></button><p class="hey" data-hey hidden><button type="button" data-bot>Need help choosing?</button><button type="button" data-heyx aria-label="Dismiss"><?= icon('close') ?></button></p>
<dialog class="sheet chatbox" id="bot" aria-labelledby="bott"><header><?= ticky() ?><div><h2 id="bott"><?= e($bn) ?></h2><p>Automatic shop helper</p></div><button class="round" type="button" data-botx aria-label="Close chat"><?= icon('close') ?></button></header>
  <div class="log" data-log role="log" aria-live="polite" tabindex="0"></div><form data-ask><input name="q" maxlength="200" placeholder="Ask about products or delivery" aria-label="Your question" autocomplete="off" enterkeyhint="send"><button class="round" aria-label="Send"><?= icon('next') ?></button></form><p class="fine">Questions <?= e($bn) ?> can't answer are shared with the shop.</p></dialog>
<script src="<?= asset('assets/bot.js') ?>" defer></script><?php endif ?>
<div class="toast" role="status" aria-live="polite"></div>
<script src="<?= asset('assets/shop.js') ?>" defer></script></body></html>
