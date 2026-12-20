<?php

/**
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\UniRate;

/**
 * Small client for the UniRate rates endpoint. The HTTP transport is a
 * callable so the class can be tested without Matomo or a network:
 * fn(string $url): array{status:int, data:string}
 */
class RateClient
{
    const API_BASE = 'https://api.unirateapi.com';

    /** @var string */
    private $apiKey;

    /** @var callable */
    private $transport;

    public function __construct($apiKey, callable $transport)
    {
        $this->apiKey = (string) $apiKey;
        $this->transport = $transport;
    }

    public static function normalizeCode($code)
    {
        $code = strtoupper(trim((string) $code));
        if (!preg_match('/^[A-Z]{3}$/', $code)) {
            throw new \InvalidArgumentException('Invalid currency code: use a three-letter ISO 4217 code such as USD.');
        }
        return $code;
    }

    /** @return string[] */
    public static function parseCodeList($list)
    {
        $codes = array();
        foreach (preg_split('/[\s,;]+/', (string) $list, -1, PREG_SPLIT_NO_EMPTY) as $code) {
            $codes[] = self::normalizeCode($code);
        }
        return array_values(array_unique($codes));
    }

    public function buildUrl($from, $to = null)
    {
        $query = array('api_key' => $this->apiKey, 'from' => self::normalizeCode($from));
        if ($to !== null) {
            $query['to'] = self::normalizeCode($to);
        }
        return self::API_BASE . '/api/rates?' . http_build_query($query);
    }

    /**
     * All rates for one base currency.
     * @return array<string,float> code => units of that currency per 1 base
     */
    public function getRates($from)
    {
        $body = $this->request($this->buildUrl($from));
        if (!isset($body['rates']) || !is_array($body['rates'])) {
            throw new \RuntimeException('UniRate returned no rates.');
        }
        $rates = array();
        foreach ($body['rates'] as $code => $rate) {
            if (is_numeric($rate) && (float) $rate > 0) {
                $rates[(string) $code] = (float) $rate;
            }
        }
        $rates[self::normalizeCode($from)] = 1.0;
        return $rates;
    }

    public function getRate($from, $to)
    {
        $body = $this->request($this->buildUrl($from, $to));
        $rate = isset($body['rate']) ? $body['rate'] : null;
        if (!is_numeric($rate) || (float) $rate <= 0) {
            throw new \RuntimeException('UniRate returned no rate for that pair.');
        }
        return (float) $rate;
    }

    private function request($url)
    {
        if ($this->apiKey === '') {
            throw new \RuntimeException('No UniRate API key configured. Add a free key from unirateapi.com in Administration > System > General settings > UniRate.');
        }
        $response = call_user_func($this->transport, $url);
        $status = isset($response['status']) ? (int) $response['status'] : 0;
        if ($status === 401 || $status === 403) {
            throw new \RuntimeException('UniRate rejected the API key (HTTP ' . $status . ').');
        }
        if ($status === 429) {
            throw new \RuntimeException('UniRate rate limit reached, try again later.');
        }
        if ($status < 200 || $status >= 300) {
            throw new \RuntimeException('UniRate request failed (HTTP ' . $status . ').');
        }
        $body = json_decode(isset($response['data']) ? (string) $response['data'] : '', true);
        if (!is_array($body)) {
            throw new \RuntimeException('UniRate returned an invalid response.');
        }
        return $body;
    }
}
