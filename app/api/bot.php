<?php
$cfg = require __DIR__ . '/config.php';
foreach (['Store', 'Demo', 'Bot'] as $f) {
    require __DIR__ . "/lib/$f.php";
}

$secret = isset($_SERVER['HTTP_X_MAX_BOT_API_SECRET']) ? $_SERVER['HTTP_X_MAX_BOT_API_SECRET'] : '';
if ($cfg['bot_secret'] === '' || !hash_equals($cfg['bot_secret'], $secret)) {
    http_response_code(403);
    exit;
}
$bot = new Bot($cfg);
$u = json_decode((string)file_get_contents('php://input'), true);
$type = isset($u['update_type']) ? $u['update_type'] : '';

if ($type === 'bot_started' && isset($u['user']['user_id'])) {
    list($text, $go) = $bot->answer('/start', null, '');
    $bot->send((int)$u['user']['user_id'], $text, $go, 'Открыть кабинет');
} elseif ($type === 'bot_stopped' && isset($u['user']['user_id'])) {
    $bot->link((int)$u['user']['user_id'], null);
} elseif ($type === 'message_created' && isset($u['message']['sender']['user_id']) && empty($u['message']['sender']['is_bot'])
    && (!isset($u['message']['recipient']['chat_type']) || $u['message']['recipient']['chat_type'] === 'dialog')) {
    $id = (int)$u['message']['sender']['user_id'];
    $links = $bot->links();
    $schedule = isset($links[$id]) ? $bot->scheduleOf($links[$id]) : null;
    $today = (new DateTime('now', new DateTimeZone('Europe/Moscow')))->format('Y-m-d');
    list($text, $go) = $bot->answer(isset($u['message']['body']['text']) ? $u['message']['body']['text'] : '', $schedule, $today);
    $bot->send($id, $text, $go);
}
http_response_code(200);
header('Content-Type: application/json');
echo '{"success":true}';
