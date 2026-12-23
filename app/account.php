<?php
// Customer accounts: join, confirm email, log in, reset password, details and orders.
$a = $seg[1] ?? ''; $t = $seg[2] ?? ''; header('Cache-Control: no-store'); header('Referrer-Policy: same-origin');
$in = fn(string $k, int $n = 160) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $n); $mail = strtolower($in('email')); $pw = (string)($_POST['password'] ?? '');
$show = fn(string $mode, string $title, array $v = []) => page('account', $v + ['mode' => $mode, 'title' => $title, 'err' => '', 'email' => $mail]);
if ($post && !csrf_ok()) { $_SESSION['say'] = 'That page was open for a long time. Try again.'; redirect('account/' . (in_array($a, ['join', 'forgot', 'reset']) ? $a . ($t ? "/$t" : '') : 'login')); }
$verify = function (array $c): bool { return send_mail($c['email'], 'Confirm your email', "Hello {$c['name']},\n\nTap the button to confirm your email. You can then log in to your account.\n\nThe link works for 48 hours.", 'Confirm my email', make_link((int)$c['id'], 'verify', 48)); };

if ($a === 'join') {
  if (customer()) redirect('account');
  if (!$post) $show('join', 'Create an account');
  $err = $in('name') === '' ? 'Enter your name.' : (!filter_var($mail, FILTER_VALIDATE_EMAIL) ? 'Enter a valid email address.' : (strlen($pw) < 8 ? 'Choose a password with at least 8 characters.' : (too_many('join', 6, 3600) ? 'Too many tries. Wait an hour, then try again.' : '')));
  if ($err) $show('join', 'Create an account', ['err' => $err, 'name' => $in('name', 120)]);
  hit('join'); $old = row('SELECT * FROM customers WHERE email=?', [$mail]); $sent = true;
  // Never reveal here whether an email already has an account. Its owner is told by email instead.
  if ($old && $old['verified_at']) $sent = send_mail($mail, 'You already have an account', "Hello {$old['name']},\n\nSomeone tried to create an account with this email, but you already have one. Log in with your password, or choose \"Forgot your password?\" on the login page.", 'Log in', full_url('account/login'));
  else {
    if ($old) q('UPDATE customers SET name=?,pass=? WHERE id=?', [$in('name', 120), password_hash($pw, PASSWORD_DEFAULT), $old['id']]);
    else q('INSERT INTO customers (name,email,pass,created_at) VALUES (?,?,?,?)', [$in('name', 120), $mail, password_hash($pw, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
    if ($old) q("DELETE FROM links WHERE customer_id=? AND kind='verify'", [$old['id']]);
    $sent = $verify(row('SELECT * FROM customers WHERE email=?', [$mail]));
  }
  $_SESSION['wait'] = $mail; if (!$sent) $_SESSION['say'] = 'The email could not be sent just now. Tap "Send it again" in a minute.'; redirect('account/check');
}
if ($a === 'check') {
  $w = (string)($_SESSION['wait'] ?? ''); if ($w === '') redirect('account/login');
  if ($post) { if (too_many('resend', 4, 1800)) $_SESSION['say'] = 'You asked a few times already. Check your spam folder, or try again in 30 minutes.'; else { hit('resend'); if ($c = row('SELECT * FROM customers WHERE email=? AND verified_at IS NULL', [$w])) $verify($c); $_SESSION['say'] = 'Sent again. It can take a few minutes.'; } redirect('account/check'); }
  $show('check', 'Check your email', ['email' => $w]);
}
if ($a === 'verify') {
  $l = find_link($t, 'verify');
  // Opening the link twice, or a mail app opening it first, still ends at the login page.
  if ($l && ($l['verified_at'] || $l['expires'] > time())) {
    if (!$l['verified_at']) q('UPDATE customers SET verified_at=NOW() WHERE id=?', [$l['customer_id']]);
    q('UPDATE links SET used=1 WHERE hash=?', [$l['hash']]); $_SESSION['ok'] = 'Your email is confirmed. Log in to open your account.'; $_SESSION['mail'] = $l['email']; unset($_SESSION['wait']); redirect('account/login');
  }
  if ($l) $_SESSION['wait'] = $l['email']; $show('expired', 'This link has expired', ['can' => (bool)$l]);
}
if ($a === 'login') {
  if (customer()) redirect('account');
  if ($post) {
    $err = 'That email and password don\'t match.'; if (too_many('clogin', 10, 900)) $show('login', 'Log in', ['err' => 'Too many tries. Wait 15 minutes, or reset your password.']);
    $c = row('SELECT * FROM customers WHERE email=?', [$mail]);
    if (password_verify($pw, $c['pass'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG') && $c) {
      if (!$c['verified_at']) { $_SESSION['wait'] = $c['email']; $_SESSION['say'] = 'Confirm your email first, then log in.'; redirect('account/check'); }
      session_regenerate_id(true); $_SESSION['cust'] = (int)$c['id']; $_SESSION['ck'] = substr($c['pass'], -16); unset($_SESSION['csrf']);
      // The email is confirmed, so earlier guest orders placed with it belong to this person.
      q('UPDATE orders SET customer_id=? WHERE customer_id IS NULL AND email=?', [$c['id'], $c['email']]);
      redirect(($_POST['next'] ?? '') === 'checkout' ? 'checkout' : 'account');
    }
    hit('clogin'); $show('login', 'Log in', ['err' => $err]);
  }
  $m = $_SESSION['mail'] ?? ''; unset($_SESSION['mail']); $show('login', 'Log in', ['email' => $m]);
}
if ($a === 'forgot') {
  if (!$post) $show('forgot', 'Reset your password');
  if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) $show('forgot', 'Reset your password', ['err' => 'Enter a valid email address.']);
  if (!too_many('forgot', 5, 3600)) { hit('forgot'); if ($c = row('SELECT * FROM customers WHERE email=?', [$mail])) send_mail($mail, 'Reset your password', "Hello {$c['name']},\n\nTap the button to choose a new password. The link works for 1 hour. If you didn't ask for this, ignore this email.", 'Choose a new password', make_link((int)$c['id'], 'reset', 1)); }
  $_SESSION['ok'] = 'If that email has an account, a reset link is on its way. Check your spam folder too.'; redirect('account/login');
}
if ($a === 'reset') {
  $l = find_link($t, 'reset'); if (!$l || $l['used'] || $l['expires'] < time()) $show('expired', 'This link has expired', ['can' => false, 'reset' => true]);
  if (!$post) $show('reset', 'Choose a new password');
  if (strlen($pw) < 8) $show('reset', 'Choose a new password', ['err' => 'Use at least 8 characters.']);
  q('UPDATE customers SET pass=?, verified_at=COALESCE(verified_at,NOW()) WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $l['customer_id']]); q('DELETE FROM links WHERE customer_id=?', [$l['customer_id']]);
  unset($_SESSION['cust']); $_SESSION['ok'] = 'Your password is changed. Log in with the new one.'; $_SESSION['mail'] = $l['email']; redirect('account/login');
}
if ($a === 'logout' && $post) { unset($_SESSION['cust'], $_SESSION['ck'], $_SESSION['csrf']); session_regenerate_id(true); $_SESSION['ok'] = 'You are logged out.'; redirect('account/login'); }
if ($a !== '') page('missing', ['title' => 'Page not found'], 404);
$c = customer();
if ($post && $c) { q('UPDATE customers SET name=?,phone=?,address=?,suburb=?,city=?,area_id=? WHERE id=?', [$in('name', 120) ?: $c['name'], $in('phone', 40), $in('address', 250), $in('suburb', 120), $in('city', 120), (int)$in('area') ?: null, $c['id']]); $_SESSION['ok'] = 'Your details are saved.'; redirect('account'); }
$show($c ? 'home' : 'start', 'Your account', ['c' => $c, 'areas' => areas(), 'all' => products('p.visible=1'), 'orders' => $c ? rows('SELECT * FROM orders WHERE customer_id=? ORDER BY id DESC LIMIT 50', [$c['id']]) : []]);
