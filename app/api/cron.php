<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
$cfg = require __DIR__ . '/config.php';
foreach (['Store', 'Demo', 'Bot'] as $f) {
    require __DIR__ . "/lib/$f.php";
}
$bot = new Bot($cfg);
$date = (new DateTime('tomorrow', new DateTimeZone('Europe/Moscow')))->format('Y-m-d');
$sent = 0;
foreach ($bot->links() as $id => $link) {
    $schedule = $bot->scheduleOf($link);
    if (!$schedule || (isset($link['told']) && $link['told'] === $date) || !in_array($date, array_column($schedule, 'date'), true)) {
        continue;
    }
    if ($bot->send((int)$id, Bot::dayText($schedule, $date, 'Завтра'), 'schedule_' . $date, 'Открыть расписание')) {
        $bot->link($id, ['told' => $date] + $link);
        $sent++;
    }
    usleep(100000);
}
echo "Отправлено: $sent\n";
