<?php
class Store
{
    const TTL = 172800;
    const MAX_STANDS = 1000;

    private $dir;

    public function __construct($dir)
    {
        $this->dir = $dir;
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
    }

    public static function validCode($ws)
    {
        return is_string($ws) && preg_match('/^[A-Z2-9]{6}$/', $ws) === 1;
    }

    private function file($ws)
    {
        if (!self::validCode($ws)) {
            throw new InvalidArgumentException('Неверный код стенда');
        }
        return $this->dir . '/ws_' . $ws . '.json';
    }

    public function exists($ws)
    {
        return self::validCode($ws) && is_file($this->file($ws)) && @filemtime($this->file($ws)) > time() - self::TTL;
    }

    public function create(array $state)
    {
        $files = glob($this->dir . '/ws_*.json') ?: [];
        foreach ($files as $i => $f) {
            if (@filemtime($f) < time() - self::TTL) {
                @unlink($f);
                unset($files[$i]);
            }
        }
        if (count($files) >= self::MAX_STANDS) {
            throw new RuntimeException('Слишком много демо-стендов');
        }
        $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $ws = '';
            for ($i = 0; $i < 6; $i++) {
                $ws .= $abc[random_int(0, 31)];
            }
            $h = @fopen($this->file($ws), 'x');
        } while (!$h && $this->exists($ws));
        if (!$h) {
            throw new RuntimeException('Нет прав на запись в папку data');
        }
        fwrite($h, json_encode($state, JSON_UNESCAPED_UNICODE));
        fclose($h);
        return $ws;
    }

    public function read($ws)
    {
        return $this->locked($ws, LOCK_SH, null);
    }

    public function update($ws, callable $fn)
    {
        return $this->locked($ws, LOCK_EX, $fn);
    }

    private function locked($ws, $mode, $fn)
    {
        $h = $this->exists($ws) ? @fopen($this->file($ws), 'r+') : false;
        if (!$h) {
            throw new DemoGone('Стенд удалён');
        }
        try {
            flock($h, $mode);
            $d = json_decode((string)stream_get_contents($h), true);
            if (!is_array($d)) {
                throw new DemoGone('Стенд повреждён');
            }
            if (!$fn) {
                return $d;
            }
            $result = $fn($d);
            $json = json_encode($d, JSON_UNESCAPED_UNICODE);
            if ($json === false) {
                throw new RuntimeException('Не получилось сохранить состояние стенда');
            }
            rewind($h);
            ftruncate($h, 0);
            fwrite($h, $json);
            fflush($h);
            return $result;
        } finally {
            flock($h, LOCK_UN);
            fclose($h);
        }
    }
}

class DemoGone extends Exception {}
class DemoRefused extends Exception {}
