// Smartjewelry storefront behaviour. No libraries, so it stays light on mobile data.
(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const body = document.body, base = body.dataset.base, calm = matchMedia('(prefers-reduced-motion:reduce)').matches;
  const money = n => '$' + Number(n).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  const store = { get(k) { try { return JSON.parse(localStorage.getItem('sj-' + k)) || [] } catch { return [] } }, set(k, v) { try { localStorage.setItem('sj-' + k, JSON.stringify(v)) } catch {} } };
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const post = (p, d) => fetch(base + '/api/' + p, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': body.dataset.csrf }, body: JSON.stringify(d) }).then(async r => ({ ok: r.ok, ...(await r.json()) }));
  const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
  const I = { plus: '<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>', minus: '<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M5 12h14"/></svg>' };
  let tt; const toast = m => { const t = $('.toast'); t.textContent = m; t.classList.add('on'); clearTimeout(tt); tt = setTimeout(() => t.classList.remove('on'), 2600) };

  /* ---------- Bag ---------- */
  let bag = store.get('bag').filter(i => i && i.id), quote = null, seq = 0;
  const count = pop => { const n = bag.reduce((a, i) => a + i.qty, 0); $$('[data-count]').forEach(b => { b.textContent = n; b.hidden = !n; if (pop) { b.classList.remove('bump'); void b.offsetWidth; b.classList.add('bump') } }) };
  const save = () => { store.set('bag', bag); count() };
  const area = () => +($('input[name=area]:checked')?.value || 0);
  async function price() {
    const n = ++seq; let r;
    try { r = await post('quote', { items: bag, area: area() }) } catch { return toast('No connection. Check your internet and try again.') }
    if (n !== seq || !r.ok) return; quote = r;
    if (r.changed) { bag = r.lines.map(l => ({ id: l.id, opt: l.opt, qty: l.qty })); save(); toast('Your bag was updated to match what is in stock.') }
    draw();
  }
  const lineHTML = l => `<div class="ln" data-k="${esc(l.id + '|' + l.opt)}"><figure class="${l.cut ? 'cut' : ''}" style="--t:${esc(l.tint)}"><img src="${esc(l.img)}" alt=""></figure><h3><a href="${esc(l.url)}">${esc(l.name)}</a>${l.opt ? `<small>${esc(l.optName)} ${esc(l.opt)}</small>` : ''}</h3><b>${money(l.line)}</b><div class="step"><button type="button" data-d="-1" aria-label="One less">${I.minus}</button><output>${l.qty}</output><button type="button" data-d="1" aria-label="One more"${l.qty >= l.max ? ' disabled' : ''}>${I.plus}</button></div><button type="button" class="rm" data-d="0">Remove</button></div>`;
  function draw() {
    const html = quote.lines.map(lineHTML).join('');
    $$('[data-lines]').forEach(b => b.innerHTML = html || `<div class="bagempty"><h3>Your bag is empty</h3><p>Pieces you add will show up here.</p><a class="btn line" href="${base}/shop">Browse the shop</a></div>`);
    $('[data-bagfoot]').hidden = !html; $('[data-sub]').textContent = money(quote.subtotal);
    const f = $('#order'); if (!f) return;
    f.hidden = !html; $('[data-coempty]').hidden = !!html;
    const v = { count: quote.count + (quote.count === 1 ? ' item' : ' items'), weight: +quote.weight + ' kg', subtotal: money(quote.subtotal), shipping: quote.shipping === null ? 'Choose an area' : quote.shipping ? money(quote.shipping) : 'Free', total: money(quote.total) };
    $$('[data-s]').forEach(d => d.textContent = v[d.dataset.s]); $('[data-shiplab]').textContent = quote.estimate ? 'Shipping fee (estimate)' : 'Shipping fee';
  }
  function add(id, opt = '', qty = 1, img, max = 99) {
    const i = bag.find(x => x.id === id && x.opt === opt); if (i) i.qty = Math.min(i.qty + qty, max); else bag.push({ id, opt, qty });
    save(); fly(img, () => { count(true); toast('Added to your bag') });
  }
  function fly(img, done) {
    const to = $$('[data-bag]').find(b => b.offsetParent !== null && b.getBoundingClientRect().width); if (!img || !to || calm) return done();
    const a = img.getBoundingClientRect(), b = to.getBoundingClientRect(), c = img.cloneNode(); c.className = 'fly'; c.style.cssText = `left:${a.left}px;top:${a.top}px;width:${a.width}px;height:${a.height}px;object-fit:${getComputedStyle(img).objectFit}`; body.append(c);
    const dx = b.left + b.width / 2 - a.left - a.width / 2, dy = b.top + b.height / 2 - a.top - a.height / 2, s = 26 / Math.max(a.width, a.height);
    c.animate([{ transform: 'none' }, { transform: `translate(${dx * .35}px,${dy * .5 - 70}px) scale(.55) rotate(-8deg)`, offset: .45 }, { transform: `translate(${dx}px,${dy}px) scale(${s}) rotate(14deg)`, opacity: .5 }], { duration: 720, easing: 'cubic-bezier(.5,0,.3,1)' }).onfinish = () => { c.remove(); done() };
  }
  const sheet = $('#bag');
  const openBag = () => { price(); if (!sheet.open) { sheet.showModal(); body.classList.add('locked') } };
  const closeBag = () => { if (!sheet.open) return; sheet.classList.add('bye'); setTimeout(() => { sheet.classList.remove('bye'); sheet.close(); body.classList.remove('locked') }, calm ? 0 : 230) };
  sheet.addEventListener('cancel', e => { e.preventDefault(); closeBag() });
  let gy = null; sheet.addEventListener('pointerdown', e => { if (e.target.closest('.grab,header') && !e.target.closest('button')) gy = e.clientY }); addEventListener('pointerup', e => { if (gy !== null && e.clientY - gy > 60) closeBag(); gy = null });

  /* ---------- Saved ---------- */
  const hearts = () => { const s = store.get('saved'); $$('[data-save]').forEach(b => b.setAttribute('aria-pressed', s.includes(+b.dataset.save))); const g = $('[data-saved]'); if (g) { let n = 0; $$('.card', g).forEach(c => { const on = s.includes(+c.dataset.id); c.hidden = !on; n += on }); $('[data-nosaved]').hidden = n > 0 } };

  document.addEventListener('click', e => {
    const t = e.target, h = f => t.closest(f); let b;
    if (b = h('[data-chat]')) {
      let m = b.dataset.text; const hi = `Hello ${body.dataset.shop}, I would like to order:\n\n`;
      if (b.dataset.from === 'product') { const r = $$('input[name=opt]'), c = r.find(x => x.checked); if (r.length && !c) { e.preventDefault(); $('[data-opterr]').hidden = false; return $('.opts').scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' }) } const q = +$('[data-step] output').textContent; m = `${hi}${q} x ${$('[data-pname]').textContent}${c ? ', ' + $('.opts legend').textContent + ' ' + c.value : ''} ${money(q * $('[data-main]').dataset.price)}\n${location.href.split('#')[0]}` }
      if (b.dataset.from === 'bag') m = hi + quote.lines.map(l => `${l.qty} x ${l.name}${l.opt ? `, ${l.optName} ${l.opt}` : ''} ${money(l.line)}`).join('\n') + `\n\nSubtotal: ${money(quote.subtotal)}`;
      if (b.dataset.chat === 'wa') b.href = `https://wa.me/${body.dataset.wa}?text=${encodeURIComponent(m)}`;
      else { navigator.clipboard?.writeText(m).then(() => toast('Order copied. Paste it into the Instagram chat.'), () => {}) }
      return;
    }
    if (h('[data-bag]')) return openBag();
    if (h('[data-close]') || t === sheet) return closeBag();
    if (b = h('[data-save]')) { const id = +b.dataset.save, s = store.get('saved'), on = s.includes(id); store.set('saved', on ? s.filter(x => x !== id) : [...s, id]); b.classList.remove('pop'); void b.offsetWidth; b.classList.add('pop'); hearts(); return toast(on ? 'Removed from saved' : 'Saved') }
    if (b = h('[data-go]')) return location.href = b.dataset.go;
    if (b = h('[data-add]')) {
      if (!b.hasAttribute('data-main')) return add(+b.dataset.add, '', 1, b.closest('.wall')?.querySelector('.pane.on img') || b.closest('.card')?.querySelector('img'));
      const r = $$('input[name=opt]'), c = r.find(x => x.checked); if (r.length && !c) { $('[data-opterr]').hidden = false; return $('.opts').scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' }) }
      return add(+b.dataset.add, c?.value || '', +$('[data-step] output').textContent, $('.shot .main'), +b.dataset.max);
    }
    if (b = h('.ln [data-d]')) { const k = b.closest('.ln').dataset.k, i = bag.find(x => x.id + '|' + x.opt === k), d = +b.dataset.d; if (!i) return; if (d) i.qty += d; if (!d || i.qty < 1) bag = bag.filter(x => x !== i); save(); return price() }
    if ((b = h('[data-back]')) && document.referrer.startsWith(location.origin) && history.length > 1) { e.preventDefault(); return history.back() }
    // Carry the tapped picture into the next page.
    if ((b = h('.card a, a.pane, a.piece')) && !e.metaKey && !e.ctrlKey) { $$('.shot .main').forEach(i => i.style.viewTransitionName = 'none'); const i = $('img', b); if (i) i.style.viewTransitionName = 'piece' }
  });
  addEventListener('pageshow', () => $$('.card img,.pane img,.piece img').forEach(i => i.style.viewTransitionName = ''));

  /* ---------- Scroll scenes ---------- */
  const top = $('.top'), hero = $('[data-hero]'), way = $('[data-way]'); let tick = false, goal = 0, now = 0, shown = 0, running = false;
  const H = hero && { stage: $('.stage', hero), ring: $('.bezel', hero), ps: $$('.piece', hero), bs: $$('.arc button', hero), name: $('.tag.name', hero), cost: $('.tag.cost', hero) };
  const wall = $('[data-wall]'), W = wall && !calm && { pin: $('.pin', wall), curve: $('.curve', wall), ps: $$('.pane', wall), cap: $('[data-cap]', wall), buy: $('[data-wallbuy]', wall), on: 0, now: 0, goal: 0, in: 0, run: false };
  const wstep = () => (wall.offsetHeight - innerHeight) / Math.max(1, W.ps.length - 1), wtop = () => wall.getBoundingClientRect().top + scrollY;
  // Panes hang on the inside of a cylinder, so the edges come toward you and the middle sits furthest away.
  function hang() {
    const w = W.ps[0].offsetWidth, big = innerWidth > 759, st = (big ? 25 : 41) * Math.PI / 180, R = w * 1.07 / Math.sin(st), far = big ? -w * .75 : -w * .22, open = 1 + (1 - W.in) * 1.5, n = W.ps.length, loop = n > 4;
    W.ps.forEach((p, i) => { let d = i - W.now; if (loop) d = ((d + n * 1.5) % n) - n / 2; d *= open; const a = clamp(d * st, -1.75, 1.75), s = Math.abs(d * st) > 1.45; p.style.visibility = s ? 'hidden' : ''; p.style.zIndex = 50 + Math.round(Math.abs(d) * 4); if (!s) p.style.transform = `translate3d(${Math.sin(a) * R}px,0,${far + (1 - Math.cos(a)) * R}px) rotateY(${-a}rad)` });
    const k = clamp(Math.round(W.now), 0, W.ps.length - 1); W.cap.classList.toggle('off', Math.abs(W.now - k) > .34);
    if (k !== W.on) { W.on = k; const p = W.ps[k]; W.ps.forEach((x, i) => x.classList.toggle('on', i === k)); $('b', W.cap).textContent = p.dataset.label; $('span', W.cap).textContent = p.dataset.money; wall.style.setProperty('--t', p.dataset.tint); const b = W.buy; delete b.dataset.go; delete b.dataset.add; if (p.hasAttribute('data-opt')) b.dataset.go = p.href; else b.dataset.add = p.dataset.id }
  }
  function swing() { W.now += (W.goal - W.now) * .17; W.in += (W.want - W.in) * .14; if (Math.abs(W.goal - W.now) < .001 && Math.abs(W.want - W.in) < .001) { W.now = W.goal; W.in = W.want; W.run = false } hang(); if (W.run) requestAnimationFrame(swing) }
  function wallScene() { const t = wall.getBoundingClientRect().top; if (t > innerHeight * 1.2 || t < -wall.offsetHeight) return; W.goal = clamp(-t / wstep(), 0, W.ps.length - 1); W.want = clamp(1 - t / (innerHeight * .75), 0, 1); if (!W.run && (W.goal !== W.now || W.want !== W.in)) { W.run = true; requestAnimationFrame(swing) } }
  if (W) {
    W.want = 0; hang(); const go = i => scrollTo({ top: wtop() + clamp(i, 0, W.ps.length - 1) * wstep(), behavior: 'smooth' }); let x0 = null, s0 = 0, moved = 0;
    $$('[data-turn]', wall).forEach(b => b.onclick = () => go(W.on + +b.dataset.turn)); W.ps.forEach((p, i) => { p.addEventListener('focus', () => { if (p.matches(':focus-visible') && i !== W.on) go(i) }); p.addEventListener('click', e => { if (moved > 8 || i !== W.on) { e.preventDefault(); e.stopPropagation(); if (moved <= 8) { let d = i - W.on, n = W.ps.length; if (n > 4 && Math.abs(d) > n / 2) d -= Math.sign(d) * n; go(clamp(W.on + d, 0, n - 1) === W.on + d ? W.on + d : i) } } }) });
    W.curve.addEventListener('pointerdown', e => { x0 = e.clientX; s0 = scrollY; moved = 0 }); W.curve.addEventListener('dragstart', e => e.preventDefault());
    addEventListener('pointermove', e => { if (x0 === null) return; const dx = e.clientX - x0; moved = Math.max(moved, Math.abs(dx)); if (moved > 8) scrollTo({ top: clamp(s0 - dx / W.ps[0].offsetWidth * wstep(), wtop(), wtop() + wstep() * (W.ps.length - 1)), behavior: 'instant' }) });
    const drop = e => { if (x0 === null) return; const dx = e.clientX - x0; x0 = null; if (moved > 8 && e.type === 'pointerup') { const at = (scrollY - wtop()) / wstep(); go(Math.abs(dx) > 30 ? (dx < 0 ? Math.ceil(at - .15) : Math.floor(at + .15)) : Math.round(at)) } }; addEventListener('pointerup', drop); addEventListener('pointercancel', drop);
  }
  const span = () => hero.offsetHeight - innerHeight;
  function place(f) {
    H.ring.style.transform = `rotate(${-f * 60}deg)`;
    H.ps.forEach((p, i) => { const d = i - f, a = Math.abs(d); p.style.opacity = clamp(1.5 - a * 1.9, 0, 1); p.style.visibility = a > .85 ? 'hidden' : 'visible'; const r = d * 58 * Math.PI / 180, w = H.stage.clientWidth * .95; p.style.transform = `translate3d(${Math.sin(r) * w}px,${(1 - Math.cos(r)) * w * .8}px,0) rotate(${d * 48}deg) scale(${1 - a * .3})` });
    const m = innerWidth < 760; H.bs.forEach((b, i) => { const d = i - f; b.style.transform = m ? `translateY(${Math.min(d * d * 5, 34)}px) scale(${1.24 - Math.min(Math.abs(d), 1) * .24})` : `scale(${1.14 - Math.min(Math.abs(d), 1) * .14})` });
    const k = Math.round(f), busy = Math.abs(f - k) > .16; [H.name, H.cost].forEach(x => x.classList.toggle('off', busy));
    if (k !== shown) { shown = k; const p = H.ps[k]; H.stage.style.setProperty('--t', p.dataset.tint); $('b', H.name).textContent = p.dataset.label; $('b', H.cost).textContent = p.dataset.money; H.ps.forEach((x, i) => { x.tabIndex = i === k ? 0 : -1; x.setAttribute('aria-hidden', i !== k) }); H.bs.forEach((x, i) => x.setAttribute('aria-current', i === k)) }
  }
  // Let each piece rest on the dial before the next one turns in.
  const dwell = f => { const i = Math.floor(f), x = clamp((f - i - .22) / .56, 0, 1); return i + x * x * (3 - 2 * x) };
  function glide() { now += (goal - now) * .16; if (Math.abs(goal - now) < .001) { now = goal; running = false } place(now); if (running) requestAnimationFrame(glide) }
  function scene() {
    tick = false; const y = scrollY; top.classList.toggle('stuck', y > (hero ? hero.offsetHeight - 80 : 20));
    if (hero && !calm && H.ps.length > 1) { goal = dwell(clamp(y / span(), 0, 1) * (H.ps.length - 1)); if (!running && goal !== now) { running = true; requestAnimationFrame(glide) } }
    if (W) wallScene();
    if (way) { const r = way.getBoundingClientRect(); way.style.setProperty('--p', calm ? 1 : clamp((innerHeight * .8 - r.top) / r.height, 0, 1)) }
  }
  addEventListener('scroll', () => { if (!tick) { tick = true; requestAnimationFrame(scene) } }, { passive: true }); addEventListener('resize', () => { scene(); if (H) place(now); if (W) hang() });
  if (H) { place(0); H.bs.forEach((b, i) => b.onclick = () => { if (calm) return place(now = i); scrollTo({ top: hero.offsetTop + span() * i / (H.ps.length - 1), behavior: 'smooth' }) }) }
  scene();

  /* ---------- Shop filters ---------- */
  const grid = $('[data-grid]');
  if (grid) {
    const cards = $$('.card', grid), find = $('#find'), sort = $('#sort'); let cat = '', timer;
    const run = () => { const w = find.value.trim().toLowerCase().split(/\s+/); let n = 0; const o = [...cards]; if (sort.value !== 'new') o.sort((a, b) => (a.dataset.price - b.dataset.price) * (sort.value === 'low' ? 1 : -1)); o.forEach(c => { const on = (!cat || c.dataset.cat === cat) && w.every(x => c.dataset.name.includes(x)); c.hidden = !on; n += on; grid.append(c) }); $('[data-none]').hidden = n > 0; $$('[data-f]').forEach(b => b.setAttribute('aria-pressed', b.dataset.f === cat)) };
    const smooth = () => { if (!document.startViewTransition || calm) return run(); cards.forEach(c => c.style.viewTransitionName = c.hidden ? '' : 'c' + c.dataset.id); document.startViewTransition(() => { run(); cards.forEach(c => c.style.viewTransitionName = c.hidden ? '' : 'c' + c.dataset.id) }).finished.finally(() => cards.forEach(c => c.style.viewTransitionName = '')) };
    const pick = c => { cat = $$('[data-f]').some(b => b.dataset.f === c) ? c : ''; smooth() };
    $$('[data-f]').forEach(b => b.onclick = () => { history.replaceState(null, '', b.dataset.f ? '#' + b.dataset.f : location.pathname); pick(b.dataset.f); b.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' }) });
    find.oninput = () => { clearTimeout(timer); timer = setTimeout(run, 120) }; sort.onchange = smooth; $('[data-reset]').onclick = () => { find.value = ''; pick('') };
    addEventListener('hashchange', () => pick(location.hash.slice(1))); if (location.hash) { cat = location.hash.slice(1); if (!$$('[data-f]').some(b => b.dataset.f === cat)) cat = ''; run() }
  }

  /* ---------- Product page ---------- */
  const shot = $('[data-shot]');
  if (shot) {
    const im = $('.main', shot), ring = $('.bezel', shot); let sx = null, rot = 0, vel = 0;
    const tilt = x => { rot = clamp(x, -34, 34); if (shot.classList.contains('cut')) { im.style.transform = `rotateY(${rot}deg) rotateZ(${rot * .12}deg)`; ring.style.transform = `rotate(${rot * 2.4}deg)` } };
    shot.addEventListener('pointerdown', e => { if (!e.target.closest('button,a')) { sx = e.clientX - rot * 5; vel = 0 } }); addEventListener('pointermove', e => { if (sx !== null) tilt((e.clientX - sx) / 5) });
    const rest = () => { if (sx === null) return; sx = null; const go = () => { if (sx !== null) return; vel = (vel - rot * .12) * .8; tilt(rot + vel); if (Math.abs(rot) > .1 || Math.abs(vel) > .1) requestAnimationFrame(go); else tilt(0) }; go() }; addEventListener('pointerup', rest); addEventListener('pointercancel', rest);
    if (!calm && shot.classList.contains('cut')) ring.animate([{ transform: 'rotate(-90deg)' }, { transform: 'none' }], { duration: 1300, easing: 'cubic-bezier(.22,.8,.24,1)' });
    $$('.thumbs button', shot).forEach(b => b.onclick = () => { im.src = b.dataset.src; shot.className = 'shot ' + (+b.dataset.cut ? 'cut' : 'photo'); shot.style.setProperty('--t', b.dataset.t); im.style.transform = ''; $$('.thumbs button').forEach(x => x.toggleAttribute('aria-current', x === b)) });
    const st = $('[data-step]'), m = $('[data-main]'); if (st) $$('button', st).forEach((b, i) => b.onclick = () => { const o = $('output', st), n = clamp(+o.textContent + (i ? 1 : -1), 1, +m.dataset.max); o.textContent = n; $('b', m).textContent = money(n * m.dataset.price) });
    $$('input[name=opt]').forEach(r => r.onchange = () => $('[data-opterr]').hidden = true);
  }

  /* ---------- Checkout ---------- */
  const form = $('#order');
  if (form) {
    let kept = {}; try { kept = JSON.parse(localStorage.getItem('sj-me')) || {} } catch {}
    if (form.dataset.me) for (const [k, v] of Object.entries(JSON.parse(form.dataset.me))) if (v) kept[k] = v;
    ['name', 'phone', 'email', 'address', 'suburb', 'city'].forEach(k => { if (kept[k]) form.elements[k].value = kept[k] }); if (kept.area) { const r = $(`input[name=area][value="${+kept.area}"]`); if (r) r.checked = true }
    $$('input[name=area]').forEach(r => r.addEventListener('change', price));
    let idem = crypto.randomUUID ? crypto.randomUUID() : Date.now() + '-' + Math.random().toString(36).slice(2);
    const clear = () => { $$('.ferr:not([data-err])', form).forEach(x => x.remove()); $$('.bad', form).forEach(x => { x.classList.remove('bad'); x.removeAttribute('aria-invalid') }); $('[data-err]').hidden = true };
    form.addEventListener('input', e => { const x = document.getElementById('e-' + e.target.name); if (x) x.remove(); e.target.classList.remove('bad'); e.target.removeAttribute('aria-invalid') });
    form.addEventListener('submit', async e => {
      e.preventDefault(); clear(); const b = $('button[type=submit]', form), d = Object.fromEntries(new FormData(form)); b.disabled = true; b.textContent = 'Placing order';
      const me = { ...d }; delete me.notes; store.set('me', me); let r;
      try { r = await post('order', { ...d, items: bag, total: quote.total, idem }) } catch { r = { error: 'No connection. Your order was not confirmed. Check your internet and tap Place order again.' } }
      if (r.ok && r.url) { store.set('orders', [{ n: 'SJ-' + r.number, u: r.url, t: money(quote.total) }, ...store.get('orders')]); bag = []; save(); return location.href = r.url }
      b.disabled = false; b.textContent = 'Place order'; if (r.refresh) price();
      if (r.fields) { let first; for (const [k, m] of Object.entries(r.fields)) { const g = $(`[data-field=${k}]`), el = g || form.elements[k]; const p = document.createElement('p'); p.className = 'ferr'; p.id = 'e-' + k; p.textContent = m; el.after(p); if (!g) { el.classList.add('bad'); el.setAttribute('aria-invalid', true); el.setAttribute('aria-describedby', p.id) } first ??= g ? $('input', g) : el } $$('.bad,[data-field]', form).find(x => x.nextElementSibling?.classList.contains('ferr'))?.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' }); first?.focus({ preventScroll: true }) }
      if (r.error) { const x = $('[data-err]'); x.textContent = r.error; x.hidden = false; x.scrollIntoView({ block: 'center' }) }
    });
    price();
  }
  const mine = $('[data-mine]'); if (mine) { const o = store.get('orders'); mine.innerHTML = o.map(x => `<li><a href="${esc(x.u)}"><span>${esc(x.n)}</span><span>${esc(x.t)}</span></a></li>`).join(''); $('[data-nomine]').hidden = !!o.length }
  hearts(); count();

  // Checkout: put the log in choice away when someone orders as a guest.
  const who = $('[data-who]'); if (who) { const gone = () => { who.hidden = true; try { sessionStorage.setItem('sj-guest', 1) } catch {} }; let g; try { g = sessionStorage.getItem('sj-guest') } catch {} if (g) who.hidden = true; $('[data-skip]', who).onclick = () => { gone(); document.getElementById('f-name').focus() } }
})();
