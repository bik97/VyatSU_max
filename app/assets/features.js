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
    tab: 'today', roles: ['staff'], demoOnly: true,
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
    const row = s => `<button class="cell" type="button" data-act="att-toggle" data-sid="${s.sid}" aria-pressed="${!!s.at}"><span class="tx"><b>${esc(s.fio)}</b>${s.at ? `<small>${s.by === 'hand' ? 'Отмечено вручную' : 'По коду'}, ${esc(s.at)}</small>` : ''}</span>${s.at ? pill('ok', 'На паре') : pill('mute', 'Нет')}</button>`;
    return `${a.open ? `<div class="qr-card"><div class="qr">${window.qrSvg(attUrl(a))}</div><p>Код для ввода руками</p><b class="qr-code">${a.code.slice(0, 3)} ${a.code.slice(3)}</b><div class="qr-left"><i style="width:${Math.round(a.left / 15 * 100)}%"></i></div></div>` : '<div class="free"><b>Отметка завершена</b><small>Список ниже можно поправить</small></div>'}
      <div class="row-between"><h2 class="h2">На паре ${a.count} из ${Math.max(12, a.list.length)}</h2>${a.open ? '<button class="link" type="button" data-act="att-close">Завершить</button>' : '<button class="link" type="button" data-act="att-open">Открыть снова</button>'}</div>
      <div class="group plain">${a.list.slice().sort((x, y) => !!y.at - !!x.at || x.sid - y.sid).map(row).join('')}</div>
      <p class="note">Нажмите на фамилию, чтобы отметить или снять отметку вручную.</p>`;
  }
  const attAct = (name, extra) => async () => {
    const p = L.top().params;
    p._data = (await act(name, Object.assign({ key: p.id }, extra))).att;
    $('#attLive').innerHTML = live(p._data);
  };
  ACTS['att-close'] = el => run(el, attAct('att_close'));
  ACTS['att-open'] = el => run(el, attAct('att_open'));
  ACTS['att-toggle'] = el => run(el, attAct('att_toggle', { sid: +el.dataset.sid }));

  SCREENS.checkin = {
    tab: 'today', roles: ['student'], demoOnly: true,
    render: p => p.done ? `<div class="done"><span class="ok"><svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">${I.check}</svg></span>
        <div class="h1">Вы на паре</div><p class="sub">${esc(p.done.subject)}, отмечено в ${esc(p.done.at)}</p><p class="sub">${esc((S().profile || {}).fio)}</p></div>
        <button class="btn sec" type="button" data-tab="today">На главную</button>`
      : `<div class="h1">Я на паре</div><p class="sub">Код показывает преподаватель. Он меняется каждые 15 секунд.</p>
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
    if (!m) throw new Error('Это не код пары. Наведите камеру на экран преподавателя.');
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
        <div class="err" hidden></div><button class="btn" type="submit" style="margin-top:12px">Отправить в деканат</button></form>`;
    },
    after: p => onSubmit(async f => {
      const { id } = await act('apply', { type: p.id, text: f.text.value });
      buzz('success'); S().campus = null; L.deep('app', { id: String(id) }); L.toast('Заявление в деканате');
    }),
  };
  SCREENS.app = {
    tab: () => L.isDean() ? 'office' : 'services', needs: ['campus'], roles: ['student', 'dean'], demoOnly: true,
    render: p => {
      const a = campus().apps.find(x => String(x.id) === p.id), dean = L.isDean();
      if (!a) return '<div class="empty"><b>Заявление не нашлось</b></div>';
      return `<div class="h1" style="font-size:22px">${esc(a.title)}</div><p class="sub">${dean ? `${esc(a.fio)}<br>${esc(a.group)}` : 'Отправлено ' + esc(a.when)}</p><div class="kinds">${appPill(a)}</div>
        <div class="free" style="white-space:pre-line">${esc(a.text)}</div>
        ${a.comment ? `<h2 class="h2">Комментарий деканата</h2><div class="free" style="margin-top:0">${esc(a.comment)}</div>` : ''}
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
  window.LkFeatures = {
    checkInByLink,
    attention(day, now) {
      if (!L.isDemo() || !S().campus) return [];
      const out = [], c = campus();
      if (L.isStaff()) {
        const it = day && (day.items.find(x => now.min >= toMin(x.start) && now.min < toMin(x.end)) || day.items.find(x => now.min < toMin(x.end)) || day.items[day.items.length - 1]);
        if (it) out.push(cell(`data-go="attendance" data-id="${day.date}_${it.num}"`, I.qr, 'Отметить группу по QR', `${it.subject}, ${it.start}`));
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
      if (e.bot) h += `<h2 class="h2">Чат с ботом</h2><div class="group">${cell(`data-act="bot" data-on="${e.botOn ? '' : 1}"`, I.bell, e.botOn ? 'Отключить сообщения' : 'Получать сообщения', L.isDean() ? 'Новые заявления' : 'Пары на завтра и ответы', e.botOn ? pill('ok', 'Включены') : chev)}</div>
        <p class="note">Для этого сервер запомнит ваш номер в MAX и расписание. Отключите сообщения, и он их удалит.</p>`;
      if (L.isDemo()) h += `<h2 class="h2">Стенд ${esc(p.demo)}</h2><div class="group">${[['student', 'Студент'], ['staff', 'Преподаватель'], ['dean', 'Деканат']].filter(r => r[0] !== p.role).map(([r, t]) => cell(`data-act="demo" data-role="${r}"`, I.user, 'Перейти в роль: ' + t.toLowerCase(), p.guest ? 'Откроется новый стенд' : 'Заявления, работы и отметки останутся')).join('')}</div>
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
