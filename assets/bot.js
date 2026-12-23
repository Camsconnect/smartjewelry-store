// The shop's chat helper. It answers from live shop data and the answers taught in the dashboard. No outside service.
(() => {
  const box = document.getElementById('bot'); if (!box) return;
  const $ = (s, r = document) => r.querySelector(s), body = document.body, base = body.dataset.base, calm = matchMedia('(prefers-reduced-motion:reduce)').matches;
  const log = $('[data-log]'), form = $('[data-ask]'), hey = $('[data-hey]');
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const money = n => '$' + Number(n).toFixed(2).replace(/\.00$/, '');
  const mem = { get(k) { try { return JSON.parse(sessionStorage.getItem('sj-' + k)) } catch { return null } }, set(k, v) { try { sessionStorage.setItem('sj-' + k, JSON.stringify(v)) } catch {} } };
  const orders = () => { try { return JSON.parse(localStorage.getItem('sj-orders')) || [] } catch { return [] } };
  let D, talk = mem.get('talk') || [], last = '';

  /* ---------- Understanding ---------- */
  const STOP = new Set('a an the is are do does did you your i me my we can could would will to of for in on at and or it this that have has got any some with please what which how much many want need looking look show find buy get like there about u'.split(' '));
  const SAME = { shades: 'sunglasses', glasses: 'sunglasses', sunglass: 'sunglasses', spectacles: 'sunglasses', specs: 'sunglasses', handbag: 'bags', purse: 'bags', bag: 'bags', watch: 'watches', wristwatch: 'watches', shirt: 'clothes', dress: 'clothes', clothing: 'clothes', clothe: 'clothes', dumbbell: 'gym', dumbbells: 'gym', weights: 'gym', golden: 'gold', colour: 'color' };
  const words = t => t.toLowerCase().replace(/[^a-z0-9$.\s-]/g, ' ').split(/[\s-]+/).filter(Boolean);
  const near = (a, b) => { if (a === b) return true; if (a.length < 5 || Math.abs(a.length - b.length) > 1) return false; let i = 0, j = 0, d = 0; while (i < a.length && j < b.length) { if (a[i] === b[j]) { i++; j++; continue } if (++d > 1) return false; if (a[i + 1] === b[j] && a[i] === b[j + 1]) { i += 2; j += 2 } else if (a.length > b.length) i++; else if (b.length > a.length) j++; else { i++; j++ } } return d + (a.length - i) + (b.length - j) <= 1 };
  const stem = w => w.length > 4 ? w.replace(/(es|s)$/, '') : w;
  const keys = t => words(t).filter(w => !STOP.has(w) && !/^\$?\d/.test(w));
  // Different words for the same idea, so "what is your address" finds the answer to "where are you located".
  const IDEAS = [
    ['track', /\b(track\w*|where.{0,25}(order|parcel|package)|(order|parcel|package).{0,20}(status|arriv\w*|coming))\b/],
    ['place', /\b(where|loca\w+|adr?dress\w*|direction\w*|situated|based|branch\w*|kupi|ndekupi|which (street|road|building|mall|town|city)|find you|visit|physical (shop|store))\b/],
    ['back', /\b(return\w*|refund\w*|exchang\w*|swap\w*|(send|bring|take|give).{0,12}back|money back)\b/],
    ['cover', /\b(warr?ant\w*|guarant\w*|gaurant\w*)\b/], ['send', /\b(deliver\w*|shipping|ship|ships|shipped|courier\w*|transport\w*|postage)\b/],
    ['terms', /\b(lay ?by\w*|instal\w*|credit|deposit|pay (it )?(later|slowly|off|bit by bit))\b/], ['pay', /\b(pay|pays|paying|payment\w*|ecocash|innbucks|cash|card|visa|mastercard|swipe|zipit|bank transfer)\b/],
    ['hours', /\b(open|opens|opening|close|closes|closed|closing|hours|what time)\b/], ['reach', /\b(phone|call|contact\w*|cell|telephone|whatsapp|phone number)\b/],
    ['fix', /\b(repair\w*|fix|fixes|fixing|broken|service|replace.{0,10}(battery|strap))\b/], ['real', /\b(genuine|original\w*|authentic|fake|real|replica)\b/], ['water', /\b(water ?proof|water ?resist\w*|swim\w*|shower|get wet)\b/],
    ['bulk', /\b(wholesale|bulk|resell\w*|in quantity|many pieces)\b/], ['custom', /\b(engrav\w*|custom\w*|personali[sz]\w*)\b/], ['wrap', /\b(gift ?wrap\w*|wrap\w*|gift box|packag(e|ed|ing) as a gift)\b/], ['size', /\b(size|sizes|sizing|measure\w*|fit|fits|adjust\w*)\b/], ['jobs', /\b(job|jobs|vacanc\w*|hiring|employ\w*)\b/], ['off', /\b(discount\w*|promo\w*|special offer\w*|on sale|sale)\b/]
  ];
  const TYPO = 'where located location address directions return refund exchange warranty guarantee delivery courier payment repair genuine original waterproof wholesale engraving discount'.split(' ');
  function sense(t) {
    t = words(t).map(w => w.replace(/\.+$/, '')).map(w => w.length < 5 || STOP.has(w) ? w : TYPO.find(x => near(w, x)) || w).join(' ');
    const ideas = []; let rest = ' ' + t + ' '; for (const [n, re] of IDEAS) if (re.test(rest)) { ideas.push(n); rest = rest.replace(new RegExp(re.source, 'g'), ' ') }
    if (ideas.includes('terms') && ideas.includes('pay')) ideas.splice(ideas.indexOf('pay'), 1);
    return { ideas, more: keys(rest).filter(w => !/^(shop|store|please|located|guys|its|there|here|item|items|something|anything|exactly|still|also|if|be|when|accept|take|offer|get|got|allow\w*|possible)$/.test(w)).map(w => SAME[w] || w) };
  }
  // How well a question matches one the shop wrote, from 0 to 1. Ideas count double.
  function match(mine, theirs) {
    const m = sense(mine), t = sense(theirs), all = m.ideas.length * 2 + m.more.length; if (!all) return 0;
    if (t.ideas.some(i => !m.ideas.includes(i))) return 0;
    if (m.ideas.includes('place') && t.more.some(w => D.products.some(p => words(p.name + ' ' + p.cat).some(x => near(stem(x), stem(w)))) && !m.more.some(x => near(stem(x), stem(w))))) return 0;
    const got = m.ideas.filter(i => t.ideas.includes(i)).length * 2 + m.more.filter(w => t.more.some(x => near(stem(x), stem(w)))).length, extra = t.more.filter(w => !m.more.some(x => near(stem(x), stem(w)))).length;
    return got / all - extra * .04;
  }
  const CONTACT = () => D.wa ? [{ t: 'WhatsApp the shop', wa: 1 }] : D.ig ? [{ t: 'Message on Instagram', href: 'https://ig.me/m/' + D.ig }] : [];
  const START = () => [{ t: 'Help me pick a gift' }, { t: 'Watches under $30' }, { t: 'Delivery fees' }, { t: 'Are you open?' }];

  function pick(t) {
    t = t.replace(/smart\s+watch/g, 'smartwatch').replace(/sun\s+glasses/g, 'sunglasses');
    const ws = words(t), nums = (t.match(/\d+(\.\d+)?/g) || []).map(Number); let lo = 0, hi = Infinity, asked = false;
    if (/between|\d\s*(-|to)\s*\$?\d/.test(t) && nums.length > 1) { [lo, hi] = [Math.min(nums[0], nums[1]), Math.max(nums[0], nums[1])]; asked = true }
    else if (/\b(over|above|more than|at least)\b/.test(t) && nums.length) { lo = nums[0]; asked = true }
    else if (nums.length && /\$|under|below|less|max|budget|up to|usd|dollar|within|cheaper/.test(t)) { hi = nums[0]; asked = true }
    const cheap = /cheap|lowest|affordable/.test(t), top = /expensive|premium|best quality|highest/.test(t), gift = /gift|present\b|birthday|christmas|anniversary/.test(t), all = /everything|all (your )?(products|items|stock)|what (do )?you (sell|have)|catalog/.test(t);
    const ks = keys(t).map(w => SAME[w] || w).filter(w => !/^(cheap\w*|most|least|lowest|affordable|expensive|premium|gift\w*|present|birthday|christmas|anniversary|under|below|less|than|max|budget|over|above|between|up|usd|dollars?|price\w*|cost\w*|marii|something|anything|things?|stuff|good|nice|best|one|ones|his|her|him|wife|husband|girlfriend|boyfriend|mom|dad|help|pick|choose|sell|everything|all|products?|items?|new|stock|available)$/.test(w));
    const cat = D.cats.find(c => { const first = c.toLowerCase().split(' ')[0]; return ks.some(k => near(stem(k), stem(first))) });
    const rest = ks.filter(k => !cat || !near(stem(k), stem(cat.toLowerCase().split(' ')[0])));
    let list = D.products.filter(p => p.price >= lo && p.price <= hi && (!cat || p.cat === cat)).map(p => { const n = words(p.name + ' ' + p.cat), d = words(p.desc); return { p, s: rest.reduce((a, k) => a + (n.some(w => near(stem(k), stem(w))) ? 3 : d.some(w => near(stem(k), stem(w))) ? 1 : 0), 0) } });
    const hit = list.some(x => x.s > 0);
    if (!(cat || asked || cheap || top || gift || all || hit)) return null;
    if (cat && !D.products.some(p => p.cat === cat)) return { text: `${cat}: coming soon. Nothing is in the shop yet, but here is what we have now.`, chips: D.cats.filter(c => D.products.some(p => p.cat === c)).map(c => ({ t: c })) };
    if (hit) { const m = Math.max(...list.map(x => x.s)); list = list.filter(x => x.s >= Math.max(1, m - 1)) } else if (rest.length && !asked && !cheap && !top && !gift && !cat && !all) return null;
    const missed = rest.length && !hit && cat;
    list.sort((a, b) => a.p.out - b.p.out || b.s - a.s || (cheap ? a.p.price - b.p.price : top || hi < Infinity ? b.p.price - a.p.price : 0));
    if (!list.length) { const c = D.products.filter(p => !p.out && (!cat || p.cat === cat)).sort((a, b) => a.price - b.price); return { text: `Nothing ${cat ? 'in ' + cat.toLowerCase() + ' ' : ''}fits that price. The closest I have:`, ids: (lo && hi === Infinity ? c.reverse() : c).slice(0, 2).map(p => p.id) } }
    if (gift && !asked && !cat && !hit) return { text: 'Happy to help. What would you like to spend?', chips: [{ t: 'Gifts under $10' }, { t: 'Gifts under $25' }, { t: 'Gifts under $40' }] };
    const show = list.slice(0, 4).map(x => x.p), n = list.length;
    return { text: missed ? `I couldn't match all of that, but here are some ${cat.toLowerCase()}.` : n === 1 ? 'I found this one:' : `I found ${n}. ${n > 4 ? 'Here are 4 to start:' : 'Take a look:'}`, ids: show.map(p => p.id), chips: n > 4 ? [{ t: 'See them all', href: base + '/shop' + (cat ? '#' + cat.toLowerCase().replace(/[^a-z0-9]+/g, '-') : '') }] : [] };
  }
  function ship(t) {
    const a = D.areas.filter(x => words(x.name).some(w => w.length > 3 && !/other|towns?|zimbabwe/.test(w) && words(t).some(k => near(k, w)))), l = a.length ? a : D.areas;
    if (!l.length) return { text: 'The shop confirms the delivery fee when you order.', chips: CONTACT() };
    return { text: l.map(x => `${x.name}: ${x.fee}${x.eta ? ` (${x.eta})` : ''}`).join('\n') + `\n\n${D.weight ? D.weight + ' ' : ''}You see the exact fee at checkout, after you pick your area.${D.estimate ? ' Fees are estimates until the shop confirms them.' : ''}` };
  }
  function answer(raw) {
    const t = raw.toLowerCase().trim(), ks = keys(raw), human = (text, miss) => ({ text: text + (CONTACT().length ? ' You can ask the shop directly.' : D.email ? ` You can email ${D.email}.` : ''), chips: [...CONTACT(), ...(miss ? START().slice(1, 3) : [])], miss });
    // Answers the shop wrote come first.
    let best = null; for (const f of D.faqs) for (const q of f.q) { const n = match(q, raw); if (n >= .58 && (!best || n > best.s)) best = { s: n, a: f.a } } if (best) return { text: best.a };
    if (/^(hi|hello|hey|hie|heyy*|yo|good (morning|afternoon|evening|day)|mhoro\w*|makadii|makadini|maswera\w*|mangwanani|masikati|salibonani|sawubona)\b/.test(t) && ks.length < 4 && !/\d/.test(t)) return { text: `Hello! I'm ${D.name}. Ask me about products, prices or delivery.`, chips: START() };
    if (/\b(thanks?|thank you|thx|ndatenda|maita|tatenda|siyabonga)\b/.test(t)) return { text: "You're welcome! Enjoy your shopping." };
    if (/\b(bye|goodbye|see you)\b/.test(t)) return { text: 'Bye for now. Come back any time.' };
    if (/\b(robot|bot|human|real person|are you ai)\b/.test(t) && !/(talk|speak|chat)/.test(t)) return { text: `I'm ${D.name}, an automatic helper. For a person, contact the shop.`, chips: CONTACT() };
    if (/track|where.*(order|parcel|package)|(order|parcel).*(status|arrive|coming)|my order/.test(t)) { const o = orders(); return o.length ? { text: 'Here are the orders placed on this device. Open one to see its progress.', chips: o.slice(0, 4).map(x => ({ t: `${x.n}, ${x.t}`, href: x.u })) } : human("I can't see an order on this device. Open the order link from when you placed it to see its progress.") }
    if (/return|refund|exchange/.test(t) && D.returns) return { text: 'You can read the shop\'s return policy here.', chips: [{ t: 'Return policy', href: base + '/policy/returns' }, ...CONTACT()] };
    if (/privacy|my (data|details)/.test(t)) return { text: 'Here is how the shop uses your details.', chips: [{ t: 'Privacy policy', href: base + '/policy/privacy' }] };
    if (/return|refund|exchange|warrant|guarantee|genuine|original|authentic|fake|waterproof|water resistant|battery|repair|broken|damaged/.test(t)) return human("I don't have a confirmed answer for that, and I don't want to guess.", true);
    if (/\b(open|close|closing|closed|hours|opening|time do you)\b/.test(t)) return { text: `${D.hours.now}. ${D.hours.days ? `The shop is open ${D.hours.days}, ${D.hours.time}.` : ''} You can order here at any time.` };
    if (/deliver|shipping|ship\b|courier|transport|postage/.test(t) || D.areas.some(a => t === a.name.toLowerCase())) return ship(t);
    if (/\b(pay|payment|payments|ecocash|cash|card|visa|mastercard|innbucks|swipe|zipit)\b/.test(t)) return { text: D.pays.length ? `You can pay with ${D.pays.join(', ')}. You choose at checkout.` : 'You pay nothing on the website. The shop contacts you after you order and arranges payment.' };
    if (/\b(account|sign up|signup|register|log ?in|password)\b/.test(t)) return { text: 'You can log in or create an account here. You can also order without one.', chips: [{ t: 'Your account', href: base + '/account' }] };
    if (/how.*(order|buy)|place an order|checkout/.test(t)) return { text: 'Add pieces to your bag, open the bag, then tap "Go to checkout". Enter your address, check the total and place the order. You don\'t need an account.', chips: [{ t: 'Browse the shop', href: base + '/shop' }] };
    if (/\b(talk|speak|contact|whatsapp|instagram|phone|call|person|human|agent|number|email|located|location|address)\b/.test(t)) return CONTACT().length || D.email ? { text: `You can reach the shop here. ${D.hours.now}.${D.email ? ` Email: ${D.email}` : ''}`, chips: [...CONTACT(), ...(D.wa && D.ig ? [{ t: 'Message on Instagram', href: 'https://ig.me/m/' + D.ig }] : [])] } : human("The shop hasn't added its contact details here yet. If you place an order, they contact you.", true);
    return pick(t) || human("I'm not sure about that one.", true);
  }

  /* ---------- Drawing ---------- */
  const item = id => { const p = D.products.find(x => x.id === id); return p ? `<div class="find"><figure class="${p.cut ? 'cut' : ''}" style="--t:${esc(p.tint)}"><img src="${esc(p.img)}" alt=""></figure><a href="${esc(p.url)}">${esc(p.name)}<small>${p.out ? 'Sold out' : money(p.price)}</small></a>${p.out ? '' : `<button type="button" class="round" ${p.opt ? `data-go="${esc(p.url)}"` : `data-add="${p.id}"`} aria-label="Add ${esc(p.name)} to bag"><svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></button>`}</div>` : '' };
  const chip = c => c.wa ? `<a href="https://wa.me/${esc(D.wa)}?text=${encodeURIComponent(`Hello ${D.shop}, I have a question: ${last}`)}" target="_blank" rel="noopener">${esc(c.t)}</a>` : c.href ? `<a href="${esc(c.href)}"${/^https/.test(c.href) ? ' target="_blank" rel="noopener"' : ''}>${esc(c.t)}</a>` : `<button type="button" data-chip>${esc(c.t)}</button>`;
  function put(m, fresh) {
    if (m.me) last = m.me; log.querySelectorAll('.chips').forEach(x => fresh && x.remove());
    log.insertAdjacentHTML('beforeend', m.me ? `<p class="say me${fresh ? ' new' : ''}">${esc(m.me)}</p>` : `<p class="say${fresh ? ' new' : ''}">${esc(m.text)}</p>${m.ids?.length ? `<div class="finds">${m.ids.map(item).join('')}</div>` : ''}${m.chips?.length && (fresh || m === talk.at(-1)) ? `<div class="chips">${m.chips.map(chip).join('')}</div>` : ''}`);
    const mine = [...log.querySelectorAll('.say')].at(-1); log.scrollTo({ top: m.me ? log.scrollHeight : Math.max(0, mine.offsetTop - log.offsetTop - 70), behavior: fresh && !calm ? 'smooth' : 'auto' });
  }
  const keep = m => { talk.push(m); talk = talk.slice(-40); mem.set('talk', talk); put(m, true) };
  function ask(q) {
    q = q.trim(); if (!q || !D) return; keep({ me: q }); const { miss, ...r } = answer(q);
    if (miss) fetch(base + '/api/ask', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': body.dataset.csrf }, body: JSON.stringify({ q }) }).catch(() => {});
    log.insertAdjacentHTML('beforeend', '<div class="say dots" aria-hidden="true"><i></i><i></i><i></i></div>'); log.scrollTop = log.scrollHeight;
    setTimeout(() => { log.querySelector('.dots')?.remove(); keep(r) }, calm ? 0 : 550);
  }
  async function open() {
    hey.hidden = true; mem.set('hey', 1); if (!box.open) { box.showModal(); body.classList.add('locked') } if (D) return;
    log.innerHTML = '<div class="say dots"><i></i><i></i><i></i></div>';
    try { D = await (await fetch(base + '/api/bot')).json() } catch { log.innerHTML = '<p class="say">I can\'t connect right now. Check your internet, then close this chat and open it again.</p>'; return }
    log.innerHTML = ''; if (talk.length) talk.forEach(m => put(m)); else keep({ text: `Hi, I'm ${D.name}! I can help you find something, or answer questions about delivery and orders.`, chips: START() });
  }
  const close = () => { if (!box.open || box.classList.contains('bye')) return; box.classList.add('bye'); setTimeout(() => { box.classList.remove('bye'); box.close(); body.classList.remove('locked') }, calm ? 0 : 230) };
  box.addEventListener('cancel', e => { e.preventDefault(); close() });
  form.addEventListener('submit', e => { e.preventDefault(); const i = form.elements.q; ask(i.value); i.value = '' });
  document.addEventListener('click', e => {
    const t = e.target; let b;
    if (t.closest('[data-bot]')) return open(); if (t.closest('[data-botx]') || t === box) return close();
    if (t.closest('[data-heyx]')) { hey.hidden = true; return mem.set('hey', 1) }
    if (b = t.closest('#bot [data-chip]')) return ask(b.textContent);
    if (b = t.closest('#bot [data-add]')) { const p = D.products.find(x => x.id === +b.dataset.add); keep({ text: `${p.name} is in your bag.`, chips: [{ t: 'Go to checkout', href: base + '/checkout' }, { t: 'Delivery fees' }] }) }
  });
  // Eyes glance toward the pointer.
  const eyes = $('.bot .eyes'); if (!calm) addEventListener('pointermove', e => { const r = $('.bot').getBoundingClientRect(), x = e.clientX - r.left - r.width / 2, y = e.clientY - r.top - r.height / 2, d = Math.hypot(x, y) || 1; eyes.style.translate = `${x / d * 2.4}px ${y / d * 2}px` }, { passive: true });
  if (!mem.get('hey')) setTimeout(() => { if (!box.open && !document.querySelector('dialog[open]')) { hey.hidden = false; mem.set('hey', 1); setTimeout(() => hey.hidden = true, 7000) } }, 5000);
})();
