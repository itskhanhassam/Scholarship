// Everything works without JavaScript; this only makes it quicker.
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];

const menu = $('.menu-btn');
menu?.addEventListener('click', () => menu.setAttribute('aria-expanded', String(menu.getAttribute('aria-expanded') !== 'true')));
const drop = $('.drop');
document.addEventListener('click', e => { if (drop && !drop.contains(e.target)) drop.open = false; });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && drop?.open) { drop.open = false; $('summary', drop).focus(); } });

// Quick search on the home page: keep the number on the button current.
const lib = $('[data-count]');
if (lib) {
  let turn = 0;
  const count = async () => {
    const mine = ++turn;
    try {
      const { count } = await (await fetch('/api/count?' + new URLSearchParams(new FormData(lib)))).json();
      if (mine === turn) $('[data-total]', lib).textContent = `${count.toLocaleString()} scholarship${count === 1 ? '' : 's'}`;
    } catch { /* the button still works */ }
  };
  lib.addEventListener('change', count);
  if ($$('select', lib).some(s => s.value)) count();
}

// Search filters: refresh the results and the numbers beside each option without reloading the page.
const live = $('[data-live]');
if (live) {
  let turn = 0, timer;
  const address = () => {
    const f = {};
    for (const [k, v] of new FormData(live)) { const n = k.replace('[]', ''); if (v && !(n === 'sort' && v === 'relevant')) f[n] = f[n] ? f[n] + '|' + v : v; }
    const q = new URLSearchParams(f).toString();
    return '/scholarships' + (q ? '?' + q : '');
  };
  const refresh = async () => {
    const mine = ++turn, to = address();
    $('[data-results]').classList.add('busy');
    try {
      const r = await fetch(to); if (!r.ok) throw 0;
      const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
      if (mine !== turn) return;
      $('[data-results]').replaceWith($('[data-results]', doc));
      const n = new Map($$('[data-n]', doc).map(e => [e.dataset.n, e.textContent]));
      $$('[data-n]', live).forEach(e => { e.textContent = n.get(e.dataset.n); e.parentNode.classList.toggle('none', e.textContent === '0'); });
      $('[data-go]', live).textContent = $('[data-go]', doc).textContent;
      $('[data-active]').textContent = $('[data-active]', doc).textContent;
      history.replaceState(null, '', to);
    } catch { if (mine === turn) location.href = to; }
  };
  const later = ms => { clearTimeout(timer); timer = setTimeout(refresh, ms); };
  live.addEventListener('input', e => {
    if (!e.target.name) return;
    // A number of days and a month cannot both apply.
    if (e.target.name === 'month' && e.target.value) $('[name=due][value=""]', live).checked = true;
    if (e.target.name === 'due' && e.target.value) live.elements.month.value = '';
    later(/^(search|number)$/.test(e.target.type) ? 350 : 0);
  });
  live.addEventListener('submit', e => { e.preventDefault(); later(0); if (matchMedia('(max-width: 900px)').matches) $('.filters').open = false; $('[data-results]').scrollIntoView({ block: 'start' }); });
  live.addEventListener('click', e => { const b = e.target.closest('[data-min]'); if (b) { live.elements.min.value = b.dataset.min; later(0); } });
}
// On landing pages the same buttons only fill the box.
$('.filters form:not([data-live])')?.addEventListener('click', e => { const b = e.target.closest('[data-min]'); if (b) b.form.elements.min.value = b.dataset.min; });
$$('[data-find]').forEach(i => {
  i.addEventListener('input', () => { const q = i.value.trim().toLowerCase(); $$('label', i.nextElementSibling).forEach(l => { l.hidden = !$('span', l).textContent.toLowerCase().includes(q); }); });
  i.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
});
const kw = $('[data-suggest]');
if (kw) {
  let t;
  kw.addEventListener('input', () => { clearTimeout(t); t = setTimeout(async () => {
    try { const list = await (await fetch('/api/suggest?q=' + encodeURIComponent(kw.value))).json(); $('#suggest').replaceChildren(...list.map(v => new Option(v, v))); } catch { /* typing still works */ }
  }, 180); });
}
document.addEventListener('change', e => e.target.closest('[data-autosubmit]')?.requestSubmit());
// On phones the filters open as a full-screen sheet.
const sheet = $('.filters'), phone = matchMedia('(max-width: 900px)');
if (sheet) {
  const fit = () => { sheet.classList.toggle('sheet', phone.matches); sheet.open = !phone.matches; };
  sheet.addEventListener('toggle', () => $$('.top, .tabs, .crumbs, .page-head, .results > div, footer').forEach(x => { x.inert = phone.matches && sheet.open; }));
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && phone.matches) sheet.open = false; });
  phone.addEventListener('change', fit); fit();
}
const share = $('[data-share]');
if (share && (navigator.share || navigator.clipboard)) {
  share.hidden = false;
  share.addEventListener('click', async () => {
    const link = { title: $('h1').textContent, url: location.origin + location.pathname };
    try { if (navigator.share) await navigator.share(link); else { await navigator.clipboard.writeText(link.url); share.textContent = 'Link copied'; } } catch { /* closed without sharing */ }
  });
}

