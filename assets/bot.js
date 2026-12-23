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
  const STOP = new Set('a an the is are do does did you your i me my we can could would will to of for in on at and or it this that have has got any some with please what which how much many want need looking look show find buy get like there about u am im ive where please kindly hi hello nice really very guys maybe also tell so more was were be been say see just only searching wanting after r ur one'.split(' '));
  const SAME = { shades: 'sunglasses', glasses: 'sunglasses', sunglass: 'sunglasses', spectacles: 'sunglasses', specs: 'sunglasses', handbag: 'bags', purse: 'bags', bag: 'bags', watch: 'watches', wristwatch: 'watches', shirt: 'clothes', dress: 'clothes', clothing: 'clothes', clothe: 'clothes', classy: 'classic', elegant: 'classic', formal: 'classic', smart: 'classic', dressy: 'classic', official: 'classic', decent: 'classic', corporate: 'office', work: 'office', sport: 'sporty', sports: 'sporty', athletic: 'sporty', active: 'sporty', running: 'sporty', rugged: 'outdoor', hiking: 'outdoor', camping: 'outdoor', bush: 'outdoor', flashy: 'bold', loud: 'bold', colourful: 'bold', colorful: 'bold', plain: 'simple', minimal: 'simple', clean: 'simple', luxurious: 'luxury', fancy: 'luxury', rich: 'luxury', expensive: 'luxury', vintage: 'retro', oldschool: 'retro', casual: 'everyday', daily: 'everyday', wedding: 'weddings', party: 'parties', parties: 'parties', tech: 'gadgets', techy: 'gadgets', gadget: 'gadgets', modern: 'modern', trendy: 'modern', stylish: 'classic', dumbbell: 'gym', dumbbells: 'gym', weights: 'gym', treadmill: 'gym', golden: 'gold', colour: 'color' };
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
    ['bulk', /\b(whole ?sale\w*|bulk|resell\w*|in quantity|many pieces|\d+ (pieces|pcs|units))\b/], ['custom', /\b(engrav\w*|custom\w*|personali[sz]\w*)\b/], ['wrap', /\b(gift ?wrap\w*|wrap\w*|gift box|packag(e|ed|ing) as a gift)\b/], ['size', /\b(size|sizes|sizing|measure\w*|fit|fits|adjust\w*)\b/], ['jobs', /\b(job|jobs|vacanc\w*|hiring|employ\w*)\b/], ['off', /\b(discount\w*|promo\w*|special offer\w*|on sale|sale)\b/]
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
  const CONTACT = () => [{ t: 'Carry on here', talk: 1 }, ...(D.wa ? [{ t: 'Continue on WhatsApp', wa: 1 }] : D.ig ? [{ t: 'Message on Instagram', href: 'https://ig.me/m/' + D.ig }] : [])];
  const NOW = () => D.hours.open ? `${D.hours.now}.` : `The shop is closed now. ${D.hours.now}.`;
  const PERSON = lead => ({ text: `${lead} I can hand you over to a person. ${D.wa ? 'Do you want to carry on in this chat, or on WhatsApp?' : D.ig ? 'Do you want to carry on in this chat, or on Instagram?' : 'Do you want to carry on in this chat?'}`, chips: CONTACT() });
  let want = '';

  /* Places, so "do you deliver to my area" gets a real answer from the shop's own delivery fees. */
  const SUBURBS = 'avondale borrowdale mbare highfield|highfields glen-view budiriro mabelreign mount-pleasant|mt-pleasant hatfield waterfalls greendale highlands kuwadzana warren-park dzivarasekwa|dz msasa eastlea milton-park belvedere marlborough westgate greencroft chisipite sunningdale glen-norah kambuzuma mufakose tafara mabvuku hatcliffe arcadia braeside southerton graniteside newlands gunhill tynwald ashdown-park bluff-hill|bluffhill pomona vainona glen-lorne umwinsidale rugare lochinvar westlea madokero aspindale crowborough epworth'.split(' ');
  const TOWNS = 'bulawayo|byo mutare gweru kwekwe kadoma masvingo chinhoyi norton marondera ruwa chegutu bindura beitbridge redcliff victoria-falls|vic-falls hwange rusape chiredzi kariba karoi chipinge gokwe shurugwi zvishavane plumtree chitungwiza|chi-town|chitown gwanda domboshava murewa|murehwa mutoko nyanga chivhu triangle mvurwi mazowe mhondoro seke goromonzi buhera gutu lupane'.split(' ');
  const ABROAD = /\b(uk|england|london|usa|america|canada|australia|south africa|sa|joburg|johannesburg|cape town|pretoria|botswana|gaborone|zambia|lusaka|mozambique|malawi|namibia|dubai|ireland|abroad|overseas|international\w*|diaspora)\b/;
  const CAPS = s => s.replace(/(^|\s)\S/g, c => c.toUpperCase());
  function place(t) {
    const flat = ' ' + words(t).join(' ') + ' ', has = o => o.split('|').some(x => flat.includes(' ' + x.replace(/-/g, ' ') + ' ')) || (o.indexOf('-') < 0 && o.length > 6 && words(t).some(w => near(w, o.split('|')[0]))), name = o => CAPS(o.split('|')[0].replace(/-/g, ' '));
    const own = D.areas.filter(a => words(a.name).some(w => w.length > 2 && !/^(other|towns?|zimbabwe|suburbs?|areas?|all|the|and|city|around|greater)$/.test(w) && words(t).some(k => near(k, w)))), other = D.areas.filter(a => /other|towns|zimbabwe|country|nation|everywhere|anywhere/i.test(a.name));
    const sub = SUBURBS.find(has), town = TOWNS.find(has);
    if (own.length && !(sub && own.every(a => /^harare/i.test(a.name)))) return { l: own, n: '' };
    if (sub) { const s = D.areas.filter(a => /suburb/i.test(a.name)), h = D.areas.filter(a => /harare/i.test(a.name)); return { l: s.length ? s : h.length ? h : other, n: name(sub) } }
    if (town) return { l: other, n: name(town) };
    return ABROAD.test(t) ? { abroad: 1 } : null;
  }
  const areaList = () => { const n = D.areas.map(a => a.name.replace(/^Other/, 'other')); return n.length > 1 ? n.slice(0, -1).join(', ') + ' and ' + n.at(-1) : n[0] };
  const fees = l => l.map(x => `${x.name}: ${x.fee}${x.eta ? ` (${x.eta})` : ''}`).join('\n');
  const small = () => `${D.weight ? D.weight + ' ' : ''}You see the exact fee at checkout.${D.estimate ? ' Fees are estimates until the shop confirms them.' : ''}`;
  const START = () => [{ t: 'Help me pick a gift' }, { t: 'Watches under $30' }, { t: 'Delivery fees' }, { t: 'Are you open?' }];

  function pick(t) {
    t = t.replace(/smart\s+watch/g, 'smartwatch').replace(/sun\s+glasses/g, 'sunglasses');
    const ws = words(t), nums = (t.match(/\d+(\.\d+)?/g) || []).map(Number); let lo = 0, hi = Infinity, asked = false;
    if (/between|\d\s*(-|to)\s*\$?\d/.test(t) && nums.length > 1) { [lo, hi] = [Math.min(nums[0], nums[1]), Math.max(nums[0], nums[1])]; asked = true }
    else if (/\b(over|above|more than|at least)\b/.test(t) && nums.length) { lo = nums[0]; asked = true }
    else if (nums.length && /\$|under|below|less|max|budget|up to|usd|dollar|within|cheaper/.test(t)) { hi = nums[0]; asked = true }
    const cheap = /cheap|lowest|affordable/.test(t), top = /expensive|premium|best quality|highest/.test(t), gift = /gift|present\b|birthday|christmas|anniversary|\bfor (my|a|the|her|him)\b.{0,12}\b(wife|husband|girlfriend|boyfriend|mom|mum|mother|dad|father|sister|brother|friend|boss|daughter|son|fianc\w*|lady|man|woman)\b/.test(t), all = /everything|all (your )?(products|items|stock)|what (do )?you (sell|have)|catalog/.test(t);
    const ks = keys(t).map(w => SAME[w] || w).filter(w => !/^(cheap\w*|most|least|lowest|affordable|expensive|premium|gift\w*|present|birthday|christmas|anniversary|under|below|less|than|max|budget|over|above|between|up|usd|dollars?|price\w*|cost\w*|marii|something|anything|things?|stuff|good|nice|best|one|ones|his|her|him|wife|husband|girlfriend|boyfriend|mom|mum|mother|dad|father|sister|brother|friend|boss|daughter|son|fianc\w*|lady|man|woman|help|pick|choose|sell|everything|all|products?|items?|new|stock|available)$/.test(w));
    const cat = D.cats.find(c => { const first = c.toLowerCase().split(' ')[0]; return ks.some(k => near(stem(k), stem(first))) });
    const rest = ks.filter(k => !cat || !near(stem(k), stem(cat.toLowerCase().split(' ')[0])));
    let list = D.products.filter(p => p.price >= lo && p.price <= hi && (!cat || p.cat === cat)).map(p => { const n = words(p.name + ' ' + p.cat), d = words(p.desc), u = words(p.suits || '').map(w => SAME[w] || w); return { p, c: rest.filter(k => [...n, ...u, ...d].some(w => near(stem(k), stem(w)))).length, s: rest.reduce((a, k) => a + (n.some(w => near(stem(k), stem(w))) ? 3 : u.some(w => near(stem(k), stem(w))) ? 2 : d.some(w => near(stem(k), stem(w))) ? 1 : 0), 0) } });
    const hit = list.some(x => x.s > 0);
    if (!(cat || asked || cheap || top || gift || all || hit)) return null;
    if (cat && !D.products.some(p => p.cat === cat)) return { text: `${cat}: coming soon. Nothing is in the shop yet, but here is what we have now.`, chips: D.cats.filter(c => D.products.some(p => p.cat === c)).map(c => ({ t: c })) };
    if (hit) { const m = Math.max(...list.map(x => x.s)); list = list.filter(x => x.s >= Math.max(1, m - 1)) } else if (rest.length && !asked && !cheap && !top && !gift && !cat && !all) return null;
    const missed = rest.length && !hit && cat;
    list.sort((a, b) => a.p.out - b.p.out || b.s - a.s || (cheap ? a.p.price - b.p.price : top || hi < Infinity ? b.p.price - a.p.price : 0));
    if (!list.length) { const c = D.products.filter(p => !p.out && (!cat || p.cat === cat)).sort((a, b) => a.price - b.price); return { text: `Nothing ${cat ? 'in ' + cat.toLowerCase() + ' ' : ''}fits that price. The closest I have:`, ids: (lo && hi === Infinity ? c.reverse() : c).slice(0, 2).map(p => p.id) } }
    if (gift && !asked && !cat && !hit) return { text: 'Happy to help. What would you like to spend?', chips: [{ t: 'Gifts under $10' }, { t: 'Gifts under $25' }, { t: 'Gifts under $40' }] };
    if (hit && rest.length > 1 && Math.max(...list.map(x => x.c)) < rest.length * .6) return { ...PERSON('I couldn\'t find exactly that. This is the closest I have.'), ids: list.slice(0, 2).map(x => x.p.id), miss: true };
    const show = list.slice(0, 4).map(x => x.p), n = list.length, why = !asked && hit && show[0].suits && rest.some(k => words(show[0].suits).some(w => near(stem(SAME[w] || w), stem(k)))) ? `\n\nI'd start with the ${show[0].name}. It's good for ${show[0].suits}.` : '';
    return { text: (missed ? `I couldn't match all of that, but here are some ${cat.toLowerCase()}.` : n === 1 ? 'I found this one:' : `I found ${n}. ${n > 4 ? 'Here are 4 to start:' : 'Take a look:'}`) + why, ids: show.map(p => p.id), chips: n > 4 ? [{ t: 'See them all', href: base + '/shop' + (cat ? '#' + cat.toLowerCase().replace(/[^a-z0-9]+/g, '-') : '') }] : [] };
  }
  function ship(t) {
    want = ''; if (!D.areas.length) return PERSON('The shop confirms the delivery fee when you order.');
    const p = place(t);
    if (p && p.abroad) return PERSON(`Our delivery areas are in Zimbabwe: ${areaList()}. If you're paying from abroad for someone at home, use their address at checkout.`);
    if (p && p.l.length) return { text: `Yes, we deliver ${p.n ? `to ${p.n}` : 'there'}.\n${fees(p.l)}\n\n${small()}`, chips: [{ t: 'How do I order?' }] };
    if (p) return PERSON(`${p.n} isn't on our delivery list yet. We deliver to:\n${fees(D.areas)}\n\n`);
    if (/\b(how much|fees?|cost|price|charge\w*|rates?|areas?|where do you)\b/.test(t) && !/\bmy\b/.test(t)) return { text: `${fees(D.areas)}\n\n${small()}` };
    want = 'area'; return { text: `Yes, we deliver to ${areaList()}. Which area or town are you in?`, chips: D.areas.slice(0, 5).filter(a => !/other/i.test(a.name)).map(a => ({ t: a.name })) };
  }
  // Things people often ask a shop like this for, with common misspellings. Once the shop adds one, the normal search finds it.
  const GOODS = [
    ['necklaces', /\b(neck ?lac\w*|neck ?les+\w*|neck ?lase?s?|neck chains?|chains?|pendants?|chokers?)\b/], ['earrings', /\b(ear ?rings?|earing\w*|studs|hoops)\b/], ['bracelets', /\b(brac\w*l[ei]t+e?s?|braslet\w*|bangles?|wristbands?)\b/], ['anklets', /\b(anklets?|ankle chains?)\b/],
    ['rings', /\b(rings|(engagement|wedding|gold|silver|diamond) ring|a ring|ring (size|sizes))\b/], ['jewellery sets', /\b(jewel\w* sets?)\b/], ['wallets', /\b(wallets?|walets?|card ?holders?)\b/], ['belts', /\b(belts?)\b/], ['perfume', /\b(perfumes?|parfum\w*|colognes?|fragrances?|body sprays?)\b/],
    ['shoes', /\b(shoes?|sneakers?|heels|sandals?|boots?|slides|tackies)\b/], ['hats', /\b(hats?|caps?|beanies?)\b/], ['phones', /\b(cell ?phones?|smart ?phones?|iphones?|phones)\b/], ['earphones', /\b(ear ?phones?|ear ?buds?|ear ?pods?|air ?pods?|head ?phones?)\b/], ['wall clocks', /\b(clocks?)\b/], ['backpacks', /\b(back ?packs?|satchels?|suitcases?)\b/]
  ];
  const list = l => l.length > 1 ? l.slice(0, -1).join(', ') + ' and ' + l.at(-1) : l[0] || '';
  const stocked = () => D.cats.filter(c => D.products.some(p => p.cat === c && !p.out));
  const none = what => { const c = stocked(), a = PERSON(`We don't have ${what} in the shop right now.${c.length ? ` We have ${list(c.map(x => x.toLowerCase()))}.` : ''}`); return { ...a, chips: [...c.slice(0, 4).map(x => ({ t: x })), ...a.chips], miss: true } };
  const goods = t => { const g = GOODS.find(([, re]) => re.test(t)); return g && !D.products.some(p => g[1].test((p.name + ' ' + p.cat).toLowerCase())) ? none(g[0]) : null };
  // A product the question names, even roughly.
  function named(t, loose) {
    const common = /^(watch|watches|sunglasses|bags?|sunglass|glasses|mini|digital|sport|smart)$/, weak = /^(gold|silver|black|white|green|pink|blue|brown|oval|steel|rose|clear|case|two|tone|dress|time|dual|half|rim|fade|bar|oversized|clear-case)$/, cat = D.cats.find(c => words(t).some(w => near(stem(SAME[w] || w), stem(c.toLowerCase().split(' ')[0])))), ws = words(t).map(w => SAME[w] === 'sunglasses' || SAME[w] === 'watches' ? SAME[w] : w), sc = D.products.map(p => { const n = words(p.name).filter(w => w.length > 2 && !common.test(w)), m = n.filter(w => ws.some(k => near(stem(k), stem(w)))), h = m.length; return { p, h: cat && p.cat !== cat || (m.every(w => weak.test(w)) && h < n.length) ? 0 : h, s: h / (n.length || 1) } }).sort((a, b) => b.h - a.h || b.s - a.s);
    const [a, z] = sc; if (!a || !a.h || (z && z.h === a.h && z.s === a.s)) return null; return a.s >= .5 || a.h > 1 || (loose && !(z && z.h === a.h)) ? a.p : null;
  }
  function tell(p) {
    return { text: `${p.desc}${p.suits ? `\n\nGood for ${p.suits}.` : ''}\n\n${p.out ? "It's sold out right now." : `It costs ${money(p.price)}${p.left ? ` and there ${p.left === 1 ? 'is only 1' : `are only ${p.left}`} left` : ' and you can order it now'}.`}`, ids: [p.id], chips: [{ t: 'See all the photos', href: p.url }, { t: 'Delivery fees' }] };
  }
  function bulk(t) {
    if (!D.ws) return { ...PERSON("I don't have wholesale prices yet, but the shop can tell you."), miss: true };
    const p = named(t, true), one = x => `${x.name}: ${money(x.ws)} each, normally ${money(x.price)}`, l = p && p.ws ? [p] : D.products.filter(x => x.ws && !x.out);
    return { text: `Yes, we sell wholesale from ${D.ws.min} pieces.${l.length ? '\n\n' + l.slice(0, 4).map(one).join('\n') + (l.length > 4 ? `\n\nAsk me about any other product for its price.` : '') : ''}${D.ws.note ? '\n\n' + D.ws.note : ''}\n\nTo place a wholesale order, talk to the shop.`, chips: CONTACT() };
  }
  function answer(raw) {
    const t = raw.toLowerCase().trim(), ks = keys(raw), human = (text, miss) => ({ ...PERSON(text), miss }), ideas = sense(raw).ideas;
    // Answers the shop wrote come first.
    let best = null; for (const f of D.faqs) for (const q of f.q) { const n = match(q, raw); if (n >= .58 && (!best || n > best.s)) best = { s: n, a: f.a } } if (best) { want = ''; return { text: best.a } }
    if (want === 'area') { want = ''; const p = place(t); if (p) return ship(t); if (words(t).length < 5 && !ideas.length && !pick(t)) return PERSON(`I don't know "${raw.trim().slice(0, 40)}". These are our delivery areas:\n${fees(D.areas)}\n\nPick the closest one at checkout.`) }
    const greet = /^(hi|hello|hey|hie|heyy*|yo|good (morning|afternoon|evening|day)|mhoro\w*|makadii|makadini|maswera\w*|mangwanani|masikati|salibonani|sawubona)\b/; if (greet.test(t) && !keys(t.replace(greet, ' ')).filter(k => k !== D.name.toLowerCase()).length) return { text: `Hello! I'm ${D.name}. Ask me about products, prices or delivery.`, chips: START() };
    if (/\b(thanks?|thank you|thx|ndatenda|maita|tatenda|siyabonga)\b/.test(t)) return { text: "You're welcome! Enjoy your shopping." };
    if (/\b(bye|goodbye|see you)\b/.test(t)) return { text: 'Bye for now. Come back any time.' };
    if (/\b(robot|bot|human|real person|are you ai)\b/.test(t) && !/(talk|speak|chat)/.test(t)) return PERSON(`I'm ${D.name}, an automatic helper.`);
    if (/track|where.*(order|parcel|package)|(order|parcel).*(status|arrive|coming)|my order/.test(t)) { const o = orders(); return o.length ? { text: 'Here are the orders placed on this device. Open one to see its progress.', chips: o.slice(0, 4).map(x => ({ t: `${x.n}, ${x.t}`, href: x.u })) } : human("I can't see an order on this device. Open the order link from when you placed it to see its progress.") }
    if (/return|refund|exchange/.test(t) && D.returns) return { text: 'You can read the shop\'s return policy here.', chips: [{ t: 'Return policy', href: base + '/policy/returns' }, ...CONTACT()] };
    if (/privacy|my (data|details)/.test(t)) return { text: 'Here is how the shop uses your details.', chips: [{ t: 'Privacy policy', href: base + '/policy/privacy' }] };
    if (/return|refund|exchange|warrant|guarantee|genuine|original|authentic|fake|waterproof|water resistant|battery|repair|broken|damaged/.test(t)) return human("I don't have a confirmed answer for that, and I don't want to guess.", true);
    if (/\b(open|close|closing|closed|hours|opening|time do you)\b/.test(t)) return { text: `${NOW()} ${D.hours.days ? `The shop is open ${D.hours.days}, ${D.hours.time}.` : ''} You can order here at any time.` };
    if (ideas.includes('bulk')) return bulk(t);
    if (/deliver|shipping|ship\b|courier|transport|postage/.test(t) || /\b(come|bring|send|get)\b.*\b(it|them|this)?\b.*\b(to|in|at)\b.*\b(my|me)\b/.test(t) || D.areas.some(a => t === a.name.toLowerCase()) || (words(t).length < 4 && place(t) && !place(t).abroad)) return ship(t);
    if (/\b(pay|payment|payments|ecocash|cash|card|visa|mastercard|innbucks|swipe|zipit)\b/.test(t)) return { text: D.pays.length ? `You can pay with ${D.pays.join(', ')}. You choose at checkout.` : 'You pay nothing on the website. The shop contacts you after you order and arranges payment.' };
    if (/\b(account|sign up|signup|register|log ?in|password)\b/.test(t)) return { text: 'You can log in or create an account here. You can also order without one.', chips: [{ t: 'Your account', href: base + '/account' }] };
    if (ideas.includes('terms')) return human("I don't have a confirmed answer on paying in parts.", true);
    if (!/\bstraps?\b/.test(t)) { const g = goods(t); if (g) return g }
    { const p = named(t, /\b(about|tell|detail\w*|describe|info\w*|spec\w*|feature\w*|how much|price|cost|available|in stock|do you have|have you got)\b/.test(t)); if (p && !/how.*(order|buy)/.test(t)) return tell(p) }
    if (/how.*(order|buy)|place an order|checkout/.test(t)) return { text: 'Add pieces to your bag, open the bag, then tap "Go to checkout". Enter your address, check the total and place the order. You don\'t need an account.', chips: [{ t: 'Browse the shop', href: base + '/shop' }] };
    if (!/\b(my|e-?mail|web|website|person|someone|human|talk|speak)\b/.test(t) && (/\b(located|location|address|directions|physical shop)\b/.test(t) || (ideas.includes('place') && !sense(raw).more.length))) return D.addr ? { text: `You can find us at ${D.addr}\n\n${NOW()}${D.hours.days ? ` We're open ${D.hours.days}, ${D.hours.time}.` : ''}`, chips: [{ t: 'Open in Maps', href: 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(D.addr) }, { t: 'Do you deliver?' }] } : human(`I don't have the shop's address yet.${D.areas.length ? ` You can order here, and we deliver to ${areaList()}.` : ' You can order here at any time.'}`, true);
    if (/\b(talk|speak|contact|whatsapp|instagram|phone|call|person|human|agent|someone|number|email|manager|owner)\b/.test(t)) return PERSON(`${NOW()}${D.email ? ` You can email ${D.email}.` : ''}`);
    const found = pick(t); if (found) return found;
    const x = sense(raw), what = x.more.join(' '); if (!x.ideas.length && what && x.more.length < 4 && /\b(do you|have you|you guys|u) (have|sell|stock|got|do)\b|\b(looking for|i want|i need|any)\b/.test(t)) return none(`"${what.slice(0, 40)}"`);
    return human("Sorry, I don't understand your question yet.", true);
  }

  /* ---------- Drawing ---------- */
  const item = id => { const p = D.products.find(x => x.id === id); return p ? `<div class="find"><figure class="${p.cut ? 'cut' : ''}" style="--t:${esc(p.tint)}"><img src="${esc(p.img)}" alt=""></figure><a href="${esc(p.url)}">${esc(p.name)}<small>${p.out ? 'Sold out' : money(p.price)}</small></a>${p.out ? '' : `<button type="button" class="round" ${p.opt ? `data-go="${esc(p.url)}"` : `data-add="${p.id}"`} aria-label="Add ${esc(p.name)} to bag"><svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></button>`}</div>` : '' };
  const chip = c => c.talk ? `<button type="button" class="main" data-talk>${esc(c.t)}</button>` : c.leave ? `<button type="button" data-leave>${esc(c.t)}</button>` : c.wa ? `<a href="https://wa.me/${esc(D.wa)}?text=${encodeURIComponent(`Hello ${D.shop}, I have a question: ${last}`)}" target="_blank" rel="noopener">${esc(c.t)}</a>` : c.href ? `<a href="${esc(c.href)}"${/^https/.test(c.href) ? ' target="_blank" rel="noopener"' : ''}>${esc(c.t)}</a>` : `<button type="button" data-chip>${esc(c.t)}</button>`;
  function put(m, fresh) {
    if (m.me) last = m.me; log.querySelectorAll('.chips').forEach(x => fresh && x.remove());
    log.insertAdjacentHTML('beforeend', m.me ? `<p class="say me${fresh ? ' new' : ''}">${esc(m.me)}</p>` : `<p class="say${m.shop ? ' shop' : ''}${fresh ? ' new' : ''}">${m.shop ? '<small>The shop</small>' : ''}${esc(m.text)}</p>${m.ids?.length ? `<div class="finds">${m.ids.map(item).join('')}</div>` : ''}${m.chips?.length && (fresh || m === talk.at(-1)) ? `<div class="chips">${m.chips.map(chip).join('')}</div>` : ''}`);
    const mine = [...log.querySelectorAll('.say')].at(-1); log.scrollTo({ top: m.me ? log.scrollHeight : Math.max(0, mine.offsetTop - log.offsetTop - 70), behavior: fresh && !calm ? 'smooth' : 'auto' });
  }
  const keep = m => { talk.push(m); talk = talk.slice(-40); mem.set('talk', talk); put(m, true) };
  /* ---------- Talking to the shop ---------- */
  const store = { get() { try { return JSON.parse(localStorage.getItem('sj-chat')) } catch { return null } }, set(v) { try { v ? localStorage.setItem('sj-chat', JSON.stringify(v)) : localStorage.removeItem('sj-chat') } catch {} } };
  let chat = store.get(), timer;
  const call = async d => { const r = await fetch(base + '/api/chat', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': body.dataset.csrf }, body: JSON.stringify(d) }); const j = await r.json(); if (j.gone) { chat = null; store.set(null); sub() } if (!r.ok) throw new Error(j.error || 'That did not send. Try again.'); return j };
  const sub = () => { const s = $('[data-botsub]'); if (s) s.textContent = chat ? 'You are talking to the shop' : 'Automatic shop helper'; form.elements.q.placeholder = chat ? 'Message the shop' : 'Ask about products or delivery' };
  async function poll() {
    clearTimeout(timer); if (!chat) return;
    if (!document.hidden) try { const j = await call({ do: 'poll', token: chat.token, after: chat.last }); for (const m of j.list) { chat.last = +m.id; if (m.who === 'shop') { keep({ text: m.text, shop: 1 }); if (!box.open) { hey.hidden = false; hey.firstElementChild.textContent = 'The shop replied to you' } } } store.set(chat) } catch {}
    timer = setTimeout(poll, box.open ? 4000 : 15000);
  }
  function lead() {
    log.querySelectorAll('.chips,.lead-in').forEach(x => x.remove());
    log.insertAdjacentHTML('beforeend', `<form class="lead-in new" data-lead><b>Who should the shop reply to?</b><input name="name" placeholder="Your name" aria-label="Your name" autocomplete="name" maxlength="80" required><input name="phone" type="tel" placeholder="Phone or WhatsApp number" aria-label="Phone or WhatsApp number" autocomplete="tel" maxlength="40" required><p role="alert" hidden></p><button class="btn">Start the chat</button></form>`); log.scrollTop = log.scrollHeight; $('[data-lead] input').focus();
  }
  log.addEventListener('submit', async e => {
    e.preventDefault(); const f = e.target, b = $('button', f), er = $('p', f); b.disabled = true;
    try {
      const j = await call({ do: 'start', name: f.elements.name.value, phone: f.elements.phone.value, topic: last, log: talk.slice(-12).map(m => ({ me: !!m.me, text: m.me || m.text })) });
      chat = { token: j.token, last: j.last }; store.set(chat); const n = f.elements.name.value.trim().split(' ')[0]; f.remove(); sub();
      keep({ text: `Thanks, ${n}. The shop has your messages. ${D.hours.open ? 'Type here and wait for their reply.' : `${D.hours.now}, so they will reply when they're back.`} You can close this chat and come back to it on this device.`, chips: [...(D.wa ? [{ t: 'Continue on WhatsApp', wa: 1 }] : []), { t: `Back to ${D.name}`, leave: 1 }] }); poll();
    } catch (x) { er.textContent = x.message; er.hidden = false; b.disabled = false }
  });
  async function tellShop(q) { keep({ me: q }); try { await call({ do: 'send', token: chat.token, text: q }) } catch (x) { keep({ text: x.message }) } }
  function ask(q) {
    q = q.trim(); if (!q || !D) return; if (chat) return tellShop(q); keep({ me: q }); const { miss, ...r } = answer(q);
    if (miss) fetch(base + '/api/ask', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': body.dataset.csrf }, body: JSON.stringify({ q }) }).catch(() => {});
    log.insertAdjacentHTML('beforeend', '<div class="say dots" aria-hidden="true"><i></i><i></i><i></i></div>'); log.scrollTop = log.scrollHeight;
    setTimeout(() => { log.querySelector('.dots')?.remove(); keep(r) }, calm ? 0 : 550);
  }
  async function open() {
    hey.hidden = true; mem.set('hey', 1); if (!box.open) { box.showModal(); body.classList.add('locked') } if (D) return;
    log.innerHTML = '<div class="say dots"><i></i><i></i><i></i></div>';
    try { D = await (await fetch(base + '/api/bot')).json() } catch { log.innerHTML = '<p class="say">I can\'t connect right now. Check your internet, then close this chat and open it again.</p>'; return }
    sub(); log.innerHTML = ''; if (talk.length) talk.forEach(m => put(m)); else keep({ text: `Hi, I'm ${D.name}! I can help you find something, or answer questions about delivery and orders.`, chips: START() });
  }
  const close = () => { if (!box.open || box.classList.contains('bye')) return; box.classList.add('bye'); setTimeout(() => { box.classList.remove('bye'); box.close(); body.classList.remove('locked') }, calm ? 0 : 230) };
  box.addEventListener('cancel', e => { e.preventDefault(); close() });
  form.addEventListener('submit', e => { e.preventDefault(); const i = form.elements.q; ask(i.value); i.value = '' });
  document.addEventListener('click', e => {
    const t = e.target; let b;
    if (t.closest('[data-bot]')) return open(); if (t.closest('[data-botx]') || t === box) return close();
    if (t.closest('[data-heyx]')) { hey.hidden = true; return mem.set('hey', 1) }
    if (t.closest('#bot [data-talk]')) return lead();
    if (t.closest('#bot [data-leave]')) { chat = null; store.set(null); clearTimeout(timer); sub(); return keep({ text: `You're back with ${D.name}. What would you like to know?`, chips: START() }) }
    if (b = t.closest('#bot [data-chip]')) return ask(b.textContent);
    if (b = t.closest('#bot [data-add]')) { const p = D.products.find(x => x.id === +b.dataset.add); keep({ text: `${p.name} is in your bag.`, chips: [{ t: 'Go to checkout', href: base + '/checkout' }, { t: 'Delivery fees' }] }) }
  });
  if (chat) { poll(); document.addEventListener('visibilitychange', () => document.hidden || poll()) }
  // Eyes glance toward the pointer.
  const eyes = $('.bot .eyes'); if (!calm) addEventListener('pointermove', e => { const r = $('.bot').getBoundingClientRect(), x = e.clientX - r.left - r.width / 2, y = e.clientY - r.top - r.height / 2, d = Math.hypot(x, y) || 1; eyes.style.translate = `${x / d * 2.4}px ${y / d * 2}px` }, { passive: true });
  if (!mem.get('hey')) setTimeout(() => { if (!box.open && !document.querySelector('dialog[open]')) { hey.hidden = false; mem.set('hey', 1); setTimeout(() => hey.hidden = true, 7000) } }, 5000);
})();
