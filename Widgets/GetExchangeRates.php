<?php

/**
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\UniRate\Widgets;

use Piwik\Piwik;
use Piwik\Plugins\UniRate\RateClient;
use Piwik\Plugins\UniRate\RateService;
use Piwik\Plugins\UniRate\SystemSettings;
use Piwik\Widget\WidgetConfig;

class GetExchangeRates extends \Piwik\Widget\Widget
{
    public static function configure(WidgetConfig $config)
    {
        $config->setCategoryId('Goals_Ecommerce');
        $config->setName('Exchange rates (UniRate)');
        $config->setOrder(99);
        $config->setIsEnabled(Piwik::isUserHasSomeViewAccess());
    }

    public function render()
    {
        Piwik::checkUserHasSomeViewAccess();
        $settings = new SystemSettings();
        $base = $settings->baseCurrency->getValue();
        $rows = array();
        $error = null;
        try {
            $codes = RateClient::parseCodeList($settings->currencies->getValue());
            $rates = (new RateService($settings))->getRates($base);
            foreach ($codes as $code) {
                $rows[] = array('code' => $code, 'rate' => isset($rates[$code]) ? $rates[$code] : null);
            }
        } catch (\Exception $e) {
            $error = $e->getMessage();
        }

        return $this->renderTemplate('exchangeRates', array(
            'base' => $base,
            'rows' => $rows,
            'error' => $error,
            'isSuperUser' => Piwik::hasUserSuperUserAccess(),
        ));
    }
}
