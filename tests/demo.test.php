<?php
foreach (['Store', 'Demo', 'Bot'] as $f) {
    require __DIR__ . "/../app/api/lib/$f.php";
}
$dir = sys_get_temp_dir() . '/lk_test_' . bin2hex(random_bytes(4));
$n = 0;
function ok($cond, $what) { global $n; $n++; if (!$cond) { fwrite(STDERR, "ОШИБКА: $what\n"); exit(1); } }
function refused($fn, $what) { try { $fn(); } catch (DemoRefused $e) { ok(true, $what); return $e->getMessage(); } ok(false, $what); }

$t = strtotime('2026-12-28 11:45:00 +0300');
$store = new Store($dir);
$ws = $store->create(Demo::fresh($t));
$as = function ($role, $sid = 0, $at = null) use ($store, $ws, $t) { return new Demo($store, ['ws' => $ws, 'role' => $role, 'sid' => $sid], $at ?: $t); };

$id = $as('student')->act('apply', ['type' => 'ref', 'text' => 'По месту работы'])['id'];
ok(count($as('dean')->section('campus')['apps']) === 2, 'деканат видит оба заявления');
ok(count($as('student')->section('campus')['apps']) === 1, 'студент видит только своё');
refused(function () use ($as, $id) { $as('dean')->act('decide', ['id' => $id, 'ok' => 0, 'comment' => '']); }, 'вернуть без причины нельзя');
refused(function () use ($as, $id) { $as('student')->act('decide', ['id' => $id, 'ok' => 1]); }, 'студент не решает сам');
ok($as('dean')->act('decide', ['id' => $id, 'ok' => 1])['notify'][0] === 's0', 'сообщение уходит автору');
refused(function () use ($as, $id) { $as('dean')->act('decide', ['id' => $id, 'ok' => 1]); }, 'второе решение не принимается');
ok($as('student')->section('notifications')[0]['title'] === 'Заявление согласовано', 'студент узнал о решении');

$as('student')->act('submit', ['task' => 't1', 'text' => 'https://example.ru/work']);
$as('staff')->act('mark', ['task' => 't1', 'sid' => 0, 'mark' => 5, 'comment' => 'Хорошо']);
ok($as('student')->section('campus')['tasks'][0]['my']['mark'] === 5, 'оценка дошла');
refused(function () use ($as) { $as('student')->act('submit', ['task' => 't1', 'text' => 'новый ответ']); }, 'оценённую работу не заменить');
refused(function () use ($as) { $as('staff')->act('mark', ['task' => 't1', 'sid' => 0, 'mark' => 9]); }, 'оценка 9 не принимается');

$pair = $as('student')->section('schedule');
$today = array_values(array_filter($pair, function ($d) { return $d['date'] === '2026-12-28'; }))[0]['items'];
ok(count($today) === 3 && $today[1]['start'] === '11:45', 'сегодня есть идущая пара');
refused(function () use ($as) { $as('student')->act('att_check', ['code' => '000000']); }, 'пока отметка не открыта, код не принимается');
$a = $as('staff')->act('att_open', ['key' => '2026-12-28_3'])['att'];
$as('student')->act('att_check', ['code' => $a['code']]);
ok($as('staff')->act('att_state', ['key' => '2026-12-28_3'])['att']['count'] === 1, 'студент в списке');
$guest = Demo::joinAsGuest($store, $ws);
$as('student', $guest, $t + 30)->act('att_check', ['code' => $a['code']]);
refused(function () use ($as, $a, $t) { $as('student', 5, $t + 60)->act('att_check', ['code' => $a['code']]); }, 'код минутной давности не подходит');
for ($i = 0; $i < 5; $i++) { refused(function () use ($as) { $as('student', 6)->act('att_check', ['code' => 'x']); }, 'неверный код'); }
ok(strpos(refused(function () use ($as, $a) { $as('student', 6)->act('att_check', ['code' => $a['code']]); }, 'после пяти ошибок пауза'), 'Подождите') !== false, 'текст про паузу');
refused(function () use ($as) { $as('staff')->act('att_open', ['key' => '2026-12-21_5']); }, 'прошлую неделю отметить нельзя');
refused(function () use ($as) { $as('student')->act('att_open', ['key' => '2026-12-28_3']); }, 'студент не открывает отметку');
$as('staff')->act('att_close', ['key' => '2026-12-28_3']);
refused(function () use ($as, $a) { $as('student', 7)->act('att_check', ['code' => $a['code']]); }, 'после завершения код не действует');

