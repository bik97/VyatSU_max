<?php
class Bot
{
    private $cfg;
    private $file;

    public function __construct(array $cfg)
    {
        $this->cfg = $cfg;
        $this->file = $cfg['data_dir'] . '/bot_links.json';
    }

    public function enabled()
    {
        return $this->cfg['bot_token'] !== '' && $this->cfg['bot_name'] !== '';
    }

    public function userFromInitData($raw, $now = null)
    {
        if (!is_string($raw) || $raw === '' || strlen($raw) > 8192 || $this->cfg['bot_token'] === '') {
            return null;
        }
        $data = [];
        foreach (explode('&', $raw) as $pair) {
            $kv = explode('=', $pair, 2);
            if (count($kv) !== 2 || isset($data[$kv[0]])) {
                return null;
            }
            $data[$kv[0]] = rawurldecode($kv[1]);
        }
        if (empty($data['hash']) || empty($data['user']) || empty($data['auth_date'])) {
            return null;
        }
        $hash = $data['hash'];
        unset($data['hash']);
        ksort($data, SORT_STRING);
        $lines = [];
        foreach ($data as $k => $v) {
            $lines[] = $k . '=' . $v;
        }
        $key = hash_hmac('sha256', $this->cfg['bot_token'], 'WebAppData', true);
        if (!hash_equals(hash_hmac('sha256', implode("\n", $lines), $key), strtolower($hash))) {
            return null;
        }
        if (abs(($now ?: time()) - (int)$data['auth_date']) > 86400) {
            return null;
        }
        $user = json_decode($data['user'], true);
        return is_array($user) && isset($user['id']) && is_int($user['id']) ? $user : null;
    }

    public function links()
    {
        $h = @fopen($this->file, 'r');
        if (!$h) {
            return [];
        }
        flock($h, LOCK_SH);
        $all = json_decode((string)stream_get_contents($h), true) ?: [];
        fclose($h);
        return $all;
    }

    public function link($userId, $value)
    {
        $h = fopen($this->file, 'c+');
        flock($h, LOCK_EX);
        $all = json_decode((string)stream_get_contents($h), true) ?: [];
        if ($value === null) {
            unset($all[$userId]);
        } else {
            $all[$userId] = $value;
        }
        rewind($h);
        ftruncate($h, 0);
        fwrite($h, json_encode((object)$all, JSON_UNESCAPED_UNICODE));
        fflush($h);
        flock($h, LOCK_UN);
        fclose($h);
    }

    public function send($userId, $text, $payload = '', $button = 'Открыть')
    {
        if (!$this->enabled()) {
            return false;
        }
        $b = ['type' => 'open_app', 'text' => $button, 'web_app' => $this->cfg['bot_name']];
        if ($payload !== '') {
            $b['payload'] = $payload;
        }
        $h = curl_init($this->cfg['bot_api'] . '/messages?user_id=' . (int)$userId);
        curl_setopt_array($h, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_HTTPHEADER => ['Authorization: ' . $this->cfg['bot_token'], 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['text' => $text, 'attachments' => [['type' => 'inline_keyboard', 'payload' => ['buttons' => [[$b]]]]]], JSON_UNESCAPED_UNICODE),
        ]);
        $ca = $this->cfg['bot_ca_bundle'] ?: $this->cfg['ca_bundle'];
        if ($ca) {
            curl_setopt($h, CURLOPT_CAINFO, $ca);
        }
        curl_exec($h);
        $code = curl_getinfo($h, CURLINFO_RESPONSE_CODE);
        if ($code !== 200) {
            error_log('[miniapp] Бот не отправил сообщение: ' . ($code ?: curl_error($h)));
        }
        return $code === 200;
    }

    public function notifyDemo($ws, $to, $text, $payload)
    {
        if (!$this->enabled()) {
            return;
        }
        foreach ($this->links() as $userId => $l) {
            if (isset($l['demo']) && $l['demo']['ws'] === $ws
                && ($l['demo']['role'] === $to || ($l['demo']['role'] === 'student' && 's' . $l['demo']['sid'] === $to))) {
                $this->send($userId, $text, $payload);
            }
        }
    }

    public function answer($text, $schedule, $today)
    {
        $cmd = mb_strtolower(trim((string)$text));
        $cmd = ltrim(explode(' ', $cmd)[0], '/');
        if ($cmd === 'start' || $cmd === 'help' || $cmd === 'помощь') {
            return ['Напишу про пары на завтра, ответ на заявление, проверенную работу и ваши мероприятия. Команды: /today – пары сегодня, /tomorrow – пары завтра.', ''];
        }
        if (in_array($cmd, ['today', 'сегодня', 'tomorrow', 'завтра'], true)) {
            if ($schedule === null) {
                return ['Сначала откройте приложение и включите сообщения бота в профиле: без этого я не знаю, чьё расписание показать.', 'profile'];
            }
            $tomorrow = $cmd === 'tomorrow' || $cmd === 'завтра';
            $date = $tomorrow ? date('Y-m-d', strtotime($today . ' +1 day')) : $today;
            return [self::dayText($schedule, $date, $tomorrow ? 'Завтра' : 'Сегодня'), 'schedule_' . $date];
        }
        return ['Такой команды нет. Попробуйте /today или /tomorrow.', ''];
    }

    public static function dayText(array $schedule, $date, $word)
    {
        foreach ($schedule as $day) {
            if ($day['date'] === $date && $day['items']) {
                $lines = [];
                foreach ($day['items'] as $it) {
                    $lines[] = $it['start'] . ' ' . $it['subject'] . ($it['room'] !== '' ? ($it['url'] !== '' ? ', онлайн' : ', ауд. ' . $it['room']) : '');
                }
                return $word . ":\n" . implode("\n", $lines);
            }
        }
        return $word . ' пар нет.';
    }

    public function scheduleOf(array $link)
    {
        if (isset($link['demo'])) {
            try {
                return (new Demo(new Store($this->cfg['data_dir']), $link['demo']))->section('schedule');
            } catch (DemoGone $e) {
                return null;
            }
        }
        return isset($link['schedule']) ? $link['schedule'] : null;
    }
}
