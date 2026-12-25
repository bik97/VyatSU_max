<?php

declare(strict_types=0);
error_reporting(E_ALL);
ini_set('display_errors', '0');

$cfg = require __DIR__ . '/config.php';
require __DIR__ . '/lib/LkClient.php';
require __DIR__ . '/lib/Parsers.php';
require __DIR__ . '/lib/Market.php';
require __DIR__ . '/lib/Store.php';
require __DIR__ . '/lib/Demo.php';
require __DIR__ . '/lib/Bot.php';

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.gc_maxlifetime', (string)$cfg['session_lifetime']);
session_name($cfg['session_name']);
session_set_cookie_params([
    'lifetime' => $cfg['session_lifetime'],
    'path' => rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\') . '/',
    'secure' => $https,
    'httponly' => true,
    'samesite' => $https ? 'None' : 'Lax',
]);
session_start();
$S = $_SESSION;
session_write_close();

function session_save(array $changes, $regenerate = false)
{
    global $S;
    session_start();
    if ($regenerate) {
        session_regenerate_id(true);
    }
    foreach ($changes as $k => $v) {
        if ($k === 'cache_add') {
            $cache = isset($_SESSION['cache']) ? $_SESSION['cache'] : [];
            foreach ($v as $name => $data) {
                $cache[$name] = [time(), $data];
            }
            $_SESSION['cache'] = $cache;
        } elseif ($v === null) {
            unset($_SESSION[$k]);
        } else {
            $_SESSION[$k] = $v;
        }
    }
    $S = $_SESSION;
    session_write_close();
}

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

