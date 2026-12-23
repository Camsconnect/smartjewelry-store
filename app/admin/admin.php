<?php
// Dashboard: login, products, orders, delivery, settings.
$s1 = $seg[1] ?? ''; $id = (int)($seg[2] ?? 0);
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
function admin(string $file, string $title, array $v = []): never { echo view('admin/shell', $v + ['title' => $title, 'file' => $file, 'body' => $file === 'login' ? '' : view("admin/$file", $v), 'fresh' => $file === 'login' ? 0 : (int)val("SELECT COUNT(*) FROM orders WHERE status='new'"), 'unread' => $file === 'login' ? 0 : (int)val('SELECT COUNT(*) FROM chats WHERE unread=1')]); exit; }
$in = fn(string $k, int $n = 250) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $n);
$num = fn(string $k) => ($x = str_replace([',', '$', ' '], '', (string)($_POST[$k] ?? ''))) === '' ? null : (is_numeric($x) && $x >= 0 && $x < 1000000 ? (float)$x : false);
if ($post && !csrf_ok()) { flash($_POST || !($_SERVER['CONTENT_LENGTH'] ?? 0) ? 'The page expired before saving. Try again.' : 'Those photos are too large to send together. Add fewer at a time.'); redirect($s1 === 'login' || empty($_SESSION['admin']) ? 'admin/login' : implode('/', array_slice($seg, 0, 3))); }

