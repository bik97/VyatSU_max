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