// Arrows for sideways rows, for people using a mouse.
$$('.reel').forEach(row => {
  const head = row.parentNode.querySelector('.sec-head'), box = document.createElement('div');
  box.className = 'arrows';
  const [back, next] = [['←', 'Scroll back', -1], ['→', 'Scroll on', 1]].map(([t, label, way]) => {
    const b = Object.assign(document.createElement('button'), { type: 'button', textContent: t });
    b.setAttribute('aria-label', label);
    b.addEventListener('click', () => row.scrollBy({ left: way * row.clientWidth * .8, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }));
    box.append(b); return b;
  });
  const sync = () => { back.disabled = row.scrollLeft < 4; next.disabled = row.scrollLeft + row.clientWidth > row.scrollWidth - 4; box.hidden = back.disabled && next.disabled; };
  head.insertBefore(box, head.children[1] || null);
  row.addEventListener('scroll', sync, { passive: true }); addEventListener('resize', sync); sync();
});

const topics = $('[data-topics]');
topics?.addEventListener('click', e => {
  const b = e.target.closest('button[data-topic]');
  if (!b) return;
  $$('button[data-topic]', topics).forEach(x => x.setAttribute('aria-pressed', String(x === b)));
  $$('li[data-topic]', topics).forEach(li => { li.hidden = !!b.dataset.topic && li.dataset.topic !== b.dataset.topic; });
});

const essay = $('[data-words]');
essay?.addEventListener('input', () => {
  const n = (essay.value.trim().match(/\S+/g) || []).length, max = +essay.dataset.words, out = $('[data-wordcount]');
  out.textContent = max ? `${n} of ${max} words` : `${n} words`;
  out.classList.toggle('over', !!max && n > max);
});

$$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {
  if (f.dataset.sure) return;
  e.preventDefault(); f.dataset.sure = '1'; $('button', f).textContent = f.dataset.confirm;
}));

// Calculators on /tools. Everything stays in the browser.
const tool = $('[data-tool]');
if (tool) {
  const out = $('.result', tool), cur = out.dataset.currency, num = n => Math.max(0, parseFloat(tool.elements[n]?.value) || 0);
  const cash = v => cur + Math.round(v).toLocaleString('en-US');
  const show = (big, ...lines) => out.replaceChildren(Object.assign(document.createElement('strong'), { textContent: big }), ...lines.map(t => Object.assign(document.createElement('span'), { textContent: t })));
  const sums = {
    'gpa-calculator'() {
      let c = 0, plain = 0, weighted = 0;
      $$('.gpa-row', tool).forEach(r => {
        const g = $('[name=grade]', r).value, k = parseFloat($('[name=credits]', r).value) || 0;
        if (g === '' || k <= 0) return;
        c += k; plain += g * k; weighted += (+g + (+g > 0 ? +$('[name=boost]', r).value : 0)) * k;
      });
      c ? show((plain / c).toFixed(2) + ' unweighted', (weighted / c).toFixed(2) + ' weighted', c + ' credits counted') : show('Choose a grade to start');
    },
    'student-loan-calculator'() {
      const p = num('amount'), r = num('rate') / 1200, n = Math.round(num('years') * 12);
      if (!p || !n) return show('Enter an amount and a number of years');
      const m = r ? p * r / (1 - (1 + r) ** -n) : p / n;
      show(cash(m) + ' a month', cash(m * n - p) + ' in interest', cash(m * n) + ' repaid in total');
    },
    'college-cost-calculator'() {
      const cost = num('tuition') + num('housing') + num('books') + num('other'), free = num('grants') + num('scholarships');
      if (!cost) return show('Enter the costs to see your net price');
      show(cash(Math.max(0, cost - free)) + ' for one year', cash(cost) + ' before aid', cash(Math.max(0, cost - free) * 4) + ' over four years at today’s prices');
    },
    'essay-word-counter'() {
      const t = tool.elements.text.value, w = (t.trim().match(/\S+/g) || []).length, max = num('limit');
      show(w.toLocaleString() + (w === 1 ? ' word' : ' words'), max ? (w > max ? (w - max) + ' over the limit' : (max - w) + ' left') : 'No limit set', t.length.toLocaleString() + ' characters', 'About ' + Math.max(1, Math.round(w / 130)) + ' min read aloud');
      out.classList.toggle('over', !!max && w > max);
    },
  };
  const run = sums[tool.dataset.tool];
  tool.addEventListener('input', run);
  tool.addEventListener('submit', e => e.preventDefault());
  $('[data-add]', tool)?.addEventListener('click', () => {
    const rows = $('.gpa-rows', tool), copy = rows.lastElementChild.cloneNode(true);
    $('[name=class]', copy).value = ''; $('[name=grade]', copy).value = ''; rows.append(copy); $('input', copy).focus();
  });
  run();
}
