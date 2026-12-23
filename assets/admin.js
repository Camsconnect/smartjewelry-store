// Dashboard behaviour: search, show/hide switches, photo picking, delete confirmation.
(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)], B = document.body.dataset;
// Products sit on pages you swipe, instead of one long list.
  const pager = $('[data-pager]');
  if (pager) {
    const all = $$('li', pager), find = $('[data-find]'), nav = $('[data-pgnav]'), PER = Math.max(4, Math.min(10, Math.floor((innerHeight - 330) / 96))), key = pager.dataset.pager || 'sj-prodpage'; let n = 1, at = 0;
    const icon = d => `<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="${d}"/></svg>`;
    const paint = () => { $$('ul', pager).forEach((u, i) => u.inert = i !== at); $('.no', nav).textContent = `Page ${at + 1} of ${n}`; $('[data-prev]', nav).disabled = at === 0; $('[data-next]', nav).disabled = at === n - 1; $$('i', nav).forEach((d, i) => d.classList.toggle('on', i === at)); try { if (!find.value) sessionStorage.setItem(key, at) } catch {} };
    const go = (i, smooth = true) => pager.scrollTo({ left: i * pager.clientWidth, behavior: smooth && !matchMedia('(prefers-reduced-motion:reduce)').matches ? 'smooth' : 'instant' });
    const build = (start = 0) => {
      const w = find.value.trim().toLowerCase(), hit = all.filter(l => l.dataset.n.includes(w)); n = Math.max(1, Math.ceil(hit.length / PER)); at = Math.min(start, n - 1); pager.textContent = '';
      for (let p = 0; p < n; p++) { const u = document.createElement('ul'); u.className = 'list prods'; u.append(...hit.slice(p * PER, p * PER + PER)); pager.append(u) }
      $('[data-nofind]').hidden = hit.length > 0 || !all.length; nav.hidden = n < 2; nav.innerHTML = `<button type="button" data-prev aria-label="Previous page">${icon('m15 5-7 7 7 7')}</button><span><b class="no" aria-live="polite"></b><span class="dots" aria-hidden="true">${n < 13 ? '<i></i>'.repeat(n) : ''}</span></span><button type="button" data-next aria-label="Next page">${icon('m9 5 7 7-7 7')}</button>`;
      go(at, false); paint();
    };
    pager.addEventListener('scroll', () => { const i = Math.round(pager.scrollLeft / pager.clientWidth); if (i !== at && i < n) { at = i; paint() } }, { passive: true });
    nav.onclick = e => { const b = e.target.closest('button'); if (b) go(at + ('next' in b.dataset ? 1 : -1)) }; find.oninput = () => build(); addEventListener('resize', () => go(at, false));
    let s = 0; try { s = +sessionStorage.getItem(key) || 0 } catch {} build(s);
  }
  // A box with a mistake on another page is brought into view before the browser points at it.
  addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches?.('.cs input, [data-find]')) e.preventDefault() });
  $$('[data-idea]').forEach(b => b.onclick = () => { const d = $('details.area'), f = $('form', d); d.open = true; f.elements.question.value = b.textContent; f.elements.answer.focus() });
  // New orders and chats show up while the dashboard is open.
  if ($('[data-badge]')) { const name = document.title; const ping = async () => { if (document.hidden) return; try { const r = await fetch(B.base + '/admin/ping'); if (!r.ok || r.redirected) return; const d = await r.json(); $$('[data-badge]').forEach(b => { b.textContent = d[b.dataset.badge]; b.hidden = !d[b.dataset.badge] }); document.title = (d.messages + d.orders ? `(${d.messages + d.orders}) ` : '') + name } catch {} }; setInterval(ping, 20000); document.addEventListener('visibilitychange', ping) }
  const th = $('[data-thread]');
  if (th) {
    scrollTo(0, document.body.scrollHeight); const box = $('.replybar textarea'); box.oninput = () => { box.style.height = 'auto'; box.style.height = Math.min(160, box.scrollHeight + 3) + 'px' };
    box.onkeydown = e => { if (e.key === 'Enter' && !e.shiftKey && matchMedia('(pointer:fine)').matches) { e.preventDefault(); box.form.requestSubmit() } };
    setInterval(async () => { if (document.hidden) return; const last = $$('p[data-id]', th).at(-1)?.dataset.id || 0; try { const r = await fetch(`${B.base}/admin/messages/${th.dataset.thread}?after=${last}`); if (!r.ok || r.redirected) return; for (const m of await r.json()) { const p = document.createElement('p'); p.className = 't-' + m.who; p.dataset.id = m.id; p.textContent = m.text; th.append(p); p.scrollIntoView({ block: 'center', behavior: 'smooth' }) } } catch {} }, 5000);
  }
  // Delivery: show only the box each choice needs, and the fee it makes.
  const rates = $('[data-rates]');
  if (rates) {
    const v = (f, k) => parseFloat(String(f.elements[k].value).replace(',', '.')) || 0, m = x => '$' + x.toFixed(2);
    const sync = () => {
      const per = v(rates, 'ship_per_km'), low = v(rates, 'ship_min'), kg = v(rates, 'ship_kg'), ex = v(rates, 'ship_extra'), km = x => Math.max(low, x * per);
      $$('[data-area]').forEach(f => { const k = f.elements.kind.value; $$('[data-for]', f).forEach(l => l.hidden = l.dataset.for !== k); const x = v(f, 'km'); $('[data-sum]', f).textContent = k === 'free' ? 'Customers here pay nothing for delivery.' : k === 'flat' ? (f.elements.base_fee.value ? `Customers here pay ${m(v(f, 'base_fee'))} for orders up to ${kg} kg.` : '') : x ? `${x} km × ${m(per)} = ${m(x * per)}${x * per < low ? `, so the lowest fee of ${m(low)} applies` : ''}, for orders up to ${kg} kg.` : '' });
      $('[data-sum]', rates).textContent = `Example: 20 km away costs ${m(km(20))} up to ${kg} kg, and ${m(km(20) + 2 * ex)} for ${kg + 2} kg.`;
    };
    addEventListener('input', sync); sync();
  }
  $$('[data-toggle]').forEach(t => t.onchange = async () => { const d = new FormData(); d.set('id', t.dataset.toggle); d.set('csrf', B.csrf); try { const r = await fetch(B.base + '/admin/products/toggle', { method: 'POST', body: d }); if (!r.ok || r.redirected) throw 0 } catch { t.checked = !t.checked; alert('That did not save. Check your connection and try again.') } });
  // Two taps to delete: the button asks, then acts.
  document.addEventListener('click', e => { const b = e.target.closest('button'); if (!b || b.type === 'button') return; const ask = b.dataset.sure || b.form?.dataset.sure; if (!ask || b.dataset.ready) return; e.preventDefault(); const old = b.innerHTML; b.dataset.ready = 1; b.textContent = 'Tap again to delete'; setTimeout(() => { b.innerHTML = old; delete b.dataset.ready }, 3500) });
  const ph = $('[data-photos]');
  if (ph) {
    const form = ph.closest('form'), file = $('[data-files]'); let picks = new DataTransfer();
    ph.addEventListener('click', e => {
      const f = e.target.closest('figure'); if (!f) return;
      if (e.target.closest('[data-drop]')) { if (f.dataset.img) { const i = document.createElement('input'); i.type = 'hidden'; i.name = 'drop[]'; i.value = f.dataset.img; form.append(i) } else { const n = new DataTransfer(), k = $$('figure:not([data-img])', ph).indexOf(f); [...picks.files].forEach((x, i) => i !== k && n.items.add(x)); picks = n; file.files = picks.files } f.remove() }
      if (e.target.closest('[data-cover]')) { $$('figure', ph).forEach(x => x.classList.toggle('main', x === f)); form.elements.cover.value = f.dataset.img }
    });
    file.onchange = () => { for (const x of file.files) { picks.items.add(x); const f = document.createElement('figure'); f.style.background = '#F6F0EB'; const i = document.createElement('img'); i.src = URL.createObjectURL(x); i.alt = ''; const b = document.createElement('button'); b.type = 'button'; b.className = 'x'; b.dataset.drop = ''; b.setAttribute('aria-label', 'Remove photo'); b.innerHTML = '<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 6l12 12M18 6 6 18"/></svg>'; f.append(i, b); file.closest('label').before(f) } file.files = picks.files };
    form.addEventListener('submit', () => { const b = $('.savebar .btn', form); setTimeout(() => { b.disabled = true; b.textContent = 'Saving' }) });
  }
  $$('[data-spot]').forEach(sec => {
    const list = $('.picked', sec), max = +sec.dataset.max, sync = () => { const ids = $$('li', list).map(l => l.dataset.id), full = ids.length >= max; $$('[data-in]', sec).forEach(b => b.disabled = full || ids.includes(b.dataset.in)); $('[data-full]', sec).hidden = !full };
    sec.addEventListener('click', e => { const t = e.target, l = t.closest('.picked li'), b = t.closest('[data-in]'); if (b) list.append(b.nextElementSibling.content.cloneNode(true)); else if (l && t.closest('[data-out]')) l.remove(); else if (l && t.closest('[data-up]')) l.previousElementSibling?.before(l); else if (l && t.closest('[data-down]')) l.nextElementSibling?.after(l); sync() }); sync();
  });
  $$('[data-fill]').forEach(b => b.onclick = () => { const t = document.getElementById(b.dataset.fill); if (!t.value.trim()) t.value = b.dataset.example; t.focus() });
  const c = $('[data-copy]'); if (c) c.onclick = async () => { try { await navigator.clipboard.writeText($('[data-copytext]').innerText); c.textContent = 'Copied' } catch { c.textContent = 'Copy failed' } setTimeout(() => c.textContent = 'Copy address', 2000) };
})();
