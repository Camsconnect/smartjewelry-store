<?php
// Live chat between a customer and the shop. Customers hold a secret token; the shop answers from the dashboard.
if (!csrf_ok()) json(['error' => 'This page was open for a long time. Refresh it and try again.'], 419);
$in = json_decode(file_get_contents('php://input'), true) ?: []; $f = fn(string $k, int $n) => mb_substr(trim((string)($in[$k] ?? '')), 0, $n); $now = date('Y-m-d H:i:s');
$alert = function (int $id, string $name, string $phone, string $text) use ($now): void {
  q('UPDATE chats SET alerted_at=? WHERE id=?', [$now, $id]);
  if ($to = setting('email') ?: setting('updates_email')) send_mail($to, "$name needs help in the chat", "$name is waiting for a person in your shop's chat.\n\nThey asked: $text\n\nPhone: $phone", 'Open the chat', full_url("admin/messages/$id"));
};
if (($in['do'] ?? '') === 'start') {
  if (too_many('chat', 8, 3600)) json(['error' => 'Too many chats from this connection. Try again in an hour.'], 429);
  $name = $f('name', 80); $phone = $f('phone', 40);
  if ($name === '') json(['error' => 'Enter your name.'], 422);
  if (strlen(preg_replace('/\D/', '', $phone)) < 9) json(['error' => 'Enter a phone number, such as 077 123 4567.'], 422);
  hit('chat'); $token = bin2hex(random_bytes(20)); $topic = $f('topic', 200);
  q('INSERT INTO chats (token,name,phone,topic,last_at,created_at) VALUES (?,?,?,?,?,?)', [$token, $name, $phone, $topic, $now, $now]); $id = (int)db()->lastInsertId();
  foreach (array_slice((array)($in['log'] ?? []), -12) as $m) if (is_array($m) && ($t = mb_substr(trim((string)($m['text'] ?? '')), 0, 1000)) !== '') q('INSERT INTO chat_messages (chat_id,who,text,at) VALUES (?,?,?,?)', [$id, empty($m['me']) ? 'bot' : 'customer', $t, $now]);
  $alert($id, $name, $phone, $topic ?: 'No question yet'); json(['token' => $token, 'last' => (int)val('SELECT COALESCE(MAX(id),0) FROM chat_messages WHERE chat_id=?', [$id])]);
}
$c = row('SELECT * FROM chats WHERE token=?', [$f('token', 40)]); if (!$c) json(['gone' => 1], 404);
if (($in['do'] ?? '') === 'send') {
  $t = $f('text', 1000); if ($t === '') json(['ok' => 1]);
  if ((int)val('SELECT COUNT(*) FROM chat_messages WHERE chat_id=? AND who=\'customer\' AND at>?', [$c['id'], date('Y-m-d H:i:s', time() - 60)]) >= 15) json(['error' => 'Slow down a little, then send that again.'], 429);
  q('INSERT INTO chat_messages (chat_id,who,text,at) VALUES (?,?,?,?)', [$c['id'], 'customer', $t, $now]); $m = (int)db()->lastInsertId();
  q('UPDATE chats SET unread=1, done=0, last_at=? WHERE id=?', [$now, $c['id']]);
  if (!$c['unread'] && strtotime((string)$c['alerted_at']) < time() - 600) $alert((int)$c['id'], $c['name'], $c['phone'], $t);
  json(['id' => $m]);
}
json(['done' => (int)$c['done'], 'list' => rows('SELECT id,who,text FROM chat_messages WHERE chat_id=? AND id>? ORDER BY id LIMIT 100', [$c['id'], (int)($in['after'] ?? 0)])]);
