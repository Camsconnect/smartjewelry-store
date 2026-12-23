// Dashboard behaviour: search, show/hide switches, photo picking, delete confirmation.
(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)], B = document.body.dataset;
  const find = $('[data-find]'); if (find) find.oninput = () => $$('.prods li').forEach(l => l.hidden = !l.dataset.n.includes(find.value.trim().toLowerCase()));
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
