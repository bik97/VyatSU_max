(() => {
  'use strict';
  const L = window.Lk, { $, esc, ico, I, chev, api, SCREENS, ACTS, WA, plural, dayShort, shortName, toMin } = L;
  const S = () => L.S();
  const campus = () => S().campus || { apps: [], tasks: [], types: [], topics: {}, marked: {} };
  const act = async (name, body = {}) => (await api('act', {}, Object.assign({ do: name }, body))).data;
  const reload = async () => { S().campus = null; S().notifications = null; await L.show({ noAnim: true, keepScroll: true }); };
  const buzz = t => { if (WA && WA.HapticFeedback) { try { Promise.resolve(WA.HapticFeedback.notificationOccurred(t)).catch(() => {}); } catch (e) {} } };
  const cell = (attr, icon, title, sub, end = chev) => `<button class="cell" type="button" ${attr}>${icon ? ico(icon) : ''}<span class="tx"><b>${esc(title)}</b>${sub ? `<small>${esc(sub)}</small>` : ''}</span>${end}</button>`;
  const pill = (c, t) => `<span class="pill ${c}">${esc(t)}</span>`;

  async function run(el, fn) {
    el.disabled = true;
    const err = el.closest('form, section, .sheet') && el.closest('form, section, .sheet').querySelector('.err');
    if (err) err.hidden = true;
    try { await fn(); } catch (e) {
      if (e.kind === 'auth') return;
      buzz('error');
      if (err) { err.textContent = e.message; err.hidden = false; } else L.toast(e.message);
    }
    el.disabled = false;
  }
  const onSubmit = fn => { const f = $('#app form'); if (f) f.addEventListener('submit', e => { e.preventDefault(); run(f.querySelector('[type=submit]'), () => fn(f)); }); };

  let poll = null;
  const attUrl = a => {
    const bot = L.env().bot, tag = `att_${a.ws}_${a.code}`;
    if (bot) return `https://max.ru/${bot}?startapp=${tag}`;
    return location.origin + location.pathname + '?startapp=' + tag;
  };

  SCREENS.attendance = {
    tab: () => L.isDean() || L.isUvr() ? 'events' : L.isStaff() ? 'today' : 'services', demoOnly: true,
    load: async p => (await act('att_open', { key: p.id })).att,
    render: p => {
      const a = p._data;
      return `<div class="h1" style="font-size:22px">${esc(a.subject)}</div><p class="sub">${esc(a.group)}</p>
        <div id="attLive">${live(a)}</div>`;
    },
    after: p => {
      clearInterval(poll);
      const root = $('#attLive');
      let busy = false;
      poll = setInterval(async () => {
        if (!root.isConnected) { clearInterval(poll); return; }
        if (busy || document.hidden || !p._data.open) return;
        busy = true;
        try {
          const before = p._data.count;
          p._data = (await act('att_state', { key: p.id })).att;
          if (root.isConnected) { root.innerHTML = live(p._data); if (p._data.count > before) buzz('success'); }
        } catch (e) { }
        busy = false;
      }, 2000);
    },
  };
  function live(a) {
    const row = s => `<button class="cell" type="button" data-act="att-toggle" data-sid="${s.sid}" aria-pressed="${!!s.at}"><span class="tx"><b>${esc(s.fio)}</b>${s.at ? `<small>${s.by === 'hand' ? 'Отмечено вручную' : 'По коду'}, ${esc(s.at)}</small>` : ''}</span>${s.at ? pill('ok', a.event ? 'Здесь' : 'На паре') : pill('mute', 'Нет')}</button>`;
    return `${a.open ? `<div class="qr-card"><div class="qr">${window.qrSvg(attUrl(a))}</div><p>Код для ввода руками</p><b class="qr-code">${a.code.slice(0, 3)} ${a.code.slice(3)}</b><div class="qr-left"><i style="width:${Math.round(a.left / 15 * 100)}%"></i></div></div>` : '<div class="free"><b>Отметка завершена</b><small>Список ниже можно поправить</small></div>'}
      <div class="row-between"><h2 class="h2">${a.event ? `Пришли: ${a.count}` : `На паре ${a.count} из ${Math.max(12, a.list.length)}`}</h2>${a.open ? '<button class="link" type="button" data-act="att-close">Завершить</button>' : '<button class="link" type="button" data-act="att-open">Открыть снова</button>'}</div>
      ${a.event || a.open ? '' : `<button class="btn" type="button" data-go="jadd" data-id="${esc(a.key)}" style="margin-bottom:14px">Внести пару в журнал нагрузки</button>`}
      ${a.list.length ? '' : '<div class="empty"><b>Пока никого</b>Покажите код на входе</div>'}<div class="group plain">${a.list.slice().sort((x, y) => !!y.at - !!x.at || String(x.sid).localeCompare(String(y.sid), 'ru', { numeric: true })).map(row).join('')}</div>
      <p class="note">Нажмите на фамилию, чтобы отметить или снять отметку вручную.</p>`;
  }
  const attAct = (name, extra) => async () => {
    const p = L.top().params;
    p._data = (await act(name, Object.assign({ key: p.id }, extra))).att;
    $('#attLive').innerHTML = live(p._data);
  };
  ACTS['att-close'] = el => run(el, attAct('att_close'));
  ACTS['att-open'] = el => run(el, attAct('att_open'));
  ACTS['att-toggle'] = el => run(el, attAct('att_toggle', { sid: el.dataset.sid }));

  SCREENS.checkin = {
    tab: 'today', roles: ['student'], demoOnly: true,
    render: p => p.done ? `<div class="done"><span class="ok"><svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">${I.check}</svg></span>
        <div class="h1">${p.done.event ? 'Вы пришли' : 'Вы на паре'}</div><p class="sub">${esc(p.done.subject)}, отмечено в ${esc(p.done.at)}</p><p class="sub">${esc((S().profile || {}).fio)}</p></div>
        <button class="btn sec" type="button" data-tab="today">На главную</button>`
      : `<div class="h1">Я на месте</div><p class="sub">Код показывает преподаватель или организатор. Он меняется каждые 15 секунд.</p>
        ${WA && WA.openCodeReader ? '<button class="btn" type="button" data-act="scan" style="margin-top:18px">Сканировать QR</button>' : '<p class="note" style="margin:14px 4px 0">Сканер откроется внутри MAX. В браузере наведите на код обычную камеру телефона или введите цифры.</p>'}
        <form style="margin-top:18px"><label class="field"><span>Код из шести цифр</span><input class="input code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required></label>
        <div class="err" ${p.msg ? '' : 'hidden'}>${esc(p.msg)}</div><button class="btn" type="submit" style="margin-top:12px">Отметиться</button></form>`,
    after: p => { if (!p.done) onSubmit(f => checkIn(f.code.value)); },
  };
  async function checkIn(code) {
    const done = await act('att_check', { code });
    buzz('success');
    S().campus = null;
    L.resetTo('checkin', { done });
  }
  ACTS.scan = el => run(el, async () => {
    let value;
    try { value = (await WA.openCodeReader(false)).value; } catch (e) { return; }
    const m = /att_([A-Z2-9]{6})_(\d{6})/.exec(value || '');
    if (!m) throw new Error('Это не код отметки. Наведите камеру на экран преподавателя или организатора.');
    await checkIn(m[2]);
  });
  async function checkInByLink(ws, code) {
    try {
      const me = S().profile;
      if (me && !(me.demo === ws && me.role === 'student')) {
        if (!me.demo) { L.tab('today'); L.toast('Это код демо-стенда. Выйдите из кабинета, чтобы попробовать'); return; }
        if (me.demo === ws) { L.tab('today'); L.toast('Вы на этом стенде не студент. Откройте код другим телефоном'); return; }
      }
      if (!me || me.demo !== ws) await L.enterDemo({ guest: true, ws });
    } catch (e) { L.resetTo('login', { msg: e.message, demoMsg: true }); return; }
    try { await checkIn(code); } catch (e) { L.resetTo('checkin', { msg: e.message }); }
  }

  const dueText = t => { const d = Math.round((L.D(t.due) - L.D(L.msk().date)) / 864e5); return d < 0 ? 'срок прошёл' : d === 0 ? 'сдать сегодня' : `до ${dayShort(t.due).split(', ')[1]}, ${plural(d, ['остался', 'осталось', 'осталось'])} ${d} ${plural(d, ['день', 'дня', 'дней'])}`; };
  const taskState = t => !t.my ? pill('warn', 'Не сдано') : t.my.mark ? pill('ok', 'Оценка ' + t.my.mark) : pill('info', 'На проверке');
  const taskCell = t => cell(`data-go="task" data-id="${t.id}"`, null, t.title, t.my ? t.subject : dueText(t), taskState(t));

  SCREENS.tasks = {
    tab: 'services', needs: ['campus'], roles: ['student'], demoOnly: true,
    render: () => `<div class="h1">Задания</div><div class="group plain" style="margin-top:14px">${campus().tasks.map(taskCell).join('')}</div>`,
  };
  SCREENS.task = {
    tab: 'services', needs: ['campus'], roles: ['student'], demoOnly: true,
    render: p => {
      const t = campus().tasks.find(x => x.id === p.id);
      if (!t) return '<div class="empty"><b>Задания нет</b></div>';
      return `<div class="h1" style="font-size:22px">${esc(t.title)}</div><p class="sub">${esc(t.subject)}, ${esc(dueText(t))}</p><div class="kinds">${taskState(t)}</div>
        <p style="line-height:1.5">${esc(t.about)}</p>
        ${t.my ? `<h2 class="h2">Ваш ответ</h2><div class="free" style="margin-top:0;white-space:pre-line">${esc(t.my.text)}</div>${t.my.comment ? `<h2 class="h2">Комментарий преподавателя</h2><div class="free" style="margin-top:0">${esc(t.my.comment)}</div>` : ''}` : ''}
        ${t.my && t.my.mark ? '' : `<form style="margin-top:18px"><label class="field"><span>${t.my ? 'Заменить ответ, пока его не проверили' : 'Ссылка на работу или текст'}</span><textarea class="input area" name="text" maxlength="1000" required></textarea></label>
        <div class="err" hidden></div><button class="btn" type="submit" style="margin-top:12px">${t.my ? 'Отправить заново' : 'Сдать'}</button></form>`}`;
    },
    after: p => onSubmit(async f => { await act('submit', { task: p.id, text: f.text.value }); buzz('success'); await reload(); L.toast('Работа у преподавателя'); }),
  };

  const allWorks = () => campus().tasks.flatMap(t => (t.works || []).map(w => Object.assign({ task: t }, w)));
  SCREENS.work = {
    tab: 'services', needs: ['campus'], roles: ['staff'], demoOnly: true,
    render: () => {
      const ws = allWorks(), wait = ws.filter(w => !w.mark), done = ws.filter(w => w.mark);
      const list = l => `<div class="group">${l.map(w => cell(`data-go="review" data-id="${w.task.id}:${w.sid}"`, null, w.fio, `${w.task.title}, ${w.when}`, w.mark ? pill('ok', w.mark) : chev)).join('')}</div>`;
      return `<div class="h1">Работы</div>${wait.length ? `<h2 class="h2">Ждут проверки</h2>${list(wait)}` : '<div class="empty"><b>Всё проверено</b>Новые работы появятся здесь</div>'}${done.length ? `<h2 class="h2">Проверены</h2>${list(done)}` : ''}`;
    },
  };
  SCREENS.review = {
    tab: 'services', needs: ['campus'], roles: ['staff'], demoOnly: true,
    render: p => {
      const w = allWorks().find(x => `${x.task.id}:${x.sid}` === p.id);
      if (!w) return '<div class="empty"><b>Работа не нашлась</b></div>';
      return `<div class="h1" style="font-size:22px">${esc(w.fio)}</div><p class="sub">${esc(w.task.title)}, сдано ${esc(w.when)}</p>
        <div class="free" style="white-space:pre-line">${esc(w.text)}</div>
        <form style="margin-top:18px"><div class="field"><span>Оценка</span><div class="marks">${[5, 4, 3, 2].map(m => `<label><input type="radio" name="mark" value="${m}" ${w.mark === m ? 'checked' : ''} required><b>${m}</b></label>`).join('')}</div></div>
        <label class="field"><span>Комментарий, если нужен</span><textarea class="input area" name="comment" maxlength="1000">${esc(w.comment)}</textarea></label>
        <div class="err" hidden></div><button class="btn" type="submit">Отправить студенту</button></form>`;
    },
    after: p => onSubmit(async f => {
      const [task, sid] = p.id.split(':');
      await act('mark', { task, sid: +sid, mark: +f.mark.value, comment: f.comment.value });
      buzz('success'); S().campus = null; history.back(); L.toast('Студент увидит оценку');
    }),
  };

  const APP_ST = { new: ['info', 'На рассмотрении'], ok: ['ok', 'Согласовано'], back: ['bad', 'Вернули'] };
  const appPill = a => pill(...APP_ST[a.status]);
  SCREENS.apps = {
    tab: 'services', needs: ['campus'], roles: ['student'], demoOnly: true,
    render: () => {
      const c = campus();
      return `<div class="h1">Заявления</div>${c.apps.length ? `<h2 class="h2">Мои</h2><div class="group plain">${c.apps.map(a => cell(`data-go="app" data-id="${a.id}"`, null, a.title, a.when, appPill(a))).join('')}</div>` : ''}
        <h2 class="h2">Подать новое</h2><div class="group">${c.types.map(t => cell(`data-go="apply" data-id="${t.id}"`, I.doc, t.title, t.about)).join('')}</div>`;
    },
  };
  SCREENS.apply = {
    tab: 'services', needs: ['campus', 'profile'], roles: ['student'], demoOnly: true,
    render: p => {
      const t = campus().types.find(x => x.id === p.id), me = S().profile;
      if (!t) return '<div class="empty"><b>Такого заявления нет</b></div>';
      return `<div class="h1" style="font-size:22px">${esc(t.title)}</div><p class="sub">ФИО и группу подставили из кабинета, писать их не нужно.</p>
        <div class="group plain" style="margin:16px 0"><div class="cell"><span class="tx"><small>От кого</small><b>${esc(me.fio)}</b><small>${esc(me.group)}</small></span></div></div>
        <form><label class="field"><span>${esc(t.ask)}</span><textarea class="input area" name="text" maxlength="1000" required></textarea></label>
        <div class="err" hidden></div><button class="btn" type="submit" style="margin-top:12px">Отправить в деканат / ОКР</button></form>`;
    },
    after: p => onSubmit(async f => {
      const { id } = await act('apply', { type: p.id, text: f.text.value });
      buzz('success'); S().campus = null; L.deep('app', { id: String(id) }); L.toast('Заявление отправлено');
    }),
  };
  SCREENS.app = {
    tab: () => L.isDean() ? 'office' : 'services', needs: ['campus'], roles: ['student', 'dean'], demoOnly: true,
    render: p => {
      const a = campus().apps.find(x => String(x.id) === p.id), dean = L.isDean();
      if (!a) return '<div class="empty"><b>Заявление не нашлось</b></div>';
      return `<div class="h1" style="font-size:22px">${esc(a.title)}</div><p class="sub">${dean ? `${esc(a.fio)}<br>${esc(a.group)}` : 'Отправлено ' + esc(a.when)}</p><div class="kinds">${appPill(a)}</div>
        <div class="free" style="white-space:pre-line">${esc(a.text)}</div>
        ${a.comment ? `<h2 class="h2">Комментарий деканата / ОКР</h2><div class="free" style="margin-top:0">${esc(a.comment)}</div>` : ''}
        ${dean && a.status === 'new' ? `<form style="margin-top:18px"><label class="field"><span>Комментарий студенту. Если возвращаете, он обязателен</span><textarea class="input area" name="comment" maxlength="1000"></textarea></label>
          <div class="err" hidden></div><div class="btn-row" style="margin-top:12px"><button class="btn" type="submit">Согласовать</button><button class="btn sec" type="button" data-act="app-back">Вернуть</button></div></form>` : ''}
        ${!dean && a.status === 'back' ? `<button class="btn" type="button" data-go="apply" data-id="${esc(a.type)}" style="margin-top:14px">Подать исправленное</button>` : ''}`;
    },
    after: p => onSubmit(f => decide(p.id, 1, f)),
  };
  async function decide(id, ok, f) {
    await act('decide', { id: +id, ok, comment: f.comment.value });
    buzz('success'); await reload(); L.toast('Студент увидит решение');
  }
  ACTS['app-back'] = el => run(el, () => decide(L.top().params.id, 0, el.closest('form')));

  SCREENS.office = {
    tab: 'office', needs: ['campus'], roles: ['dean'], demoOnly: true,
    render: () => {
      const l = campus().apps, wait = l.filter(a => a.status === 'new'), done = l.filter(a => a.status !== 'new');
      const list = x => `<div class="group plain">${x.map(a => cell(`data-go="app" data-id="${a.id}"`, null, a.title, `${shortName(a.fio)}, ${a.when}`, a.status === 'new' ? chev : appPill(a))).join('')}</div>`;
      return `<div class="h1">Заявления студентов</div>${wait.length ? `<h2 class="h2">Ждут решения</h2>${list(wait)}` : '<div class="empty"><b>Новых заявлений нет</b></div>'}${done.length ? `<h2 class="h2">Рассмотрены</h2>${list(done)}` : ''}`;
    },
  };

  ACTS.confirm = el => run(el, async () => { await act('confirm', { key: el.dataset.key, ok: el.dataset.ok ? 1 : 0 }); S().grades = null; await L.show({ noAnim: true, keepScroll: true }); });

  const topicOf = name => campus().topics[name];

  const journalOf = key => { const j = campus().journal; return j ? { entry: j.entries.find(e => e.key === key), miss: j.missing.find(e => e.key === key) } : {}; };
  const journalLine = key => {
    const { entry, miss } = journalOf(key);
    if (entry) return `<p class="note" style="margin:0 0 14px">В журнале нагрузки: ${entry.hours} ч, ${esc(entry.work.toLowerCase())}${entry.locked ? ', утверждено' : ''}</p>`;
    return miss ? `<button class="btn" type="button" data-go="jadd" data-id="${esc(key)}" style="margin-bottom:10px">Внести в журнал нагрузки</button>` : '';
  };
  const pairWhen = p => `${dayShort(p.date)}, ${p.start}`;
  const bar = (done, total) => `<span class="bar"><i style="width:${Math.min(100, Math.round(done / total * 100))}%"></i></span>`;

  SCREENS.journal = {
    tab: 'services', needs: ['campus'], roles: ['staff'], demoOnly: true,
    render: () => {
      const j = campus().journal;
      return `<div class="h1">Журнал нагрузки</div><p class="sub">Проведённые часы за семестр</p>
        ${j.missing.length ? `<h2 class="h2">Ещё не внесены</h2><div class="group attn">${j.missing.map(p => cell(`data-go="jadd" data-id="${p.key}"`, I.clock, p.subject, `${pairWhen(p)}, ${p.kind.toLowerCase()}`)).join('')}</div>` : '<div class="empty"><b>Все пары внесены</b>Новая появится здесь после начала занятия</div>'}
        <h2 class="h2">Строки нагрузки</h2><div class="group plain">${j.rows.map(r => `<div class="cell"><span class="tx"><b>${esc(r.subject)}</b><small>${esc(r.work)}, ${esc(r.group)}</small>${bar(r.done, r.total)}</span><span class="end">${r.done} из ${r.total} ч</span></div>`).join('')}</div>
        <h2 class="h2">Записи</h2><div class="group plain">${j.entries.map(e => `<div class="cell"><span class="tx"><b>${esc(e.subject)}</b><small>${esc(pairWhen(e))}, ${esc(e.room)}, ${e.hours} ч</small></span>${e.locked ? pill('ok', 'Утверждено') : `<button class="link" type="button" data-act="jdel" data-id="${e.id}">Убрать</button>`}</div>`).join('')}</div>
        <p class="note">Утверждённую запись меняет только кафедра.</p>`;
    },
  };
  SCREENS.jadd = {
    tab: 'services', needs: ['campus'], roles: ['staff'], demoOnly: true,
    render: p => {
      const j = campus().journal, { entry, miss } = journalOf(p.id);
      if (entry) return `<div class="empty"><b>Пара уже в журнале</b>${entry.hours} ч, ${esc(entry.work.toLowerCase())}</div><button class="btn sec" type="button" data-go="journal">Открыть журнал</button>`;
      if (!miss) return '<div class="empty"><b>Внести пока нельзя</b>Пара ещё не началась или её нет в расписании</div>';
      const rows = j.rows.filter(r => r.subject === miss.subject);
      return `<div class="h1" style="font-size:22px">${esc(miss.subject)}</div><p class="sub">Из расписания, проверьте и подтвердите</p>
        <dl class="kv"><dt>Когда</dt><dd>${esc(pairWhen(miss))}-${esc(miss.end)}</dd><dt>Где</dt><dd>${esc(miss.room)}</dd><dt>Группа</dt><dd>${esc(rows[0].group)}</dd></dl>
        <form style="margin-top:18px"><label class="field"><span>Вид работы</span><select class="input" name="row">${rows.map(r => `<option value="${r.id}" ${r.id === miss.row ? 'selected' : ''}>${esc(r.work)}</option>`).join('')}</select></label>
        <div class="field"><span>Академических часов</span><div class="marks">${[1, 2, 3, 4].map(h => `<label><input type="radio" name="hours" value="${h}" ${h === 2 ? 'checked' : ''}><b>${h}</b></label>`).join('')}</div></div>
        <p class="note" id="jSum" style="margin:0 4px 14px"></p><div class="err" hidden></div><button class="btn" type="submit">Внести в журнал</button></form>`;
    },
    after: p => {
      const f = $('#app form'); if (!f) return;
      const sum = () => {
        const r = campus().journal.rows.find(x => x.id === f.row.value), n = r.done + +f.hours.value;
        $('#jSum').textContent = n > r.total ? `Больше плана: станет ${n} из ${r.total} ч` : `Станет ${n} из ${r.total} ч`;
      };
      f.addEventListener('change', sum); sum();
      onSubmit(async () => { await act('journal_add', { key: p.id, row: f.row.value, hours: +f.hours.value }); buzz('success'); S().campus = null; history.back(); L.toast('Пара в журнале нагрузки'); });
    },
  };
  ACTS.jdel = el => run(el, async () => { await act('journal_del', { id: +el.dataset.id }); await reload(); });

  const MON = ['янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];
  const MONTHS = ['Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'];
  const EV_ST = { new: ['info', 'На проверке'], back: ['bad', 'Вернули'], no: ['mute', 'Отклонено'] };
  const evTab = () => L.isDean() || L.isUvr() ? 'events' : 'services';
  const evType = e => `<i class="ev-dot ${e.type}"></i>${esc(campus().evTypes[e.type])}`;
  const evPill = e => e.status !== 'ok' ? pill(...EV_ST[e.status]) : e.marked ? pill('ok', 'Вы были') : e.my ? pill('ok', 'Вы идёте') : '';
  const evCell = e => `<button class="cell ev" type="button" data-go="event" data-id="${e.id}"><span class="ev-date"><b>${+e.date.slice(8)}</b>${MON[+e.date.slice(5, 7) - 1]}</span><span class="tx"><b>${esc(e.title)}</b><small>${esc(e.start)}, ${esc(e.place)}</small><small>${evType(e)}</small></span>${evPill(e) || chev}</button>`;
  const evGroup = l => `<div class="group plain">${l.map(evCell).join('')}</div>`;
  const evf = { view: 'month', type: '', aud: '', place: '', q: '', day: '' };
  const pass = e => (!evf.type || e.type === evf.type) && (!evf.aud || e.aud === evf.aud || e.aud === 'all') && (!evf.place || e.place === evf.place)
    && (!evf.q || `${e.title} ${e.place} ${e.org}`.toLowerCase().includes(evf.q.toLowerCase()));

  function evBody() {
    const all = campus().events, live = all.filter(e => e.status === 'ok' && pass(e)), none = '<div class="empty"><b>Ничего не нашлось</b>Снимите фильтр или предложите своё мероприятие</div>';
    if (evf.view === 'mine') {
      const own = all.filter(e => e.own), my = all.filter(e => e.my && !e.own);
      const sent = all.filter(e => e.sent), hours = sent.reduce((n, e) => n + e.sent.hours, 0);
      return `${sent.length ? `<p class="sub">Передано в Добро.РФ: ${sent.length} ${plural(sent.length, ['участие', 'участия', 'участий'])}${hours ? `, волонтёрских часов: ${hours}` : ''}</p>` : ''}${my.length ? `<h2 class="h2">Я иду</h2>${evGroup(my)}` : ''}${own.length ? `<h2 class="h2">Я организую</h2>${evGroup(own)}` : ''}${my.length || own.length ? '' : '<div class="empty"><b>Пока пусто</b>Запишитесь на что-нибудь или предложите своё</div>'}`;
    }
    const soon = live.filter(e => !e.past);
    if (evf.view === 'list') return soon.length ? evGroup(soon) : none;
    const day = evf.day, y = +day.slice(0, 4), m = +day.slice(5, 7), first = `${day.slice(0, 7)}-01`, today = L.msk().date;
    const next = new Date(Date.UTC(y, m, 1)).toISOString().slice(0, 10), prev = new Date(Date.UTC(y, m - 2, 1)).toISOString().slice(0, 10);
    let d = L.mondayOf(first), grid = '';
    for (; d < next || L.D(d).getUTCDay() !== 1; d = L.addDays(d, 1)) {
      const on = live.filter(e => e.date === d), out = d.slice(0, 7) !== day.slice(0, 7);
      grid += `<button type="button" data-act="ev-day" data-date="${d}" class="${out ? 'out' : ''} ${d === today ? 'today' : ''}" aria-pressed="${d === day}" aria-label="${esc(dayShort(d))}, событий: ${on.length}">${+d.slice(8)}<span>${on.slice(0, 3).map(e => `<i class="ev-dot ${e.type}"></i>`).join('')}</span></button>`;
    }
    const on = live.filter(e => e.date === day), after = soon.filter(e => e.date > day).slice(0, 3);
    return `<div class="week-nav"><button type="button" aria-label="Предыдущий месяц" data-act="ev-day" data-date="${prev}"><svg width="10" height="16" viewBox="0 0 10 16"><path d="M8 2L2 8l6 6" fill="none" stroke="currentColor" stroke-width="2.2"/></svg></button>
      <span class="sub">${MONTHS[m - 1]} ${y}</span><button type="button" aria-label="Следующий месяц" data-act="ev-day" data-date="${next}"><svg width="10" height="16" viewBox="0 0 10 16"><path d="M2 2l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2"/></svg></button></div>
      <div class="month"><em>Пн</em><em>Вт</em><em>Ср</em><em>Чт</em><em>Пт</em><em>Сб</em><em>Вс</em>${grid}</div>
      <h2 class="h2">${esc(dayShort(day))}</h2>${on.length ? evGroup(on) : '<p class="sub">В этот день событий нет</p>'}
      ${after.length ? `<h2 class="h2">Дальше</h2>${evGroup(after)}` : ''}`;
  }
  const evRedraw = () => { $('#evBody').innerHTML = evBody(); };

  SCREENS.events = {
    tab: evTab, needs: ['campus'], demoOnly: true,
    render: () => {
      const c = campus(), opt = (v, l, cur) => `<option value="${esc(v)}" ${v === cur ? 'selected' : ''}>${esc(l)}</option>`;
      if (!evf.day) evf.day = L.msk().date;
      const places = [...new Set(c.events.filter(e => e.status === 'ok' && !e.past).map(e => e.place))].sort();
      return `<div class="row-between"><div class="h1">События</div><button class="link" type="button" data-go="evform">Предложить своё</button></div>
        <div class="segctl" role="tablist">${[['month', 'Месяц'], ['list', 'Список'], ['mine', 'Мои']].map(([k, l]) => `<button type="button" role="tab" aria-selected="${evf.view === k}" data-act="ev-view" data-v="${k}">${l}</button>`).join('')}</div>
        <div ${evf.view === 'mine' ? 'hidden' : ''}><div class="chips">${Object.entries(c.evTypes).map(([k, l]) => `<button class="chip" type="button" aria-pressed="${evf.type === k}" data-act="ev-type" data-v="${k}"><i class="ev-dot ${k}"></i>${esc(l)}</button>`).join('')}</div>
        <div class="ev-filter"><input class="input" type="search" name="q" placeholder="Название или организатор" aria-label="Поиск" value="${esc(evf.q)}">
        <select class="input" name="place" aria-label="Место">${opt('', 'Любое место', evf.place)}${places.map(x => opt(x, x, evf.place)).join('')}</select>
        <select class="input" name="aud" aria-label="Для кого">${opt('', 'Для кого угодно', evf.aud)}${opt('students', 'Для студентов', evf.aud)}${L.isStaff() ? opt('staff', 'Для сотрудников', evf.aud) : ''}</select></div></div>
        <div id="evBody">${evBody()}</div>`;
    },
    after: () => document.querySelectorAll('.ev-filter .input').forEach(x => x.addEventListener(x.name === 'q' ? 'input' : 'change', () => { evf[x.name] = x.value.trim(); evRedraw(); })),
  };
  const evAct = fn => el => { fn(el); L.show({ noAnim: true, keepScroll: true }); };
  ACTS['ev-view'] = evAct(el => { evf.view = el.dataset.v; });
  ACTS['ev-type'] = evAct(el => { evf.type = evf.type === el.dataset.v ? '' : el.dataset.v; });
  ACTS['ev-day'] = el => { evf.day = el.dataset.date; evRedraw(); };

  const cross = (a, b) => toMin(a.start) < toMin(b.end) && toMin(b.start) < toMin(a.end);
  function clashes(e) {
    const same = campus().events.filter(x => x.id !== e.id && x.date === e.date && x.status === 'ok' && cross(x, e));
    if (L.isUvr()) return same.filter(x => x.place.toLowerCase() === e.place.toLowerCase()).map(x => `В это время здесь уже есть «${x.title}»`);
    if (L.isDean()) return [];
    const day = L.scheduleDay(e.date);
    return (day ? day.items : []).filter(it => cross(it, e)).map(it => `В ${it.start} у вас пара: ${it.subject}`).concat(same.filter(x => x.my).map(x => `В ${x.start} вы идёте на «${x.title}»`));
  }

  const roleOf = (k, hours) => campus().evRoles[k].toLowerCase() + (k === 'helper' && hours ? `, ${hours} ч` : '');
  const dobro = e => {
    if (!e.track || e.status !== 'ok') return '';
    const link = e.dobro ? `<button class="cell" type="button" data-ext="${esc(e.dobro)}">${ico(I.cal)}<span class="tx"><b>Страница на Добро.РФ</b></span>${chev}</button>` : '';
    const mine = e.sent ? `<div class="cell"><span class="tx"><b>Участие передано</b><small>${roleOf(e.sent.role, e.sent.hours)}</small></span>${pill('ok', 'Готово')}</div>`
      : e.my || e.marked ? `<label class="cell"><span class="tx"><b>Передать моё участие</b><small>${roleOf(e.as, e.hours)}, после отметки организатора</small></span><input type="checkbox" class="tick" id="evShare" data-id="${e.id}" ${e.share ? 'checked' : ''}></label>` : '';
    const org = e.manage ? `<div class="cell"><span class="tx"><b>Можно передать: ${e.ready}</b><small>Пришли и согласились. Уже передано: ${e.given}</small></span>${e.ready ? `<button class="link" type="button" data-act="ev-hours" data-id="${e.id}">Передать</button>` : ''}</div>` : '';
    return `<h2 class="h2">Добро.РФ</h2>${link || mine || org ? `<div class="group plain">${link}${mine}${org}</div>` : '<p class="sub">Участие можно учесть в профиле Добро.РФ</p>'}<p class="note">В демо передача условная: настоящей связи с Добро.РФ пока нет.</p>`;
  };
  const asPick = e => e.past || e.sent || !e.can || e.status !== 'ok' || e.kinds.length < 2 ? '' : `<div class="field" style="margin:16px 0 0"><span>Кем идёте</span><div class="marks as">${e.kinds.map((k, i) => `<label><input type="radio" name="as" value="${k}" ${(e.my ? k === e.as : !i) ? 'checked' : ''}><b>${esc(campus().evRoles[k])}</b></label>`).join('')}</div></div>`;
  ACTS['ev-hours'] = el => run(el, async () => { const { count } = await act('ev_hours', { id: +el.dataset.id }); buzz('success'); await reload(); L.toast(`Передано участие: ${count} ${plural(count, ['человек', 'человека', 'человек'])}`); });

  SCREENS.event = {
    tab: evTab, needs: ['campus', 'schedule'], demoOnly: true,
    render: p => {
      const e = campus().events.find(x => String(x.id) === p.id);
      if (!e) return '<div class="empty"><b>Мероприятие не нашлось</b>Возможно, его сняли или вернули автору</div>';
      const today = e.date === L.msk().date, warn = e.past || e.my || e.status === 'no' ? [] : clashes(e), full = e.limit && e.count >= e.limit;
      return `<p class="sub" style="margin-top:0">${evType(e)}, ${esc(campus().evAud[e.aud].toLowerCase())}</p><div class="h1" style="font-size:24px">${esc(e.title)}</div>
        ${evPill(e) ? `<div class="kinds">${evPill(e)}</div>` : ''}
        <dl class="kv"><dt>Когда</dt><dd>${esc(dayShort(e.date))}, ${esc(e.start)}-${esc(e.end)}</dd><dt>Где</dt><dd>${esc(e.place)}</dd><dt>Кто проводит</dt><dd>${esc(e.org)}</dd>${e.partners ? `<dt>Партнёры</dt><dd>${esc(e.partners)}</dd>` : ''}${e.status === 'ok' ? `<dt>Идут</dt><dd>${e.count}${e.limit ? ` из ${e.limit}` : ''}</dd>` : e.limit ? `<dt>Мест</dt><dd>${e.limit}</dd>` : ''}${e.hours ? `<dt>Волонтёрам</dt><dd>${e.hours} ч</dd>` : ''}</dl>
        <p style="line-height:1.5;white-space:pre-line">${esc(e.text)}</p>
        ${e.comment ? `<h2 class="h2">Комментарий УВР</h2><div class="free" style="margin-top:0">${esc(e.comment)}</div>` : ''}
        ${warn.map(w => `<div class="warnbox"><span>${esc(w)}</span></div>`).join('')}
        ${asPick(e)}
        ${dobro(e)}
        <div class="stack" style="margin-top:16px">
        ${e.status === 'ok' && !e.past && e.can ? e.my ? `<button class="btn sec" type="button" data-act="ev-go" data-id="${e.id}">Не пойду</button>` : full ? '<p class="note">Мест не осталось</p>' : `<button class="btn" type="button" data-act="ev-go" data-id="${e.id}" data-on="1">Записаться</button>` : ''}
        ${e.status === 'ok' && today && e.my && !e.past && !e.marked && !L.isStaff() ? '<button class="btn" type="button" data-go="checkin">Я пришёл</button>' : ''}
        ${e.manage && e.status === 'ok' && today ? `<button class="btn" type="button" data-go="attendance" data-id="ev${e.id}">Отметить гостей по QR</button>` : ''}
        ${e.manage && e.status !== 'no' && !e.past && !(L.isUvr() && e.status === 'new') ? `<button class="btn ghost" type="button" data-go="evform" data-id="${e.id}">Изменить</button>` : ''}</div>
        ${L.isUvr() && e.status === 'new' ? `<form><label class="field"><span>Комментарий автору. Нужен, если возвращаете или отклоняете</span><textarea class="input area" name="comment" maxlength="1000"></textarea></label>
          <div class="err" hidden></div><button class="btn" type="submit" style="margin-top:12px">Опубликовать</button><div class="btn-row" style="margin-top:10px"><button class="btn sec" type="button" data-act="ev-decide" data-to="back">Вернуть</button><button class="btn sec" type="button" data-act="ev-decide" data-to="no">Отклонить</button></div></form>` : ''}`;
    },
    after: p => {
      onSubmit(f => evDecide(p.id, 'ok', f));
      const s = $('#evShare'), e = campus().events.find(x => String(x.id) === p.id);
      if (e && e.my) document.querySelectorAll('[name=as]').forEach(r => r.addEventListener('change', async () => {
        try { await act('ev_go', { id: e.id, on: 1, as: r.value }); await reload(); } catch (x) { L.toast(x.message); }
      }));
      if (s) s.addEventListener('change', async () => {
        s.disabled = true;
        try { await act('ev_share', { id: +s.dataset.id, on: s.checked ? 1 : 0 }); await reload(); } catch (x) { s.checked = !s.checked; s.disabled = false; L.toast(x.message); }
      });
    },
  };
  async function evDecide(id, to, f) {
    await act('ev_decide', { id: +id, to, comment: f.comment.value });
    buzz('success'); await reload(); L.toast(to === 'ok' ? 'Мероприятие в календаре' : 'Автор увидит комментарий');
  }
  ACTS['ev-decide'] = el => run(el, () => evDecide(L.top().params.id, el.dataset.to, el.closest('form')));
  ACTS['ev-go'] = el => run(el, async () => { const as = $('[name=as]:checked'); await act('ev_go', { id: +el.dataset.id, on: el.dataset.on ? 1 : 0, as: as ? as.value : '' }); buzz('success'); await reload(); L.toast(el.dataset.on ? 'Вы записаны' : 'Запись отменена'); });

  SCREENS.evform = {
    tab: evTab, needs: ['campus'], demoOnly: true,
    render: p => {
      const c = campus(), e = c.events.find(x => String(x.id) === p.id && x.manage) || { type: 'life', aud: 'all', kinds: ['viewer', 'member'], date: L.addDays(L.msk().date, 7), start: '17:00', end: '18:30' };
      const f = (l, name, more) => `<label class="field"><span>${l}</span><input class="input" name="${name}" value="${esc(e[name])}" ${more}></label>`;
      const sel = (l, name, o) => `<label class="field"><span>${l}</span><select class="input" name="${name}">${Object.entries(o).map(([k, v]) => `<option value="${k}" ${k === e[name] ? 'selected' : ''}>${esc(v)}</option>`).join('')}</select></label>`;
      return `<div class="h1">${e.id ? 'Изменить мероприятие' : 'Новое мероприятие'}</div><p class="sub">${L.isUvr() ? 'Появится в календаре сразу.' : e.status === 'ok' ? 'После правки его снова проверит УВР, до этого в календаре его не будет.' : 'Перед публикацией его проверит УВР.'}</p>
        <form style="margin-top:18px">${f('Название', 'title', 'maxlength="100" required')}
        <div class="two">${sel('Тип', 'type', c.evTypes)}${sel('Для кого', 'aud', c.evAud)}</div>
        ${f('Дата', 'date', `type="date" min="${L.msk().date}" required`)}
        <div class="two">${f('Начало', 'start', 'type="time" required')}${f('Окончание', 'end', 'type="time" required')}</div>
        ${f('Где', 'place', 'maxlength="100" required')}${f('Сколько мест, 0 – без ограничения', 'limit', 'type="number" min="0" max="5000" inputmode="numeric"')}
        <label class="field"><span>Что будет</span><textarea class="input area" name="text" maxlength="1000" required>${esc(e.text)}</textarea></label>
        <div class="field"><span>Кого ждёте</span><div class="marks as">${Object.entries(c.evRoles).filter(([k]) => k !== 'helper').map(([k, l]) => `<label><input type="checkbox" name="kinds" value="${k}" ${e.kinds.includes(k) ? 'checked' : ''}><b>${esc(l)}</b></label>`).join('')}</div></div>
        ${f('Часов волонтёру, 0 – волонтёры не нужны', 'hours', 'type="number" min="0" max="24" inputmode="numeric"')}
        ${f('Партнёры, если есть', 'partners', 'maxlength="100"')}
        <div class="group plain" style="margin-bottom:14px"><label class="cell"><span class="tx"><b>Учитывать на Добро.РФ</b><small>Волонтёрам часы, остальным участие</small></span><input type="checkbox" class="tick" name="track" ${e.track ? 'checked' : ''}></label></div>
        ${f('Страница на Добро.РФ, если есть', 'dobro', 'type="url" maxlength="300" placeholder="https://dobro.ru/"')}
        <div class="err" hidden></div><button class="btn" type="submit">${L.isUvr() ? 'Опубликовать' : 'Отправить на проверку'}</button></form>`;
    },
    after: p => onSubmit(async f => {
      const body = { id: p.id ? +p.id : 0 };
      ['title', 'type', 'aud', 'date', 'start', 'end', 'place', 'limit', 'text', 'hours', 'partners', 'dobro'].forEach(k => { body[k] = f.elements[k].value; });
      body.kinds = [...f.querySelectorAll('[name=kinds]:checked')].map(x => x.value);
      body.track = f.elements.track.checked ? 1 : 0;
      const { id } = await act('ev_save', body);
      buzz('success'); S().campus = null; L.deep('event', { id: String(id) }); L.toast(L.isUvr() ? 'Мероприятие в календаре' : 'Заявка у УВР');
    }),
  };

  SCREENS.moderation = {
    tab: 'moderation', needs: ['campus'], roles: ['uvr'], demoOnly: true,
    render: () => {
      const l = campus().events, wait = l.filter(e => e.status === 'new'), back = l.filter(e => e.status === 'back' || e.status === 'no');
      return `<div class="h1">Мероприятия на проверку</div>${wait.length ? `<div style="margin-top:14px">${wait.map(e => `<div class="group plain" style="margin-bottom:10px">${evCell(e)}<div class="cell"><span class="tx"><small>${esc(e.org)}, прислано ${esc(e.when)}</small></span></div></div>`).join('')}</div>` : '<div class="empty"><b>Всё проверено</b>Новые заявки появятся здесь</div>'}${back.length ? `<h2 class="h2">Вернули или отклонили</h2>${evGroup(back)}` : ''}`;
    },
  };

  window.LkFeatures = {
    checkInByLink,
    eventsSoon() {
      if (!L.isDemo() || !S().campus) return '';
      const l = campus().events.filter(e => e.status === 'ok' && !e.past), mine = l.filter(e => e.my), show = mine.concat(l.filter(e => !e.my)).slice(0, 3).sort((a, b) => (a.date + a.start).localeCompare(b.date + b.start));
      return show.length ? `<div class="row-between"><h2 class="h2">Скоро в вузе</h2><button class="link" type="button" data-go="events">Календарь</button></div>${evGroup(show)}` : '';
    },
    eventsOn(date) {
      if (!L.isDemo() || !S().campus) return '';
      const l = campus().events.filter(e => e.status === 'ok' && e.date === date);
      return l.length ? `<h2 class="h2">События дня</h2>${evGroup(l)}` : '';
    },
    attention(day, now) {
      if (!L.isDemo() || !S().campus) return [];
      const out = [], c = campus();
      if (L.isStaff()) {
        const it = day && (day.items.find(x => now.min >= toMin(x.start) && now.min < toMin(x.end)) || day.items.find(x => now.min < toMin(x.end)) || day.items[day.items.length - 1]);
        if (it) out.push(cell(`data-go="attendance" data-id="${day.date}_${it.num}"`, I.qr, 'Отметить группу по QR', `${it.subject}, ${it.start}`));
        const miss = c.journal ? c.journal.missing.length : 0;
        if (miss) out.push(cell('data-go="journal"', I.list, `Внесите в журнал: ${miss} ${plural(miss, ['пара', 'пары', 'пар'])}`, 'Кабинет кафедры'));
        const n = allWorks().filter(w => !w.mark).length;
        if (n) out.push(cell('data-go="work"', I.check, `Проверьте работы: ${n}`, 'Коммуникационный менеджмент'));
      } else {
        const it = day && day.items.find(x => now.min >= toMin(x.start) && now.min < toMin(x.end) && !c.marked[`${day.date}_${x.num}`]);
        if (it) out.push(cell('data-go="checkin"', I.qr, 'Отметьтесь на паре', it.subject));
        c.tasks.filter(t => !t.my).slice(0, 1).forEach(t => out.push(cell(`data-go="task" data-id="${t.id}"`, I.clock, t.title, dueText(t))));
      }
      return out;
    },
    pairBlock(date, it) {
      if (!L.isDemo() || !S().campus) return '';
      const t = topicOf(it.subject), key = `${date}_${it.num}`, today = date === L.msk().date, at = campus().marked && campus().marked[key];
      return `${t ? `<dl class="kv" style="margin-top:0"><dt>Тема</dt><dd>${esc(t.topic)}</dd><dt>В конце курса</dt><dd>${esc(t.form)}</dd></dl>` : ''}
        ${L.isStaff() ? journalLine(key) : ''}
        ${today ? L.isStaff() ? `<button class="btn" type="button" data-go="attendance" data-id="${key}" style="margin-bottom:10px">Отметить группу по QR</button>`
          : at ? `<p class="note" style="margin:0 0 14px">Вы отмечены на паре в ${esc(at)}</p>` : toMin(it.end) > L.msk().min ? '<button class="btn" type="button" data-go="checkin" style="margin-bottom:10px">Я на паре</button>' : '' : ''}`;
    },
    subjectBlock(name) {
      if (!L.isDemo() || !S().campus) return '';
      const t = topicOf(name), tasks = campus().tasks.filter(x => x.subject === name);
      return `${t ? `<h2 class="h2">Сейчас проходим</h2><div class="group plain"><div class="cell"><span class="tx"><b>${esc(t.topic)}</b><small>Материалы: ${esc(t.materials.join(', '))}</small></span></div></div>` : ''}
        ${tasks.length ? `<h2 class="h2">Задания</h2><div class="group plain">${tasks.map(x => L.isStaff() ? cell('data-go="work"', null, x.title, `Работ сдано: ${x.works.length}`) : taskCell(x)).join('')}</div>` : ''}`;
    },
    profileBlock() {
      const e = L.env(), p = S().profile || {};
      let h = '';
      if (e.bot) h += `<h2 class="h2">Чат с ботом</h2><div class="group">${cell(`data-act="bot" data-on="${e.botOn ? '' : 1}"`, I.bell, e.botOn ? 'Отключить сообщения' : 'Получать сообщения', L.isDean() ? 'Новые заявления' : L.isUvr() ? 'Новые мероприятия' : 'Пары на завтра и ответы', e.botOn ? pill('ok', 'Включены') : chev)}</div>
        <p class="note">Для этого сервер запомнит ваш номер в MAX и расписание. Отключите сообщения, и он их удалит.</p>`;
      if (L.isDemo()) h += `<h2 class="h2">Стенд ${esc(p.demo)}</h2><div class="group">${[['student', 'студент'], ['staff', 'преподаватель'], ['dean', 'деканат / ОКР'], ['uvr', 'УВР']].filter(r => r[0] !== p.role).map(([r, t]) => cell(`data-act="demo" data-role="${r}"`, I.user, 'Перейти в роль: ' + t, p.guest ? 'Откроется новый стенд' : 'Заявления, работы и отметки останутся')).join('')}</div>
        <p class="note">Люди и данные вымышленные. Стенд удалится через двое суток.</p>`;
      return h;
    },
  };
  ACTS.bot = el => run(el, async () => {
    if (!WA) throw new Error('Откройте приложение в MAX: вне мессенджера бот не узнает, кому писать');
    const j = await api('bot_link', {}, { initData: WA.initData, on: el.dataset.on ? 1 : 0 });
    L.setEnv(j.env); await L.rerender();
  });
})();
