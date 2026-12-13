/**
 * Analysis page: the citation map and the activity charts, drawn as SVG from
 * the site's live JSON data. No outside libraries.
 */
(function (Drupal, drupalSettings, once) {
  const NS = 'http://www.w3.org/2000/svg';
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const el = (name, attrs, parent) => {
    const e = document.createElementNS(NS, name);
    Object.entries(attrs || {}).forEach(([k, v]) => e.setAttribute(k, v));
    if (parent) parent.appendChild(e);
    return e;
  };
  const S = () => drupalSettings.achprAnalysis;
  const L = (k) => S().labels[k];
  const textCache = {};
  const fetchText = async (url) => {
    if (!url) return null;
    if (!(url in textCache)) {
      try {
        const r = await fetch(url, { headers: { Accept: 'application/json' } });
        const d = await r.json();
        textCache[url] = d.found ? d.text : null;
      } catch (e) { textCache[url] = null; }
    }
    return textCache[url];
  };

  /* ---------------- Citation map ---------------- */
  function drawMap(box, panel, data) {
    const W = 1000, H = 380, M = { l: 30, r: 30, t: 28, b: 44 };
    const nodes = data.nodes, edges = data.edges;
    const years = nodes.map((n) => n.year);
    const y0 = Math.min(...years) - 1, y1 = Math.max(...years) + 1;
    const X = (y) => M.l + ((y - y0) / (y1 - y0)) * (W - M.l - M.r);
    const R = (n) => 6 + 4 * Math.sqrt(n.citedBy);
    // Place circles along a vertical swarm at their year, biggest first, without overlap.
    const mid = M.t + (H - M.t - M.b) / 2;
    const placed = [];
    [...nodes].sort((a, b) => R(b) - R(a)).forEach((n) => {
      n.x = X(n.year); n.r = R(n);
      for (let k = 0; k < 400; k++) {
        const off = Math.ceil(k / 2) * 4 * (k % 2 ? 1 : -1);
        const y = mid + off;
        if (placed.every((p) => Math.hypot(p.x - n.x, p.y - y) >= p.r + n.r + 2)) { n.y = y; break; }
      }
      if (n.y == null) n.y = mid;
      n.y = Math.max(M.t + n.r, Math.min(H - M.b - n.r, n.y));
      placed.push(n);
    });
    const byId = Object.fromEntries(nodes.map((n) => [n.id, n]));

    const svg = el('svg', { viewBox: `0 0 ${W} ${H}`, class: 'viz-svg' });
    const title = el('title', {}, svg); title.textContent = box.getAttribute('aria-label') || '';
    // Axis: a recessive grid line every five years.
    const ax = el('g', { class: 'axis', 'aria-hidden': 'true' }, svg);
    const step = (y1 - y0) > 20 ? 5 : 2;
    for (let y = Math.ceil(y0 / step) * step; y <= y1; y += step) {
      el('line', { x1: X(y), x2: X(y), y1: M.t - 8, y2: H - M.b + 4 }, ax);
      const t = el('text', { x: X(y), y: H - M.b + 26, 'text-anchor': 'middle' }, ax); t.textContent = y;
    }
    const eg = el('g', { class: 'edges', 'aria-hidden': 'true' }, svg);
    const pairs = {};
    edges.forEach((e) => { pairs[e.s + '|' + e.t] = e; });
    const lines = Object.values(pairs).map((e) => {
      const s = byId[e.s], t = byId[e.t];
      const l = el('line', { x1: s.x, y1: s.y, x2: t.x, y2: t.y }, eg);
      l.dataset.s = e.s; l.dataset.t = e.t;
      return l;
    });
    const ng = el('g', { class: 'nodes' }, svg);
    const tip = document.createElement('div');
    tip.className = 'viz-tip'; tip.setAttribute('aria-hidden', 'true');
    box.appendChild(svg); box.appendChild(tip);

    let selected = null;
    const light = (id) => {
      svg.classList.toggle('focus', !!id);
      lines.forEach((l) => l.classList.toggle('on', !!id && (l.dataset.s === id || l.dataset.t === id)));
      const linked = new Set([id]);
      if (id) lines.forEach((l) => { if (l.dataset.s === id) linked.add(l.dataset.t); if (l.dataset.t === id) linked.add(l.dataset.s); });
      ng.querySelectorAll('g.n').forEach((g) => g.classList.toggle('near', !!id && linked.has(g.dataset.id)));
    };
    const showTip = (n, evt) => {
      tip.innerHTML = `<b><bdi>${esc(n.title)}</bdi></b><br>${n.year} · ${L('citedBy')} ${n.citedBy} · ${L('cites')} ${n.cites}${n.inSample ? '' : '<br><i>' + esc(L('outside')) + '</i>'}`;
      const b = box.getBoundingClientRect(), k = b.width / W;
      let left = n.x * k + 14, top = n.y * k - 10;
      tip.classList.add('on');
      if (left + tip.offsetWidth > b.width) left = n.x * k - tip.offsetWidth - 14;
      tip.style.left = Math.max(0, left) + 'px'; tip.style.top = Math.max(0, top) + 'px';
    };
    const hideTip = () => tip.classList.remove('on');

    const openPanel = (n) => {
      selected = n.id; light(n.id);
      ng.querySelectorAll('g.n').forEach((g) => g.setAttribute('aria-pressed', String(g.dataset.id === n.id)));
      const out = edges.filter((e) => e.s === n.id), inn = edges.filter((e) => e.t === n.id);
      const group = (list, key) => {
        const m = {};
        list.forEach((e) => { (m[e[key]] = m[e[key]] || []).push(e); });
        return Object.entries(m).sort((a, b) => byId[b[0]].year - byId[a[0]].year);
      };
      const chip = (e, i) => {
        const lab = (e.fromPara ? '¶ ' + e.fromPara.replace(/^p/, '') : '') + (e.toPara ? ' → ¶ ' + e.toPara.replace(/^p/, '') : '');
        return `<button type="button" class="vchip" data-i="${i}">${esc(lab || L('para'))}</button>`;
      };
      let html = `<p class="vp-k">${n.inSample ? esc(n.number) : esc(L('outside'))}</p><h3><bdi>${esc(n.title)}</bdi></h3><p class="vp-m">${n.year}${n.state ? ' · ' + esc(n.state) : ''} · ${L('citedBy')} ${n.citedBy} · ${L('cites')} ${n.cites}</p>`;
      if (n.url) html += `<p><a class="achpr-btn" href="${esc(n.url)}">${esc(L('openDecision'))}</a></p>`;
      const all = [];
      const section = (head, groups, other) => {
        if (!groups.length) return '';
        let h = `<h4>${esc(head)}</h4><ul class="vp-list">`;
        groups.forEach(([id, list]) => {
          const o = byId[id];
          h += `<li><span class="vp-t">${o.url ? `<a href="${esc(o.url)}"><bdi>${esc(o.title)}</bdi></a>` : `<bdi>${esc(o.title)}</bdi>`}</span> <small>${o.year}</small><span class="vp-chips">${list.map((e) => { all.push(e); return chip(e, all.length - 1); }).join(' ')}</span></li>`;
        });
        return h + '</ul>';
      };
      html += '<div class="vp-cols"><div>' + section(L('citesHead'), group(out, 't')) + '</div><div>' + section(L('citedByHead'), group(inn, 's')) + '</div></div>';
      html += '<div class="vp-read" hidden></div>';
      panel.innerHTML = html;
      panel.querySelectorAll('.vchip').forEach((b) => b.addEventListener('click', async () => {
        const e = all[+b.dataset.i];
        panel.querySelectorAll('.vchip').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
        const read = panel.querySelector('.vp-read');
        read.hidden = false; read.innerHTML = '<p>…</p>';
        const [from, to] = await Promise.all([fetchText(e.fromPreview), fetchText(e.preview)]);
        const s = byId[e.s], t = byId[e.t];
        read.innerHTML =
          (from ? `<figure><figcaption><bdi>${esc(s.title)}</bdi>, ${esc(L('para'))} ${esc(e.fromPara.replace(/^p/, ''))}</figcaption><blockquote dir="auto">${esc(from)}</blockquote></figure>` : '') +
          (to ? `<figure><figcaption><bdi>${esc(t.title)}</bdi>, ${esc(L('para'))} ${esc(e.toPara.replace(/^p/, ''))}</figcaption><blockquote dir="auto">${esc(to)}</blockquote></figure>` : `<p class="vp-m">${esc(L('noText'))}</p>`);
      }));
    };

    nodes.forEach((n) => {
      const g = el('g', { class: 'n ' + (n.inSample ? 'in' : 'out'), tabindex: '0', role: 'button', 'aria-pressed': 'false',
        'aria-label': `${n.title}, ${n.year}, ${L('citedBy')} ${n.citedBy}, ${L('cites')} ${n.cites}${n.inSample ? '' : ', ' + L('outside')}` }, ng);
      g.dataset.id = n.id;
      el('circle', { cx: n.x, cy: n.y, r: Math.max(n.r + 4, 11), class: 'hit' }, g);
      el('circle', { cx: n.x, cy: n.y, r: n.r, class: 'dot' }, g);
      g.addEventListener('mouseenter', (e) => { light(n.id); showTip(n); });
      g.addEventListener('mouseleave', () => { hideTip(); light(selected); });
      g.addEventListener('focus', () => { light(n.id); showTip(n); });
      g.addEventListener('blur', () => { hideTip(); light(selected); });
      g.addEventListener('click', () => openPanel(n));
      g.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openPanel(n); } });
    });
    // Name the three most cited decisions on the map itself.
    const lg = el('g', { class: 'labels', 'aria-hidden': 'true' }, svg);
    [...nodes].sort((a, b) => b.citedBy - a.citedBy).slice(0, 3).forEach((n) => {
      const t = el('text', { x: n.x, y: n.y - n.r - 7, 'text-anchor': 'middle' }, lg);
      t.textContent = String(n.number || '').split(',')[0].trim();
    });
    panel.innerHTML = `<p class="vp-m">${esc(L('pick'))}</p>`;
    // Start with the most cited decision of the sample open.
    const first = nodes.filter((n) => n.inSample).sort((a, b) => b.citedBy - a.citedBy || b.cites - a.cites)[0];
    if (first) openPanel(first);
  }

  /* ---------------- Activity: three small charts, one per count ---------------- */
  function drawActivity(box, rows) {
    const W = 1000, H = 150, M = { l: 48, r: 10, t: 14, b: 30 };
    const n = rows.length, bw = (W - M.l - M.r) / n, gap = Math.min(6, bw * 0.25);
    const tip = document.createElement('div');
    tip.className = 'viz-tip'; tip.setAttribute('aria-hidden', 'true');
    box.style.position = 'relative';
    ['documents', 'decisions', 'recommendations'].forEach((key) => {
      const wrap = document.createElement('div');
      wrap.className = 'viz-sm';
      const total = rows.reduce((a, r) => a + r[key], 0);
      wrap.innerHTML = `<p class="viz-sm-h">${esc(L(key))} <span>${total}</span></p>`;
      const max = Math.max(1, ...rows.map((r) => r[key]));
      const Y = (v) => H - M.b - (v / max) * (H - M.t - M.b);
      const svg = el('svg', { viewBox: `0 0 ${W} ${H}`, class: 'viz-svg', role: 'img', 'aria-label': `${L(key)}: ${rows.filter((r) => r[key]).map((r) => r.year + ' ' + r[key]).join(', ')}` });
      const ax = el('g', { class: 'axis', 'aria-hidden': 'true' }, svg);
      el('line', { x1: M.l, x2: W - M.r, y1: Y(max), y2: Y(max) }, ax);
      el('line', { x1: M.l, x2: W - M.r, y1: H - M.b, y2: H - M.b, class: 'base' }, ax);
      const tm = el('text', { x: M.l - 8, y: Y(max) + 4, 'text-anchor': 'end' }, ax); tm.textContent = max;
      const t0 = el('text', { x: M.l - 8, y: H - M.b + 4, 'text-anchor': 'end' }, ax); t0.textContent = 0;
      const every = n > 30 ? 5 : n > 12 ? 2 : 1;
      const bars = el('g', { class: 'bars' }, svg);
      rows.forEach((r, i) => {
        const x = M.l + i * bw + gap / 2, w = Math.max(1, bw - gap), v = r[key];
        if (r.year % every === 0) { const t = el('text', { x: x + w / 2, y: H - 8, 'text-anchor': 'middle' }, ax); t.textContent = r.year; }
        if (v > 0) {
          const y = Y(v), h = H - M.b - y, rr = Math.min(4, w / 2, h);
          el('path', { d: `M${x},${H - M.b}V${y + rr}Q${x},${y} ${x + rr},${y}H${x + w - rr}Q${x + w},${y} ${x + w},${y + rr}V${H - M.b}Z`, class: 'bar' }, bars);
        }
        const hit = el('rect', { x: M.l + i * bw, y: M.t, width: bw, height: H - M.t - M.b, class: 'hit' }, bars);
        hit.addEventListener('mouseenter', () => {
          tip.innerHTML = `<b>${r.year}</b><br>${esc(L(key))}: ${v}`;
          tip.classList.add('on');
          const b = box.getBoundingClientRect(), sb = svg.getBoundingClientRect(), k = sb.width / W;
          tip.style.left = Math.min(b.width - tip.offsetWidth, (x + w) * k + 8) + 'px';
          tip.style.top = (sb.top - b.top + Y(Math.max(v, 0)) * k - 10) + 'px';
          hit.classList.add('on');
        });
        hit.addEventListener('mouseleave', () => { tip.classList.remove('on'); hit.classList.remove('on'); });
      });
      wrap.appendChild(svg);
      box.appendChild(wrap);
    });
    box.appendChild(tip);
  }

  Drupal.behaviors.achprAnalysis = {
    attach(context) {
      once('achpr-map', '#achpr-map', context).forEach(async (box) => {
        const r = await fetch(S().citations, { headers: { Accept: 'application/json' } });
        drawMap(box, document.getElementById('achpr-panel'), await r.json());
      });
      once('achpr-act', '#achpr-activity', context).forEach(async (box) => {
        const r = await fetch(S().activity, { headers: { Accept: 'application/json' } });
        drawActivity(box, await r.json());
      });
    },
  };
})(Drupal, drupalSettings, once);