function out($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail($message, $code = 400, $kind = 'error')
{
    out(['ok' => false, 'error' => $kind, 'message' => $message], $code);
}

function client()
{
    global $cfg, $S;
    return new LkClient($cfg, isset($S['lk_cookies']) ? $S['lk_cookies'] : '');
}

function keep_cookies(LkClient $c, array $extra = [])
{
    session_save(['lk_cookies' => $c->exportCookies()] + $extra);
}

function require_auth()
{
    global $S;
    if (empty($S['authed'])) {
        fail('Нужно войти', 401, 'auth');
    }
}

function demo()
{
    global $S, $cfg;
    static $demo = null;
    if ($demo === null && !empty($S['demo']) && $cfg['demo']) {
        $demo = new Demo(new Store($cfg['data_dir']), $S['demo']);
    }
    return $demo;
}

function env()
{
    global $cfg, $S;
    return ['demo' => (bool)$cfg['demo'], 'lk' => (bool)$cfg['lk_login'],
        'bot' => (new Bot($cfg))->enabled() ? $cfg['bot_name'] : '', 'botOn' => !empty($S['max_id'])];
}

function cached($name)
{
    global $S, $cfg;
    if (!empty($_GET['refresh'])) {
        return null;
    }
    if (isset($S['cache'][$name]) && time() - $S['cache'][$name][0] < $cfg['cache_ttl']) {
        return $S['cache'][$name][1];
    }
    return null;
}

$SECTIONS = [
    'profile' => ['/account/pers/edit_pers_data/', 'profile'],
    'schedule' => ['/account/obr/rasp/', 'schedule'],
    'grades' => ['/account/documents/ezk/', 'grades'],
    'current' => ['/account/documents/curatt/', 'current'],
    'pay' => ['/account/obr/pvz/', 'pay'],
    'contracts' => ['/account/documents/document/', 'contracts'],
    'consents' => ['/account/documents/consents_pers_data/', 'consents'],
    'polls' => ['/account/voting/', 'polls'],
    'notifications' => ['/account/notifications', 'notifications'],
    'instructions' => ['/account/documents/instruction/', 'instructions'],
];

$HEALTH = ['failed' => [], 'stale' => []];

function health()
{
    global $HEALTH;
    return ['failed' => $HEALTH['failed'], 'stale' => (object)$HEALTH['stale']];
}

function load_sections(array $names)
{
    global $SECTIONS, $S, $HEALTH;
    $result = [];
    if (demo()) {
        foreach ($names as $n) {
            $result[$n] = demo()->section($n);
        }
        return $result;
    }
    $need = [];
    foreach ($names as $n) {
        $c = cached($n);
        if ($c !== null) {
            $result[$n] = $c;
        } else {
            $need[$n] = $SECTIONS[$n][0];
        }
    }
    if ($need) {
        $lk = client();
        $errors = [];
        $pages = $lk->pages($need, $errors);
        $fresh = [];
        foreach ($pages as $n => $html) {
            $fn = $SECTIONS[$n][1];
            try {
                $fresh[$n] = Parsers::$fn($html);
            } catch (Throwable $e) {
                $errors[$n] = 'Не разобрали ' . $need[$n] . ': ' . $e->getMessage();
            }
        }
        keep_cookies($lk, ['cache_add' => $fresh]);
        $result += $fresh;
        $lost = [];
        foreach ($errors as $n => $why) {
            error_log('[miniapp] ' . $why);
            if (isset($S['cache'][$n])) {
                $result[$n] = $S['cache'][$n][1];
                $HEALTH['stale'][$n] = $S['cache'][$n][0];
            } else {
                $lost[] = $n;
            }
        }
        if (count($lost) === count($need)) {
            throw new LkError(reset($errors));
        }
        $HEALTH['failed'] = array_merge($HEALTH['failed'], $lost);
    }
    return $result;
}

function public_profile($p)
{
    if (!$p) {
        return null;
    }
    unset($p['photoPath']);
    $p['hasVcard'] = !empty($p['vcardPng']);
    unset($p['vcardPng']);
    if (!empty($p['phone'])) {
        $d = preg_replace('/\D/', '', $p['phone']);
        $p['phoneMasked'] = strlen($d) >= 4 ? '+7 ••• •••-' . substr($d, -4, 2) . '-' . substr($d, -2) : '';
        unset($p['phone']);
    }
    unset($p['personalEmail']);
    return $p;
}

function rate_limit_hit($ip, $check, $max = null)
{
    global $cfg;
    $dir = $cfg['data_dir'];
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    $f = $dir . '/login_' . sha1($ip . '|' . __FILE__) . '.json';
    $now = time();
    $list = is_file($f) ? (json_decode((string)@file_get_contents($f), true) ?: []) : [];
    $list = array_values(array_filter($list, function ($t) use ($now) { return $t > $now - 900; }));
    if ($check) {
        return count($list) >= ($max ?: $cfg['login_attempts']);
    }
    $list[] = $now;
    foreach (glob($dir . '/login_*.json') ?: [] as $old) {
        if (@filemtime($old) < $now - 900) {
            @unlink($old);
        }
    }
    @file_put_contents($f, json_encode($list), LOCK_EX);
    return false;
}

$action = isset($_GET['action']) ? $_GET['action'] : '';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST' && (!isset($_SERVER['HTTP_X_MINIAPP']) || $_SERVER['HTTP_X_MINIAPP'] !== '1')) {
    fail('Запрос отклонён', 403);
}