if ($s1 === 'login') {
  $err = '';
  if ($post) {
    if (too_many('login', 6, 900)) $err = 'Too many tries. Wait 15 minutes, then try again.';
    else {
      $a = row('SELECT * FROM admins WHERE username=?', [$in('username', 60)]);
      if (password_verify((string)($_POST['password'] ?? ''), $a['pass'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG') && $a) { session_regenerate_id(true); $_SESSION['admin'] = $a['id']; $_SESSION['admin_at'] = time(); unset($_SESSION['csrf']); redirect('admin'); }
      hit('login'); $err = 'That username and password don\'t match.';
    }
  }
  if (!empty($_SESSION['admin']) && time() - ($_SESSION['admin_at'] ?? 0) <= 43200) redirect('admin');
  admin('login', 'Log in', ['err' => $err]);
}
if (!empty($_SESSION['admin']) && time() - ($_SESSION['admin_at'] ?? 0) > 43200) unset($_SESSION['admin']);
if (!empty($_SESSION['admin']) && $s1 !== 'ping' && !isset($_GET['after'])) $_SESSION['admin_at'] = time();
if (empty($_SESSION['admin']) || !row('SELECT id FROM admins WHERE id=?', [$_SESSION['admin']])) redirect('admin/login');
if ($s1 === 'logout' && $post) { session_destroy(); redirect('admin/login'); }

if ($s1 === 'ping') json(['orders' => (int)val("SELECT COUNT(*) FROM orders WHERE status='new'"), 'messages' => (int)val('SELECT COUNT(*) FROM chats WHERE unread=1')]);

if ($s1 === 'messages') {
  if ($id && ($c = row('SELECT * FROM chats WHERE id=?', [$id]))) {
    if ($post) {
      $do = $_POST['do'] ?? '';
      if ($do === 'reply' && ($t = $in('text', 1000)) !== '') { q('INSERT INTO chat_messages (chat_id,who,text,at) VALUES (?,?,?,?)', [$id, 'shop', $t, date('Y-m-d H:i:s')]); q('UPDATE chats SET unread=0, done=0, last_at=? WHERE id=?', [date('Y-m-d H:i:s'), $id]); }
      if ($do === 'done') { q('UPDATE chats SET done=1, unread=0 WHERE id=?', [$id]); flash('Chat marked as finished.'); redirect('admin/messages'); }
      if ($do === 'delete') { q('DELETE FROM chats WHERE id=?', [$id]); flash('Chat deleted.'); redirect('admin/messages'); }
      redirect("admin/messages/$id");
    }
    q('UPDATE chats SET unread=0 WHERE id=?', [$id]);
    if (isset($_GET['after'])) json(rows('SELECT id,who,text FROM chat_messages WHERE chat_id=? AND id>? ORDER BY id', [$id, (int)$_GET['after']]));
    admin('message', $c['name'], ['c' => $c, 'list' => rows('SELECT * FROM chat_messages WHERE chat_id=? ORDER BY id', [$id])]);
  }
  admin('messages', 'Messages', ['list' => rows("SELECT c.*, (SELECT text FROM chat_messages WHERE chat_id=c.id ORDER BY id DESC LIMIT 1) last FROM chats c ORDER BY unread DESC, done, last_at DESC LIMIT 200")]);
}

if ($s1 === 'wholesale') {
  if ($post) {
    $m = $num('ws_min'); $o = $num('ws_off');
    if ($m === false || $o === false || $o >= 100) flash('Enter numbers only, such as 10 pieces or 15 percent.');
    else { set_setting('ws_on', isset($_POST['ws_on']) ? '1' : '0'); set_setting('ws_min', (string)max(1, (int)($m ?? 10))); set_setting('ws_off', $o === null ? '' : (string)$o); set_setting('ws_note', $in('ws_note', 600)); flash('Wholesale saved. The chatbot uses it now.'); }
    redirect('admin/wholesale');
  }
  admin('wholesale', 'Wholesale', ['list' => products()]);
}

if ($s1 === '') {
  $m = date('Y-m-01 00:00:00');
  admin('home', 'Overview', ['new' => (int)val("SELECT COUNT(*) FROM orders WHERE status='new'"), 'sales' => sales_sum(sales_days($m, date('Y-m-01', strtotime('first day of next month')))), 'target' => target(date('Y-m')), 'count' => (int)val("SELECT COUNT(*) FROM orders WHERE status<>'cancelled' AND created_at>=?", [$m]), 'live' => (int)val('SELECT COUNT(*) FROM products WHERE visible=1'),
    'low' => rows('SELECT id,name,stock FROM products WHERE stock IS NOT NULL AND stock<=3 AND visible=1 ORDER BY stock LIMIT 6'), 'recent' => rows('SELECT * FROM orders ORDER BY id DESC LIMIT 6')]);
}

if ($s1 === 'orders') {
  if ($id && ($o = row('SELECT * FROM orders WHERE id=?', [$id]))) {
    if ($post) {
      if (isset($_POST['status']) && isset(STATUSES[$_POST['status']]) && $_POST['status'] !== $o['status']) {
        $to = $_POST['status']; db()->beginTransaction();
        // Cancelling puts tracked stock back. Reopening takes it out again.
        $done = q('UPDATE orders SET status=? WHERE id=? AND status=?', [$to, $id, $o['status']])->rowCount();
        $d = $to === 'cancelled' ? 1 : ($o['status'] === 'cancelled' ? -1 : 0);
        if ($done && $d) foreach (rows('SELECT product_id,qty FROM order_items WHERE order_id=? AND product_id IS NOT NULL', [$id]) as $i) q('UPDATE products SET stock=GREATEST(0,stock+?) WHERE id=? AND stock IS NOT NULL', [$d * $i['qty'], $i['product_id']]);
        db()->commit(); flash('Order marked as ' . strtolower(STATUSES[$to]) . '.');
      }
      if (isset($_POST['admin_note'])) { q('UPDATE orders SET admin_note=? WHERE id=?', [$in('admin_note', 1000), $id]); flash('Note saved.'); }
      if (isset($_POST['shipping']) && is_float($f = $num('shipping'))) { q('UPDATE orders SET shipping=?, total=subtotal+?, estimate=0 WHERE id=?', [$f, $f, $id]); flash('Shipping fee saved. The customer sees the new total.'); }
      redirect("admin/orders/$id");
    }
    admin('order', 'Order SJ-' . (1000 + $id), ['o' => $o, 'items' => rows('SELECT * FROM order_items WHERE order_id=?', [$id])]);
  }
  $f = isset(STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : '';
  admin('orders', 'Orders', ['f' => $f, 'list' => rows('SELECT o.*, (SELECT SUM(qty) FROM order_items WHERE order_id=o.id) n FROM orders o' . ($f ? ' WHERE status=?' : '') . ' ORDER BY id DESC LIMIT 300', $f ? [$f] : [])]);
}

if ($s1 === 'products') {
  $s2 = $seg[2] ?? '';
  if ($post && $s2 === 'toggle') { q('UPDATE products SET visible=1-visible WHERE id=?', [(int)$in('id')]); json(['ok' => 1]); }
  if ($post && $s2 === 'delete') {
    $pid = (int)$in('id'); foreach (rows('SELECT path FROM product_images WHERE product_id=?', [$pid]) as $i) drop_image($i['path']);
    q('DELETE FROM products WHERE id=?', [$pid]); flash('Product deleted.'); redirect('admin/products');
  }
  if ($s2 === 'new' || $id) {
    $p = $id ? (products('p.id=?', [$id])[0] ?? null) : null; if ($id && !$p) redirect('admin/products');
    $errs = [];
    if ($post) {
      $d = ['name' => $in('name', 140), 'category_id' => (int)$in('category_id') ?: null, 'price' => $num('price'), 'old_price' => $num('old_price'), 'description' => $in('description', 4000), 'weight' => $num('weight'), 'cost' => $num('cost'), 'wholesale' => $num('wholesale'), 'suits' => $in('suits', 300), 'stock' => $num('stock'), 'option_name' => $in('option_name', 40), 'option_values' => $in('option_values', 500), 'shipping_note' => $in('shipping_note', 300), 'featured' => (int)(isset($_POST['dial']) || isset($_POST['wall'])), 'visible' => (int)isset($_POST['visible'])];
      if ($d['name'] === '') $errs[] = 'Give the product a name.';
      if (!is_float($d['price'])) $errs[] = 'Enter a price, such as 24 or 24.50.';
      foreach (['old_price' => 'old price', 'weight' => 'weight', 'cost' => 'cost', 'wholesale' => 'wholesale price', 'stock' => 'stock'] as $k => $l) if ($d[$k] === false) $errs[] = "Enter the $l as a number, or leave it empty.";
      if ($d['stock'] !== null && $d['stock'] !== false) $d['stock'] = (int)$d['stock'];
      $ups = []; $files = $_FILES['photos'] ?? null;
      if (!$errs && $files) foreach ($files['tmp_name'] as $k => $t) { if ($files['error'][$k] === UPLOAD_ERR_NO_FILE) continue; if ($files['error'][$k] || !is_uploaded_file($t)) { $errs[] = e($files['name'][$k]) . ' did not upload. It may be too large.'; continue; } try { $ups[] = save_image($t); } catch (Throwable $x) { $errs[] = $files['name'][$k] . ': ' . $x->getMessage(); } }
      if (!$errs) {
        if ($p) q('UPDATE products SET ' . implode(',', array_map(fn($k) => "$k=?", array_keys($d))) . ' WHERE id=?', [...array_values($d), $id]);
        else { $d['slug'] = slugify($d['name'], 'products'); q('INSERT INTO products (' . implode(',', array_keys($d)) . ') VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')', array_values($d)); $id = (int)db()->lastInsertId(); }
        foreach (array_map('intval', (array)($_POST['drop'] ?? [])) as $x) if ($i = row('SELECT * FROM product_images WHERE id=? AND product_id=?', [$x, $id])) { drop_image($i['path']); q('DELETE FROM product_images WHERE id=?', [$x]); }
        $n = (int)val('SELECT COALESCE(MAX(sort),0) FROM product_images WHERE product_id=?', [$id]); foreach ($ups as $u) q('INSERT INTO product_images (product_id,path,cutout,tint,sort) VALUES (?,?,?,?,?)', [$id, $u['path'], $u['cutout'], $u['tint'], ++$n]);
        if ($c = (int)$in('cover')) { q('UPDATE product_images SET sort=sort+1 WHERE product_id=?', [$id]); q('UPDATE product_images SET sort=0 WHERE id=? AND product_id=?', [$c, $id]); }
        foreach (['dial', 'wall'] as $k) { $l = picks($k); $has = in_array($id, $l, true); if (isset($_POST[$k]) && !$has) set_picks($k, [$id, ...$l]); if (!isset($_POST[$k]) && $has) set_picks($k, array_diff($l, [$id])); }
        flash($p ? 'Changes saved.' : 'Product added.'); redirect('admin/products');
      }
      foreach ($ups as $u) drop_image($u['path']);
      foreach ($d as $k => $x) $d[$k] = $x === false ? ($_POST[$k] ?? '') : $x; $p = $d + ($p ?? ['images' => [], 'id' => 0]);
    }
    admin('product', $id ? 'Edit product' : 'Add a product', ['p' => $p, 'errs' => $errs, 'cats' => rows('SELECT * FROM categories ORDER BY sort,id')]);
  }
  admin('products', 'Products', ['list' => products()]);
}

if ($s1 === 'delivery') {
  if ($post) {
    $do = $_POST['do'] ?? '';
    if ($do === 'delete') { q('DELETE FROM areas WHERE id=?', [(int)$in('id')]); flash('Delivery area deleted.'); }
    elseif ($do === 'rates') {
      $r = []; foreach (['ship_per_km', 'ship_min', 'ship_kg', 'ship_extra'] as $k) $r[$k] = $num($k) ?? 0.0;
      if (in_array(false, $r, true)) flash('Enter numbers only, such as 5 or 0.20.'); else { foreach ($r as $k => $v) set_setting($k, (string)$v); flash('Delivery prices saved.'); }
    } else {
      $kind = in_array($_POST['kind'] ?? '', ['free', 'flat', 'km'], true) ? $_POST['kind'] : 'flat'; $f = $kind === 'flat' ? $num('base_fee') : 0.0; $km = $kind === 'km' ? $num('km') : 0.0;
      if ($in('name') === '') flash('Enter an area name.');
      elseif (!is_float($f)) flash('Enter a price for this area, such as 3 or 3.50.');
      elseif (!is_float($km) || ($kind === 'km' && $km <= 0)) flash('Enter the distance from the shop in km, such as 25.');
      else { $v = [$in('name', 100), $kind, $f, $km, $in('eta', 80)]; if ($i = (int)$in('id')) q('UPDATE areas SET name=?,kind=?,base_fee=?,km=?,eta=? WHERE id=?', [...$v, $i]); else q('INSERT INTO areas (name,kind,base_fee,km,eta,sort) VALUES (?,?,?,?,?,99)', $v); flash('Delivery area saved.'); }
    }
    redirect('admin/delivery');
  }
  admin('delivery', 'Delivery', ['areas' => areas()]);
}

if ($s1 === 'sales') {
  $now = date('Y-m'); $ym = preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $_REQUEST['m'] ?? '') && $_REQUEST['m'] <= $now ? $_REQUEST['m'] : $now;
  if ($post) { $t = $num('target'); if ($t === false) flash('Enter the target as a number, such as 3000.'); else { set_setting("target_$ym", (string)($t ?? 0)); flash($t ? 'Target saved.' : 'Target removed.'); } redirect("admin/sales?m=$ym"); }
  $a = "$ym-01"; $b = date('Y-m-01', strtotime("$a +1 month")); $months = [];
  for ($i = 5; $i >= 0; $i--) { $x = date('Y-m-01', strtotime("$a -$i month")); $months[] = ['m' => $x, 'target' => target(substr($x, 0, 7))] + sales_sum(sales_days($x, date('Y-m-01', strtotime("$x +1 month")))); }
  $best = rows("SELECT i.name, SUM(i.qty) n, SUM(i.price*i.qty) v FROM orders o JOIN order_items i ON i.order_id=o.id WHERE o.status IN ('confirmed','sent','delivered') AND o.created_at>=? AND o.created_at<? GROUP BY i.name ORDER BY v DESC LIMIT 5", [$a, $b]);
  admin('sales', 'Sales', ['ym' => $ym, 'now' => $now, 'days' => sales_days($a, $b), 'months' => $months, 'target' => target($ym), 'best' => $best, 'orders' => (int)val("SELECT COUNT(*) FROM orders WHERE status IN ('confirmed','sent','delivered') AND created_at>=? AND created_at<?", [$a, $b]), 'waiting' => (int)val("SELECT COUNT(*) FROM orders WHERE status='new'")]);
}

if ($s1 === 'stock') {
  if ($post) {
    $bad = 0; $n = 0; $read = function ($x, bool $whole) { $x = str_replace([',', '$', ' '], '', trim((string)$x)); return $x === '' ? null : (is_numeric($x) && $x >= 0 && $x < 1000000 && (!$whole || floor((float)$x) == $x) ? (float)$x : false); };
    $was = array_column(rows('SELECT id,cost,stock FROM products'), null, 'id');
    foreach ((array)($_POST['p'] ?? []) as $k => $v) if (isset($was[$k]) && is_array($v)) {
      $c = $read($v['cost'] ?? '', false); $s = $read($v['stock'] ?? '', true); if ($c === false || $s === false) { $bad++; continue; }
      // Only save boxes that were changed, so an order placed meanwhile keeps its stock change.
      if ((string)($v['cost0'] ?? '') !== (string)($v['cost'] ?? '')) { q('UPDATE products SET cost=? WHERE id=?', [$c, $k]); $n++; }
      if ((string)($v['stock0'] ?? '') !== (string)($v['stock'] ?? '')) { q('UPDATE products SET stock=? WHERE id=?', [$s, $k]); $n++; }
    }
    flash($bad ? "$bad product" . ($bad > 1 ? 's were' : ' was') . ' not saved. Use numbers only, such as 12 or 12.50.' : ($n ? 'Costs and stock saved.' : 'Nothing was changed.')); redirect('admin/stock');
  }
  admin('stock', 'Stock', ['list' => products()]);
}

if ($s1 === 'updates') {
  if ($post) { $k = $in('key'); if (in_array($k, ['shipping_confirmed', 'weights_confirmed', 'policies_confirmed'], true)) { set_setting($k, '0'); flash('Back on the list of things to check.'); } redirect('admin/updates'); }
  admin('updates', 'Confirmed so far', ['list' => rows('SELECT * FROM updates ORDER BY id DESC LIMIT 50')]);
}

if ($s1 === 'customers') {
  if ($post) { if ($k = (int)$in('id')) { q('UPDATE customers SET verified_at=NOW() WHERE id=? AND verified_at IS NULL', [$k]); flash('Email marked as confirmed. They can log in now.'); } redirect('admin/customers'); }
  admin('customers', 'Customers', ['list' => rows('SELECT c.*, (SELECT COUNT(*) FROM orders WHERE customer_id=c.id) n FROM customers c ORDER BY id DESC LIMIT 500')]);
}

if ($s1 === 'homepage') {
  if ($post) { set_setting('hero_title', $in('hero_title', 60) ?: 'Watches, bags and shades'); set_setting('hero_sub', $in('hero_sub', 60)); foreach (['dial', 'wall'] as $k) set_picks($k, (array)($_POST[$k] ?? [])); flash('Home page saved.'); redirect('admin/homepage'); }
  admin('homepage', 'Home page', ['all' => products()]);
}

if ($s1 === 'policies') {
  if ($post) { foreach (POLICIES as $k => $l) set_setting("policy_$k", str_replace("\r", '', $in("policy_$k", 6000))); set_setting('policies_confirmed', '1'); setting('!'); report(...confirm_text('policies_confirmed')); flash('Policies saved.'); redirect('admin/policies'); }
  admin('policies', 'Policies');
}

if ($s1 === 'chatbot') {
  if ($post) {
    $do = $_POST['do'] ?? '';
    if ($do === 'bot') { set_setting('bot_on', isset($_POST['bot_on']) ? '1' : '0'); set_setting('bot_name', $in('bot_name', 24) ?: 'Ticky'); flash('Chatbot saved.'); }
    if ($do === 'faq') {
      $i = (int)$in('id');
      if (isset($_POST['remove'])) { q('DELETE FROM faqs WHERE id=?', [$i]); flash('Answer deleted.'); }
      elseif ($use = (int)$in('use')) { $f = row('SELECT * FROM faqs WHERE id=?', [$use]); if ($f && $in('question', 200) !== '') { q('UPDATE faqs SET also=? WHERE id=?', [mb_substr(trim($f['also'] . "\n" . $in('question', 200)), 0, 1500), $use]); q('DELETE FROM asks WHERE id=?', [(int)$in('ask')]); flash('The chatbot gives that answer for this question too.'); } }
      elseif ($in('question', 200) === '' || $in('answer', 1000) === '') flash('Write both the question and the answer.');
      else { if ($i) q('UPDATE faqs SET question=?,answer=?,also=? WHERE id=?', [$in('question', 200), $in('answer', 1000), str_replace("\r", '', $in('also', 1500)), $i]); else q('INSERT INTO faqs (question,answer,also) VALUES (?,?,?)', [$in('question', 200), $in('answer', 1000), str_replace("\r", '', $in('also', 1500))]); if ($k = (int)$in('ask')) q('DELETE FROM asks WHERE id=?', [$k]); flash('Answer saved. The chatbot uses it now.'); }
    }
    if ($do === 'drop') { q('DELETE FROM asks WHERE id=?', [(int)$in('id')]); flash('Question removed.'); }
    redirect('admin/chatbot');
  }
  admin('chatbot', 'Chatbot', ['faqs' => rows('SELECT * FROM faqs ORDER BY id'), 'asks' => rows('SELECT * FROM asks ORDER BY id DESC LIMIT 30')]);
}

if ($s1 === 'settings') {
  if ($post) {
    $do = $_POST['do'] ?? '';
    if ($do === 'shop') {
      $em = $in('email', 160); if ($em && !filter_var($em, FILTER_VALIDATE_EMAIL)) { flash('Check the email address.'); redirect('admin/settings'); }
      $up = $in('updates_email', 160); if ($up && !filter_var($up, FILTER_VALIDATE_EMAIL)) { flash('Check your web team\'s email address.'); redirect('admin/settings'); }
      if (($p = preg_replace('/\D/', '', $in('whatsapp'))) !== '' && (strlen($p) < 10 || $p[0] === '0')) { flash('Start the WhatsApp number with the country code, such as +263 77 123 4567.'); redirect('admin/settings'); }
      $days = array_intersect(array_map('strval', (array)($_POST['days'] ?? [])), ['1', '2', '3', '4', '5', '6', '7']); $t = fn($k, $d) => preg_match('/^\d\d:\d\d$/', $in($k)) ? $in($k) : $d;
      foreach (['shop_name' => $in('shop_name', 60) ?: 'Smartjewelry', 'whatsapp' => $in('whatsapp', 30), 'instagram' => $in('instagram', 120), 'address' => $in('address', 200), 'email' => $em, 'updates_email' => $up, 'payments' => $in('payments', 600), 'open_time' => $t('open_time', '08:00'), 'close_time' => $t('close_time', '16:00'), 'open_days' => implode(',', $days)] as $k => $v) set_setting($k, $v);
      flash('Settings saved.');
    }
    if ($do === 'confirm') { $k = $in('key'); if (in_array($k, ['shipping_confirmed', 'weights_confirmed', 'policies_confirmed'], true)) { set_setting($k, '1'); setting('!'); $ok = report(...confirm_text($k)); flash($ok ? 'Marked as checked. We sent what you confirmed to your web team.' : 'Marked as checked.'); } redirect('admin'); }
    if ($do === 'cat') { $n = $in('name', 80); if ($i = (int)$in('id')) { if (isset($_POST['remove'])) { q('DELETE FROM categories WHERE id=?', [$i]); flash('Category deleted. Its products are still in the shop.'); } elseif ($n) { q('UPDATE categories SET name=? WHERE id=?', [$n, $i]); flash('Category saved.'); } } elseif ($n) { q('INSERT INTO categories (name,slug,sort) VALUES (?,?,99)', [$n, slugify($n, 'categories')]); flash('Category added.'); } }
    if ($do === 'pass') {
      $a = row('SELECT * FROM admins WHERE id=?', [$_SESSION['admin']]); $new = (string)($_POST['new'] ?? '');
      if (!password_verify((string)($_POST['current'] ?? ''), $a['pass'])) flash('The current password is not right.'); elseif (strlen($new) < 10) flash('Use at least 10 characters for the new password.');
      else { q('UPDATE admins SET pass=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $a['id']]); flash('Password changed.'); }
    }
    redirect('admin/settings');
  }
  admin('settings', 'Settings', ['cats' => rows('SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id=c.id) n FROM categories c ORDER BY sort,id')]);
}
redirect('admin');