$j = function () use ($as) { return $as('staff')->section('campus')['journal']; };
$rows = function () use ($j) { return array_column($j()['rows'], null, 'id'); };
$key = '2026-12-28_3';
$before = $rows()['p0']['done'];
ok(in_array($key, array_column($j()['missing'], 'key'), true), 'идущая пара ждёт записи в журнал');
$add = function ($in, $role = 'staff') use ($as) { return function () use ($as, $in, $role) { $as($role)->act('journal_add', $in); }; };
refused($add(['key' => '2026-12-30_5', 'row' => 'l1', 'hours' => 2]), 'будущую пару не внести');
refused($add(['key' => '2026-12-28_4', 'row' => 'p0', 'hours' => 2]), 'чужую пару не внести');
refused($add(['key' => $key, 'row' => 'l1', 'hours' => 2]), 'строка другого предмета не подходит');
refused($add(['key' => $key, 'row' => 'p0', 'hours' => 9]), 'девять часов не внести');
refused($add(['key' => $key, 'row' => 'p0', 'hours' => 2], 'student'), 'студент не ведёт журнал');
$add(['key' => $key, 'row' => 'p0', 'hours' => 2])();
ok($rows()['p0']['done'] === $before + 2, 'часы прибавились');
refused($add(['key' => $key, 'row' => 'p0', 'hours' => 2]), 'второй раз ту же пару не внести');
foreach ($j()['entries'] as $e) {
    if ($e['key'] === $key) { $as('staff')->act('journal_del', ['id' => $e['id']]); }
}
ok($rows()['p0']['done'] === $before, 'свою запись можно убрать');
$locked = array_values(array_filter($j()['entries'], function ($e) { return $e['locked']; }));
ok(count($locked) > 0, 'есть утверждённые записи');
refused(function () use ($as, $locked) { $as('staff')->act('journal_del', ['id' => $locked[0]['id']]); }, 'утверждённую запись не убрать');
$add(['key' => $key, 'row' => 'k0', 'hours' => 4])();
$other = array_values(array_filter($j()['missing'], function ($m) { return $m['subject'] === 'Коммуникационный менеджмент'; }));
if ($other) { refused($add(['key' => $other[0]['key'], 'row' => 'k0', 'hours' => 1]), 'больше плана не внести'); }

