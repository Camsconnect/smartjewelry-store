<?php $h = hours(); $shop = setting('shop_name', 'Smartjewelry'); $on = fn($p) => $page === $p ? ' aria-current="page"' : ''; ?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e($title) ?><?= $page === 'home' ? '' : ' | ' . e($shop) ?></title>
<meta name="description" content="<?= e($desc ?? 'Shop watches, bags and sunglasses online. Add your address at checkout and we deliver to you.') ?>">
<meta name="theme-color" content="#FBEADD"><meta property="og:title" content="<?= e($title) ?>"><?php if (isset($p)): ?><meta property="og:image" content="<?= e((is_https() ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . url($p['img']['path'])) ?>"><?php endif ?>
<?php if (in_array($page, ['order', 'checkout', 'saved', 'account'])): ?><meta name="robots" content="noindex"><?php endif ?>
<link rel="icon" href="<?= asset('assets/icon.svg') ?>" type="image/svg+xml">
<link rel="preload" href="<?= url('assets/fonts/hanken.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= url('assets/fonts/cormorant-600.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('assets/shop.css') ?>"><?php if ($page === 'account'): ?><link rel="stylesheet" href="<?= asset('assets/sky.css') ?>"><?php endif ?>
<script>document.documentElement.classList.add('js')</script></head>
<body data-page="<?= e($page) ?>" data-base="<?= e(base()) ?>" data-csrf="<?= csrf() ?>" data-wa="<?= e(preg_replace('/\D/', '', setting('whatsapp'))) ?>" data-shop="<?= e($shop) ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="top"><a class="logo" href="<?= url() ?>"><?= logo() ?></a>
  <nav class="desk" aria-label="Main"><a href="<?= url() ?>"<?= $on('home') ?>>Home</a><a href="<?= url('shop') ?>"<?= $on('shop') ?>>Shop</a><a href="<?= url('saved') ?>"<?= $on('saved') ?>>Saved</a><a href="<?= url('account') ?>"<?= $on('account') ?>>Account</a></nav>
  <button class="hrs<?= $h['open'] ? ' on' : '' ?>" type="button" popovertarget="hours"><?= e($h['now']) ?></button>
  <button class="round bagbtn" type="button" data-bag aria-label="Open bag"><?= icon('bag') ?><b data-count hidden></b></button></header>
<main id="main"><?= $body ?></main>
<?php if ($page !== 'checkout'): ?>
<footer class="foot"><div class="wrap">
  <p class="big"><?= e($shop) ?></p>
  <dl><div><dt>Shop hours</dt><dd><?= e($h['days']) ?><br><?= e($h['time']) ?></dd></div>
  <?php if (setting('whatsapp') || ig() || setting('email')): ?><div><dt>Talk to us</dt><dd class="social"><?php if ($w = setting('whatsapp')): ?><a href="<?= e(wa($w)) ?>" target="_blank" rel="noopener" aria-label="WhatsApp <?= e($w) ?>"><?= icon('phonechat') ?></a><?php endif ?><?php if ($g = ig()): ?><a href="https://instagram.com/<?= e($g) ?>" target="_blank" rel="noopener" aria-label="Instagram @<?= e($g) ?>"><?= icon('camera') ?></a><?php endif ?><?php if ($m = setting('email')): ?><a href="mailto:<?= e($m) ?>" aria-label="Email <?= e($m) ?>"><?= icon('mail') ?></a><?php endif ?></dd></div><?php endif ?>
  <div><dt>Your things</dt><dd><a href="<?= url('saved') ?>">Saved pieces</a><br><a href="<?= url('account') ?>">Your account</a></dd></div>
  <div><dt>Policies</dt><dd><?php foreach (POLICIES as $x => $l): ?><a href="<?= url('policy/' . $x) ?>"><?= $l ?></a><br><?php endforeach ?></dd></div></dl><p class="proud"><svg class="flag" viewBox="0 0 84 42" role="img" aria-label="Flag of Zimbabwe"><path fill="#319208" d="M0 0h84v6H0z"/><path fill="#FFD200" d="M0 6h84v6H0z"/><path fill="#DE2010" d="M0 12h84v6H0z"/><path fill="#000" d="M0 18h84v6H0z"/><path fill="#DE2010" d="M0 24h84v6H0z"/><path fill="#FFD200" d="M0 30h84v6H0z"/><path fill="#319208" d="M0 36h84v6H0z"/><path fill="#fff" stroke="#000" stroke-width="1.6" d="M-1 -1.5 36 21-1 43.5z"/><path fill="#DE2010" transform="translate(12.5 21)" d="M0.0 -11.0L2.6 -3.6L10.5 -3.4L4.2 1.4L6.5 8.9L0.0 4.4L-6.5 8.9L-4.2 1.4L-10.5 -3.4L-2.6 -3.6z"/><path fill="#FFD200" stroke="#7A5A00" stroke-width=".5" stroke-linejoin="round" d="M10 28.5h6.5v-1.4h-1.3l.6-2.2c1.3-1.6 1.4-4.3.2-6.3l-.7-2.1c.1-1.3-.8-2.2-1.9-2.1-.9.1-1.6.8-1.7 1.7l-1.3.8 1.4.5c.1 1.7-.9 2.9-1 4.8-.1 1.5.5 2.6 1.2 3.2l-.5 1.7H10z"/></svg>Proudly Zimbabwean</p></div></footer>
