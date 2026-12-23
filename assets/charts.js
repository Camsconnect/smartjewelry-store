// Sales charts, drawn at the real width of the screen so the labels stay readable.
(() => {
  const S = '#C26A34', P = '#3B6FB0', INK = '#17130F', SOFT = '#6B6259', GRID = '#EDE4DC', H = 230, L = 48, T = 22, B = 26;
  const money = n => '$' + Number(n).toLocaleString('en-US', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 }), tick = (n, top) => '$' + (top >= 10000 ? n / 1000 + 'K' : n.toLocaleString('en-US'));
  const scale = m => { m = Math.max(m, 10); const p = 10 ** Math.floor(Math.log10(m / 4)), s = [1, 2, 2.5, 5, 10].map(x => x * p).find(x => x * 4 >= m); return { s, top: Math.ceil(m / s - 1e-9) * s } };
  const txt = (x, y, t, o = '') => `<text x="${x}" y="${y}" font-size="12" fill="${SOFT}" ${o}>${t}</text>`;
  function draw(el) {
    const rows = JSON.parse(el.dataset.rows), W = Math.max(260, el.clientWidth), R = 14, iw = W - L - R, ih = H - T - B, line = el.dataset.chart === 'line', target = +el.dataset.target || 0;
    const max = line ? Math.max(target, ...rows.map(r => r.sum)) : Math.max(...rows.map(r => Math.max(r.sales, r.profit))), low = line ? 0 : Math.min(0, ...rows.map(r => r.profit)), { s, top } = scale(max * 1.02), bot = low < 0 ? -Math.ceil(-low / s) * s : 0;
    const y = v => T + ih - (v - bot) / (top - bot) * ih; let g = '', hit = '', tips = [];
    for (let v = bot; v <= top + 1e-6; v += s) g += `<path d="M${L} ${y(v)}H${W - R}" stroke="${GRID}"/>` + txt(L - 8, y(v) + 4, tick(v, top), 'text-anchor="end"');
    if (line) {
      const n = +el.dataset.days, x = d => L + (d - .5) / n * iw, pts = rows.map(r => [x(r.d), y(r.sum)]), e = pts.at(-1);
      for (const d of [1, 8, 15, 22, n]) g += txt(x(d), H - 6, d + (d === 1 ? ' ' + el.dataset.month : ''), 'text-anchor="middle"');
      if (target) g += `<path d="M${L} ${y(target)}H${W - R}" stroke="${SOFT}" stroke-width="1.5" stroke-dasharray="6 4"/>` + txt(L + 6, y(target) - 7, 'Target ' + money(target), 'font-weight="600"');
      const p = 'M' + pts.map(q => q.map(k => k.toFixed(1)).join(' ')).join('L');
      g += `<path d="${p}V${y(0)}H${pts[0][0].toFixed(1)}Z" fill="${S}" opacity=".1"/><path d="${p}" fill="none" stroke="${S}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/><circle cx="${e[0]}" cy="${e[1]}" r="5" fill="${S}" stroke="#fff" stroke-width="2"/>`;
      rows.forEach((r, i) => { tips.push({ x: pts[i][0], y: pts[i][1], h: `<b>${r.d} ${el.dataset.month}</b><span>Total so far <b>${money(r.sum)}</b></span><span>Sold that day <b>${money(r.day)}</b></span>${target ? `<span>Target <b>${money(target)}</b></span>` : ''}` }) });
      g += '<g class="cross" hidden><path stroke="#6B6259"/><circle r="5" fill="' + S + '" stroke="#fff" stroke-width="2"/></g>';
    } else {
      const bw = iw / rows.length, w = Math.min(24, (bw - 12) / 2), bar = (x, v, c) => { if (!v) return ''; const a = y(0), b = y(v), h = Math.abs(a - b), r = Math.min(4, h, w / 2), d = v > 0 ? 1 : -1; return `<path fill="${c}" d="M${x} ${a}V${b + d * r}Q${x} ${b} ${x + r} ${b}H${x + w - r}Q${x + w} ${b} ${x + w} ${b + d * r}V${a}Z"/>` };
      rows.forEach((r, i) => { const c = L + bw * (i + .5); g += bar(c - w - 1, r.sales, S) + bar(c + 1, r.profit, P) + txt(c, H - 6, r.m, 'text-anchor="middle"'); tips.push({ x: c, y: y(Math.max(r.sales, r.profit)), h: `<b>${r.y}</b><span>Sales <b>${money(r.sales)}</b></span><span>Profit <b>${money(r.profit)}</b></span>${r.target ? `<span>Target <b>${money(r.target)}</b></span>` : ''}` }) });
      g += `<path d="M${L} ${y(0)}H${W - R}" stroke="#B9ABA0"/>`;
    }
    el.innerHTML = `<svg width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" role="img" aria-label="${line ? 'Line chart of total sales by day' : 'Bar chart of sales and profit by month'}. Open See the numbers for the values.">${g}</svg><div class="tipbox" hidden></div>`;
    const tip = el.querySelector('.tipbox'), cross = el.querySelector('.cross');
    const show = e => { const bx = el.getBoundingClientRect(), px = e.clientX - bx.left, t = tips.reduce((a, b) => Math.abs(b.x - px) < Math.abs(a.x - px) ? b : a); tip.hidden = false; tip.innerHTML = t.h; tip.style.left = Math.max(0, Math.min(W - tip.offsetWidth, t.x - tip.offsetWidth / 2)) + 'px'; tip.style.top = Math.max(0, t.y - tip.offsetHeight - 12) + 'px'; if (cross) { cross.removeAttribute('hidden'); cross.style.display = 'block'; cross.children[0].setAttribute('d', `M${t.x} ${T}V${H - B}`); cross.children[1].setAttribute('cx', t.x); cross.children[1].setAttribute('cy', t.y) } };
    el.onpointermove = el.onpointerdown = show; el.onpointerleave = () => { tip.hidden = true; if (cross) cross.style.display = 'none' };
  }
  const all = [...document.querySelectorAll('[data-chart]')], ro = new ResizeObserver(es => es.forEach(e => { if (e.target._w !== e.target.clientWidth) { e.target._w = e.target.clientWidth; draw(e.target) } })); all.forEach(e => ro.observe(e));
})();