$find = function ($who, $id) { foreach ($who->section('campus')['events'] as $e) { if ($e['id'] === $id) { return $e; } } return null; };
$form = ['title' => 'Вечер короткого метра', 'type' => 'culture', 'aud' => 'all', 'date' => '2026-12-28', 'start' => '18:00', 'end' => '20:00', 'place' => 'Ауд. 14-210', 'limit' => 2, 'kinds' => ['viewer', 'member'], 'text' => 'Смотрим и обсуждаем студенческие фильмы.'];
$save = function ($role, $in, $sid = 0) use ($as) { return function () use ($as, $role, $in, $sid) { return $as($role, $sid)->act('ev_save', $in); }; };
foreach ([['date' => '2026-02-30'], ['date' => '2026-12-27'], ['end' => '17:00'], ['type' => 'x'], ['title' => ['a']], ['start' => '25:00'], ['text' => ''], ['kinds' => []], ['kinds' => ['helper', 'x', ['a']]]] as $bad) {
    refused($save('student', $bad + $form), 'неверная форма: ' . key($bad));
}
$ev = $save('student', $form)()['id'];
ok($find($as('student'), $ev)['status'] === 'new' && $find($as('student', 3), $ev) === null && $find($as('staff'), $ev) === null, 'до проверки заявку видят только автор и УВР');
refused(function () use ($as, $ev) { $as('staff')->act('ev_decide', ['id' => $ev, 'to' => 'ok']); }, 'публикует только УВР');
refused(function () use ($as, $ev) { $as('uvr')->act('ev_decide', ['id' => $ev, 'to' => 'back', 'comment' => '']); }, 'вернуть без причины нельзя');
refused(function () use ($as, $ev) { $as('student', 3)->act('ev_go', ['id' => $ev, 'on' => 1]); }, 'на непроверенное не записаться');
$as('uvr')->act('ev_decide', ['id' => $ev, 'to' => 'back', 'comment' => 'Уточните возраст']);
ok($find($as('student'), $ev)['comment'] === 'Уточните возраст', 'автор видит причину');
refused($save('student', ['id' => $ev] + $form, 3), 'чужую заявку не изменить');
$save('student', ['id' => $ev] + $form)();
ok($as('uvr')->act('ev_decide', ['id' => $ev, 'to' => 'ok'])['notify'][0] === 's0', 'автору уходит сообщение');
$as('student', 3)->act('ev_go', ['id' => $ev, 'on' => 1]);
$as('staff')->act('ev_go', ['id' => $ev, 'on' => 1]);
refused(function () use ($as, $ev) { $as('student', 4)->act('ev_go', ['id' => $ev, 'on' => 1]); }, 'мест больше нет');
ok($find($as('student', 4), $ev)['count'] === 2, 'счётчик записавшихся');
refused(function () use ($as, $ev) { $as('student', 3)->act('att_open', ['key' => "ev$ev"]); }, 'список гостей видит только организатор');
$a = $as('student')->act('att_open', ['key' => "ev$ev"])['att'];
ok(count($a['list']) === 2 && $a['event'], 'в списке записавшиеся');
ok($as('student', 4)->act('att_check', ['code' => $a['code']])['event'] === true, 'гость отметился по коду');
$as('student')->act('att_toggle', ['key' => "ev$ev", 'sid' => 's3']);
$as('student')->act('att_toggle', ['key' => "ev$ev", 'sid' => 's9']);
ok($as('student')->act('att_state', ['key' => "ev$ev"])['att']['count'] === 2, 'вручную отмечаются только записавшиеся');
$save('student', ['id' => $ev, 'start' => '19:00'] + $form)();
ok($find($as('student', 3), $ev) === null, 'после правки мероприятие снова ждёт проверки');
$as('uvr')->act('ev_decide', ['id' => $ev, 'to' => 'ok']);
ok($as('student', 3)->section('notifications')[0]['title'] === 'Мероприятие изменилось', 'записавшиеся узнали о правке');
$staffOnly = array_values(array_filter($as('uvr')->section('campus')['events'], function ($e) { return $e['aud'] === 'staff'; }))[0]['id'];
ok($find($as('student'), $staffOnly) === null, 'мероприятие для сотрудников студенту не видно');
refused(function () use ($as, $staffOnly) { $as('student')->act('ev_go', ['id' => $staffOnly, 'on' => 1]); }, 'и записаться на него нельзя');
$own = $save('uvr', $form)()['id'];
ok($find($as('uvr'), $own)['status'] === 'ok', 'УВР публикует сразу');
for ($i = 0; $i < 5; $i++) { $save('student', $form, 8)(); }
refused($save('student', $form, 8), 'шестая заявка подряд');