try {
    switch ($action) {

        case 'session':
            if (!empty($S['demo']) && (!$cfg['demo'] || !(new Store($cfg['data_dir']))->exists($S['demo']['ws']))) {
                session_save(['authed' => null, 'demo' => null]);
            }
            $p = demo() ? demo()->section('profile') : (isset($S['cache']['profile'][1]) ? $S['cache']['profile'][1] : null);
            out(['ok' => true, 'authed' => !empty($S['authed']), 'profile' => public_profile($p), 'env' => env()]);

        case 'demo_login':
            if ($method !== 'POST') {
                fail('Нужен POST', 405);
            }
            if (!$cfg['demo']) {
                fail('Демо на этом сервере выключено', 403);
            }
            $in = json_decode(file_get_contents('php://input'), true) ?: [];
            $store = new Store($cfg['data_dir']);
            if (!empty($in['guest'])) {
                $ws = isset($in['ws']) ? $in['ws'] : null;
                if (!$store->exists($ws)) {
                    fail('Этот стенд уже удалён. Попросите показать новый код.', 404);
                }
                $who = ['ws' => $ws, 'role' => 'student', 'sid' => Demo::joinAsGuest($store, $ws)];
            } else {
                $role = isset($in['role']) ? $in['role'] : '';
                if (!in_array($role, Demo::ROLES, true)) {
                    fail('Нет такой роли');
                }
                $ws = isset($S['demo']['ws']) && empty($S['demo']['sid']) ? $S['demo']['ws'] : null;
                if (!$store->exists($ws)) {
                    if (rate_limit_hit('demo' . $_SERVER['REMOTE_ADDR'], true, 60)) {
                        fail('Слишком много новых стендов. Подождите 15 минут.', 429);
                    }
                    rate_limit_hit('demo' . $_SERVER['REMOTE_ADDR'], false);
                    $ws = $store->create(Demo::fresh());
                }
                $who = ['ws' => $ws, 'role' => $role, 'sid' => 0];
            }
            session_save(['authed' => true, 'demo' => $who, 'lk_cookies' => null, 'cache' => null, 'max_id' => null], true);
            out(['ok' => true, 'profile' => public_profile(demo()->section('profile')), 'env' => env()]);

        case 'act':
            require_auth();
            if ($method !== 'POST') {
                fail('Нужен POST', 405);
            }
            if (!demo()) {
                fail('Это пока работает только в демо.', 403);
            }
            $in = json_decode(file_get_contents('php://input'), true) ?: [];
            $res = demo()->act(isset($in['do']) && is_string($in['do']) ? $in['do'] : '', $in);
            if (isset($res['notify'])) {
                (new Bot($cfg))->notifyDemo($S['demo']['ws'], $res['notify'][0], $res['notify'][1], $res['notify'][2]);
                unset($res['notify']);
            }
            out(['ok' => true, 'data' => (object)$res]);

        case 'bot_link':
            require_auth();
            if ($method !== 'POST') {
                fail('Нужен POST', 405);
            }
            $bot = new Bot($cfg);
            if (!$bot->enabled()) {
                fail('Бот на этом сервере не подключён', 404);
            }
            $in = json_decode(file_get_contents('php://input'), true) ?: [];
            $user = $bot->userFromInitData(isset($in['initData']) ? $in['initData'] : '');
            if (!$user) {
                fail('Не получилось проверить, что приложение открыто из MAX. Закройте его и откройте из чата с ботом.', 403);
            }
            if (empty($in['on'])) {
                $bot->link($user['id'], null);
                session_save(['max_id' => null]);
            } else {
                $bot->link($user['id'], demo() ? ['demo' => $S['demo']] : ['schedule' => load_sections(['schedule'])['schedule']]);
                session_save(['max_id' => $user['id']]);
            }
            out(['ok' => true, 'env' => env()]);

        case 'login':
            if ($method !== 'POST') {
                fail('Нужен POST', 405);
            }
            $in = json_decode(file_get_contents('php://input'), true) ?: [];
            $login = trim(isset($in['login']) ? (string)$in['login'] : '');
            $password = isset($in['password']) ? (string)$in['password'] : '';
            if ($login === '' || $password === '') {
                fail('Введите логин и пароль');
            }
            if (mb_strlen($login) > 100 || strlen($password) > 200) {
                fail('Слишком длинный логин или пароль');
            }
            $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
            if (rate_limit_hit($ip, true)) {
                fail('Слишком много попыток входа. Подождите 15 минут.', 429);
            }
            if (!$cfg['lk_login']) {
                fail('Вход по логину ЛК на этом сервере выключен', 403);
            }
            $lk = new LkClient($cfg, '');
            $res = $lk->login($login, $password);
            unset($password, $in);
            if ($res !== true) {
                rate_limit_hit($ip, false);
                fail($res, 401, 'login');
            }
            $profile = Parsers::profile($lk->page($SECTIONS['profile'][0]));
            session_save([
                'authed' => true,
                'lk_cookies' => $lk->exportCookies(),
                'cache' => ['profile' => [time(), $profile]],
                'demo' => null,
                'max_id' => null,
            ], true);
            out(['ok' => true, 'profile' => public_profile($profile), 'env' => env()]);

        case 'logout':
            if ($method !== 'POST') {
                fail('Нужен POST', 405);
            }
            session_start();
            $_SESSION = [];
            session_destroy();
            setcookie(session_name(), '', time() - 3600, rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\') . '/');
            out(['ok' => true]);

        case 'bootstrap':
            require_auth();
            $staff = isset($S['cache']['profile'][1]['role']) && $S['cache']['profile'][1]['role'] === 'staff';
            $staff = $staff || (demo() && $S['demo']['role'] !== 'student');
            $d = load_sections($staff ? ['profile', 'schedule', 'notifications', 'polls']
                : ['profile', 'schedule', 'grades', 'notifications', 'polls']);
            if (isset($d['profile']['role']) && $d['profile']['role'] !== 'student') {
                $d['grades'] = ['book' => '', 'terms' => []];
            } elseif (!isset($d['grades']) && !in_array('grades', $HEALTH['failed'], true)) {
                $d += load_sections(['grades']);
            }
            if (empty($d['profile'])) {
                throw new LkError('Страница профиля не ответила');
            }
            $d['profile'] = public_profile($d['profile']);
            if (!demo() && !empty($S['max_id']) && isset($d['schedule'])) {
                (new Bot($cfg))->link($S['max_id'], ['schedule' => $d['schedule']]);
            }
            out(['ok' => true] + $d + health());

        case 'section':
            require_auth();
            $name = isset($_GET['name']) ? $_GET['name'] : '';
            if ($name === 'campus') {
                out(['ok' => true, 'data' => demo() ? demo()->section('campus') : null] + health());
            }
            if ($name === 'docs') {
                $d = load_sections(['contracts', 'consents']);
                out(['ok' => true, 'contracts' => isset($d['contracts']) ? $d['contracts'] : null,
                    'consents' => isset($d['consents']) ? $d['consents'] : null] + health());
            }
            if (!isset($SECTIONS[$name]) || $name === 'profile') {
                fail('Нет такого раздела', 404);
            }
            $d = load_sections([$name]);
            out(['ok' => true, 'data' => $d[$name]] + health());

        case 'room':
            require_auth();
            if (demo()) {
                out(['ok' => true, 'data' => Demo::room(isset($_GET['name']) ? (string)$_GET['name'] : ''), 'asOf' => 'сегодня']);
            }
            $file = __DIR__ . '/lib/rooms.json';
            $base = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
            $name = isset($_GET['name']) ? mb_strtolower(preg_replace('/\s+/u', '', (string)$_GET['name']), 'UTF-8') : '';
            $room = isset($base['rooms'][$name]) ? $base['rooms'][$name] : null;
            out(['ok' => true, 'data' => $room, 'asOf' => isset($base['asOf']) ? $base['asOf'] : '']);

        case 'vacancies':
        case 'vacancy':
            require_auth();
            $market = new Market($cfg);
            if (demo()) {
                $v = $action === 'vacancies' ? demo()->vacancies($_GET) : demo()->vacancy(isset($_GET['id']) ? (int)$_GET['id'] : 0);
                if (!$v) {
                    throw new MarketNotFound('');
                }
                out(['ok' => true, 'data' => $v, 'staleAt' => null]);
            }
            if ($action === 'vacancies') {
                list($data, $stale) = $market->vacancies($_GET);
            } else {
                $id = isset($_GET['id']) ? $_GET['id'] : '';
                if (!is_string($id) || !preg_match('/^\d{1,9}$/', $id)) {
                    fail('Неверный номер вакансии');
                }
                list($data, $stale) = $market->vacancy($id);
            }
            out(['ok' => true, 'data' => $data, 'staleAt' => $stale]);

        case 'notification':
            require_auth();
            $id = isset($_GET['id']) ? $_GET['id'] : '';
            if (!preg_match('/^\d{1,10}$/', $id)) {
                fail('Неверный номер уведомления');
            }
            if (demo()) {
                $n = demo()->notification($id);
                if (!$n) {
                    fail('Уведомление не найдено', 404);
                }
                out(['ok' => true, 'data' => $n]);
            }
            $lk = client();
            $n = Parsers::notification($lk->page('/account/notifications/?ELEMENT_ID=' . $id));
            keep_cookies($lk);
            if (!$n) {
                fail('Уведомление не найдено', 404);
            }
            out(['ok' => true, 'data' => $n]);

        case 'vcard':
            require_auth();
            $p = isset($S['cache']['profile'][1]) ? $S['cache']['profile'][1] : null;
            $png = !empty($p['vcardPng']) ? base64_decode($p['vcardPng'], true) : false;
            if ($png === false || substr($png, 0, 8) !== "\x89PNG\r\n\x1a\n") {
                fail('Визитки нет', 404);
            }
            header('Content-Type: image/png');
            header('Content-Length: ' . strlen($png));
            header('Cache-Control: private, max-age=300');
            echo $png;
            exit;

        case 'photo':
        case 'file':
            require_auth();
            if (demo()) {
                fail('В демо файлов нет', 404);
            }
            if ($action === 'photo') {
                $p = isset($S['cache']['profile'][1]) ? $S['cache']['profile'][1] : null;
                if (empty($p['photoPath'])) {
                    fail('Фото нет', 404);
                }
                $path = $p['photoPath'];
            } else {
                $path = isset($_GET['path']) ? (string)$_GET['path'] : '';
            }
            if (!preg_match('~^/(download_files/\?FILENAME=|upload/)~', $path) || strpos(rawurldecode(rawurldecode($path)), '..') !== false) {
                fail('Этот файл нельзя открыть через мини-приложение', 403);
            }
            $lk = client();
            list($body, $type, $name) = $lk->file($path);
            keep_cookies($lk);
            $allowed = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp',
                'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/octet-stream', 'application/zip'];
            $base = strtolower(trim(explode(';', $type)[0]));
            if (!in_array($base, $allowed, true)) {
                $base = 'application/octet-stream';
            }
            if ($name === '') {
                $name = basename(parse_url(urldecode($path), PHP_URL_QUERY) ?: $path);
                $name = preg_replace('/^FILENAME=.*\//', '', $name);
            }
            if ($base === 'application/octet-stream') {
                $byExt = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                    'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];
                $e = strtolower(pathinfo(parse_url(urldecode($path), PHP_URL_QUERY) ?: $path, PATHINFO_EXTENSION));
                if (isset($byExt[$e])) {
                    $base = $byExt[$e];
                }
            }
            $name = preg_replace('/[\r\n"]/', '', $name);
            header('Content-Type: ' . $base);
            header('Content-Length: ' . strlen($body));
            header("Content-Disposition: inline; filename=\"file\"; filename*=UTF-8''" . rawurlencode($name));
            header('Cache-Control: private, max-age=300');
            echo $body;
            exit;

        default:
            fail('Неизвестное действие', 404);
    }
} catch (DemoRefused $e) {
    fail($e->getMessage(), 409, 'refused');
} catch (DemoGone $e) {
    session_save(['authed' => null, 'demo' => null]);
    fail('Демо-стенд удалён: он живёт двое суток. Начните новый.', 401, 'auth');
} catch (LkSessionExpired $e) {
    session_save(['authed' => null, 'lk_cookies' => null, 'cache' => null]);
    fail('Сессия личного кабинета закончилась. Войдите заново.', 401, 'auth');
} catch (MarketNotFound $e) {
    fail('Вакансию сняли с публикации.', 404, 'gone');
} catch (MarketError $e) {
    error_log('[miniapp] ' . $e->getMessage());
    fail('Ярмарка вакансий сейчас не отвечает. Попробуйте позже.' . ($cfg['debug'] ? ' ' . $e->getMessage() : ''), 502, 'market');
} catch (LkError $e) {
    fail('Сайт личного кабинета не отвечает. Попробуйте позже.' . ($cfg['debug'] ? ' ' . $e->getMessage() : ''), 502, 'lk');
} catch (Throwable $e) {
    error_log('[miniapp] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    fail('Что-то пошло не так.' . ($cfg['debug'] ? ' ' . $e->getMessage() : ''), 500);
}