<?php endif ?>
<?php if (!in_array($page, ['product', 'checkout'])): ?>
<nav class="dock" aria-label="Quick links"><i class="blob"></i>
  <a href="<?= url() ?>"<?= $on('home') ?>><?= icon('home') ?><span>Home</span></a><a href="<?= url('shop') ?>"<?= $on('shop') ?>><?= icon('grid') ?><span>Shop</span></a>
  <a href="<?= url('account') ?>"<?= in_array($page, ['account', 'saved']) ? ' aria-current="page"' : '' ?>><?= icon('user') ?><span>You</span></a><button type="button" data-bag aria-label="Open bag"><?= icon('bag') ?><b data-count hidden></b></button></nav>
<?php endif ?>
<div class="hours" id="hours" popover><p class="hd<?= $h['open'] ? ' on' : '' ?>"><?= e($h['now']) ?></p><dl><?php foreach ($h['week'] as $w): ?><div<?= $w['today'] ? ' class="now"' : '' ?>><dt><?= $w['day'] ?></dt><dd><?= $w['time'] ?></dd></div><?php endforeach ?></dl><p class="hint">You can order here at any time. We confirm orders during opening hours.</p></div>
<dialog class="sheet" id="bag" aria-labelledby="bagt"><div class="grab" aria-hidden="true"></div><header><h2 id="bagt">Your bag</h2><button class="round" type="button" data-close aria-label="Close bag"><?= icon('close') ?></button></header><div class="lines" data-lines></div>
  <footer data-bagfoot hidden><dl class="sum"><div><dt>Subtotal</dt><dd data-sub></dd></div></dl><p class="hint">Shipping is added at checkout, based on your area and the weight.</p><a class="btn" href="<?= url('checkout') ?>">Go to checkout</a><?php if ($c = chat('bag')): ?><p class="or">Or send your bag as a message</p><?= $c ?><?php endif ?></footer></dialog>
<?php if (setting('bot_on', '1') === '1' && $page !== 'checkout'): $bn = setting('bot_name', 'Ticky'); ?>
<button class="bot" type="button" data-bot aria-label="Chat with <?= e($bn) ?>, the shop helper"><?= ticky() ?></button><p class="hey" data-hey hidden><button type="button" data-bot>Need help choosing?</button><button type="button" data-heyx aria-label="Dismiss"><?= icon('close') ?></button></p>
<dialog class="sheet chatbox" id="bot" aria-labelledby="bott"><header><?= ticky() ?><div><h2 id="bott"><?= e($bn) ?></h2><p>Automatic shop helper</p></div><button class="round" type="button" data-botx aria-label="Close chat"><?= icon('close') ?></button></header>
  <div class="log" data-log role="log" aria-live="polite" tabindex="0"></div><form data-ask><input name="q" maxlength="200" placeholder="Ask about products or delivery" aria-label="Your question" autocomplete="off" enterkeyhint="send"><button class="round" aria-label="Send"><?= icon('next') ?></button></form><p class="fine">Questions <?= e($bn) ?> can't answer are shared with the shop.</p></dialog>
<script src="<?= asset('assets/bot.js') ?>" defer></script><?php endif ?>
<div class="toast" role="status" aria-live="polite"></div>
<script src="<?= asset('assets/shop.js') ?>" defer></script></body></html>
