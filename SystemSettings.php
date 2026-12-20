<?php

/**
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\UniRate;

use Piwik\Settings\FieldConfig;
use Piwik\Settings\Setting;

class SystemSettings extends \Piwik\Settings\Plugin\SystemSettings
{
    /** @var Setting */
    public $apiKey;

    /** @var Setting */
    public $baseCurrency;

    /** @var Setting */
    public $currencies;

    protected function init()
    {
        $this->apiKey = $this->makeSetting('apiKey', '', FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $field->title = 'UniRate API key';
            $field->uiControl = FieldConfig::UI_CONTROL_PASSWORD;
            $field->description = 'Free key from https://unirateapi.com. The plugin sends this key and the currency codes to api.unirateapi.com to fetch rates; nothing about your visitors is sent.';
        });

        $this->baseCurrency = $this->makeSetting('baseCurrency', 'USD', FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $field->title = 'Base currency';
            $field->uiControl = FieldConfig::UI_CONTROL_TEXT;
            $field->description = 'Three-letter ISO 4217 code, for example USD or EUR.';
            $field->validate = function ($value) {
                RateClient::normalizeCode($value);
            };
        });

        $this->currencies = $this->makeSetting('currencies', 'EUR,GBP,JPY,CAD,AUD,CHF', FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $field->title = 'Currencies shown in the widget';
            $field->uiControl = FieldConfig::UI_CONTROL_TEXT;
            $field->description = 'Comma-separated ISO 4217 codes.';
            $field->validate = function ($value) {
                RateClient::parseCodeList($value);
            };
        });
    }
}
