<?php

/**
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\UniRate;

use Piwik\Piwik;

/**
 * Current exchange rates from UniRate API (https://unirateapi.com).
 *
 * @method static \Piwik\Plugins\UniRate\API getInstance()
 */
class API extends \Piwik\Plugin\API
{
    /**
     * Rates for one base currency.
     *
     * @param string $base       ISO 4217 code; defaults to the configured base currency
     * @param string $currencies comma-separated codes to return; defaults to the configured list
     * @return array list of rows: currency, rate
     */
    public function getRates($base = '', $currencies = '')
    {
        Piwik::checkUserHasSomeViewAccess();
        $settings = new SystemSettings();
        $base = $base !== '' ? $base : $settings->baseCurrency->getValue();
        $codes = RateClient::parseCodeList($currencies !== '' ? $currencies : $settings->currencies->getValue());
        $rates = (new RateService($settings))->getRates($base);
        $rows = array();
        foreach ($codes as $code) {
            if (isset($rates[$code])) {
                $rows[] = array('currency' => $code, 'rate' => $rates[$code]);
            }
        }
        return $rows;
    }

    /**
     * Convert an amount between two currencies at the current rate.
     *
     * @param float  $amount
     * @param string $from ISO 4217 code
     * @param string $to   ISO 4217 code
     * @return array amount, from, to, result
     */
    public function convert($amount, $from, $to)
    {
        Piwik::checkUserHasSomeViewAccess();
        if (!is_numeric($amount)) {
            throw new \InvalidArgumentException('amount must be a number.');
        }
        $from = RateClient::normalizeCode($from);
        $to = RateClient::normalizeCode($to);
        $result = (new RateService(new SystemSettings()))->convert((float) $amount, $from, $to);
        return array('amount' => (float) $amount, 'from' => $from, 'to' => $to, 'result' => $result);
    }
}
