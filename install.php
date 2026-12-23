<?php
// One-time setup. Opens only with the private key in shop-config.php, and locks itself afterwards.
require __DIR__ . '/app/lib.php';
header('Cache-Control: no-store'); header('Referrer-Policy: no-referrer'); header('X-Robots-Tag: noindex');
$lock = data_dir() . '/installed'; $c = config();
if (is_file($lock)) { header('Location: ' . url('admin')); exit; }
$key = (string)($_REQUEST['key'] ?? '');
if (!$c || empty($c['setup']) || !hash_equals($c['setup'], $key)) { http_response_code(403); exit('Open the private setup link to finish this shop.'); }
session_start(); $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $au = mb_substr(trim($_POST['admin'] ?? ''), 0, 60); $ap = (string)($_POST['adminpass'] ?? '');
  try {
    if (!csrf_ok()) throw new RuntimeException('The page expired. Try again.');
    if ($au === '' || strlen($ap) < 10) throw new RuntimeException('Choose a username and a password with at least 10 characters.');
    set_time_limit(180);
    foreach (explode(';', file_get_contents(__DIR__ . '/app/schema.sql')) as $s) if (trim($s)) db()->exec($s);
    require __DIR__ . '/app/seed.php'; seed();
    q('INSERT INTO admins (username,pass) VALUES (?,?) ON DUPLICATE KEY UPDATE pass=VALUES(pass)', [$au, password_hash($ap, PASSWORD_DEFAULT)]);
    if (file_put_contents($lock, date('c')) === false) throw new RuntimeException('The shop-data folder is not writable.');
    header('Location: ' . url('admin')); exit;
  } catch (PDOException $x) { error_log($x->getMessage()); $err = 'The database did not answer. Check the details in shop-config.php.'; }
  catch (Throwable $x) { $err = $x->getMessage(); }
}
?><!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Set up the shop</title>
<link rel="stylesheet" href="<?= asset('assets/admin.css') ?>"><link rel="stylesheet" href="<?= asset('assets/sky.css') ?>"><body class="night"><?= view('views/sky') ?><form method="post" class="box pane-in"><h1>Choose your dashboard login</h1><p class="hint">This opens your shop. You use this login each time you manage it.</p>
<?php if ($err): ?><p class="err" role="alert"><?= e($err) ?></p><?php endif ?><?= csrf_field() ?><input type="hidden" name="key" value="<?= e($key) ?>">
<label>Username<input name="admin" value="<?= e($_POST['admin'] ?? '') ?>" autocomplete="username" autocapitalize="none" required></label><label>Password<input name="adminpass" type="password" minlength="10" autocomplete="new-password" required></label>
<button class="btn">Open the shop</button></form></body></html>
