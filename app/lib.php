<?php
// Shared helpers: database, settings, prices, images.
date_default_timezone_set('Africa/Harare');
const STATUSES = ['new' => 'New', 'confirmed' => 'Confirmed', 'sent' => 'On the way', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'];

/** Photos and database settings live beside public_html, so a GitHub deploy never removes them. */
function data_dir(): string { static $d; if (!$d) { $d = dirname(realpath($_SERVER['DOCUMENT_ROOT'])) . '/shop-data'; if (!is_dir($d)) @mkdir($d, 0750); } return $d; }
function config(): ?array { $f = dirname(data_dir()) . '/shop-config.php'; return is_file($f) ? require $f : null; }
function drop_image(string $path): void { if (preg_match('~^uploads/[a-f0-9]{16}\.webp$~', $path)) @unlink(data_dir() . '/' . $path); }

/** Who each starting product suits. The shop can change these on each product. */
const SUITS = [
  'Reward green sport watch' => 'sporty people who like a bold colour, for the gym, weekends and everyday wear', 'Torch smartwatch' => 'outdoor and tough jobs, camping, and anyone who likes gadgets',
  'Poedagar octagon dual-time watch' => 'people who like a bold, luxury look, and anyone who follows two time zones', 'Twist-lock mini handbag' => 'classic, dressy outfits, parties and dates, and as a gift',
  'Gold oval sunglasses' => 'a simple retro look, for everyday wear', 'Tortoiseshell shield sunglasses' => 'a bold retro look, for driving and sunny days',
  'Curren two-tone dress watch' => 'people who like something classic, for the office, weddings and formal outfits', 'Forsining skeleton watch' => 'people who love how watches work, and a classic look that starts a conversation',
  'Pink oversized sunglasses' => 'a bold, fun look, for parties and photos', 'Binbond digital steel watch' => 'a simple retro look, for everyday wear', 'Poedagar rose gold chronograph' => 'a classic, luxury look, for the office, parties and as a gift',
  'Lighter watch with compass' => 'outdoor trips, camping, and anyone who likes gadgets', 'Naviforce clear-case chronograph' => 'a sporty, modern look with bold colour, for everyday wear', 'Smart audio sunglasses' => 'anyone who likes gadgets, for walking and travel',
  'Rimless blue fade sunglasses' => 'a bold party look, for festivals and photos', 'Gold bar half-rim sunglasses' => 'a classic look with a luxury touch, for everyday wear and driving'];
const POLICIES = ['returns' => 'Return policy', 'delivery' => 'Delivery', 'privacy' => 'Privacy policy'];

function base(): string { static $b; return $b ??= rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'); }
function url(string $p = ''): string { return base() . '/' . ltrim($p, '/'); }
function asset(string $p): string { $f = dirname(__DIR__) . '/' . $p; return url($p) . '?v=' . (is_file($f) ? filemtime($f) : 1); }
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n): string { return '$' . number_format((float)$n, 2); }
function kg($n): string { return rtrim(rtrim(number_format((float)$n, 3), '0'), '.') . ' kg'; }
function redirect(string $p): never { header('Location: ' . url($p)); exit; }
function json($d, int $c = 200): never { http_response_code($c); header('Content-Type: application/json'); header('Cache-Control: no-store'); echo json_encode($d); exit; }
function is_https(): bool { return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'; }

function connect(array $c): PDO {
  $pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
  $pdo->exec("SET time_zone = '+02:00'");
  return $pdo;
}
function db(?PDO $set = null): PDO { static $p; if ($set) $p = $set; return $p ??= connect(config()); }
function q(string $sql, array $a = []): PDOStatement { $s = db()->prepare($sql); $s->execute($a); return $s; }
function rows(string $sql, array $a = []): array { return q($sql, $a)->fetchAll(); }
function row(string $sql, array $a = []): ?array { return q($sql, $a)->fetch() ?: null; }
function val(string $sql, array $a = []) { return q($sql, $a)->fetchColumn(); }

function setting(string $k, string $d = ''): string { static $s; if ($s === null || $k === '!') $s = array_column(rows('SELECT k,v FROM settings'), 'v', 'k'); return $s[$k] ?? $d; }
function set_setting(string $k, string $v): void { q('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, $v]); }

/** Bring a shop that was set up with an older version up to date. Runs once, and keeps everything the shop has saved. */
function upgrade(): void {
  $from = (int)setting('schema', '1'); if ($from >= 5) return;
  $add = function (string $t, string $c, string $def): void { if (!in_array($c, array_column(rows("SHOW COLUMNS FROM $t"), 'Field'), true)) db()->exec("ALTER TABLE $t ADD COLUMN $c $def"); };
  $add('products', 'cost', 'DECIMAL(10,2) NULL'); $add('order_items', 'cost', 'DECIMAL(10,2) NULL'); $add('faqs', 'also', "VARCHAR(1500) NOT NULL DEFAULT ''");
  db()->exec("CREATE TABLE IF NOT EXISTS updates (id INT AUTO_INCREMENT PRIMARY KEY, what VARCHAR(120) NOT NULL, detail TEXT NOT NULL, who VARCHAR(60) NOT NULL DEFAULT '', sent TINYINT NOT NULL DEFAULT 0, at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $add('areas', 'kind', "VARCHAR(10) NOT NULL DEFAULT 'flat'"); $add('areas', 'km', 'DECIMAL(7,1) NOT NULL DEFAULT 0');
  foreach (['ship_per_km' => '0.20', 'ship_min' => '2', 'ship_kg' => '5', 'ship_extra' => '1'] as $k => $v) q('INSERT IGNORE INTO settings (k,v) VALUES (?,?)', [$k, $v]);
  // Only the untouched example areas are replaced with the newer examples.
  $a = rows('SELECT id,name,base_fee FROM areas ORDER BY id');
  if ($from < 2 && setting('shipping_confirmed') !== '1' && count($a) === 2 && $a[0]['name'] === 'Harare' && (float)$a[0]['base_fee'] === 2.0 && $a[1]['name'] === 'Other towns in Zimbabwe' && (float)$a[1]['base_fee'] === 4.0) {
    q("UPDATE areas SET name='Harare CBD' WHERE id=?", [$a[0]['id']]); q('UPDATE areas SET base_fee=8, sort=3 WHERE id=?', [$a[1]['id']]);
    q("INSERT INTO areas (name,kind,base_fee,km,eta,sort) VALUES ('Harare suburbs','flat',4,0,'',1),('Chitungwiza','km',0,25,'',2)");
  }
  if ($from < 4) {
    $add('products', 'wholesale', 'DECIMAL(10,2) NULL'); $add('products', 'suits', "VARCHAR(300) NOT NULL DEFAULT ''");
    db()->exec("CREATE TABLE IF NOT EXISTS chats (id INT AUTO_INCREMENT PRIMARY KEY, token CHAR(40) NOT NULL UNIQUE, name VARCHAR(80) NOT NULL, phone VARCHAR(40) NOT NULL, topic VARCHAR(200) NOT NULL DEFAULT '', unread TINYINT NOT NULL DEFAULT 1, done TINYINT NOT NULL DEFAULT 0, alerted_at DATETIME NULL, last_at DATETIME NOT NULL, created_at DATETIME NOT NULL, INDEX(last_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); db()->exec("CREATE TABLE IF NOT EXISTS chat_messages (id INT AUTO_INCREMENT PRIMARY KEY, chat_id INT NOT NULL, who VARCHAR(10) NOT NULL, text VARCHAR(1000) NOT NULL, at DATETIME NOT NULL, INDEX(chat_id), FOREIGN KEY (chat_id) REFERENCES chats(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    foreach (['ws_on' => '0', 'ws_min' => '10', 'ws_off' => '', 'ws_note' => ''] as $k => $v) q('INSERT IGNORE INTO settings (k,v) VALUES (?,?)', [$k, $v]);
    foreach (SUITS as $n => $t) q("UPDATE products SET suits=? WHERE name=? AND suits=''", [$t, $n]);
    $say = 'If you ask for a person in the chat, we keep your name, number and messages so the shop can reply.'; if (!str_contains(setting('policy_privacy'), $say)) set_setting('policy_privacy', str_replace('so the shop can add an answer.', "so the shop can add an answer. $say", setting('policy_privacy')));
  }
  if ($from < 5) {
    if (setting('updates_email') === '') set_setting('updates_email', 'info@camsnett.online');
    q("DELETE FROM orders WHERE name='Camsnett test order' AND phone='077 000 0000'");
  }
  set_setting('schema', '5'); setting('!');
}

/** Sales by day from confirmed, sent and delivered orders, without delivery fees. Profit only counts pieces whose cost is known. */
function sales_days(string $from, string $to): array {
  $r = rows("SELECT DATE(o.created_at) d, SUM(i.price*i.qty) sales, SUM(IF(COALESCE(i.cost,p.cost) IS NULL,0,(i.price-COALESCE(i.cost,p.cost))*i.qty)) profit, SUM(i.qty) qty, SUM(IF(COALESCE(i.cost,p.cost) IS NULL,i.qty,0)) nocost
    FROM orders o JOIN order_items i ON i.order_id=o.id LEFT JOIN products p ON p.id=i.product_id WHERE o.status IN ('confirmed','sent','delivered') AND o.created_at>=? AND o.created_at<? GROUP BY DATE(o.created_at)", [$from, $to]);
  return array_column($r, null, 'd');
}
function sales_sum(array $days): array { $t = ['sales' => 0.0, 'profit' => 0.0, 'qty' => 0, 'nocost' => 0]; foreach ($days as $d) foreach ($t as $k => $_) $t[$k] += $d[$k]; return $t; }
/** The target for a month (Y-m). A month without its own keeps the one before it. */
function target(string $ym): float { $v = val("SELECT v FROM settings WHERE k LIKE 'target\\_%' AND k<=? ORDER BY k DESC LIMIT 1", ["target_$ym"]); return $v === false ? 0.0 : (float)$v; }

/** Wholesale price of a product: its own price, or the shop's percentage off. */
function ws_price(array $p): ?float { if (setting('ws_on') !== '1') return null; if ($p['wholesale'] !== null) return (float)$p['wholesale']; $o = (float)setting('ws_off'); return $o > 0 ? round($p['price'] * (1 - $o / 100), 2) : null; }
/** A phone number for wa.me links. Local numbers get Zimbabwe's code. */
function intl(string $n): string { $d = preg_replace('/\D/', '', $n); return str_starts_with($d, '00') ? substr($d, 2) : (str_starts_with($d, '0') ? '263' . substr($d, 1) : $d); }

/** Keep a record of what the shop confirmed, and email it to the web team if an address is set. */
function report(string $what, string $detail): bool {
  $who = (string)val('SELECT username FROM admins WHERE id=?', [$_SESSION['admin'] ?? 0]); $to = setting('updates_email');
  $ok = $to !== '' && send_mail($to, setting('shop_name', 'Smartjewelry') . ': ' . $what, "$what\n\n$detail\n\nConfirmed by $who on " . date('j M Y, H:i') . '.', 'Open the dashboard', full_url('admin/updates'));
  q('INSERT INTO updates (what,detail,who,sent,at) VALUES (?,?,?,?,?)', [$what, $detail, $who, (int)$ok, date('Y-m-d H:i:s')]); return $ok;
}
/** What the shop has set right now, in words, for each thing it can confirm. */
function confirm_text(string $k): array {
  if ($k === 'shipping_confirmed') return ['Delivery fees are right', implode("\n", array_map(fn($a) => $a['name'] . ': ' . fee_text($a) . ($a['kind'] === 'km' ? ' (' . +$a['km'] . ' km)' : ''), areas())) . "\n\nPrice per km: " . money(setting('ship_per_km')) . "\nLowest distance fee: " . money(setting('ship_min')) . "\nCovers up to: " . kg(setting('ship_kg')) . "\nEach extra kg: " . money(setting('ship_extra'))];
  if ($k === 'weights_confirmed') return ['Product weights are right', implode("\n", array_map(fn($p) => $p['name'] . ': ' . ($p['weight'] === null ? 'no weight' : kg($p['weight'])), rows('SELECT name,weight FROM products ORDER BY name')))];
  return ['Policies are right', implode("\n\n", array_map(fn($x, $l) => mb_strtoupper($l) . "\n" . setting("policy_$x"), array_keys(POLICIES), POLICIES))];
}

function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_ok(): bool { return hash_equals(csrf(), (string)($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '')); }
function flash(?string $m = null): ?string { if ($m !== null) { $_SESSION['flash'] = $m; return null; } $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m; }
/** True when this action has happened too often from this visitor. */
function too_many(string $what, int $max, int $secs): bool {
  q('DELETE FROM throttle WHERE at < ?', [time() - 86400]);
  return (int)val('SELECT COUNT(*) FROM throttle WHERE k=? AND at>?', [$what . ':' . ($_SERVER['REMOTE_ADDR'] ?? ''), time() - $secs]) >= $max;
}
function hit(string $what): void { q('INSERT INTO throttle (k,at) VALUES (?,?)', [$what . ':' . ($_SERVER['REMOTE_ADDR'] ?? ''), time()]); }

function slugify(string $s, string $table, int $id = 0): string {
  $s = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-') ?: 'item'; $s = substr($s, 0, 80); $t = $s; $i = 2;
  while (val("SELECT id FROM $table WHERE slug=? AND id<>?", [$t, $id])) $t = $s . '-' . $i++;
  return $t;
}

/** Products with their pictures attached. */
function products(string $where = '1', array $a = [], string $tail = 'ORDER BY p.id DESC'): array {
  $ps = rows("SELECT p.*, c.name category, c.slug cat_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE $where $tail", $a);
  if (!$ps) return [];
  $ids = array_column($ps, 'id'); $by = [];
  foreach (rows('SELECT * FROM product_images WHERE product_id IN (' . implode(',', array_map('intval', $ids)) . ') ORDER BY sort,id') as $i) $by[$i['product_id']][] = $i;
  foreach ($ps as &$p) { $p['images'] = $by[$p['id']] ?? []; $p['img'] = $p['images'][0] ?? ['path' => 'assets/blank.svg', 'cutout' => 1, 'tint' => '#F3E6DB']; }
  return $ps;
}
function options(array $p): array { return array_values(array_filter(array_map('trim', explode(',', $p['option_values'])), 'strlen')); }
function sold_out(array $p): bool { return $p['stock'] !== null && $p['stock'] < 1; }
function areas(): array { return rows('SELECT * FROM areas ORDER BY sort,id'); }
/** Free, one price, or distance times the price per km. Parcels over the included weight pay for each extra kg. */
function fee(?array $area, float $kg): float {
  if (!$area || $area['kind'] === 'free') return 0;
  $f = $area['kind'] === 'km' ? max((float)setting('ship_min'), $area['km'] * (float)setting('ship_per_km')) : (float)$area['base_fee'];
  return round($f + max(0, $kg - (float)setting('ship_kg', '5')) * (float)setting('ship_extra'), 2);
}
function fee_text(array $a): string { return ($f = fee($a, 0)) > 0 ? money($f) : 'Free delivery'; }
/** The weight rule in one sentence for customers. */
function weight_rule(): string { $x = (float)setting('ship_extra'); return $x > 0 ? 'These fees cover orders up to ' . kg((float)setting('ship_kg', '5')) . '. Heavier orders pay ' . money($x) . ' for each extra kg.' : ''; }

/** Price a bag on the server. The browser only ever sends ids, options and quantities. */
function quote(array $items, int $areaId): array {
  $want = []; $lines = []; $sub = 0; $kg = 0; $count = 0; $used = [];
  foreach (array_slice($items, 0, 60) as $i) if (is_array($i)) $want[] = ['id' => (int)($i['id'] ?? 0), 'opt' => (string)($i['opt'] ?? ''), 'qty' => max(1, min(99, (int)($i['qty'] ?? 1)))];
  $ids = array_unique(array_column($want, 'id')); $changed = false;
  $ps = $ids ? array_column(products('p.visible=1 AND p.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', array_values($ids)), null, 'id') : [];
  foreach ($want as $w) {
    $p = $ps[$w['id']] ?? null; $opts = $p ? options($p) : [];
    if (!$p || sold_out($p) || ($opts && !in_array($w['opt'], $opts, true))) { $changed = true; continue; }
    if (!$opts) $w['opt'] = '';
    $left = $p['stock'] === null ? 99 : (int)$p['stock'] - ($used[$p['id']] ?? 0);
    if ($left < 1) { $changed = true; continue; }
    if ($w['qty'] > $left) { $w['qty'] = $left; $changed = true; }
    $used[$p['id']] = ($used[$p['id']] ?? 0) + $w['qty'];
    $line = round($p['price'] * $w['qty'], 2); $sub += $line; $kg += (float)$p['weight'] * $w['qty']; $count += $w['qty'];
    $lines[] = ['id' => (int)$p['id'], 'opt' => $w['opt'], 'optName' => $p['option_name'], 'qty' => $w['qty'], 'max' => $left, 'name' => $p['name'], 'price' => (float)$p['price'], 'line' => $line, 'img' => url($p['img']['path']), 'cut' => (int)$p['img']['cutout'], 'tint' => $p['img']['tint'], 'url' => url('product/' . $p['slug'])];
  }
  $area = $areaId ? row('SELECT * FROM areas WHERE id=?', [$areaId]) : null;
  $ship = $lines ? fee($area, $kg) : 0;
  return ['lines' => $lines, 'count' => $count, 'weight' => round($kg, 3), 'subtotal' => round($sub, 2), 'area' => $area ? $area['name'] : null, 'eta' => $area['eta'] ?? '', 'shipping' => $area ? $ship : null, 'total' => round($sub + $ship, 2), 'changed' => $changed, 'estimate' => setting('shipping_confirmed') !== '1'];
}

function wa(string $num, string $text = ''): string { return 'https://wa.me/' . preg_replace('/\D/', '', $num) . ($text !== '' ? '?text=' . rawurlencode($text) : ''); }
/** Instagram handle from a handle, @handle or profile link. */
function ig(): string { return preg_match('~^(?:https?://)?(?:www\.)?(?:instagram\.com/|ig\.me/m/)?@?([A-Za-z0-9._]{1,30})/?(?:\?.*)?$~', trim(setting('instagram')), $m) ? $m[1] : ''; }
/** WhatsApp and Instagram order buttons. $text is a ready message; without it the page builds one from the product or bag. */
function chat(string $from, string $text = ''): string {
  $w = setting('whatsapp'); $i = ig(); if (!$w && !$i) return '';
  $a = fn($k, $u, $ic, $l) => '<a class="btn chat ' . $k . '" href="' . e($u) . '" target="_blank" rel="noopener" data-chat="' . $k . '" data-from="' . $from . '" data-text="' . e($text) . '">' . icon($ic) . $l . '</a>';
  return '<div class="chats">' . ($w ? $a('wa', wa($w, $text), 'phonechat', 'WhatsApp') : '') . ($i ? $a('ig', 'https://ig.me/m/' . $i, 'camera', 'Instagram') : '') . '</div>';
}
/** Is the shop open right now, in shop time? */
function hours(): array {
  $o = setting('open_time', '08:00'); $c = setting('close_time', '16:00'); $days = explode(',', setting('open_days', '1,2,3,4,5,6')); $now = date('H:i');
  $open = in_array(date('N'), $days) && $now >= $o && $now < $c;
  $f = fn($t) => str_replace(':00', '', date('g:ia', strtotime($t)));
  $names = ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']; sort($days); $days = array_filter($days);
  $run = $days && end($days) - reset($days) === count($days) - 1 && count($days) > 1;
  $txt = !$days ? '' : ($run ? $names[reset($days)] . ' to ' . $names[end($days)] : implode(', ', array_map(fn($d) => $names[$d], $days)));
  $back = '';
  if (!$open) for ($i = 0; $i < 8 && $days; $i++) { $d = (int)date('N', strtotime("+$i day")); if (in_array($d, $days) && ($i || $now < $o)) { $back = 'Back ' . ($i === 0 ? 'today' : ($i === 1 ? 'tomorrow' : $names[$d])) . ' at ' . $f($o); break; } }
  $week = []; for ($d = 1; $d < 8; $d++) $week[] = ['day' => $names[$d], 'time' => in_array($d, $days) ? $f($o) . ' to ' . $f($c) : 'Closed', 'today' => (int)date('N') === $d];
  return ['open' => $open, 'now' => $open ? "We're open until " . $f($c) : ($back ?: 'Closed now'), 'week' => $week, 'days' => $txt, 'time' => $f($o) . ' to ' . $f($c)];
}

/** Re-encode an uploaded picture to WebP, spot transparent backgrounds and pick a matching backdrop colour. */
function save_image(string $src): array {
  $info = @getimagesize($src);
  if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) throw new RuntimeException('Use a JPG, PNG or WebP photo.');
  if ($info[0] * $info[1] > 40000000) throw new RuntimeException('That photo is too large. Use one under 40 megapixels.');
  ini_set('memory_limit', '512M');
  $im = @imagecreatefromstring(file_get_contents($src));
  if (!$im) throw new RuntimeException('That photo could not be read. Try saving it again as a JPG.');
  if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
    $r = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($src)['Orientation'] ?? 0] ?? 0; if ($r) $im = imagerotate($im, $r, 0);
  }
  $w = imagesx($im); $h = imagesy($im); $k = min(1, 1200 / max($w, $h)); $nw = max(1, (int)round($w * $k)); $nh = max(1, (int)round($h * $k));
  $out = imagecreatetruecolor($nw, $nh); imagealphablending($out, false); imagesavealpha($out, true);
  imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127)); imagecopyresampled($out, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
  $clear = 0; foreach ([[1, 1], [$nw - 2, 1], [1, $nh - 2], [$nw - 2, $nh - 2]] as [$x, $y]) if (((imagecolorat($out, max(0, $x), max(0, $y)) >> 24) & 127) > 100) $clear++;
  $cut = $clear >= 3; $s = [0, 0, 0]; $t = 0.001;
  for ($x = 0; $x < $nw; $x += max(1, $nw >> 5)) for ($y = 0; $y < $nh; $y += max(1, $nh >> 5)) {
    $c = imagecolorat($out, $x, $y); if ((($c >> 24) & 127) > 60) continue;
    $p = [($c >> 16) & 255, ($c >> 8) & 255, $c & 255]; $sat = (max($p) - min($p)) / 255 + 0.02;
    foreach ($p as $i => $v) $s[$i] += $v * $sat; $t += $sat;
  }
  // Keep the picture's hue, but make it a pale backdrop. Grey pictures get the shop's blush.
  [$r, $g, $b] = array_map(fn($v) => $v / $t / 255, $s); $mx = max($r, $g, $b); $d = $mx - min($r, $g, $b); $hue = 27.0; $sat = 0.62;
  if ($d > 0.05) { $hue = 60 * ($mx === $r ? fmod(($g - $b) / $d + 6, 6) : ($mx === $g ? ($b - $r) / $d + 2 : ($r - $g) / $d + 4)); $sat = min(0.5, 0.24 + $d); }
  $L = 0.885; $c = (1 - abs(2 * $L - 1)) * $sat; $mix = array_map(function ($n) use ($hue, $L, $c) { $k = fmod($n + $hue / 30, 12); return (int)round(255 * ($L - $c / 2 * max(-1, min($k - 3, 9 - $k, 1)))); }, [0, 8, 4]);
  $dir = data_dir() . '/uploads'; if (!is_dir($dir)) mkdir($dir, 0755, true);
  $name = bin2hex(random_bytes(8)) . '.webp'; if (!imagewebp($out, "$dir/$name", 84)) throw new RuntimeException('The photo could not be saved. Check that the uploads folder is writable.');
  return ['path' => "uploads/$name", 'cutout' => (int)$cut, 'tint' => vsprintf('#%02X%02X%02X', $mix)];
}

function icon(string $n): string {
  $p = [
    'msg' => '<path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v7a2.5 2.5 0 0 1-2.5 2.5H11l-5 4v-4.05A2.5 2.5 0 0 1 4 13.5z"/><path d="M8 8.5h8M8 11.5h5"/>', 'chart' => '<path d="M4 20h16"/><path d="M7 16v-4M12 16V6M17 16V9"/>', 'box' => '<path d="M4 8l8-4 8 4v8l-8 4-8-4z"/><path d="M4 8l8 4 8-4M12 12v8"/>', 'more' => '<path d="M5 12h.01M12 12h.01M19 12h.01" stroke-width="3"/>', 'home' => '<path d="M4 10.5 12 4l8 6.5V19a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 19z"/><path d="M12 16v4"/>',
    'grid' => '<circle cx="7.5" cy="7.5" r="3.5"/><circle cx="16.5" cy="7.5" r="3.5"/><circle cx="7.5" cy="16.5" r="3.5"/><circle cx="16.5" cy="16.5" r="3.5"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20c.8-4 3.7-6 7.5-6s6.7 2 7.5 6"/>', 'heart' => '<path d="M12 20s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.2a4.3 4.3 0 0 1 7.5 2.6C19.5 15.4 12 20 12 20z"/>',
    'bag' => '<path d="M5.5 8.5h13l1 10a2 2 0 0 1-2 2.2h-11a2 2 0 0 1-2-2.2z"/><path d="M8.5 11V7.5a3.5 3.5 0 0 1 7 0V11"/>',
    'back' => '<path d="m14.5 5.5-6.5 6.5 6.5 6.5"/>', 'next' => '<path d="m9.5 5.5 6.5 6.5-6.5 6.5"/>', 'close' => '<path d="M6 6l12 12M18 6 6 18"/>', 'plus' => '<path d="M12 5v14M5 12h14"/>', 'minus' => '<path d="M5 12h14"/>',
    'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>', 'truck' => '<path d="M3 6.5h11v10H3zM14 10h4l3 3.2v3.3h-7"/><circle cx="7.5" cy="17.5" r="1.9"/><circle cx="17" cy="17.5" r="1.9"/>',
    'scale' => '<path d="M5 9h14l1.5 11h-17z"/><circle cx="12" cy="6" r="2.5"/>', 'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3.5 2"/>', 'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
    'mail' => '<rect x="3.5" y="5.5" width="17" height="13" rx="3"/><path d="m4.5 8 7.5 5.5L19.5 8"/>', 'phonechat' => '<path d="M4 20l1.3-4.1A8.3 8.3 0 1 1 8.2 18.8z"/><path d="M9.2 8.3c-.6.5-.8 1.3-.4 2.3.8 2 2.4 3.7 4.5 4.5 1 .4 1.8.2 2.3-.4l.2-1.1-1.9-1-.9.8c-1-.5-1.8-1.3-2.3-2.3l.8-.9-1-1.9z"/>', 'camera' => '<rect x="4" y="4" width="16" height="16" rx="5"/><circle cx="12" cy="12" r="3.8"/><path d="M16.6 7.4h.01"/>', 'orders' => '<path d="M6 3.5h12v17l-3-2-3 2-3-2-3 2z"/><path d="M9 8.5h6M9 12.5h6"/>', 'gear' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>', 'chat' => '<path d="M4 19.5 5.3 15.6A8 8 0 1 1 8.4 18.7z"/>', 'watch' => '<circle cx="12" cy="12" r="5.5"/><path d="M9 7 9.7 3h4.6L15 7M9 17l.7 4h4.6L15 17M12 9.5V12l1.5 1"/>', 'shirt' => '<path d="m8.5 4-5 3 2 4 2-1v10h9V10l2 1 2-4-5-3a3.5 3.5 0 0 1-7 0z"/>', 'gym' => '<path d="M3 10v4M6 7.5v9M18 7.5v9M21 10v4M6 12h12"/>', 'glasses' => '<circle cx="6.5" cy="13.5" r="3.5"/><circle cx="17.5" cy="13.5" r="3.5"/><path d="M10 13a2.2 2.2 0 0 1 4 0M3 13l2-6M21 13l-2-6"/>',
  ];
  return '<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}
function cat_icon(string $slug): string { foreach (['watch' => 'watch', 'bag' => 'bag', 'glass' => 'glasses', 'cloth' => 'shirt', 'gym' => 'gym'] as $k => $v) if (str_contains($slug, $k)) return $v; return 'grid'; }
/** The shop's logo, or its name if the shop is renamed. */
function logo(): string { $n = setting('shop_name', 'Smartjewelry'); return strcasecmp($n, 'Smartjewelry') ? e($n) : '<img src="' . asset('assets/logo.svg') . '" alt="' . e($n) . '" width="159" height="40">'; }
/** Product ids chosen for a home page spot ('dial' or 'wall'), in order. */
function picks(string $spot): array { return array_values(array_unique(array_filter(array_map('intval', explode(',', setting("home_$spot")))))); }
function set_picks(string $spot, array $ids): void { set_setting("home_$spot", implode(',', array_slice(array_values(array_unique(array_filter(array_map('intval', $ids)))), 0, $spot === 'dial' ? 8 : 10))); }
/** The chat helper's face: a small smiling watch. */
function ticky(): string { return '<svg class="ticky" viewBox="0 0 64 64" aria-hidden="true"><g class="strap"><path d="M23 15 25 4.5Q32 2.5 39 4.5L41 15ZM23 49l2 10.5q7 2 14 0L41 49Z"/></g><rect class="crown" x="51" y="28" width="7" height="8" rx="3"/><circle class="rim" cx="32" cy="32" r="21"/><circle class="face" cx="32" cy="32" r="16.5"/><g class="cheek"><circle cx="22.5" cy="36.5" r="2.6"/><circle cx="41.5" cy="36.5" r="2.6"/></g><g class="eyes"><ellipse cx="26" cy="30.5" rx="2.5" ry="3.3"/><ellipse cx="38" cy="30.5" rx="2.5" ry="3.3"/></g><path class="smile" d="M27.5 37.5q4.5 4.5 9 0"/></svg>'; }
/** Everything the chat helper needs to answer from live shop data. */
function bot_data(): array {
  $h = hours(); $w = preg_replace('/\D/', '', setting('whatsapp'));
  return ['name' => setting('bot_name', 'Ticky'), 'shop' => setting('shop_name'), 'hours' => $h, 'wa' => $w, 'ig' => ig(), 'email' => setting('email'), 'addr' => setting('address'), 'returns' => setting('policy_returns') !== '', 'pays' => array_values(array_filter(array_map('trim', explode("\n", setting('payments'))))), 'estimate' => setting('shipping_confirmed') !== '1',
    'weight' => weight_rule(), 'ws' => setting('ws_on') === '1' ? ['min' => (int)setting('ws_min', '10'), 'note' => setting('ws_note')] : null, 'areas' => array_map(fn($a) => ['name' => $a['name'], 'fee' => fee_text($a), 'eta' => $a['eta']], areas()), 'cats' => array_column(rows('SELECT name FROM categories ORDER BY sort,id'), 'name'), 'faqs' => array_map(fn($f) => ['q' => array_values(array_filter(array_map('trim', [$f['question'], ...explode("\n", $f['also'])]))), 'a' => $f['answer']], rows('SELECT * FROM faqs ORDER BY id')),
    'products' => array_map(fn($p) => ['id' => (int)$p['id'], 'name' => $p['name'], 'price' => (float)$p['price'], 'cat' => (string)$p['category'], 'desc' => $p['description'], 'url' => url('product/' . $p['slug']), 'img' => url($p['img']['path']), 'cut' => (int)$p['img']['cutout'], 'tint' => $p['img']['tint'], 'suits' => $p['suits'], 'ws' => ws_price($p), 'left' => $p['stock'] !== null && $p['stock'] <= 3 ? (int)$p['stock'] : null, 'opt' => (bool)options($p), 'out' => sold_out($p)], products('p.visible=1'))];
}
/** Full web address of a page, taken from the address the shop is open on right now. Moving to a new domain needs no change. */
function full_url(string $p): string {
  $h = strtolower($_SERVER['HTTP_HOST'] ?? ''); if (!preg_match('/^[a-z0-9.-]+(:\d+)?$/', $h)) $h = 'localhost';
  return (is_https() ? 'https' : 'http') . '://' . $h . url($p);
}
/** One plain, button-led email. */
function send_mail(string $to, string $subject, string $text, string $btn, string $link): bool {
  $shop = setting('shop_name', 'Smartjewelry'); $host = preg_replace('/^www\.|:\d+$/', '', parse_url(full_url(''), PHP_URL_HOST)); $from = config()['mail_from'] ?? "no-reply@$host";
  $html = '<div style="background:#FBEADD;padding:32px 16px;font-family:Georgia,serif;color:#17130F"><div style="max-width:460px;margin:auto;background:#fff;border-radius:24px;padding:32px 28px"><p style="font-size:26px;margin:0 0 18px">' . e($shop) . '</p><p style="font:16px/1.55 Arial,sans-serif;margin:0 0 24px">' . nl2br(e($text)) . '</p><a href="' . e($link) . '" style="display:inline-block;background:#8F6A50;color:#fff;text-decoration:none;font:bold 16px Arial,sans-serif;padding:15px 28px;border-radius:26px">' . e($btn) . '</a><p style="font:13px/1.5 Arial,sans-serif;color:#6B6259;margin:24px 0 0">If the button does not open, copy this address into your browser:<br>' . e($link) . '</p></div></div>';
  if ($log = config()['mail_log'] ?? '') return (bool)file_put_contents($log, json_encode([$to, $subject, $link]) . "\n", FILE_APPEND);
  $subj = '=?UTF-8?B?' . base64_encode($subject) . '?='; $body = chunk_split(base64_encode($html));
  $head = ['MIME-Version: 1.0', 'Content-Type: text/html; charset=utf-8', 'Content-Transfer-Encoding: base64']; if (setting('email')) $head[] = 'Reply-To: ' . setting('email');
  if (@mail($to, $subj, $body, implode("\r\n", [...$head, 'From: "' . preg_replace('/[^\w .-]/', '', $shop) . '" <' . $from . '>']), '-f' . $from)) return true;
  // The host refuses senders on its free addresses, so fall back to the server's own sender until the shop has its own domain.
  return @mail($to, $subj, $body, implode("\r\n", $head));
}
/** Make a one-time link. Only its hash is stored. */
function make_link(int $cid, string $kind, int $hours): string { $t = bin2hex(random_bytes(24)); q('DELETE FROM links WHERE expires<?', [time() - 30 * 86400]); q('INSERT INTO links (hash,customer_id,kind,expires) VALUES (?,?,?,?)', [hash('sha256', $t), $cid, $kind, time() + $hours * 3600]); return full_url("account/$kind/$t"); }
function find_link(string $t, string $kind): ?array { return row('SELECT l.*, c.email, c.verified_at FROM links l JOIN customers c ON c.id=l.customer_id WHERE l.hash=? AND l.kind=?', [hash('sha256', $t), $kind]); }
/** The signed-in customer, if there is one. Changing the password signs out other devices. */
function customer(): ?array { static $c = false; if ($c === false) { $c = empty($_SESSION['cust']) ? null : row('SELECT * FROM customers WHERE id=? AND verified_at IS NOT NULL', [$_SESSION['cust']]); if ($c && !hash_equals(substr($c['pass'], -16), (string)($_SESSION['ck'] ?? ''))) $c = null; } return $c; }
/** Watch-bezel tick marks, used behind products. */
function bezel(int $n = 120): string {
  $s = '<svg class="bezel" viewBox="-100 -100 200 200" aria-hidden="true"><circle r="99" /><circle r="84" />';
  for ($i = 0; $i < $n; $i++) $s .= '<path d="M0 -' . ($i % 10 ? 96 : 96) . 'V-' . ($i % 10 ? 92 : 87) . '" transform="rotate(' . ($i * 360 / $n) . ')"' . ($i % 10 ? '' : ' class="big"') . '/>';
  return $s . '</svg>';
}
function view(string $__view, array $__vars = []): string { extract($__vars); ob_start(); require __DIR__ . "/$__view.php"; return ob_get_clean(); }
