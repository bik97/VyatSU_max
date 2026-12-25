<?php

class MarketError extends Exception {}
class MarketNotFound extends Exception {}

class Market
{
    const FILTERS = ['direction', 'employment', 'feature', 'industry', 'location'];

    private $cfg;

    public function __construct(array $cfg)
    {
        $this->cfg = $cfg;
    }

    public function vacancies(array $in)
    {
        $page = isset($in['page']) && is_string($in['page']) ? (int)$in['page'] : 1;
        $q = ['count' => 20, 'page' => max(1, min(1000, $page))];
        $search = isset($in['search']) && is_string($in['search']) ? trim(mb_substr($in['search'], 0, 100)) : '';
        if ($search !== '') {
            $q['search'] = $search;
        }
        foreach (self::FILTERS as $f) {
            if (isset($in[$f]) && is_string($in[$f]) && preg_match('/^\d{1,6}(,\d{1,6}){0,30}$/', $in[$f])) {
                $ids = array_values(array_unique(array_map('intval', explode(',', $in[$f]))));
                sort($ids);
                $q[$f] = $ids;
            }
        }
        return $this->get('/api/vacancies?' . http_build_query($q), $search === '');
    }

    public function vacancy($id)
    {
        return $this->get('/api/vacancies/' . (int)$id, true);
    }

    private function get($path, $cacheable)
    {
        $file = $this->cfg['data_dir'] . '/market_' . sha1($this->cfg['market_base'] . $path) . '.json';
        $copy = $cacheable && is_file($file) ? json_decode((string)@file_get_contents($file), true) : null;
        if (!is_array($copy) || !isset($copy[0], $copy[1])) {
            $copy = null;
        }
        if ($copy && time() - $copy[0] < $this->cfg['market_cache_ttl']) {
            return [$copy[1], null];
        }
        try {
            $data = $this->request($path);
        } catch (MarketError $e) {
            if ($copy) {
                error_log('[miniapp] ' . $e->getMessage());
                return [$copy[1], $copy[0]];
            }
            throw $e;
        } catch (MarketNotFound $e) {
            @unlink($file);
            throw $e;
        }
        if ($cacheable) {
            $this->cleanup();
            if (!is_dir($this->cfg['data_dir'])) {
                @mkdir($this->cfg['data_dir'], 0700, true);
            }
            @file_put_contents($file, json_encode([time(), $data], JSON_UNESCAPED_UNICODE), LOCK_EX);
        }
        return [$data, null];
    }

    private function request($path)
    {
        $h = curl_init($this->cfg['market_base'] . $path);
        curl_setopt_array($h, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_USERAGENT => $this->cfg['user_agent'],
            CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        if (!empty($this->cfg['ca_bundle'])) {
            curl_setopt($h, CURLOPT_CAINFO, $this->cfg['ca_bundle']);
        }
        $body = curl_exec($h);
        $code = curl_getinfo($h, CURLINFO_RESPONSE_CODE);
        $err = curl_error($h);
        $data = is_string($body) ? json_decode($body, true) : null;
        if ($code === 404 && is_array($data) && isset($data['error']) && $data['error'] === 'Vacancy not found') {
            throw new MarketNotFound('Вакансии нет');
        }
        if ($code !== 200 || !is_array($data)) {
            throw new MarketError('Ярмарка не ответила на ' . strtok($path, '?') . ' (' . ($code ?: $err) . ')');
        }
        return $data;
    }

    private function cleanup()
    {
        $files = glob($this->cfg['data_dir'] . '/market_*.json') ?: [];
        if (count($files) < 300) {
            return;
        }
        foreach ($files as $f) {
            if (@filemtime($f) < time() - 86400 || count($files) > 1000) {
                @unlink($f);
            }
        }
    }
}
