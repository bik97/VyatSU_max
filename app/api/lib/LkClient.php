<?php

class LkSessionExpired extends RuntimeException {}
class LkError extends RuntimeException {}

class LkClient
{
    private $cfg;
    private $share;
    private $seed;

    public function __construct(array $cfg, $cookies = '')
    {
        $this->cfg = $cfg;
        $this->share = curl_share_init();
        curl_share_setopt($this->share, CURLSHOPT_SHARE, CURL_LOCK_DATA_COOKIE);
        $this->seed = $this->handle('/');
        if ($cookies !== '') {
            foreach (explode("\n", $cookies) as $line) {
                $line = trim($line);
                if ($line !== '') {
                    curl_setopt($this->seed, CURLOPT_COOKIELIST, $line);
                }
            }
        }
    }

    public function exportCookies()
    {
        $list = curl_getinfo($this->seed, CURLINFO_COOKIELIST);
        return is_array($list) ? implode("\n", $list) : '';
    }

    public function login($login, $password)
    {
        $this->request('GET', '/account/');

        $fields = [
            'AUTH_FORM' => 'Y',
            'TYPE' => 'AUTH',
            'backurl' => '/account/',
            'USER_LOGIN' => $login,
            'USER_PASSWORD' => $password,
            'Login' => 'Войти',
        ];
        if (!empty($this->cfg['lk_remember'])) {
            $fields['USER_REMEMBER'] = 'Y';
        }
        $res = $this->request('POST', '/account/?login=yes', $fields);
        $html = $res['body'];

        if (self::isLoggedIn($html)) {
            return true;
        }
        $msg = self::extractAuthError($html);
        return $msg !== '' ? $msg : 'Не удалось войти. Проверьте логин и пароль.';
    }

    public function page($path)
    {
        $r = $this->request('GET', $path);
        self::assertAuthed($r['body']);
        return $r['body'];
    }

    public function pages(array $paths, &$errors = [])
    {
        $errors = [];
        $mh = curl_multi_init();
        $hs = [];
        foreach ($paths as $key => $path) {
            $h = $this->handle($path);
            curl_multi_add_handle($mh, $h);
            $hs[$key] = $h;
        }
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running) {
                curl_multi_select($mh, 1.0);
            }
        } while ($running && $status === CURLM_OK);

        $out = [];
        foreach ($hs as $key => $h) {
            $body = curl_multi_getcontent($h);
            $code = curl_getinfo($h, CURLINFO_RESPONSE_CODE);
            if ($body === null || $body === '' || $code >= 500 || $code === 0) {
                $errors[$key] = 'ЛК не ответил на ' . $paths[$key] . ' (' . ($code ?: curl_error($h)) . ')';
            } else {
                $out[$key] = (string)$body;
            }
            curl_multi_remove_handle($mh, $h);
        }
        curl_multi_close($mh);
        foreach ($out as $html) {
            self::assertAuthed($html);
        }
        return $out;
    }

    public function file($path)
    {
        $r = $this->request('GET', $path);
        if ($r['code'] !== 200) {
            throw new LkError('Файл недоступен (' . $r['code'] . ')');
        }
        if (stripos($r['type'], 'text/html') === 0) {
            self::assertAuthed($r['body']);
            throw new LkError('Вместо файла ЛК вернул страницу');
        }
        return [$r['body'], $r['type'], $r['filename']];
    }

    private function handle($path)
    {
        $h = curl_init($this->cfg['lk_base'] . $path);
        curl_setopt_array($h, [
            CURLOPT_SHARE => $this->share,
            CURLOPT_COOKIEFILE => '',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => (int)$this->cfg['timeout'],
            CURLOPT_USERAGENT => $this->cfg['user_agent'],
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Accept-Language: ru-RU,ru;q=0.9'],
        ]);
        if (!empty($this->cfg['ca_bundle'])) {
            curl_setopt($h, CURLOPT_CAINFO, $this->cfg['ca_bundle']);
        }
        curl_setopt($h, CURLOPT_REDIR_PROTOCOLS, CURLPROTO_HTTPS);
        return $h;
    }

    private function request($method, $path, $fields = null)
    {
        $h = $this->handle($path);
        $headers = [];
        curl_setopt($h, CURLOPT_HEADERFUNCTION, function ($ch, $line) use (&$headers) {
            $p = strpos($line, ':');
            if ($p !== false) {
                $headers[strtolower(trim(substr($line, 0, $p)))] = trim(substr($line, $p + 1));
            }
            return strlen($line);
        });
        if ($method === 'POST') {
            curl_setopt($h, CURLOPT_POST, true);
            curl_setopt($h, CURLOPT_POSTFIELDS, http_build_query($fields));
            curl_setopt($h, CURLOPT_REFERER, $this->cfg['lk_base'] . '/account/');
        }
        $body = curl_exec($h);
        if ($body === false) {
            $e = curl_error($h);
            curl_close($h);
            throw new LkError('Нет связи с сайтом ЛК: ' . $e);
        }
        $code = curl_getinfo($h, CURLINFO_RESPONSE_CODE);
        $finalHost = parse_url(curl_getinfo($h, CURLINFO_EFFECTIVE_URL), PHP_URL_HOST);
        curl_close($h);
        if ($finalHost !== parse_url($this->cfg['lk_base'], PHP_URL_HOST)) {
            throw new LkError('ЛК перенаправил на другой сайт');
        }
        $filename = '';
        if (!empty($headers['content-disposition']) &&
            preg_match('/filename\*?=(?:UTF-8\'\')?"?([^";]+)/i', $headers['content-disposition'], $m)) {
            $filename = rawurldecode($m[1]);
        }
        return [
            'code' => $code,
            'body' => $body,
            'type' => isset($headers['content-type']) ? $headers['content-type'] : 'application/octet-stream',
            'filename' => $filename,
        ];
    }

    public static function isLoggedIn($html)
    {
        return strpos($html, 'logout=yes') !== false;
    }

    private static function assertAuthed($html)
    {
        if (!self::isLoggedIn($html) && strpos($html, 'form_auth') !== false) {
            throw new LkSessionExpired('Сессия ЛК закончилась');
        }
    }

    private static function extractAuthError($html)
    {
        if (preg_match('~class="[^"]*(?:errortext|alert-danger|error)[^"]*"[^>]*>(.*?)</~su', $html, $m)) {
            $t = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
            if ($t !== '') {
                return $t;
            }
        }
        if (mb_stripos($html, 'Неверный логин или пароль') !== false) {
            return 'Неверный логин или пароль.';
        }
        if (mb_stripos($html, 'captcha') !== false) {
            return 'ЛК просит ввести капчу. Войдите один раз на сайте new.vyatsu.ru и попробуйте снова.';
        }
        return '';
    }
}
