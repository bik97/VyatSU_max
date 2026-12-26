(() => {
  'use strict';

  const LK = 'https://new.vyatsu.ru';
  const MARKET = 'https://market.vyatsu.ru';
  const $ = (s, r = document) => r.querySelector(s);
  const app = $('#app');
  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const WA = window.WebApp && window.WebApp.initData ? window.WebApp : null;
  if (WA) {
    document.getElementById('shell').classList.add('in-max');
    try { WA.ready(); } catch (e) {}
  }
  if (window.matchMedia) {
    matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e =>
      document.documentElement.setAttribute('data-theme', e.matches ? 'dark' : 'light'));
  }

  const chev = '<svg class="chev" viewBox="0 0 8 14" aria-hidden="true"><path d="M1 1l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2"/></svg>';
  const ext = '<svg class="ext" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>';
  const ico = d => `<span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg></span>`;
  const I = {
    check: '<path d="M20 6L9 17l-5-5"/>',
    poll: '<path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
    doc: '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M10 13h6M10 17h4"/>',
    card: '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h3"/>',
    sign: '<path d="M4 4h10l6 6v10H4z"/><path d="M8 14l2 2 4-4"/>',
    bell: '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10 21h4"/>',
    list: '<path d="M4 6h16M4 12h16M4 18h10"/>',
    job: '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V4h6v3M3 12h18"/>',
    book: '<path d="M4 19V5a2 2 0 0 1 2-2h12v18H6a2 2 0 0 1-2-2z"/>',
    choose: '<path d="M9 11l3 3 8-8"/><rect x="3" y="3" width="18" height="18" rx="3"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    retry: '<path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5"/>',
    route: '<circle cx="6" cy="19" r="2"/><circle cx="18" cy="5" r="2"/><path d="M8 19h8a3 3 0 0 0 0-6H8a3 3 0 0 1 0-6h8"/>',
    cap: '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c3 2 9 2 12 0v-5"/>',
    lib: '<path d="M4 4h5v16H4zM10 4h5v16h-5zM16 5l4 1-3 14-4-1"/>',
    mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
    cal: '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    web: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
    out: '<path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4M10 17l5-5-5-5M15 12H3"/>',
    smile: '<circle cx="12" cy="12" r="9"/><path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/>',
    people: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.2a6.5 6.5 0 0 1 3.5 5.8"/>',
    info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5h.01"/>',
    chart: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
    team: '<rect x="3" y="4" width="18" height="14" rx="2"/><path d="M8 21h8M12 18v3"/>',
    qr: '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/>',
    kaf: '<path d="M3 21h18M5 21V9l7-5 7 5v12M9 21v-6h6v6"/>',
  };
  const TAB_IC = {
    today: [['M4 10.2 12 4l8 6.2V19a1 1 0 0 1-1 1h-4.5v-5.5h-5V20H5a1 1 0 0 1-1-1z', 1]],
    schedule: [['M5 5.5h14A1.5 1.5 0 0 1 20.5 7v12a1.5 1.5 0 0 1-1.5 1.5H5A1.5 1.5 0 0 1 3.5 19V7A1.5 1.5 0 0 1 5 5.5z', 1], ['M3.5 10h17M8 3.5v4M16 3.5v4M7.5 14h3M13.5 14h3M7.5 17h3']],
    study: [['M12 7C10 5.4 7 4.9 3.5 5.4v13c3.5-.5 6.5 0 8.5 1.6 2-1.6 5-2.1 8.5-1.6v-13C17 4.9 14 5.4 12 7z', 1], ['M12 7v13']],
    office: [['M4 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v14H4z', 1], ['M8 9h8M8 13h8M8 17h4']],
    events: [['M5 5.5h14A1.5 1.5 0 0 1 20.5 7v12a1.5 1.5 0 0 1-1.5 1.5H5A1.5 1.5 0 0 1 3.5 19V7A1.5 1.5 0 0 1 5 5.5z', 1], ['M8 3.5v4M16 3.5v4M12 10.5l1.2 2.4 2.6.4-1.9 1.8.5 2.6-2.4-1.2-2.4 1.2.5-2.6-1.9-1.8 2.6-.4z']],
    moderation: [['M4 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v14H4z', 1], ['M8 12.5l3 3 5-6']],
    notifications: [['M6 9a6 6 0 1 1 12 0c0 6 2.5 8 2.5 8h-17S6 15 6 9z', 1], ['M10 20.5h4']],
    services: [['M12 3.5 3 8.3l9 4.8 9-4.8z', 1], ['M3 12.2l9 4.8 9-4.8M3 16.1l9 4.8 9-4.8']],
    profile: [['M12 3a9 9 0 1 1 0 18 9 9 0 0 1 0-18z', 1], ['M12 12.5a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM6.6 18.4c1.2-1.9 3.1-2.9 5.4-2.9s4.2 1 5.4 2.9']],
  };
  const TABS_STUDENT = [['today', 'Сегодня'], ['schedule', 'Расписание'], ['study', 'Учёба'], ['services', 'Сервисы'], ['profile', 'Профиль']];
  const TABS_STAFF = [['today', 'Сегодня'], ['schedule', 'Расписание'], ['services', 'Сервисы'], ['profile', 'Профиль']];
  const TABS_DEAN = [['office', 'Деканат / ОКР'], ['events', 'События'], ['notifications', 'Уведомления'], ['profile', 'Профиль']];
  const role = () => (S.profile && S.profile.role) || 'student';
  const isStaff = () => role() !== 'student';
  const TABS_UVR = [['moderation', 'Проверка'], ['events', 'События'], ['notifications', 'Уведомления'], ['profile', 'Профиль']];
  const isDean = () => role() === 'dean';
  const isUvr = () => role() === 'uvr';
  const isOffice = () => isDean() || isUvr();
  const home = () => isDean() ? 'office' : isUvr() ? 'moderation' : 'today';
  const isDemo = () => !!(S.profile && S.profile.demo);
  const tabsFor = () => isDean() ? TABS_DEAN : isUvr() ? TABS_UVR : isStaff() ? TABS_STAFF : TABS_STUDENT;

  const MON_G = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
  const WD = ['Воскресенье', 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота'];
  const WD_S = ['Вс', 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб'];
  const D = iso => new Date(iso + 'T00:00:00Z');
  const isoOf = d => d.toISOString().slice(0, 10);
  const addDays = (iso, n) => { const d = D(iso); d.setUTCDate(d.getUTCDate() + n); return isoOf(d); };
  const mondayOf = iso => { const w = D(iso).getUTCDay(); return addDays(iso, w === 0 ? -6 : 1 - w); };
  const dayLong = iso => { const d = D(iso); return `${WD[d.getUTCDay()]}, ${d.getUTCDate()} ${MON_G[d.getUTCMonth()]}`; };
  const dayShort = iso => { const d = D(iso); return `${WD_S[d.getUTCDay()]}, ${d.getUTCDate()} ${MON_G[d.getUTCMonth()]}`; };
  const ruToIso = s => { const m = /(\d{2})\.(\d{2})\.(\d{4})/.exec(s || ''); return m ? `${m[3]}-${m[2]}-${m[1]}` : null; };
  const ruLong = s => { const i = ruToIso(s); if (!i) return s || ''; const d = D(i); return `${d.getUTCDate()} ${MON_G[d.getUTCMonth()]} ${d.getUTCFullYear()}`; };
  const toMin = t => { const [h, m] = String(t).split(':').map(Number); return h * 60 + m; };
  const plural = (n, f) => { const a = Math.abs(n) % 100, b = a % 10; return f[a > 10 && a < 20 ? 2 : b === 1 ? 0 : b >= 2 && b <= 4 ? 1 : 2]; };
  const money = n => new Intl.NumberFormat('ru-RU', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n || 0);
  const cap = s => s ? s.charAt(0).toUpperCase() + s.slice(1) : s;
  const shortName = fio => { const p = String(fio || '').trim().split(/\s+/); return p.length < 2 ? (fio || '') : p[0] + ' ' + p.slice(1).map(x => x[0] + '.').join(' '); };
  const groupsShort = gs => [...new Set(gs || [])];
  const groupForm = g => { const m = /-(\d{2})$/.exec(String(g || '')); return m ? ({ '00': 'очная', '20': 'заочная' })[m[1]] || '' : ''; };
  const nameMiddle = fio => String(fio || '').trim().split(/\s+/).slice(1, 3).join(' ');
  const sentence = s => s && s === s.toUpperCase() && /[А-ЯA-Z]{4}/.test(s) ? cap(s.toLowerCase()) : s;
  const initials = fio => { const p = String(fio || '').trim().split(/\s+/); return ((p[1] || '')[0] || '') + ((p[0] || '')[0] || '') || '?'; };

  function msk() {
    const p = new Intl.DateTimeFormat('ru-RU', { timeZone: 'Europe/Moscow', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date());
    const g = t => (p.find(x => x.type === t) || {}).value;
    return { date: `${g('year')}-${g('month')}-${g('day')}`, min: +g('hour') * 60 + +g('minute'), hour: +g('hour') };
  }

  class ApiError extends Error { constructor(m, kind) { super(m); this.kind = kind; } }
  async function api(action, params = {}, body) {
    const q = new URLSearchParams(Object.assign({ action }, params));
    let r;
    try {
      r = await fetch('api/?' + q, body === undefined
        ? { credentials: 'same-origin' }
        : { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-Miniapp': '1' }, body: JSON.stringify(body) });
    } catch (e) { throw new ApiError('Нет соединения с сервером. Проверьте интернет.', 'net'); }
    let j;
    try { j = await r.json(); } catch (e) { throw new ApiError(`Сервер ответил не так, как ожидалось (${r.status}).`, 'bad'); }
    if (!j.ok) {
      if (j.error === 'auth' && action !== 'login' && action !== 'demo_login') authLost(j.message);
      throw new ApiError(j.message || 'Ошибка', j.error);
    }
    return j;
  }
  const fileUrl = path => 'api/?' + new URLSearchParams({ action: 'file', path });

  const BOOT = ['profile', 'schedule', 'grades', 'notifications', 'polls'];
  let S = {}, env = { demo: false, lk: true, bot: '', botOn: false };
  const notifCache = {};
  let loadedAt = null;
  const EMPTY = { schedule: () => [], grades: () => ({ book: '', terms: [] }), notifications: () => [], polls: () => [], current: () => [], pay: () => [], instructions: () => [], docs: () => ({ contracts: [], consents: [] }), campus: () => null };
  const NAMES = { schedule: 'расписание', grades: 'зачётка', notifications: 'уведомления', polls: 'опросы', current: 'аттестация', pay: 'оплата', instructions: 'инструкции', contracts: 'договоры', consents: 'согласия', profile: 'профиль', campus: 'задания и заявления' };
  const partsOf = k => k === 'docs' ? ['contracts', 'consents'] : [k];
  let health = {};
  const jobState = { q: '', on: null, mine: [] };
  const gotAt = {};
  function noteHealth(keys, j) {
    keys.flatMap(partsOf).forEach(k => {
      delete health[k];
      if ((j.failed || []).includes(k)) health[k] = 0;
      else if (j.stale && j.stale[k]) health[k] = j.stale[k];
    });
  }
  const isDown = k => partsOf(k).every(p => health[p] === 0);
  function healthNote(needs) {
    const ks = needs.flatMap(partsOf).filter(k => k in health);
    if (!ks.length) return '';
    const lost = ks.filter(k => health[k] === 0).map(k => NAMES[k] || k), old = ks.filter(k => health[k] > 0);
    const at = t => { const d = new Date(t * 1000); return (d.toDateString() === new Date().toDateString() ? '' : d.toLocaleDateString('ru-RU', { day: 'numeric', month: 'long' }) + ', ') + d.toTimeString().slice(0, 5); };
    const lines = [];
    if (lost.length) lines.push(`Не загрузилось: ${lost.join(', ')}.`);
    if (old.length) lines.push(`Сохранённые данные: ${old.map(k => `${NAMES[k] || k} (${at(health[k])})`).join(', ')}.`);
    return `<div class="warnbox" role="status"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 4 2.8 20h18.4zM12 10v4.5M12 17.2v.1"/></svg>
      <span><b>Личный кабинет отвечает не полностью</b>${esc(lines.join(' '))}<button class="link" type="button" data-act="retry">Обновить</button></span></div>`;
  }
  function resetState() { health = {}; jobState.on = null; jobState.q = ''; jobState.mine = []; S = { profile: null, schedule: null, grades: null, notifications: null, polls: null, current: null, pay: null, docs: null, instructions: null, campus: null }; loadedAt = null; }
  resetState();

  async function ensure(needs = [], force = false) {
    const miss = needs.filter(k => force || S[k] == null);
    if (!miss.length) return;
    const jobs = [];
    const extra = force ? { refresh: 1 } : {};
    if (miss.some(k => BOOT.includes(k))) {
      jobs.push(api('bootstrap', extra).then(j => { noteHealth(BOOT, j); BOOT.forEach(k => { S[k] = j[k] == null && EMPTY[k] ? EMPTY[k]() : j[k]; }); loadedAt = new Date(); }));
    }
    miss.filter(k => !BOOT.includes(k)).forEach(k => {
      jobs.push(api('section', Object.assign({ name: k }, extra)).then(j => {
        noteHealth([k], j);
        gotAt[k] = Date.now() / 1000;
        S[k] = k === 'docs' ? { contracts: j.contracts || [], consents: j.consents || [] } : j.data;
      }).catch(e => {
        if (e.kind === 'auth' || e.kind === 'net') throw e;
        const kept = S[k] != null && !isDown(k);
        partsOf(k).forEach(p => { health[p] = kept ? gotAt[k] : 0; });
        if (!kept) S[k] = EMPTY[k]();
      }));
    });
    await Promise.all(jobs);
  }

  let stack = [];
  const top = () => stack[stack.length - 1];
  let renderSeq = 0;

  function go(id, params = {}) { stack.push({ id, params }); history.pushState({ d: stack.length }, ''); show(); }
  function tab(id) { if (id === 'today') id = home(); if (isDemo()) { S.campus = null; S.notifications = null; } stack = [{ id, params: {} }]; show(); }
  function back() { if (stack.length > 1) { stack.pop(); show(); } }
  window.addEventListener('popstate', () => back());

  function updateChrome(scr) {
    const tb = $('#tabbar');
    tb.hidden = !!scr.notabs;
    if (!tb.hidden) {
      tb.innerHTML = tabsFor().map(([id, l]) => `<button type="button" data-tab="${id}" aria-current="${(typeof scr.tab === 'function' ? scr.tab() : scr.tab) === id ? 'page' : 'false'}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">${TAB_IC[id].map(([p, f]) => `<path d="${p}"${f ? ' class="f"' : ''}/>`).join('')}</svg>${l}</button>`).join('');
    }
    const canBack = stack.length > 1;
    $('#backBtn').classList.toggle('ghost', !canBack);
    $('#refreshBtn').classList.toggle('ghost', !!scr.notabs);
    if (WA && WA.BackButton) { try { canBack ? WA.BackButton.show() : WA.BackButton.hide(); } catch (e) {} }
  }

  async function show(opts = {}) {
    const cur = top();
    let scr = SCREENS[cur.id];
    if ((scr.studentOnly && isStaff()) || (scr.roles && !scr.roles.includes(role())) || (scr.demoOnly && !isDemo())) { tab('today'); return; }
    const seq = ++renderSeq;
    updateChrome(scr);
    closeSheet();
    if (!opts.keepScroll) app.scrollTop = 0;
    const needs = typeof scr.needs === 'function' ? scr.needs(cur.params) : (scr.needs || []);
    const ready = needs.every(k => S[k] != null) && (!scr.load || cur.params._data);
    if (!ready) app.innerHTML = skeleton();
    try {
      await ensure(needs, !!opts.force);
      if (scr.load && (!cur.params._data || opts.force)) cur.params._data = await scr.load(cur.params);
      if (seq !== renderSeq) return;
      const dead = !scr.partial && needs.find(isDown);
      if (dead) throw new ApiError(`Раздел «${cap(NAMES[dead] || 'Договоры и согласия')}» сейчас не отвечает. Попробуйте чуть позже.`, 'lk');
      const html = healthNote(needs) + scr.render(cur.params);
      app.innerHTML = `<section class="${scr.cls || 'screen'}"${opts.noAnim ? ' style="animation:none"' : ''}>${nbsp(html)}</section>`;
      if (scr.after) scr.after(cur.params);
      return true;
    } catch (e) {
      if (seq !== renderSeq || e.kind === 'auth') return;
      app.innerHTML = `<section class="screen"><div class="empty"><b>${e.kind === 'gone' ? 'Вакансии больше нет' : 'Не получилось загрузить'}</b>${esc(e.message)}</div>
        ${e.kind === 'gone' ? '<button class="btn sec" type="button" data-go="jobs">Все вакансии</button>' : '<button class="btn sec" type="button" data-act="retry">Попробовать ещё раз</button>'}
        ${e.kind === 'market' ? `<button class="btn sec" type="button" style="margin-top:8px" data-ext="${MARKET}/vacancy">Открыть сайт Ярмарки</button>` : ''}</section>`;
    }
  }
  const rerender = () => show({ noAnim: true, keepScroll: true });

  function skeleton() {
    const bar = (w, h, m = 10) => `<div class="sk" style="width:${w};height:${h}px;margin-bottom:${m}px"></div>`;
    return `<section class="screen" style="animation:none">${bar('60%', 28)}${bar('40%', 14, 24)}${bar('100%', 96)}${bar('100%', 96)}${bar('100%', 64)}</section>`;
  }

  function authLost(msg) {
    const demoMsg = isDemo();
    resetState();
    stack = [{ id: 'login', params: { msg: msg || '', demoMsg } }];
    show();
  }

  const nbsp = html => html.replace(/>([^<]+)</g, (m, t) => '>' + t
    .replace(/(^|[\s(«])(в|к|с|у|о|и|а|но|на|по|за|от|до|из|во|не|ни|для|без|под|над|при|про|что|как|или|№) (?=\S)/gi, '$1$2\u00a0')
    .replace(/ (–|ли|же|бы)(?=[\s,.])/g, '\u00a0$1').replace(/(\d) (₽|%|мин|ч|января|февраля|марта|апреля|мая|июня|июля|августа|сентября|октября|ноября|декабря|дн[яе][а-я]*|день)(?![а-яё])/g, '$1\u00a0$2') + '<');

  let toastT;
  function toast(t) {
    const el = $('#toast'); el.querySelector('span').textContent = t; el.classList.add('on');
    clearTimeout(toastT); toastT = setTimeout(() => el.classList.remove('on'), 2400);
  }
  function openSheet(html) { const s = $('#sheet'); s.innerHTML = '<div class="grab"></div>' + nbsp(html); s.classList.add('on'); $('#veil').classList.add('on'); }
  function closeSheet() { $('#sheet').classList.remove('on'); $('#veil').classList.remove('on'); }
  function openExternal(url) {
    if (!/^https?:\/\//i.test(url)) return;
    if (WA && WA.openLink) { try { WA.openLink(url); return; } catch (e) {} }
    window.open(url, '_blank', 'noopener');
  }
  const lkLink = (path, title, sub, icon) =>
    `<button class="cell" type="button" data-ext="${esc(LK + path)}">${icon ? ico(icon) : ''}<span class="tx"><b>${esc(title)}</b>${sub ? `<small>${esc(sub)}</small>` : ''}</span>${ext}</button>`;
  const updatedNote = () => isDemo() ? '' : loadedAt ? `<p class="updated">Данные из личного кабинета, обновлено в ${loadedAt.toTimeString().slice(0, 5)}</p>` : '';

  function kindPill(kind) {
    const k = (kind || '').toLowerCase();
    if (!k) return '';
    let c = 'mute';
    if (k.includes('лекц')) c = 'info';
    else if (/зач|экзам|защит|консульт|аттест/.test(k)) c = 'warn';
    return `<span class="pill ${c}">${esc(cap(kind))}</span>`;
  }
  const scheduleDay = iso => (S.schedule || []).find(d => d.date === iso);
  const nextDayAfter = iso => (S.schedule || []).find(d => d.date > iso && d.items.length);

  const MARKS = { 'отлично': 5, 'хорошо': 4, 'удовлетворительно': 3, 'неудовлетворительно': 2 };
  function markInfo(mark) {
    const m = (mark || '').toLowerCase().trim();
    if (m in MARKS) return { cls: 'g' + MARKS[m], num: MARKS[m], fail: MARKS[m] === 2 };
    if (m === 'зачтено') return { cls: 'g5', num: null, fail: false };
    if (!m) return { cls: '', num: null, fail: false, empty: true };
    if (/не\s*зачт|неяв|не\s*доп/.test(m)) return { cls: 'g2', num: null, fail: true };
    return { cls: '', num: null, fail: false };
  }
  const allGrades = () => (S.grades && S.grades.terms || []).flatMap(t => t.rows);
  const unconfirmed = () => allGrades().filter(r => r.canConfirm && r.confirm === 0);
  const openPolls = () => (S.polls || []).filter(p => p.open);
  const newNotifs = () => (S.notifications || []).filter(n => n.isNew);

  const SCREENS = {};

  SCREENS.login = {
    notabs: true, cls: 'screen onb',
    render: p => `
      <div class="crest"><img src="assets/img/vyatsu-owl-white.svg" alt="Логотип ВятГУ"></div>
      <h1 class="ttl">Личный кабинет ВятГУ</h1>
      <p class="lead">Пары, задания, заявления и оплата в одном окне рядом с чатом группы.</p>
      ${env.demo ? `<h2 class="h2" style="margin-top:0">Посмотреть без логина</h2>
      <div class="group">${[['student', 'Студент', 'Отметиться на паре, сдать работу, подать заявление', I.cap], ['staff', 'Преподаватель', 'Показать QR группе, проверить работы', I.people], ['dean', 'Деканат / ОКР', 'Ответить на заявления', I.doc], ['uvr', 'УВР', 'Проверить мероприятия перед публикацией', I.cal]]
        .map(([k, t, s, i]) => `<button class="cell" type="button" data-act="demo" data-role="${k}">${ico(i)}<span class="tx"><b>${t}</b><small>${s}</small></span>${chev}</button>`).join('')}</div>
      <p class="note">Люди и данные вымышленные. Роли связаны: что отправил студент, увидят деканат / ОКР и УВР.</p>` : ''}
      ${env.lk ? `${env.demo ? `<button class="btn ghost" type="button" data-act="lk-form" style="margin-top:10px" ${p.msg && !p.demoMsg ? 'hidden' : ''}>Войти с логином ЛК</button>` : ''}
      <div id="lkForm" ${env.demo && (!p.msg || p.demoMsg) ? 'hidden' : ''}>
      <form id="loginForm" autocomplete="on" novalidate>
        <label class="field"><span>Логин ЛК</span><input class="input" name="login" autocomplete="username" autocapitalize="off" spellcheck="false" required></label>
        <label class="field"><span>Пароль</span><span class="pw"><input class="input" name="password" type="password" autocomplete="current-password" required>
          <button type="button" data-act="pw" aria-label="Показать пароль"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button></span></label>
        <div class="err" id="loginErr" ${p.msg ? '' : 'hidden'}>${esc(p.msg)}</div>
        <button class="btn" type="submit" id="loginBtn" style="margin-top:14px">Войти</button>
      </form>
      <button class="btn ghost" type="button" data-ext="${LK}/account/?forgot_password=yes" style="margin-top:6px">Забыли пароль?</button>
      </div>` : ''}
      ${p.msg && (p.demoMsg || !env.lk) ? `<div class="err">${esc(p.msg)}</div>` : ''}
      <div class="bottom" ${env.lk ? '' : 'hidden'}>
        <div class="proto"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
          <span>Это прототип. Логин и пароль уходят только на сайт ЛК ВятГУ и нигде не сохраняются. Входа по номеру телефона из MAX пока нет.</span></div>
        <p class="legal">Продолжая, вы соглашаетесь с <a href="${LK}/upload/pdn/politika-obrabotki-pdn-vyatgu.pdf" target="_blank" rel="noopener">политикой обработки персональных данных</a> ВятГУ</p>
      </div>`,
    after: () => {
      const f = $('#loginForm'); if (!f) return;
      f.addEventListener('submit', async e => {
        e.preventDefault();
        const login = f.login.value.trim(), password = f.password.value;
        const err = $('#loginErr'), btn = $('#loginBtn');
        if (!login || !password) { err.textContent = 'Введите логин и пароль'; err.hidden = false; return; }
        btn.disabled = true; btn.textContent = 'Входим…'; err.hidden = true;
        try {
          const j = await api('login', {}, { login, password });
          f.password.value = '';
          resetState();
          S.profile = j.profile; env = j.env || env;
          openStart();
        } catch (ex) {
          err.textContent = ex.message; err.hidden = false;
          btn.disabled = false; btn.textContent = 'Войти';
        }
      });
    },
  };

  SCREENS.today = {
    tab: 'today', needs: () => isDemo() ? BOOT.concat('campus') : BOOT, partial: true,
    render: () => {
      const n = msk();
      const p = S.profile || {};
      const first = isStaff() ? nameMiddle(p.fio) : ((String(p.fio || '').split(/\s+/)[1]) || '');
      const hello = n.hour < 5 ? 'Доброй ночи' : n.hour < 12 ? 'Доброе утро' : n.hour < 18 ? 'Добрый день' : 'Добрый вечер';
      const day = scheduleDay(n.date);
      let h = `<div class="hello"><div><div class="h1">${hello}${first ? ', ' + esc(first) : ''}</div>
        <div class="week-tag">${esc(dayLong(n.date))}</div></div>
        <button class="avatar" type="button" data-tab="profile" aria-label="Профиль">${esc(initials(p.fio))}</button></div>`;

      if (day && day.items.length) {
        h += '<div class="timeline" aria-label="Пары сегодня">';
        day.items.forEach((it, i) => {
          const s = toMin(it.start), e = toMin(it.end);
          const st = n.min >= e ? 'past' : n.min >= s ? 'now' : '';
          let meta = esc(cap(it.kind));
          if (st === 'now') meta += '. Идёт сейчас';
          else if (!st && s - n.min <= 90) meta += `. Через ${s - n.min} мин`;
          h += `<div class="t-time ${st}"><b>${esc(it.start)}</b><small>${it.num ? it.num + ' пара' : ''}</small></div>
            <button class="t-card ${st}" type="button" data-act="pair" data-date="${day.date}" data-i="${i}">
              <div class="meta">${meta}</div><div class="name">${esc(it.subject)}</div>
              <div class="where">${it.room ? `<span>${it.url ? '' : 'Ауд. '}<b>${esc(it.room)}</b></span>` : ''}${whoLine(it) ? `<span>${esc(whoLine(it))}</span>` : ''}</div>
              ${st === 'now' ? `<div class="progress"><i style="width:${Math.round((n.min - s) / (e - s) * 100)}%"></i></div><div class="now-foot">до конца ${e - n.min} мин</div>` : ''}
            </button>`;
        });
        h += '</div>';
      } else {
        h += isDown('schedule') ? '<div class="free"><b>Расписание не загрузилось</b><small>Попробуйте обновить через несколько минут</small></div>'
          : `<div class="free"><b>Сегодня пар нет</b><small>${day ? '' : 'В расписании ЛК на этот день ничего нет'}</small></div>`;
      }
      const nx = nextDayAfter(n.date);
      if (nx) {
        const when = nx.date === addDays(n.date, 1) ? 'Завтра' : dayShort(nx.date);
        h += `<button class="link" type="button" data-act="sched-date" data-date="${nx.date}" style="margin:${day && day.items.length ? '0 0 0 72px' : '12px 0 0 4px'}">${esc(when)}: ${nx.items.length} ${plural(nx.items.length, ['пара', 'пары', 'пар'])} с ${esc(nx.items[0].start)}</button>`;
      }

      const att = [];
      if (isStaff() && day && !isDemo()) {
        const mark = day.items.filter(it => it.groups && it.groups.length && n.min >= toMin(it.start)).slice(-1)[0];
        if (mark) att.push(`<button class="cell" type="button" data-ext="${LK}/account/obr/rasp/">${ico(I.people)}<span class="tx"><b>Отметьте посещаемость</b><small>${esc(mark.subject)}, ${esc(groupsShort(mark.groups).join(', '))}</small></span>${ext}</button>`);
      }
      const unc = unconfirmed().length;
      if (unc) att.push(`<button class="cell" type="button" data-go="study">${ico(I.check)}<span class="tx"><b>Подтвердите ${unc} ${plural(unc, ['оценку', 'оценки', 'оценок'])}</b><small>Электронная зачётная книжка</small></span>${chev}</button>`);
      openPolls().slice(0, 2).forEach(pl => att.push(`<button class="cell" type="button" data-go="polls">${ico(I.poll).replace('class="ic"', 'class="ic blue"')}<span class="tx"><b>${esc(pl.title)}</b><small>Опрос ждёт ответа</small></span>${chev}</button>`));
      const nn = newNotifs().length;
      if (nn) att.push(`<button class="cell" type="button" data-go="notifications">${ico(I.bell).replace('class="ic"', 'class="ic blue"')}<span class="tx"><b>${nn} ${plural(nn, ['новое уведомление', 'новых уведомления', 'новых уведомлений'])}</b><small>От университета</small></span>${chev}</button>`);
      att.unshift(...window.LkFeatures.attention(day, n));
      h += `<h2 class="h2">Требует внимания</h2>`;
      h += att.length ? `<div class="group attn">${att.join('')}</div>`
        : `<div class="group attn"><div class="cell">${ico(I.smile).replace('class="ic"', 'class="ic green"')}<span class="tx"><b>${BOOT.some(isDown) ? 'Срочного не видно' : 'Всё в порядке'}</b><small>${BOOT.some(isDown) ? 'Но загрузились не все разделы' : isStaff() ? 'Нет новых опросов и уведомлений' : 'Нет неподтверждённых оценок и опросов'}</small></span></div></div>`;

      h += window.LkFeatures.eventsSoon();

      const ns = (S.notifications || []).slice(0, 3);
      if (ns.length) {
        h += `<div class="row-between"><h2 class="h2">Уведомления</h2><button class="link" type="button" data-go="notifications">Все</button></div>
          <div class="group plain">${ns.map(notifCell).join('')}</div>`;
      }
      return h + updatedNote();
    },
  };

  let schedSel = null;
  SCREENS.schedule = {
    tab: 'schedule', needs: () => isDemo() ? ['schedule', 'campus'] : ['schedule'],
    render: () => {
      const today = msk().date;
      if (!schedSel) schedSel = today;
      const mon = mondayOf(schedSel);
      const days = [0, 1, 2, 3, 4, 5, 6].map(i => addDays(mon, i));
      const hasSun = !!(scheduleDay(days[6]) || {}).items?.length;
      const shown = hasSun ? days : days.slice(0, 6);
      const last = shown[shown.length - 1];
      const dm = D(mon), dl = D(last);
      const range = dm.getUTCMonth() === dl.getUTCMonth()
        ? `${dm.getUTCDate()}-${dl.getUTCDate()} ${MON_G[dl.getUTCMonth()]}`
        : `${dm.getUTCDate()} ${MON_G[dm.getUTCMonth()]} – ${dl.getUTCDate()} ${MON_G[dl.getUTCMonth()]}`;
      const sel = scheduleDay(schedSel);
      let h = `<div class="row-between"><div class="h1">Расписание</div><button class="link" type="button" data-act="sched-date" data-date="${today}">Сегодня</button></div>
        <div class="week-nav">
          <button type="button" aria-label="Предыдущая неделя" data-act="sched-date" data-date="${addDays(mon, -7)}"><svg width="10" height="16" viewBox="0 0 10 16"><path d="M8 2L2 8l6 6" fill="none" stroke="currentColor" stroke-width="2.2"/></svg></button>
          <span class="sub">${range}</span>
          <button type="button" aria-label="Следующая неделя" data-act="sched-date" data-date="${addDays(mon, 7)}"><svg width="10" height="16" viewBox="0 0 10 16"><path d="M2 2l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2"/></svg></button>
        </div>
        <div class="week ${hasSun ? 'w7' : ''}" role="tablist">${shown.map(iso => {
          const d = D(iso), has = !!(scheduleDay(iso) || {}).items?.length;
          return `<button class="day ${iso === today ? 'today' : ''}" type="button" role="tab" aria-selected="${iso === schedSel}" data-act="sched-date" data-date="${iso}">${WD_S[d.getUTCDay()]}<b>${d.getUTCDate()}</b><i class="${has ? '' : 'none'}"></i></button>`;
        }).join('')}</div>`;
      h += `<p class="sub" style="margin:14px 4px 8px">${esc(dayLong(schedSel))}</p>`;
      if (sel && sel.items.length) {
        h += `<div class="stack">${sel.items.map((it, i) => `
          <button class="lesson" type="button" data-act="pair" data-date="${sel.date}" data-i="${i}">
            <div class="tm"><b>${esc(it.start)}</b><small>до ${esc(it.end)}</small></div>
            <div><div class="nm">${esc(it.subject)}</div>
              <div class="info">${[it.room ? (it.url ? it.room : 'Ауд. ' + it.room) : '', whoLine(it)].filter(Boolean).map(esc).join(' · ')}</div>
              <div class="kind">${kindPill(it.kind)}${it.elective ? '<span class="pill mute">По выбору</span>' : ''}</div></div>
          </button>`).join('')}</div>`;
      } else {
        const nx = nextDayAfter(schedSel);
        h += `<div class="empty"><b>Пар нет</b>${nx ? `Ближайшие занятия: <button class="link" type="button" data-act="sched-date" data-date="${nx.date}">${esc(dayShort(nx.date))}</button>` : 'Дальше в расписании ЛК пока ничего нет'}</div>`;
      }
      h += window.LkFeatures.eventsOn(schedSel);
      const lastDay = (S.schedule || []).slice(-1)[0];
      if (lastDay) h += `<p class="updated">В личном кабинете расписание есть до ${esc(dayShort(lastDay.date).toLowerCase())}</p>`;
      return h;
    },
  };

  const subjKey = s => String(s || '').toLowerCase().replace(/ё/g, 'е').replace(/[«»"'„“”]/g, '').replace(/\s*[-––]\s*/g, '-').replace(/\s+/g, ' ').replace(/[\s.,;]+$/, '').trim();
  const lessonsOf = name => {
    const key = subjKey(name), out = [];
    (S.schedule || []).forEach(d => d.items.forEach((it, i) => { if (subjKey(it.subject) === key) out.push({ date: d.date, i, it }); }));
    return out;
  };
  const isAhead = l => { const n = msk(); return l.date > n.date || (l.date === n.date && toMin(l.it.end) > n.min); };
  const roomText = it => it.room ? (it.url ? it.room : 'Ауд. ' + it.room) : '';
  const subjBtn = (name, cls) => top().id === 'subject' && subjKey(top().params.id) === subjKey(name) ? ''
    : `<button class="btn ${cls || ''}" type="button" data-go="subject" data-id="${esc(name)}">Весь предмет</button>`;

  function subjectsList() {
    const m = new Map();
    (S.schedule || []).forEach(d => d.items.forEach((it, i) => {
      const k = subjKey(it.subject); if (!k) return;
      if (!m.has(k)) m.set(k, { name: it.subject, next: null });
      const l = { date: d.date, i, it };
      if (!m.get(k).next && isAhead(l)) m.get(k).next = l;
    }));
    return [...m.values()].sort((a, b) => a.name.localeCompare(b.name, 'ru'));
  }
  SCREENS.subjects = {
    tab: () => isStaff() ? 'services' : 'study', needs: ['profile', 'schedule'],
    render: () => {
      const list = subjectsList();
      return '<div class="h1">Предметы</div><p class="sub">Из расписания личного кабинета</p>' + (list.length
        ? `<div class="group" style="margin-top:14px">${list.map(s => `<button class="cell" type="button" data-go="subject" data-id="${esc(s.name)}">${ico(I.book)}<span class="tx"><b>${esc(s.name)}</b><small>${s.next ? `${esc(dayShort(s.next.date))}, ${esc(s.next.it.start)}` : 'Занятий впереди нет'}</small></span>${chev}</button>`).join('')}</div>`
        : '<div class="empty"><b>Предметов нет</b>В расписании личного кабинета пока ничего нет</div>');
    },
  };
  SCREENS.subject = {
    tab: () => isStaff() ? 'services' : 'study', partial: true,
    needs: () => (isStaff() ? ['profile', 'schedule'] : ['profile', 'schedule', 'grades', 'current']).concat(isDemo() ? 'campus' : []),
    render: p => {
      const staff = isStaff(), key = subjKey(p.id), all = lessonsOf(p.id), ahead = all.filter(isAhead);
      const uniq = a => [...new Set(a.filter(Boolean))];
      let h = `<div class="h1" style="font-size:24px">${esc(all.length ? all[0].it.subject : sentence(p.id))}</div><div class="kinds">${uniq(all.map(l => l.it.kind)).map(kindPill).join('')}</div>`;

      if (staff) {
        const gs = uniq(all.flatMap(l => l.it.groups || [])).sort();
        if (gs.length) h += `<h2 class="h2">Группы</h2><div class="group plain">${gs.map(g => `<div class="cell"><span class="tx"><b>${esc(g)}</b></span>${groupForm(g) ? `<span class="end">${groupForm(g)}</span>` : ''}</div>`).join('')}</div>`;
      } else {
        const who = new Map();
        all.forEach(l => (l.it.teachers || []).forEach(t => { if (!who.has(t)) who.set(t, new Set()); if (l.it.kind) who.get(t).add(l.it.kind); }));
        if (who.size) h += `<h2 class="h2">${who.size > 1 ? 'Преподаватели' : 'Преподаватель'}</h2><div class="group plain">${[...who].map(([t, k]) => `<div class="cell"><span class="tx"><b>${esc(t)}</b>${k.size ? `<small>${esc([...k].join(', '))}</small>` : ''}</span></div>`).join('')}</div>`;
      }

      h += window.LkFeatures.subjectBlock(all.length ? all[0].it.subject : p.id);
      h += '<h2 class="h2">Ближайшие занятия</h2>';
      if (isDown('schedule')) h += '<div class="group plain"><div class="cell"><span class="tx"><small>Расписание не загрузилось</small></span></div></div>';
      else if (!ahead.length) h += '<div class="group plain"><div class="cell"><span class="tx"><small>Занятий впереди нет</small></span></div></div>';
      else {
        h += `<div class="group">${ahead.slice(0, 5).map(l => `<button class="cell" type="button" data-act="pair" data-date="${l.date}" data-i="${l.i}"><span class="tx"><b>${esc(dayShort(l.date))}, ${esc(l.it.start)}</b><small>${esc([cap(l.it.kind), roomText(l.it), staff ? groupsShort(l.it.groups).join(', ') : ''].filter(Boolean).join(', '))}</small></span>${chev}</button>`).join('')}</div>`;
        if (ahead.length > 5) h += `<p class="note">И ещё ${ahead.length - 5}, последнее: ${esc(dayShort(ahead[ahead.length - 1].date))}.</p>`;
      }

      if (!staff) {
        const marks = (S.grades && S.grades.terms || []).flatMap(t => t.rows.filter(r => subjKey(r.subject) === key).map(r => ({ r, term: t.label })));
        h += '<h2 class="h2">Оценки</h2>' + (marks.length
          ? `<div class="group plain">${marks.map(({ r, term }) => `<div class="grade"><span class="tx"><b>${esc(r.type || 'Оценка')}</b><small>${esc([term, r.date].filter(Boolean).join(', '))}</small></span><span class="mark ${markInfo(r.mark).cls}"><b>${esc(r.mark || '–')}</b></span></div>`).join('')}</div>`
          : `<div class="group plain"><div class="cell"><span class="tx"><small>${isDown('grades') ? 'Зачётка не загрузилась' : 'В зачётке этого предмета пока нет'}</small></span></div></div>`);
        const cur = (S.current || []).flatMap(t => t.blocks.flatMap(b => b.rows.filter(r => subjKey(r.subject) === key).map(r => ({ r, sub: [t.label, b.title].filter(Boolean).join(', ') }))));
        if (cur.length) h += `<h2 class="h2">Текущая аттестация</h2><div class="group plain">${cur.map(({ r, sub }) => `<div class="grade"><span class="tx"><b>${esc(r.form || 'Контроль')}</b><small>${esc(sub)}</small></span><span class="pill ${currentCls(r.result)}">${esc(r.result || '–')}</span></div>`).join('')}</div>`;
      }

      h += `<h2 class="h2">Материалы</h2><div class="group">
        ${staff ? '' : lkLink('/account/obr/rp/', 'Рабочая программа', 'На сайте личного кабинета', I.book)}
        <button class="cell" type="button" data-ext="https://e.vyatsu.ru">${ico(I.cap)}<span class="tx"><b>Moodle</b><small>Электронные курсы</small></span>${ext}</button>
      </div><p class="note">Открывается список всех программ и курсов: прямых ссылок на предмет пока нет.</p>`;
      return h;
    },
  };

  const roomCache = {};
  const ROOM_RE = /^\s*(\d{1,2}-\d[0-9a-zа-яё./]*)\s*$/i;
  async function fillRoom(name) {
    const m = ROOM_RE.exec(name || ''); if (!m) return;
    const key = m[1].toLowerCase();
    try {
      if (!roomCache[key]) roomCache[key] = await api('room', { name: key });
      const { data: r, asOf } = roomCache[key], el = $('#sheet.on [data-room]');
      if (!r || !el || el.dataset.room !== name) return;
      const has = [r.projector && 'проектор', r.screen && 'экран', r.tv && 'телевизор', r.sound && 'звук', r.board && `доска ${r.board}`, r.pcs && `компьютеры: ${r.pcs}`].filter(Boolean);
      const floor = /^\d+$/.test(r.floor || '') ? `${r.floor} этаж` : /^цок/i.test(r.floor || '') ? 'цокольный этаж' : '';
      const lines = [[floor, r.seats ? `${r.seats} ${plural(r.seats, ['место', 'места', 'мест'])}` : ''].filter(Boolean).join(', '), has.join(', ')].filter(Boolean).map(cap);
      if (lines.length) el.innerHTML = lines.map(esc).join('<br>') + `<br><i>По данным на ${esc(asOf)}</i>`;
    } catch (e) { }
  }

  function whoLine(it) {
    if (isStaff()) return groupsShort(it.groups).join(', ');
    return (it.teachers || []).map(shortName).join(', ');
  }

  function pairSheet(date, i) {
    const day = scheduleDay(date); const it = day && day.items[+i];
    if (!it) return;
    const staff = isStaff();
    const gs = it.groups || [];
    openSheet(`${kindPill(it.kind)}
      <h3 style="margin-top:10px">${esc(it.subject)}</h3>
      <p class="sub">${esc(dayLong(date))}, ${esc(it.start)}-${esc(it.end)}${it.num ? `, ${it.num} пара` : ''}</p>
      <dl class="kv">
        ${it.room ? `<dt>${it.url ? 'Где' : 'Аудитория'}</dt><dd>${it.url ? `<button class="link" type="button" data-ext="${esc(it.url)}">Ссылка на занятие</button>` : `${esc(it.room)}<small class="room" data-room="${esc(it.room)}"></small>`}</dd>` : ''}
        ${it.teachers.length ? `<dt>${it.teachers.length > 1 ? 'Преподаватели' : 'Преподаватель'}</dt><dd>${it.teachers.map(esc).join('<br>')}</dd>` : ''}
        ${staff && gs.length ? `<dt>${gs.length > 1 ? 'Группы' : 'Группа'}</dt><dd>${gs.map(g => `${esc(g)}${groupForm(g) ? ` <small class="sub">${groupForm(g)}</small>` : ''}`).join('<br>')}</dd>` : ''}
        ${!staff && S.profile && S.profile.group ? `<dt>Группа</dt><dd>${esc(S.profile.group)}</dd>` : ''}
        ${it.elective ? '<dt>Тип</dt><dd>Дисциплина по выбору</dd>' : ''}
      </dl>
      ${staff && gs.length > 1 ? `<p class="note" style="margin-top:0">Одна пара для ${gs.length} ${plural(gs.length, ['группы', 'групп', 'групп'])} сразу: в ЛК она записана отдельно на каждую группу.</p>` : ''}
      ${window.LkFeatures.pairBlock(date, it)}
      <div class="btn-row">
        ${staff && gs.length && !isDemo() ? `<button class="btn" type="button" data-ext="${LK}/account/obr/rasp/">Посещаемость</button>` : ''}
        <button class="btn sec" type="button" data-act="share-pair" data-date="${date}" data-i="${i}">Поделиться</button>
        ${staff && gs.length && !isDemo() ? '' : subjBtn(it.subject)}
      </div>
      ${staff && gs.length && !isDemo() ? `<div style="margin-top:10px">${subjBtn(it.subject, 'sec')}</div>` : ''}
      ${staff && gs.length && !isDemo() ? '<p class="note">Отметить присутствующих и «Пара проведена» пока можно на сайте ЛК, в разделе «Расписание».</p>' : ''}`);
    if (it.room && !it.url) fillRoom(it.room);
  }

  const studyState = { seg: 'grades', term: null, cterm: null };
  SCREENS.study = {
    tab: 'study', studentOnly: true,
    needs: () => studyState.seg === 'current' ? ['profile', 'grades', 'current'] : ['profile', 'grades'],
    render: () => {
      const p = S.profile || {};
      const subLine = [p.level, p.course ? p.course + ' курс' : '', p.dirName].filter(Boolean).join(', ');
      let h = `<div class="h1">Учёба</div><p class="sub">${esc(subLine)}</p>
        <div class="segctl" role="tablist">${[['grades', 'Зачётка'], ['current', 'Аттестация'], ['plan', 'План']].map(([k, l]) =>
          `<button type="button" role="tab" aria-selected="${studyState.seg === k}" data-act="seg" data-seg="${k}">${l}</button>`).join('')}</div>`;
      if (studyState.seg === 'grades') h += gradesPane();
      else if (studyState.seg === 'current') h += currentPane();
      else h += planPane();
      return h;
    },
  };

  function defaultTerm(terms) {
    const sem = terms.filter(t => /семестр/.test(t.label) && (t.rows || t.blocks || []).length);
    return (sem[sem.length - 1] || terms[0] || {}).id;
  }

  function gradesPane() {
    const terms = (S.grades && S.grades.terms) || [];
    if (!terms.length) return '<div class="empty"><b>Зачётка пуста</b>Оценок в личном кабинете пока нет</div>';
    if (!terms.some(t => t.id === studyState.term)) studyState.term = defaultTerm(terms);
    const t = terms.find(x => x.id === studyState.term);
    let h = `<div class="chips" role="group" aria-label="Семестр">${terms.map(x =>
      `<button class="chip" type="button" aria-pressed="${x.id === t.id}" data-act="term" data-term="${esc(x.id)}">${esc(x.label)}</button>`).join('')}</div>`;
    const nums = t.rows.map(r => markInfo(r.mark).num).filter(x => x != null);
    const passed = t.rows.filter(r => { const m = markInfo(r.mark); return !m.fail && !m.empty; }).length;
    const debts = t.rows.filter(r => markInfo(r.mark).fail).length;
    const avg = nums.length ? (nums.reduce((a, b) => a + b, 0) / nums.length).toFixed(2).replace('.', ',') : '–';
    h += `<div class="summary"><div><b>${avg}</b><small>средний балл</small></div><div><b>${passed}/${t.rows.length}</b><small>сдано</small></div><div><b>${debts}</b><small>${plural(debts, ['долг', 'долга', 'долгов'])}</small></div></div>`;
    const idx = r => t.rows.indexOf(r);
    const isSem = /семестр/.test(t.label);
    const groups = isSem
      ? [['Экзамены', t.rows.filter(r => /экзам/i.test(r.type))], ['Зачёты', t.rows.filter(r => /зач[её]т/i.test(r.type))], ['Другое', t.rows.filter(r => !/экзам|зач[её]т/i.test(r.type))]]
      : [[t.label === 'Практика' ? 'Практики' : 'Курсовые работы и проекты', t.rows]];
    groups.filter(g => g[1].length).forEach(([title, rows]) => {
      h += `<h2 class="h2">${esc(title)}</h2><div class="group">${rows.map(r => gradeRow(r, idx(r))).join('')}</div>`;
    });
    h += `<p class="note">Если оценка указана неверно, откройте её: подтвердить или оспорить оценку пока можно на сайте личного кабинета.</p>`;
    return h;
  }

  function gradeRow(r, i) {
    const m = markInfo(r.mark);
    let st = '';
    if (r.canConfirm) st = r.confirm === 1 ? '<small class="okc">подтверждена</small>' : r.confirm === 2 ? '<small class="bad">оспорена</small>' : '<small>подтвердите</small>';
    return `<button class="grade" type="button" data-act="grade" data-i="${i}">
      <span class="tx"><b>${esc(r.subject)}</b><small>${esc([r.type !== 'Экзамен' && !/^зач[её]т$/i.test(r.type) ? r.type : '', r.date, shortName(r.teacher) === r.teacher ? r.teacher : shortName(r.teacher)].filter(Boolean).join(', '))}</small></span>
      <span class="mark ${m.cls}"><b>${esc(r.mark || '–')}</b>${st}</span></button>`;
  }

  function gradeSheet(i) {
    const t = (S.grades.terms || []).find(x => x.id === studyState.term);
    const r = t && t.rows[+i]; if (!r) return;
    const st = !r.canConfirm ? '' : r.confirm === 1 ? 'Вы подтвердили оценку' : r.confirm === 2 ? 'Вы не подтвердили оценку' : 'Ждёт вашего подтверждения';
    openSheet(`<h3>${esc(r.subject)}</h3>
      <p class="sub">${esc([r.type, r.hours ? r.hours + ' ч' : '', r.zet ? String(r.zet).replace('.', ',') + ' ЗЕТ' : ''].filter(Boolean).join(', '))}</p>
      <dl class="kv"><dt>Оценка</dt><dd>${esc(r.mark || '–')}</dd><dt>Дата</dt><dd>${esc(r.date || '–')}</dd><dt>Преподаватель</dt><dd>${esc(r.teacher || '–')}</dd>${st ? `<dt>Статус</dt><dd>${esc(st)}</dd>` : ''}</dl>
      ${isDemo() && r.canConfirm && r.confirm === 0 ? `<div class="btn-row"><button class="btn" type="button" data-act="confirm" data-key="${esc(r.key)}" data-ok="1">Подтвердить</button><button class="btn sec" type="button" data-act="confirm" data-key="${esc(r.key)}">Оспорить</button></div>` : r.canConfirm && r.confirm === 0 ? `<button class="btn" type="button" data-ext="${LK}/account/documents/ezk/">Подтвердить на сайте ЛК</button>
        <p class="note">В следующей версии подтверждать оценку можно будет прямо здесь.</p>` : ''}
      <div style="margin-top:10px">${subjBtn(r.subject, 'sec')}</div>`);
  }

  function currentCls(result) {
    const v = (result || '').toLowerCase();
    return /не\s*посещ/.test(v) ? 'bad' : /не\s*аттест/.test(v) ? 'warn' : /аттест/.test(v) ? 'ok' : 'mute';
  }

  function currentPane() {
    const terms = S.current || [];
    if (!terms.length) return '<div class="empty"><b>Результатов пока нет</b>Текущая аттестация появится после контрольной недели</div>';
    if (!terms.some(t => t.id === studyState.cterm)) studyState.cterm = terms[terms.length - 1].id;
    const t = terms.find(x => x.id === studyState.cterm);
    let h = `<div class="chips" role="group" aria-label="Семестр">${terms.map(x =>
      `<button class="chip" type="button" aria-pressed="${x.id === t.id}" data-act="cterm" data-term="${esc(x.id)}">${esc(x.label)}</button>`).join('')}</div>`;
    t.blocks.forEach(b => {
      if (t.blocks.length > 1) h += `<p class="block-title">${esc(b.title)}</p>`;
      h += `<div class="group">${b.rows.map(r => {
        const c = currentCls(r.result);
        return `<button class="grade" type="button" data-go="subject" data-id="${esc(r.subject)}"><span class="tx"><b>${esc(r.subject)}</b><small>${esc(r.teacher.split(',').map(s => shortName(s.trim())).join(', '))}</small></span><span class="pill ${c}">${esc(r.result || '–')}</span></button>`;
      }).join('')}</div>`;
    });
    return h + '<p class="note">«Не посещал» выставляет преподаватель по журналу посещаемости. Вопросы – в деканат / ОКР.</p>';
  }

  function planPane() {
    return `<div class="group" style="margin-bottom:14px"><button class="cell" type="button" data-go="subjects">${ico(I.book)}<span class="tx"><b>Предметы</b><small>Занятия, преподаватели и оценки по каждому</small></span>${chev}</button></div>
    <div class="group">
      ${lkLink('/account/obr/uchp/', 'Учебный план', 'Дисциплины, ЗЕТ и формы контроля', I.list)}
      ${lkLink('/account/obr/rp/', 'Рабочие программы', 'Учебно-методические материалы', I.book)}
      ${lkLink('/account/documents/spec_v/', 'Дисциплины по выбору', 'Выбор на следующий год', I.choose)}
      ${lkLink('/account/obr/fos/', 'Тестирование по компетенциям', 'Сроки и доступ к тестам', I.clock)}
      ${lkLink('/account/obr/retake/', 'Пересдачи', 'Раздел в разработке на сайте', I.retry)}
      ${lkLink('/account/obr/iot/iuchp/', 'Индивидуальная траектория', 'Тема и руководитель исследования', I.route)}
    </div><p class="note">Эти разделы пока открываются на сайте личного кабинета.</p>`;
  }

  SCREENS.services = {
    tab: 'services', needs: ['notifications', 'polls'], partial: true,
    render: () => {
      const op = openPolls().length, nn = newNotifs().length;
      if (isStaff()) return staffServices(op, nn);
      return `<div class="h1">Сервисы</div>
        <h2 class="h2">Документы и оплата</h2>
        <div class="group">
          <button class="cell" type="button" data-go="pay">${ico(I.card)}<span class="tx"><b>Оплата обучения</b><small>График платежей и оплаты по договору</small></span>${chev}</button>
          <button class="cell" type="button" data-go="docs">${ico(I.sign)}<span class="tx"><b>Договоры и согласия</b><small>Подписанные документы</small></span>${chev}</button>
          <button class="cell" type="button" data-go="polls">${ico(I.poll)}<span class="tx"><b>Опросы и анкеты</b></span>${op ? `<span class="end"><span class="badge">${op}</span></span>` : ''}${chev}</button>
          <button class="cell" type="button" data-go="notifications">${ico(I.bell)}<span class="tx"><b>Уведомления</b></span>${nn ? `<span class="end"><span class="badge">${nn}</span></span>` : ''}${chev}</button>
          ${isDemo() ? `<button class="cell" type="button" data-go="apps">${ico(I.doc)}<span class="tx"><b>Заявления и справки</b><small>Подать и узнать решение</small></span>${chev}</button>
          <button class="cell" type="button" data-go="tasks">${ico(I.book)}<span class="tx"><b>Задания</b><small>Сроки, ответы и оценки</small></span>${chev}</button>` : lkLink('/account/doc_creator/', 'Заявления и справки', 'Пока на сайте ЛК', I.doc)}
        </div>
        ${eventsCell()}
        <h2 class="h2">Карьера</h2>
        <div class="group">
          <button class="cell" type="button" data-go="jobs">${ico(I.job)}<span class="tx"><b>Ярмарка вакансий</b><small>Работа, подработка и практика</small></span>${chev}</button>
          <button class="cell" type="button" data-ext="${MARKET}/for_graduate/resume">${ico(I.doc)}<span class="tx"><b>Конструктор резюме</b><small>Готовое резюме в PDF</small></span>${ext}</button>
          <button class="cell" type="button" data-ext="${MARKET}/self-test">${ico(I.smile)}<span class="tx"><b>Карьерные тесты</b><small>Интересы, ценности, роль в команде</small></span>${ext}</button>
          <button class="cell" type="button" data-ext="${MARKET}/consultation">${ico(I.team)}<span class="tx"><b>Карьерная консультация</b><small>Запись к специалисту Центра занятости</small></span>${ext}</button>
        </div>
        <h2 class="h2">Ресурсы университета</h2>
        <div class="group">
          <button class="cell" type="button" data-ext="https://e.vyatsu.ru">${ico(I.cap)}<span class="tx"><b>Moodle</b><small>Электронные курсы</small></span>${ext}</button>
          <button class="cell" type="button" data-ext="https://lib.vyatsu.ru">${ico(I.lib)}<span class="tx"><b>Библиотека</b></span>${ext}</button>
          <button class="cell" type="button" data-ext="https://login.microsoftonline.com">${ico(I.mail)}<span class="tx"><b>Студенческая почта</b></span>${ext}</button>
          <button class="cell" type="button" data-ext="https://www.vyatsu.ru/studentu-1/spravochnaya-informatsiya/raspisanie.html">${ico(I.cal)}<span class="tx"><b>Расписание на сайте вуза</b><small>Все группы и преподаватели</small></span>${ext}</button>
        </div>`;
    },
  };

  const eventsCell = () => `<h2 class="h2">Жизнь вуза</h2><div class="group">${isDemo()
    ? `<button class="cell" type="button" data-go="events">${ico(I.cal)}<span class="tx"><b>Календарь событий</b><small>Записаться или предложить своё</small></span>${chev}</button>`
    : `<button class="cell" type="button" data-ext="https://new.vyatsu.ru/events_registration/new/">${ico(I.cal)}<span class="tx"><b>Мероприятия</b><small>Регистрация на сайте вуза</small></span>${ext}</button>`}</div>`;
  function staffServices(op, nn) {
    return `<div class="h1">Сервисы</div>
      <h2 class="h2">Преподавателю</h2>
      <div class="group">
        <button class="cell" type="button" data-go="subjects">${ico(I.book)}<span class="tx"><b>Мои предметы</b><small>Занятия и группы по каждому</small></span>${chev}</button>
        ${isDemo() ? `<button class="cell" type="button" data-go="work">${ico(I.check)}<span class="tx"><b>Работы на проверку</b><small>Прочитать и поставить оценку</small></span>${chev}</button>
        <button class="cell" type="button" data-go="journal">${ico(I.list)}<span class="tx"><b>Журнал нагрузки</b><small>Проведённые часы, кабинет кафедры</small></span>${chev}</button>` : lkLink('/account/obr/rasp/', 'Посещаемость', 'Отметка студентов на парах', I.people)}
        ${lkLink('/account/obr/rasp/index_copy.php', 'Виртуальные ведомости', 'Ведомости по парам', I.list)}
        ${lkLink('/account/documents/atn/', 'Аттестационная неделя', 'Аттестационные ведомости', I.check)}
        ${lkLink('/account/documents/spec_v/', 'Дисциплины по выбору', '', I.choose)}
      </div>
      ${eventsCell()}
      <h2 class="h2">Документы</h2>
      <div class="group">
        <button class="cell" type="button" data-go="instructions">${ico(I.info)}<span class="tx"><b>Инструкции</b><small>Сервисы вуза, Moodle, Teams, почта</small></span>${chev}</button>
        <button class="cell" type="button" data-go="docs">${ico(I.sign)}<span class="tx"><b>Договоры и согласия</b><small>Доп. соглашения и согласия на обработку ПД</small></span>${chev}</button>
        <button class="cell" type="button" data-go="polls">${ico(I.poll)}<span class="tx"><b>Опросы и анкеты</b></span>${op ? `<span class="end"><span class="badge">${op}</span></span>` : ''}${chev}</button>
        <button class="cell" type="button" data-go="notifications">${ico(I.bell)}<span class="tx"><b>Уведомления</b></span>${nn ? `<span class="end"><span class="badge">${nn}</span></span>` : ''}${chev}</button>
        ${lkLink('/account/documents/dognir/', 'Договоры НИР и ДПО', 'Распределение финансов', I.card)}
      </div>
      <h2 class="h2">Ресурсы университета</h2>
      <div class="group">
        <button class="cell" type="button" data-go="jobs">${ico(I.job)}<span class="tx"><b>Ярмарка вакансий</b><small>Работа и практика для студентов</small></span>${chev}</button>
        <button class="cell" type="button" data-ext="https://e.vyatsu.ru">${ico(I.cap)}<span class="tx"><b>Moodle</b><small>Электронные курсы</small></span>${ext}</button>
        <button class="cell" type="button" data-ext="https://mail.vyatsu.ru/owa">${ico(I.mail)}<span class="tx"><b>Корпоративная почта</b></span>${ext}</button>
        <button class="cell" type="button" data-ext="https://teams.microsoft.com">${ico(I.team)}<span class="tx"><b>MS Teams</b></span>${ext}</button>
        <button class="cell" type="button" data-ext="https://lib.vyatsu.ru">${ico(I.lib)}<span class="tx"><b>Библиотека</b></span>${ext}</button>
        <button class="cell" type="button" data-ext="https://www.vyatsu.ru/studentu-1/spravochnaya-informatsiya/raspisanie.html">${ico(I.cal)}<span class="tx"><b>Расписание на сайте вуза</b><small>Все группы и преподаватели</small></span>${ext}</button>
      </div>
      <p class="note">Разделы со стрелкой открываются на своих сайтах.</p>`;
  }

  const JOB_AXES = [['direction', 'Направление'], ['employment', 'Занятость'], ['feature', 'Дополнительно'], ['location', 'Где']];
  const DIR_MAP = [[/^(01|02|09|10)/, ['IT']], [/^(03|04|05|06|35|36)/, ['Естественно']], [/^37/, ['Гуманитар', 'Социально']], [/^(38|39|41|43)/, ['Социально']],
    [/^40/, ['Юридич']], [/^42/, ['Гуманитар', 'Социально']], [/^(44|49)/, ['Педагог']], [/^(45|46|47|48|5[0-5])/, ['Гуманитар']], [/^(0[78]|1[1-9]|2[0-9])/, ['Технич']]];
  function myDirections(filters) {
    const code = !isStaff() && S.profile && S.profile.dirCode || '', m = DIR_MAP.find(x => x[0].test(code));
    return m ? (filters.direction || []).filter(d => m[1].some(n => d.name.includes(n))).map(d => d.id) : [];
  }
  const jobQuery = page => {
    const q = { page };
    if (jobState.q) q.search = jobState.q;
    Object.entries(jobState.on || {}).forEach(([k, ids]) => { if (ids.length) q[k] = ids.join(','); });
    return q;
  };
  const jobsPage = page => api('vacancies', jobQuery(page));
  const jobCount = n => `${n} ${plural(n, ['вакансия', 'вакансии', 'вакансий'])}`;
  const jobOn = (k, id) => ((jobState.on || {})[k] || []).includes(id);
  const staleNote = t => t ? `<p class="note">Ярмарка сейчас не отвечает. Показаны данные на ${esc(new Date(t * 1000).toLocaleString('ru-RU', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }))}.</p>` : '';
  const jobChip = (k, f, x) => `<button class="chip" type="button" aria-pressed="${jobOn(k, f.id)}" data-act="job-filter" data-k="${k}" data-id="${f.id}">${esc(f.name)}${x}</button>`;

  SCREENS.jobs = {
    tab: 'services', needs: ['profile'], partial: true,
    load: async () => {
      if (!jobState.on) {
        const all = await jobsPage(1);
        jobState.mine = myDirections(all.data.filters);
        jobState.on = { direction: jobState.mine.slice() };
        if (!jobState.mine.length) return Object.assign(all.data, { staleAt: all.staleAt });
      }
      const j = await jobsPage(1);
      return Object.assign(j.data, { staleAt: j.staleAt });
    },
    render: p => {
      const d = p._data, n = Object.values(jobState.on).reduce((a, x) => a + x.length, 0);
      const active = JOB_AXES.flatMap(([k]) => (d.filters[k] || []).filter(f => jobOn(k, f.id)).map(f => jobChip(k, f, ' ×')));
      const isMine = jobState.mine.length && jobState.mine.join() === (jobState.on.direction || []).join();
      return `<div class="h1">Ярмарка вакансий</div><p class="sub">${jobCount(d.total)}${isMine ? ' с учётом вашего направления' : ''}</p>
        <form id="jobForm" class="job-search"><input class="input" id="jobQ" type="search" enterkeyhint="search" maxlength="100" placeholder="Должность" value="${esc(jobState.q)}" aria-label="Поиск вакансий"><button class="btn sec" type="submit">Найти</button></form>
        <div class="chips"><button class="chip" type="button" data-act="job-filters">Фильтры${n ? ` (${n})` : ''}</button>${active.join('')}</div>${staleNote(d.staleAt)}
        ${d.items.length ? `<div class="group plain" id="jobList">${d.items.map(jobCell).join('')}</div>` : `<div class="empty"><b>Ничего не нашлось</b>Измените запрос или уберите фильтры<br><button class="link" type="button" data-act="job-reset">Показать все вакансии</button></div>`}
        ${d.page < d.pages ? '<button class="btn sec" type="button" data-act="job-more" style="margin-top:12px">Показать ещё</button>' : ''}
        <p class="note">Вакансии публикует Центр карьеры ВятГУ на market.vyatsu.ru.</p>`;
    },
    after: p => $('#jobForm').addEventListener('submit', e => { e.preventDefault(); jobState.q = $('#jobQ').value.trim(); jobsReload(p); }),
  };
  function jobCell(v) {
    return `<button class="cell job" type="button" data-go="job" data-id="${v.id}"><span class="tx"><b>${esc(v.name)}</b>${v.salary ? `<span class="sal">${esc(v.salary)}</span>` : ''}<small>${esc(v.employer || '')}</small><small>${esc([v.employment.join(', '), v.updated ? 'обновлена ' + jobDate(v.updated) : ''].filter(Boolean).join(', '))}</small></span>${chev}</button>`;
  }
  const jobDate = iso => { const d = D(iso); return `${d.getUTCDate()} ${MON_G[d.getUTCMonth()]}${iso.slice(0, 4) === msk().date.slice(0, 4) ? '' : ' ' + iso.slice(0, 4)}`; };
  function jobsReload(p) { delete p._data; return show({ noAnim: true }); }

  function jobFiltersSheet() {
    const f = top().params._data.filters;
    openSheet(`<h3>Фильтры</h3>${JOB_AXES.filter(([k]) => (f[k] || []).length).map(([k, t]) => `<p class="block-title">${t}</p><div class="chips wrap">${f[k].map(x => jobChip(k, x, ` <i>${x.count}</i>`)).join('')}</div>`).join('')}
      <div class="btn-row" style="margin-top:16px"><button class="btn" type="button" data-act="job-apply">Показать</button><button class="btn sec" type="button" data-act="job-reset">Сбросить</button></div>`);
  }

  SCREENS.job = {
    tab: 'services',
    load: async p => { const j = await api('vacancy', { id: p.id }); return Object.assign(j.data, { staleAt: j.staleAt }); },
    render: p => {
      const v = p._data, c = v.contacts, has = c.person || c.phone || c.email || c.additional.length;
      const tel = /(?:\+7|8)[\s(-]*\d{3,5}[\d\s()-]{5,}\d/.exec(c.phone || '');
      const mail = /[^\s,;<>]+@[^\s,;<>]+\.[a-zа-я]{2,}/i.exec(c.email || '');
      const row = (k, t) => t ? `<div class="cell"><span class="tx"><small>${k}</small><b>${esc(t)}</b></span></div>` : '';
      return `<div class="h1" style="font-size:24px">${esc(v.name)}</div>
        ${v.salary ? `<p class="job-sal">${esc(v.salary)}</p>` : ''}${v.salary_notes.map(t => `<p class="sub">${esc(cap(t))}</p>`).join('')}
        <p class="sub" style="margin-top:6px">${esc(v.employer || '')}</p>
        <div class="kinds">${v.employment.concat(v.features).map(t => `<span class="pill mute">${esc(t)}</span>`).join('')}</div>${staleNote(v.staleAt)}
        ${v.sections.map(s => `${s.title ? `<h2 class="h2">${esc(s.title)}</h2>` : '<div style="height:14px"></div>'}<div class="article"><ul>${s.items.map(t => `<li>${esc(t)}</li>`).join('')}</ul></div>`).join('')}
        <h2 class="h2">Как откликнуться</h2>
        ${has ? `<button class="btn" type="button" data-act="job-contacts">Показать контакты</button>
        <div id="jobContacts" hidden><div class="group plain">${row('Контактное лицо', c.person)}${row('Телефон', c.phone)}${row('Почта', c.email)}${row('Дополнительно', c.additional.join(' '))}</div>
          ${tel || mail ? `<div class="btn-row" style="margin-top:12px">${tel ? `<a class="btn" href="tel:${tel[0].replace(/[^\d+]/g, '')}">Позвонить</a>` : ''}${mail ? `<a class="btn sec" href="mailto:${esc(mail[0])}">Написать</a>` : ''}</div>` : ''}</div>`
          : '<p class="note">Контакты не указаны, уточните на сайте Ярмарки.</p>'}
        <div class="btn-row" style="margin-top:12px"><button class="btn sec" type="button" data-act="job-share">Поделиться</button><button class="btn sec" type="button" data-ext="${esc(v.url)}">На сайте</button></div>
        ${v.updated ? `<p class="updated">Обновлена ${esc(jobDate(v.updated))}</p>` : ''}`;
    },
  };

  const instrState = { q: '' };
  SCREENS.instructions = {
    tab: 'services', needs: ['instructions'],
    render: () => {
      const all = S.instructions || [];
      const q = instrState.q.trim().toLowerCase();
      const list = q ? all.filter(x => (x.title + ' ' + x.description).toLowerCase().includes(q)) : all;
      let h = `<div class="h1">Инструкции</div>
        <input class="input" id="instrQ" type="search" placeholder="Поиск по инструкциям" value="${esc(instrState.q)}" style="margin-top:14px" aria-label="Поиск по инструкциям">`;
      if (!all.length) return h + '<div class="empty"><b>Инструкций нет</b></div>';
      h += list.length ? `<div class="group plain" style="margin-top:14px">${list.map(x => {
        const open = x.file ? `data-file="${esc(x.file)}"` : x.url ? `data-ext="${esc(x.url)}"` : 'disabled';
        return `<button class="cell" type="button" ${open}>${ico(I.doc)}<span class="tx"><b>${esc(sentence(x.title))}</b>${x.description ? `<small>${esc(x.description)}</small>` : ''}</span>${x.file ? '<span class="end link">PDF</span>' : ''}</button>`;
      }).join('')}</div>` : '<div class="empty"><b>Ничего не нашлось</b>Попробуйте другое слово</div>';
      return h;
    },
    after: () => {
      const i = $('#instrQ');
      i.addEventListener('input', () => {
        instrState.q = i.value;
        const pos = i.selectionStart;
        rerender();
        const j = $('#instrQ'); j.focus(); try { j.setSelectionRange(pos, pos); } catch (e) {}
      });
    },
  };

  function payRows(c) {
    const today = msk().date;
    const paid = c.payments.reduce((a, p) => a + (p.sum || 0), 0);
    let cum = 0;
    return c.schedule.map(r => {
      cum += r.sum || 0;
      const iso = ruToIso(r.date);
      const covered = paid + 0.5 >= cum;
      let st;
      if (covered) st = ['ok', 'Оплачен'];
      else if (iso && iso < today) st = c.debt ? ['bad', 'Не оплачен'] : ['ok', 'Оплачен'];
      else if (iso && D(iso) - D(today) <= 60 * 864e5) st = ['info', 'Скоро'];
      else st = ['mute', 'По графику'];
      const rest = covered ? 0 : Math.min(r.sum || 0, cum - paid);
      return Object.assign({}, r, { iso, st, rest });
    });
  }

  SCREENS.pay = {
    tab: 'services', needs: ['pay'], studentOnly: true,
    render: () => {
      const cs = S.pay || [];
      let h = '<div class="h1">Оплата обучения</div>';
      if (!cs.length) return h + '<div class="empty"><b>Договоров нет</b>Если вы учитесь на бюджете, оплачивать ничего не нужно</div>';
      cs.forEach(c => {
        const rows = payRows(c);
        const next = rows.find(r => r.rest > 0);
        const noDebt = !c.debt;
        h += `<p class="sub">Договор № ${esc(c.number)} от ${esc(c.date)}</p>
          <div class="pay-hero" style="margin-top:16px">
            <div class="state ${noDebt ? '' : 'bad'}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">${noDebt ? '<path d="M20 6L9 17l-5-5"/>' : '<path d="M12 8v5M12 16h.01"/><circle cx="12" cy="12" r="9"/>'}</svg>${esc(c.state || (noDebt ? 'Задолженности нет' : 'Есть задолженность'))}</div>
            ${next ? `<div class="sum">${money(next.rest).replace(/,00$/, '')} <small>₽</small></div><p>Следующий платёж до ${esc(ruLong(next.date))}</p>`
              : `<p style="margin-top:10px">Все платежи по графику внесены.</p>`}
            <div class="btn-row">
              <button class="btn" type="button" data-ext="https://student.vyatsu.ru/onlinepay/">Оплатить</button>
              <button class="btn sec" type="button" data-ext="${LK}/account/obr/pvz/">Квитанция</button>
            </div>
          </div>
          <h2 class="h2">График платежей</h2>
          <div class="group plain">${rows.map(r => `<div class="cell"><span class="tx"><b>${esc(ruLong(r.date))}</b></span><span class="end" style="color:var(--ink)">${money(r.sum)} ₽</span><span class="pill ${r.st[0]}">${r.st[1]}</span></div>`).join('')}</div>`;
        if (c.payments.length) {
          h += `<h2 class="h2">Поступившие оплаты</h2><div class="group plain">${c.payments.slice().reverse().map(p =>
            `<div class="cell"><span class="tx"><b>${esc(ruLong(p.date))}</b><small>${esc(p.kind)}</small></span><span class="end" style="color:var(--ink)">${money(p.sum)} ₽</span></div>`).join('')}</div>`;
        }
      });
      return h + `<p class="note">Платёж отображается в течение 3 дней после оплаты. Если в графике ошибка, позвоните в бухгалтерию. Квитанция на нужную сумму формируется на сайте ЛК.</p>`;
    },
  };

  SCREENS.polls = {
    tab: 'services', needs: ['polls'],
    render: () => {
      const open = openPolls(), done = (S.polls || []).filter(p => !p.open);
      let h = '<div class="h1">Опросы и анкеты</div>';
      if (!open.length && !done.length) return h + '<div class="empty"><b>Опросов нет</b>Когда университет запустит опрос, он появится здесь</div>';
      if (open.length) h += `<h2 class="h2">Ждут ответа</h2><div class="group">${open.map(p =>
        `<button class="cell" type="button" data-ext="${esc(LK + p.url)}"><span class="tx"><b>${esc(p.title)}</b>${p.description ? `<small>${esc(p.description)}</small>` : ''}</span>${ext}</button>`).join('')}</div>`;
      if (done.length) h += `<h2 class="h2">Пройденные</h2><div class="group plain">${done.map(p =>
        `<div class="cell"><span class="tx"><b>${esc(p.title)}</b></span><span class="pill mute">Пройден</span></div>`).join('')}</div>`;
      return h + '<p class="note">Ответить на опрос пока можно на сайте личного кабинета.</p>';
    },
  };

  SCREENS.docs = {
    tab: 'services', needs: ['docs'],
    render: () => {
      const d = S.docs || { contracts: [], consents: [] };
      let h = '<div class="h1">Договоры и согласия</div>';
      h += '<h2 class="h2">Договоры</h2>';
      h += d.contracts.length ? `<div class="group">${d.contracts.map(c => {
        const ok = /подписан/i.test(c.status) && !/не\s*подпис|отказ/i.test(c.status);
        return `<button class="cell" type="button" ${c.file ? `data-file="${esc(c.file)}"` : 'disabled'}><span class="tx"><b>${esc(c.title)}</b>${c.sub ? `<small>${esc(c.sub)}</small>` : ''}</span><span class="pill ${ok ? 'ok' : 'warn'}">${esc(c.status || 'Без статуса')}</span></button>`;
      }).join('')}</div>` : '<div class="group plain"><div class="cell"><span class="tx"><small>Документов нет</small></span></div></div>';
      h += '<h2 class="h2">Согласия на обработку данных</h2>';
      h += d.consents.length ? `<div class="group plain">${d.consents.map(c =>
        `<button class="cell" type="button" ${c.file ? `data-file="${esc(c.file)}"` : ''}><span class="tx"><b>${esc(c.title)}</b><small>${c.signed ? 'Подписано ' + esc(c.signedAt) : 'Не подписано'}</small></span><span class="pill ${c.signed ? 'ok' : 'warn'}">${c.signed ? 'Действует' : 'Нужна подпись'}</span></button>`).join('')}</div>`
        : '<div class="group plain"><div class="cell"><span class="tx"><small>Согласий нет</small></span></div></div>';
      return h + '<p class="note">Нажмите на документ, чтобы открыть PDF. Подписать или отказаться от документа пока можно на сайте ЛК.</p>';
    },
  };

  function notifCell(n) {
    return `<button class="cell" type="button" data-go="notif" data-id="${esc(n.id)}">${n.isNew ? '<span class="dot-new" aria-label="новое"></span>' : ''}<span class="tx"><b>${esc(cap(n.title))}</b>${n.preview ? `<small>${esc(n.preview)}</small>` : ''}</span>${n.date ? `<span class="end">${esc(n.date)}</span>` : ''}</button>`;
  }
  SCREENS.notifications = {
    tab: () => isOffice() ? 'notifications' : 'today', needs: ['notifications'],
    render: () => {
      const ns = S.notifications || [];
      return '<div class="h1">Уведомления</div>' + (ns.length
        ? `<div class="group plain" style="margin-top:14px">${ns.map(notifCell).join('')}</div>`
        : '<div class="empty"><b>Уведомлений нет</b></div>');
    },
  };
  SCREENS.notif = {
    tab: () => isOffice() ? 'notifications' : 'today',
    load: async p => {
      if (notifCache[p.id]) return notifCache[p.id];
      const j = await api('notification', { id: p.id });
      notifCache[p.id] = j.data;
      const n = (S.notifications || []).find(x => x.id === p.id); if (n) n.isNew = false;
      return j.data;
    },
    render: p => {
      const d = p._data;
      let h = `<div class="h1" style="font-size:22px">${esc(cap(d.title))}</div><div class="article" style="margin-top:14px">${d.paragraphs.map(t => `<p>${esc(t)}</p>`).join('') || '<p class="sub">Текста нет, только вложения.</p>'}</div>`;
      if (d.files.length) h += `<h2 class="h2">Файлы</h2><div class="group">${d.files.map(f =>
        `<button class="cell" type="button" data-file="${esc(f.file)}">${ico(I.doc)}<span class="tx"><b>${esc(f.name)}</b></span><span class="end link">Открыть</span></button>`).join('')}</div>`;
      if (d.go) h += `<button class="btn sec" type="button" style="margin-top:14px" data-${d.go === 'office' || d.go === 'moderation' ? 'tab' : 'go'}="${esc(d.go)}">Открыть</button>`;
      if (d.needsAck) h += `<p class="note">Отметить «Ознакомлен» пока можно на сайте ЛК.</p><button class="btn sec" type="button" style="margin-top:10px" data-ext="${LK}/account/notifications/?ELEMENT_ID=${esc(p.id)}">Открыть на сайте</button>`;
      return h;
    },
  };

  function staffProfile(p, row) {
    return `<div class="prof">
        <div class="avatar" style="position:relative">${esc(initials(p.fio))}${p.hasPhoto ? '<img src="api/?action=photo" alt="" style="position:absolute;inset:0" onerror="this.remove()">' : ''}</div>
        <h2>${esc(p.fio || '')}</h2>
        <p>${esc(p.position || 'Сотрудник')}</p>
      </div>
      <h2 class="h2">Работа</h2>
      <div class="group plain">
        ${row('Должность', p.position)}
        ${row('Подразделение', p.department)}
        ${row('Организация', p.company)}
      </div>
      <h2 class="h2">Контакты в ЛК</h2>
      <div class="group plain">
        ${row('Корпоративная почта', p.email)}
        ${row('Телефон', p.phoneMasked || 'Не указан')}
      </div>
      <div class="group" style="margin-top:14px">
        ${p.hasVcard ? `<button class="cell" type="button" data-act="vcard">${ico(I.qr)}<span class="tx"><b>Виртуальная визитка</b><small>QR-код с вашими контактами</small></span>${chev}</button>` : ''}
        ${lkLink('/account/pers/edit_pers_data/', 'Изменить телефон или почту', 'На сайте личного кабинета', I.user)}
        ${lkLink('/account/', 'Открыть ЛК на сайте', 'new.vyatsu.ru', I.web)}
      </div>
      <div class="group plain" style="margin-top:14px">
        <button class="cell" type="button" data-act="logout"><span class="tx"><b style="color:var(--red)">Выйти</b></span></button>
      </div>
      <p class="note" style="text-align:center;margin-top:16px">Прототип мини-приложения. Данные берутся из личного кабинета new.vyatsu.ru от вашего имени и обновляются раз в 5 минут.</p>`.replace(/<p class="note"[^>]*>[^<]*<\/p>$/, m => isDemo() ? '' : m);
  }

  SCREENS.profile = {
    partial: true, tab: 'profile', needs: () => isStaff() ? ['profile'] : ['profile', 'grades'],
    render: () => {
      const p = S.profile || {};
      const row = (k, v) => v ? `<div class="cell"><span class="tx"><small>${esc(k)}</small><b>${esc(v)}</b></span></div>` : '';
      if (isStaff()) return staffProfile(p, row) + window.LkFeatures.profileBlock();
      const book = (S.grades && S.grades.book) || p.studentCard;
      return `<div class="prof">
          <div class="avatar" style="position:relative">${esc(initials(p.fio))}${p.hasPhoto ? '<img src="api/?action=photo" alt="" style="position:absolute;inset:0" onerror="this.remove()">' : ''}</div>
          <h2>${esc(p.fio || '')}</h2>
          <p>${esc([p.group, p.level ? p.level.toLowerCase() === 'магистр' ? 'магистратура' : p.level.toLowerCase() === 'бакалавр' ? 'бакалавриат' : p.level : '', p.course ? p.course + ' курс' : ''].filter(Boolean).join(', '))}</p>
        </div>
        <h2 class="h2">Обучение</h2>
        <div class="group plain">
          ${row('Направление', [p.dirCode, p.dirName].filter(Boolean).join(' '))}
          ${row('Профиль', p.profile)}
          ${row('Факультет', p.faculty)}
          ${row('Форма и основа', [p.form, p.funding ? p.funding.toLowerCase() : ''].filter(Boolean).join(', '))}
          ${row('Зачётная книжка', book ? '№ ' + book : '')}
          ${row('Дата зачисления', p.enrolled)}
        </div>
        <h2 class="h2">Контакты в ЛК</h2>
        <div class="group plain">
          ${row('Корпоративная почта', p.email)}
          ${row('Телефон', p.phoneMasked)}
        </div>
        <div class="group" style="margin-top:14px">
          ${lkLink('/account/pers/edit_pers_data/', 'Изменить телефон или почту', 'На сайте личного кабинета', I.user)}
          ${lkLink('/account/', 'Открыть ЛК на сайте', 'new.vyatsu.ru', I.web)}
        </div>
        <div class="group plain" style="margin-top:14px">
          <button class="cell" type="button" data-act="logout"><span class="tx"><b style="color:var(--red)">Выйти</b></span></button>
        </div>
        <p class="note" style="text-align:center;margin-top:16px">Прототип мини-приложения. Данные берутся из личного кабинета new.vyatsu.ru от вашего имени и обновляются раз в 5 минут.</p>`.replace(/<p class="note"[^>]*>[^<]*<\/p>$/, m => isDemo() ? '' : m) + window.LkFeatures.profileBlock();
    },
  };

  function shareText(text) {
    if (WA && WA.shareContent) { try { Promise.resolve(WA.shareContent({ text })).catch(() => {}); return; } catch (e) {} }
    if (navigator.share) navigator.share({ text }).catch(() => {});
    else if (navigator.clipboard) navigator.clipboard.writeText(text).then(() => toast('Скопировано'));
  }
  const ACTS = {
    'job-filters': () => jobFiltersSheet(),
    'job-filter': el => {
      const k = el.dataset.k, id = +el.dataset.id, l = jobState.on[k] || (jobState.on[k] = []), i = l.indexOf(id);
      if (i < 0) l.push(id); else l.splice(i, 1);
      if (el.closest('#sheet')) el.setAttribute('aria-pressed', i < 0); else jobsReload(top().params);
    },
    'job-apply': () => jobsReload(top().params),
    'job-reset': () => { jobState.on = {}; jobState.q = ''; jobsReload(top().params); },
    'job-more': async el => {
      const p = top().params, d = p._data;
      el.disabled = true; el.textContent = 'Загружаем…';
      try {
        const j = await jobsPage(d.page + 1), seen = new Set(d.items.map(v => v.id));
        d.items.push(...j.data.items.filter(v => !seen.has(v.id)));
        d.page = j.data.page; d.pages = j.data.pages;
      } catch (e) { toast(e.message); }
      if (top().params === p) rerender();
    },
    'job-contacts': el => { el.hidden = true; $('#jobContacts').hidden = false; },
    'job-share': () => { const v = top().params._data; shareText([v.name, v.salary, v.employer].filter(Boolean).join(', ') + '\n' + v.url); },
    retry: () => show({ force: true }),
    pw: el => { const i = el.parentElement.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password'; },
    pair: el => pairSheet(el.dataset.date, el.dataset.i),
    'sched-date': el => {
      schedSel = el.dataset.date;
      if (top().id !== 'schedule') { stack = [{ id: 'schedule', params: {} }]; show(); } else rerender();
    },
    'share-pair': el => {
      const day = scheduleDay(el.dataset.date), it = day && day.items[+el.dataset.i];
      if (!it) return;
      const gs = isStaff() && it.groups && it.groups.length ? ', ' + groupsShort(it.groups).join(', ') : '';
      const text = `${it.subject} (${it.kind}), ${dayLong(day.date)}, ${it.start}-${it.end}${it.room ? (it.url ? ', онлайн: ' + it.url : ', ауд. ' + it.room) : ''}${gs}`;
      shareText(text);
    },
    seg: el => { studyState.seg = el.dataset.seg; rerender(); },
    term: el => { studyState.term = el.dataset.term; rerender(); },
    cterm: el => { studyState.cterm = el.dataset.term; rerender(); },
    grade: el => gradeSheet(el.dataset.i),
    vcard: () => openSheet(`<h3>Виртуальная визитка</h3>
      <p class="sub" style="margin:6px 0 14px">Покажите код – его можно отсканировать камерой телефона и сохранить ваш контакт.</p>
      <div style="display:flex;justify-content:center"><img src="api/?action=vcard" alt="QR-код визитки" style="width:240px;height:240px;border-radius:12px;background:#fff;padding:8px"></div>
      <button class="btn ghost" type="button" data-close style="margin-top:14px">Закрыть</button>`),
    logout: () => openSheet(`<h3>Выйти из кабинета?</h3>
      <p class="sub" style="margin:6px 0 18px">Мини-приложение забудет вход. Пароль мы не храним, поэтому в следующий раз его нужно будет ввести снова.</p>
      <div class="stack"><button class="btn danger" type="button" data-act="logout-yes">Выйти</button><button class="btn ghost" type="button" data-close>Отмена</button></div>`),
    'logout-yes': async () => {
      closeSheet();
      try { await api('logout', {}, {}); } catch (e) {}
      authLost('');
    },
  };

  document.addEventListener('click', e => {
    const el = e.target.closest('[data-act],[data-go],[data-tab],[data-ext],[data-file],[data-close]');
    if (!el || el.disabled) return;
    if (el.closest('#veil')) return;
    if (el.dataset.close !== undefined) { closeSheet(); return; }
    if (el.dataset.act) { ACTS[el.dataset.act] && ACTS[el.dataset.act](el); return; }
    if (el.dataset.tab) { if (el.dataset.tab === 'schedule') schedSel = null; tab(el.dataset.tab); return; }
    if (el.dataset.go) { const params = {}; if (el.dataset.id) params.id = el.dataset.id; go(el.dataset.go, params); return; }
    if (el.dataset.ext) { openExternal(el.dataset.ext); return; }
    if (el.dataset.file) { window.open(new URL(fileUrl(el.dataset.file), location.href).href, '_blank', 'noopener'); }
  });
  $('#veil').addEventListener('click', closeSheet);
  $('#backBtn').addEventListener('click', () => history.back());
  $('#refreshBtn').addEventListener('click', async () => {
    const b = $('#refreshBtn svg'); b.classList.add('spin');
    Object.keys(notifCache).forEach(k => delete notifCache[k]);
    const ok = await show({ force: true, noAnim: true, keepScroll: true });
    b.classList.remove('spin');
    if (ok) toast(Object.keys(health).length ? 'Обновились не все разделы' : 'Данные обновлены');
  });
  if (WA && WA.BackButton && WA.BackButton.onClick) { try { WA.BackButton.onClick(() => history.back()); } catch (e) {} }

  const LINKS = {
    today: () => tab('today'), schedule: () => { schedSel = null; tab('schedule'); },
    services: () => tab('services'), profile: () => tab('profile'),
    study: () => tab('study'), grades: () => { studyState.seg = 'grades'; tab('study'); }, current: () => { studyState.seg = 'current'; tab('study'); },
    pay: () => deep('pay'), docs: () => deep('docs'), polls: () => deep('polls'), notifications: () => deep('notifications'),
    subjects: () => deep('subjects'), instructions: () => deep('instructions'), jobs: () => deep('jobs'),
    apps: () => deep('apps'), tasks: () => deep('tasks'), work: () => deep('work'), office: () => tab('office'), events: () => deep('events'), moderation: () => tab('moderation'), journal: () => deep('journal'),
  };
  function deep(id, params) { stack = [{ id: home(), params: {} }]; go(id, params); }
  let startParam = String((WA && WA.initDataUnsafe && WA.initDataUnsafe.start_param) || new URLSearchParams(location.search).get('startapp') || '');
  function openStart() {
    const p = startParam; startParam = '';
    const att = /^att_([A-Z2-9]{6})_(\d{6})$/.exec(p);
    if (att && window.LkFeatures) { window.LkFeatures.checkInByLink(att[1], att[2]); return; }
    const m = /^(schedule|notif|job)_([0-9-]{1,10})$/.exec(p);
    if (m && m[1] === 'schedule' && /^\d{4}-\d{2}-\d{2}$/.test(m[2]) && !isNaN(D(m[2])) && isoOf(D(m[2])) === m[2]) { schedSel = m[2]; tab('schedule'); return; }
    if (m && m[1] === 'job' && /^\d{1,9}$/.test(m[2])) { deep('job', { id: m[2] }); return; }
    if (m && m[1] === 'notif' && /^\d+$/.test(m[2])) { deep('notif', { id: m[2] }); return; }
    (Object.prototype.hasOwnProperty.call(LINKS, p) ? LINKS[p] : LINKS.today)();
  }

  async function enterDemo(body) {
    const j = await api('demo_login', {}, body);
    resetState(); Object.keys(notifCache).forEach(k => delete notifCache[k]); schedSel = null;
    S.profile = j.profile; env = j.env || env;
    openStart();
  }
  ACTS.demo = async el => {
    el.disabled = true;
    try { await enterDemo({ role: el.dataset.role }); } catch (e) { stack = [{ id: 'login', params: { msg: e.message, demoMsg: true } }]; show(); }
  };
  ACTS['lk-form'] = el => { el.hidden = true; $('#lkForm').hidden = false; $('#loginForm').login.focus(); };

  window.Lk = { $, esc, ico, I, chev, api, SCREENS, ACTS, WA, S: () => S, env: () => env, setEnv: e => { env = e; }, role, isStaff, isDean, isUvr, isDemo, addDays, mondayOf, go, tab, deep, show, rerender, top,
    toast, openSheet, closeSheet, plural, msk, D, dayShort, shortName, initials, scheduleDay, toMin, notifCache, enterDemo, resetTo: (id, params) => { stack = [{ id, params: params || {} }]; show(); } };

  document.addEventListener('DOMContentLoaded', async () => {
    app.innerHTML = skeleton();
    try {
      const j = await api('session');
      env = j.env || env;
      const q = new URLSearchParams(location.search).get('demo');
      if (env.demo && ['student', 'staff', 'dean', 'uvr'].includes(q) && !(j.authed && j.profile && j.profile.role === q)) { await enterDemo({ role: q }); return; }
      if (j.authed) { S.profile = j.profile; openStart(); }
      else if (/^att_/.test(startParam)) openStart();
      else { stack = [{ id: 'login', params: {} }]; show(); }
    } catch (e) {
      stack = [{ id: 'login', params: { msg: e.message } }]; show();
    }
  });
})();
