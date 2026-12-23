<?php
// Every page and action comes through here.
require __DIR__ . '/app/lib.php';
$path = trim(substr(rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/'), strlen(base())), '/');
if (preg_match('~^uploads/[a-f0-9]{16}\.webp$~', $path)) {
  $f = data_dir() . '/' . $path; if (!is_file($f)) { http_response_code(404); exit; }
  header('Content-Type: image/webp'); header('Cache-Control: public, max-age=31536000, immutable'); header('Content-Length: ' . filesize($f)); readfile($f); exit;
}
if (!is_file(data_dir() . '/installed')) { http_response_code(503); exit('This shop is being set up. Check back soon.'); }
session_set_cookie_params(['lifetime' => 2592000, 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https(), 'path' => base() . '/']);
// Sessions live with the shop's own data, so customers stay signed in for 30 days.
$sd = data_dir() . '/sessions'; if (is_dir($sd) || @mkdir($sd, 0700)) session_save_path($sd);
ini_set('session.gc_maxlifetime', '2592000'); ini_set('session.gc_probability', '1'); ini_set('session.gc_divisor', '200');
session_name('shop'); session_start();
$seg = explode('/', $path); $post = $_SERVER['REQUEST_METHOD'] === 'POST';

function page(string $file, array $v = [], int $code = 200): never { http_response_code($code); echo view('views/layout', $v + ['body' => view("views/$file", $v), 'page' => $file]); exit; }

try {
  upgrade();
  if ($seg[0] === 'admin') { require __DIR__ . '/app/admin/admin.php'; exit; }

  if ($path === 'api/quote' && $post) { $in = json_decode(file_get_contents('php://input'), true) ?: []; json(quote((array)($in['items'] ?? []), (int)($in['area'] ?? 0))); }

  if ($seg[0] === 'account') { require __DIR__ . '/app/account.php'; exit; }

  if ($path === 'api/bot' && !$post) json(bot_data());
  if ($path === 'api/chat' && $post) require __DIR__ . '/app/chat.php';
  if ($path === 'robots.txt') { header('Content-Type: text/plain'); $b = base(); exit("User-agent: *\n" . implode('', array_map(fn($x) => "Disallow: $b/$x\n", ['admin', 'account', 'api', 'checkout', 'order', 'saved'])) . "\nSitemap: " . full_url('sitemap.xml') . "\n"); }
  if ($path === 'sitemap.xml') { header('Content-Type: application/xml'); echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'; foreach (['', 'shop', ...array_map(fn($p) => 'product/' . $p['slug'], rows('SELECT slug FROM products WHERE visible=1 ORDER BY id')), ...array_map(fn($k) => "policy/$k", array_keys(POLICIES))] as $u) echo '<url><loc>' . e(full_url($u)) . '</loc></url>'; exit('</urlset>'); }
  // Questions the helper could not answer are kept so the shop can teach it.
  if ($path === 'api/ask' && $post) {
    $t = mb_substr(trim((string)((json_decode(file_get_contents('php://input'), true) ?: [])['q'] ?? '')), 0, 200);
    if (csrf_ok() && mb_strlen($t) > 2 && !too_many('ask', 20, 3600)) { hit('ask'); q('INSERT INTO asks (question,at) VALUES (?,?)', [$t, date('Y-m-d H:i:s')]); q('DELETE FROM asks WHERE id <= (SELECT m FROM (SELECT MAX(id)-200 m FROM asks) x)'); }
    json(['ok' => 1]);
  }

  if ($path === 'api/order' && $post) {
    if (!csrf_ok()) json(['error' => 'This page was open for a long time. Refresh it and place the order again. Your bag is saved.'], 419);
    $in = json_decode(file_get_contents('php://input'), true) ?: []; $f = fn($k, $n) => mb_substr(trim((string)($in[$k] ?? '')), 0, $n);
    $o = ['name' => $f('name', 120), 'phone' => $f('phone', 40), 'email' => $f('email', 160), 'address' => $f('address', 250), 'suburb' => $f('suburb', 120), 'city' => $f('city', 120), 'notes' => $f('notes', 500), 'payment' => $f('payment', 80)];
    $bad = [];
    foreach (['name' => 'Enter your full name.', 'address' => 'Enter your house number and street.', 'suburb' => 'Enter your suburb or area.', 'city' => 'Enter your town or city.'] as $k => $m) if ($o[$k] === '') $bad[$k] = $m;
    if (strlen(preg_replace('/\D/', '', $o['phone'])) < 9) $bad['phone'] = 'Enter a phone number we can reach you on, such as 077 123 4567.';
    if ($o['email'] !== '' && !filter_var($o['email'], FILTER_VALIDATE_EMAIL)) $bad['email'] = 'Check the email address, or leave it empty.';
    $pays = array_filter(array_map('trim', explode("\n", setting('payments')))); if ($pays && !in_array($o['payment'], $pays, true)) $bad['payment'] = 'Choose how you want to pay.'; if (!$pays) $o['payment'] = '';
    $idem = preg_replace('/[^a-zA-Z0-9-]/', '', $f('idem', 64)) ?: bin2hex(random_bytes(16));
    if ($old = row('SELECT id,token FROM orders WHERE idem=?', [$idem])) json(['number' => 1000 + $old['id'], 'url' => url('order/' . $old['token'])]);
    if (too_many('order', 12, 3600)) json(['error' => 'Too many orders from this connection. Try again in an hour or message the shop.'], 429);
    db()->beginTransaction();
    // Lock stock rows so two people can't buy the last one.
    $ids = array_values(array_unique(array_map(fn($i) => (int)($i['id'] ?? 0), array_filter((array)($in['items'] ?? []), 'is_array')))); sort($ids);
    if ($ids) q('SELECT id FROM products WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id FOR UPDATE', $ids)->fetchAll();
    $qt = quote((array)($in['items'] ?? []), (int)($in['area'] ?? 0));
    if (!$qt['area']) $bad['area'] = 'Choose a delivery area so we can work out shipping.';
    if ($bad) { db()->rollBack(); json(['fields' => $bad], 422); }
    if (!$qt['lines']) { db()->rollBack(); json(['error' => 'Your bag is empty. The items may have sold out.'], 409); }
    if ($qt['changed'] || abs($qt['total'] - (float)($in['total'] ?? 0)) > 0.004) { db()->rollBack(); json(['error' => 'Prices or stock changed while you were here. Check the new total, then place the order again.', 'refresh' => 1], 409); }
    $o += ['token' => bin2hex(random_bytes(16)), 'idem' => $idem, 'area_name' => $qt['area'], 'weight' => $qt['weight'], 'subtotal' => $qt['subtotal'], 'shipping' => $qt['shipping'], 'total' => $qt['total'], 'estimate' => (int)$qt['estimate'], 'customer_id' => customer()['id'] ?? null, 'created_at' => date('Y-m-d H:i:s')];
    q('INSERT INTO orders (' . implode(',', array_keys($o)) . ') VALUES (' . implode(',', array_fill(0, count($o), '?')) . ')', array_values($o)); $id = (int)db()->lastInsertId();
    foreach ($qt['lines'] as $l) {
      q('INSERT INTO order_items (order_id,product_id,name,opt,price,qty,cost) VALUES (?,?,?,?,?,?,(SELECT cost FROM products WHERE id=?))', [$id, $l['id'], $l['name'], $l['opt'] ? trim($l['optName'] . ' ' . $l['opt']) : '', $l['price'], $l['qty'], $l['id']]);
      q('UPDATE products SET stock=stock-? WHERE id=? AND stock IS NOT NULL', [$l['qty'], $l['id']]);
    }
    db()->commit(); hit('order');
    if ($to = setting('email')) {
      $txt = "New order SJ-" . (1000 + $id) . "\n\n" . implode("\n", array_map(fn($l) => "{$l['qty']} x {$l['name']} {$l['opt']}  " . money($l['line']), $qt['lines'])) . "\n\nTotal " . money($qt['total']) . "\n\n{$o['name']}\n{$o['phone']}\n{$o['address']}, {$o['suburb']}, {$o['city']}\n\n" . (is_https() ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . url("admin/orders/$id");
      @mail($to, 'New order SJ-' . (1000 + $id), $txt, 'Content-Type: text/plain; charset=utf-8');
    }
    json(['number' => 1000 + $id, 'url' => url('order/' . $o['token'])]);
  }

  if ($path === '') {
    $all = products('p.visible=1'); $by = array_column($all, null, 'id');
    $spot = fn(string $k) => array_values(array_filter(array_map(fn($i) => $by[$i] ?? null, picks($k)), fn($p) => $p && !sold_out($p)));
    // Nothing chosen yet: show the newest pieces, so the page is never empty.
    $free = array_values(array_filter($all, fn($p) => !sold_out($p))); $dial = $spot('dial') ?: array_slice($free, 0, 6); $deck = $spot('wall') ?: array_slice($free, 6, 8);
    page('home', ['title' => setting('shop_name') . ': watches, sunglasses and bags in Zimbabwe', 'dial' => $dial, 'deck' => $deck, 'all' => $all, 'cats' => rows('SELECT * FROM categories ORDER BY sort,id')]);
  }
  if ($path === 'shop') page('shop', ['title' => 'Watches, sunglasses and bags', 'desc' => 'Shop watches, sunglasses and handbags online in Zimbabwe. See prices, choose your area and get it delivered.', 'all' => products('p.visible=1'), 'cats' => rows('SELECT * FROM categories ORDER BY sort,id')]);
  if ($seg[0] === 'product' && isset($seg[1])) {
    if ($p = products('p.visible=1 AND p.slug=?', [$seg[1]])[0] ?? null)
      page('product', ['title' => $p['name'] . ', ' . preg_replace('/\.00$/', '', money($p['price'])), 'desc' => mb_strimwidth($p['description'] . ' ' . money($p['price']) . ', delivered in Zimbabwe.', 0, 158, '…'), 'p' => $p, 'areas' => areas(), 'more' => products('p.visible=1 AND p.id<>? AND p.category_id<=>?', [$p['id'], $p['category_id']], 'ORDER BY p.featured DESC, RAND() LIMIT 4')]);
  }
  if ($seg[0] === 'policy' && isset(POLICIES[$seg[1] ?? ''])) page('policy', ['title' => POLICIES[$seg[1]], 'desc' => ['returns' => 'How to return or exchange something you bought.', 'delivery' => 'Delivery areas, fees and what to expect when your order arrives.', 'privacy' => 'What we collect when you order, and how we use it.'][$seg[1]], 'k' => $seg[1], 'areas' => areas()]);
  if ($path === 'saved') page('saved', ['title' => 'Saved', 'all' => products('p.visible=1')]);
  if ($path === 'checkout') page('checkout', ['title' => 'Checkout', 'me' => customer(), 'areas' => areas(), 'pays' => array_filter(array_map('trim', explode("\n", setting('payments'))))]);
  if ($seg[0] === 'order' && isset($seg[1]) && ($o = row('SELECT * FROM orders WHERE token=?', [$seg[1]]))) page('order', ['title' => 'Order SJ-' . (1000 + $o['id']), 'o' => $o, 'items' => rows('SELECT * FROM order_items WHERE order_id=?', [$o['id']])]);
  page('missing', ['title' => 'Page not found'], 404);
} catch (PDOException $x) {
  if (db()->inTransaction()) db()->rollBack();
  error_log($x->getMessage()); if (str_starts_with($path, 'api')) json(['error' => 'The shop could not save that. Try again in a minute.'], 500);
  http_response_code(500); echo 'The shop is having a problem right now. Try again in a few minutes.';
}
