<?php
// Starting catalogue: the 16 products and prices sent by the shop. Weights are estimates until the shop confirms them.
function seed(): void {
  $S = ['shop_name' => 'Smartjewelry', 'open_time' => '08:00', 'close_time' => '16:00', 'open_days' => '1,2,3,4,5,6', 'whatsapp' => '', 'instagram' => '', 'bot_on' => '1', 'hero_title' => 'Watches, bags and shades', 'hero_sub' => 'Delivered to your door', 'bot_name' => 'Ticky', 'email' => '', 'payments' => '', 'shipping_confirmed' => '0', 'schema' => '4', 'ws_on' => '0', 'ws_min' => '10', 'ws_off' => '', 'ws_note' => '', 'ship_per_km' => '0.20', 'ship_min' => '2', 'ship_kg' => '5', 'ship_extra' => '1', 'policies_confirmed' => '0', 'policy_returns' => "Returning an item\nYou can return an item within 7 days of getting it. It must be unused, with its tags and original packaging.\n\nDamaged or wrong items\nIf your item arrives damaged or isn't what you ordered, send us a photo within 2 days. We will replace it or refund you.\n\nHow to return\nMessage us with your order number first. We will tell you where to bring or send the item.\n\nWho pays for return delivery\nWe pay if the item was damaged or wrong. If you changed your mind, you pay.\n\nRefunds\nWe refund you the same way you paid, once we have the item back and have checked it. Delivery fees are not refunded if you changed your mind.\n\nItems we can't take back\nFor hygiene reasons we can't take back worn clothes, or sunglasses that have been used.", 'policy_delivery' => "When it arrives\nWe confirm your order by phone or message, and tell you the delivery day then.\n\nBeing there to receive it\nPlease make sure someone is at the address you gave. If nobody is there, we will contact you to arrange another time, and a second delivery fee may apply.\n\nChecking your parcel\nOpen your parcel when it arrives. If anything is missing or damaged, tell us within 2 days.", 'policy_privacy' => "What we collect\nWhen you order, we ask for your name, phone number and delivery address. Email is optional.\n\nHow we use it\nWe use these details to confirm your order, deliver it and help you if something goes wrong.\n\nKept on your phone\nYour bag, saved pieces, delivery details and order links are stored in your browser, so you don't have to type them again.\n\nChat helper\nQuestions the helper can't answer are saved without your name, so the shop can add an answer. If you ask for a person in the chat, we keep your name, number and messages so the shop can reply.\n\nYour choice\nContact the shop to see, correct or delete the details we hold about you.", 'weights_confirmed' => '0'];
  foreach ($S as $k => $v) q('INSERT IGNORE INTO settings (k,v) VALUES (?,?)', [$k, $v]);
  if (val('SELECT COUNT(*) FROM products')) return;
  $cat = [];
  foreach (['Watches', 'Bags', 'Sunglasses', 'Clothes', 'Gym equipment'] as $i => $n) { q('INSERT INTO categories (name,slug,sort) VALUES (?,?,?)', [$n, slugify($n, 'categories'), $i]); $cat[$n] = db()->lastInsertId(); }
  q("INSERT INTO areas (name,kind,base_fee,km,eta,sort) VALUES ('Harare CBD','flat',2.00,0,'',0),('Harare suburbs','flat',4.00,0,'',1),('Chitungwiza','km',0,25,'',2),('Other towns in Zimbabwe','flat',8.00,0,'',3)");
  $W = 'Watches'; $G = 'Sunglasses';
  $P = [
    ['reward.png', 'Reward green sport watch', $W, 40, .20, 1, 'Analogue hands over a green dial, with a digital window for the time and a second one for the date. Steel-look case and a matching green strap.'],
    ['torch.png', 'Torch smartwatch', $W, 37, .25, 1, 'A tough square smartwatch with a torch built into the side. Shows the time, steps and weather, and takes calls from your wrist.'],
    ['poeblue.jpg', 'Poedagar octagon dual-time watch', $W, 37, .25, 1, 'An eight-sided case with two time displays, an orange spinning wheel detail and a ribbed navy strap.'],
    ['bag.jpg', 'Twist-lock mini handbag', 'Bags', 23, .60, 1, 'Cream with black piping and a gold twist lock. Carry it by the top handle or clip on the long strap.'],
    ['oval.png', 'Gold oval sunglasses', $G, 8, .08, 0, 'Slim oval frames in gold with grey lenses and sculpted, curved arms.'],
    ['shield.png', 'Tortoiseshell shield sunglasses', $G, 8, .08, 1, 'One-piece aviator shape in tortoiseshell with brown fade lenses and thin gold arms.'],
    ['curren.jpg', 'Curren two-tone dress watch', $W, 24, .20, 1, 'A rectangular white dial framed in gold, on a silver and gold link bracelet. Quartz movement.'],
    ['forsining.jpg', 'Forsining skeleton watch', $W, 34, .22, 1, 'The dial is open so you can watch the gears turn. Faceted silver case, red details and a black strap.'],
    ['pink.jpg', 'Pink oversized sunglasses', $G, 5, .08, 1, 'Big square frames in soft milky pink with tinted lenses.'],
    ['binbond.jpg', 'Binbond digital steel watch', $W, 24, .18, 1, 'A clean digital display in a round silver case, with a brushed link bracelet and a backlight.'],
    ['poerose.png', 'Poedagar rose gold chronograph', $W, 30, .22, 1, 'Black dial with three small dials, a moon display and the date. Rose gold bezel on a two-tone bracelet.'],
    ['lighter.jpg', 'Lighter watch with compass', $W, 19, .20, 0, 'The face slides aside to show a coil lighter. The dial lights up, and there is a small compass on the strap.'],
    ['navi.png', 'Naviforce clear-case chronograph', $W, 35, .20, 1, 'A see-through case around a textured blue dial, with rose gold details and a navy strap. Marked WR 5ATM on the dial.'],
    ['smartg.png', 'Smart audio sunglasses', $G, 36, .15, 0, 'Metal aviator sunglasses with electronics in the arms. Charges with the split cable shown in the photo.'],
    ['rimless.jpg', 'Rimless blue fade sunglasses', $G, 7, .08, 1, 'Rimless rectangular lenses that fade from blue to clear, with dark wood-look arms.'],
    ['goldbar.png', 'Gold bar half-rim sunglasses', $G, 7, .08, 1, 'A double gold bridge over grey fade lenses, with shaped black arms.'],
  ];
  $dial = $wall = [];
  foreach ($P as [$img, $name, $c, $price, $kg, $feat, $desc]) {
    q('INSERT INTO products (name,slug,category_id,price,description,weight,featured) VALUES (?,?,?,?,?,?,?)', [$name, slugify($name, 'products'), $cat[$c], $price, $desc, $kg, $feat]);
    $id = db()->lastInsertId(); $f = __DIR__ . '/../assets/seed/' . $img;
    if (is_file($f)) { $i = save_image($f); q('INSERT INTO product_images (product_id,path,cutout,tint) VALUES (?,?,?,?)', [$id, $i['path'], $i['cutout'], $i['tint']]); if ($feat && $i['cutout']) $dial[$id] = $price; elseif ($feat) array_unshift($wall, $id); }
  }
  foreach (SUITS as $n => $t) q('UPDATE products SET suits=? WHERE name=?', [$t, $n]);
  arsort($dial); set_picks('dial', array_keys($dial)); set_picks('wall', $wall);
}
