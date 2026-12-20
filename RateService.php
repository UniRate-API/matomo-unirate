<?php

/**
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\UniRate;

use Piwik\Cache;
use Piwik\Http;

/**
 * Wires RateClient to Matomo's HTTP layer and caches each base currency's
 * rate table for 30 minutes so dashboards don't call the API on every view.
 */
class RateService
{
    const CACHE_TTL = 1800;

    /** @var SystemSettings */
    private $settings;

    public function __construct(SystemSettings $settings)
    {
        $this->settings = $settings;
    }

    public function getRates($base)
    {
        $base = RateClient::normalizeCode($base);
        $cache = Cache::getLazyCache();
        $cacheId = 'UniRate_rates_' . $base . '_' . substr(md5((string) $this->settings->apiKey->getValue()), 0, 8);
        $rates = $cache->fetch($cacheId);
        if (is_array($rates) && !empty($rates)) {
            return $rates;
        }
        $rates = $this->client()->getRates($base);
        $cache->save($cacheId, $rates, self::CACHE_TTL);
        return $rates;
    }

    public function convert($amount, $from, $to)
    {
        $to = RateClient::normalizeCode($to);
        $rates = $this->getRates($from);
        if (!isset($rates[$to])) {
            throw new \RuntimeException('UniRate has no rate for ' . $to . '.');
        }
        return (float) $amount * $rates[$to];
    }

    private function client()
    {
        return new RateClient($this->settings->apiKey->getValue(), function ($url) {
            $response = Http::sendHttpRequest($url, 10, null, null, 0, false, false, true);
            return array(
                'status' => isset($response['status']) ? $response['status'] : 0,
                'data' => isset($response['data']) ? $response['data'] : '',
            );
        });
    }
}