$vol = $save('uvr', ['hours' => 3, 'dobro' => 'https://dobro.ru/event/1', 'limit' => 0] + $form)()['id'];
foreach (['http://dobro.ru/', 'https://dobro.ru.example.com/', 'javascript:alert(1)'] as $link) {
    refused($save('uvr', ['dobro' => $link] + $form), 'чужая ссылка вместо Добро.РФ');
}
$ask = function ($do, $role, $sid = 0) use ($as, $vol) { return function () use ($as, $do, $role, $sid, $vol) { return $as($role, $sid)->act($do, ['id' => $vol, 'on' => 1, 'as' => $sid === 9 ? 'helper' : 'viewer']); }; };
refused(function () use ($as, $ev) { $as('student', 11)->act('ev_go', ['id' => $ev, 'on' => 1, 'as' => 'helper']); }, 'волонтёром туда, где волонтёры не нужны');
refused(function () use ($as, $ev) { $as('student', 11)->act('ev_go', ['id' => $ev, 'on' => 1, 'as' => 'speaker']); }, 'спикером туда, где спикеров не ждут');
refused($ask('ev_share', 'student', 9), 'согласие без записи');
foreach ([9, 10] as $sid) { $ask('ev_go', 'student', $sid)(); }
$ask('ev_share', 'student', 9)();
refused($ask('ev_hours', 'uvr'), 'без отметки часы не передать');
$code = $as('uvr')->act('att_open', ['key' => "ev$vol"])['att']['code'];
foreach ([9, 10] as $sid) { $as('student', $sid)->act('att_check', ['code' => $code]); }
refused($ask('ev_hours', 'student', 9), 'часы передаёт только организатор');
ok($ask('ev_hours', 'uvr')()['count'] === 1, 'участие уходит только с согласия');
ok($find($as('student', 9), $vol)['sent'] === ['role' => 'helper', 'hours' => 3] && $find($as('student', 10), $vol)['sent'] === null, 'часы у волонтёра, который согласился');
$ask('ev_share', 'student', 10)();
$ask('ev_hours', 'uvr')();
ok($find($as('student', 10), $vol)['sent'] === ['role' => 'viewer', 'hours' => 0], 'зрителю засчитано участие без часов');
refused($ask('ev_go', 'student', 9), 'после передачи роль не сменить');
refused($ask('ev_hours', 'uvr'), 'второй раз те же часы не передать');

$old = $store->create(array_diff_key(Demo::fresh($t), ['ev' => 1, 'journal' => 1, 'bad' => 1]));
(new Demo($store, ['ws' => $old, 'role' => 'student', 'sid' => 0], $t))->act('submit', ['task' => 't2', 'text' => 'Стенд прошлой версии']);
ok(count((new Demo($store, ['ws' => $old, 'role' => 'uvr', 'sid' => 0], $t))->section('campus')['events']) === 9, 'старый стенд дополнился событиями');

foreach (['../x', 'ABC', 'abc234', null, ['A']] as $bad) { ok(!$store->exists($bad), 'чужой код стенда'); }

$cfg = ['data_dir' => $dir, 'bot_token' => 'test-token', 'bot_name' => 'b', 'bot_api' => '', 'bot_ca_bundle' => null, 'ca_bundle' => null];
$bot = new Bot($cfg);
$d = ['auth_date' => (string)$t, 'query_id' => 'q', 'user' => '{"id":7,"first_name":"Имя Фамилия"}'];
$sign = function ($d) { ksort($d); $l = []; foreach ($d as $k => $v) { $l[] = "$k=$v"; } $h = hash_hmac('sha256', implode("\n", $l), hash_hmac('sha256', 'test-token', 'WebAppData', true));
    return implode('&', array_map(function ($k) use ($d) { return $k . '=' . rawurlencode($d[$k]); }, array_keys($d))) . "&hash=$h"; };
ok($bot->userFromInitData($sign($d), $t)['id'] === 7, 'верная подпись');
ok($bot->userFromInitData(str_replace('%3A7', '%3A8', $sign($d)), $t) === null, 'подменённый номер');
ok($bot->userFromInitData($sign($d), $t + 90000) === null, 'старая подпись');
ok($bot->userFromInitData($sign($d) . '&user=x', $t) === null, 'повтор ключа');

$bot->link(7, ['demo' => ['ws' => $ws, 'role' => 'student', 'sid' => 0]]);
ok(isset($bot->links()[7]), 'подписка сохранена');
list($text) = $bot->answer('/tomorrow', $as('student')->section('schedule'), '2026-12-28');
ok(strpos($text, '17:20 Маркетинговые исследования, ауд. 14-210') !== false, 'пары на завтра');
$bot->link(7, null);
ok(!$bot->links(), 'после отписки записей нет');

array_map('unlink', glob($dir . '/*'));
rmdir($dir);
echo "Демо и бот: ок, проверок: $n\n";
