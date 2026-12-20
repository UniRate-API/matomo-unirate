<?php
// Offline tests for RateClient (plain PHP, no PHPUnit, no network).
require __DIR__ . '/../RateClient.php';

use Piwik\Plugins\UniRate\RateClient;

$passed = 0;
$failed = 0;
function check($name, $fn)
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "ok   $name\n";
    } catch (Throwable $e) {
        $failed++;
        echo "FAIL $name: " . $e->getMessage() . "\n";
    }
}
function eq($a, $b) { if ($a !== $b) { throw new Exception(var_export($a, true) . ' !== ' . var_export($b, true)); } }
function throwsLike($re, $fn) { try { $fn(); } catch (Exception $e) { if (!preg_match($re, $e->getMessage())) { throw new Exception('wrong message: ' . $e->getMessage()); } return; } throw new Exception('did not throw'); }
function fake($status, $data, &$seen = null) { return function ($url) use ($status, $data, &$seen) { $seen = $url; return array('status' => $status, 'data' => $data); }; }

check('normalizeCode', function () { eq(RateClient::normalizeCode(' eur '), 'EUR'); });
check('normalizeCode rejects', function () { throwsLike('/Invalid currency/', function () { RateClient::normalizeCode('EURO'); }); });
check('parseCodeList', function () { eq(RateClient::parseCodeList('eur, gbp;JPY  eur'), array('EUR', 'GBP', 'JPY')); });
check('parseCodeList rejects', function () { throwsLike('/Invalid currency/', function () { RateClient::parseCodeList('EUR,12'); }); });
check('buildUrl', function () { $c = new RateClient('k&1', fake(200, '{}')); eq($c->buildUrl('usd', 'eur'), 'https://api.unirateapi.com/api/rates?api_key=k%261&from=USD&to=EUR'); });
check('getRates', function () {
    $c = new RateClient('k', fake(200, '{"base":"USD","rates":{"EUR":0.93,"GBP":"0.79","BAD":"x","ZERO":0}}', $seen));
    eq($c->getRates('usd'), array('EUR' => 0.93, 'GBP' => 0.79, 'USD' => 1.0));
    eq(strpos($seen, 'from=USD') !== false && strpos($seen, 'to=') === false, true);
});
check('getRate', function () { $c = new RateClient('k', fake(200, '{"rate":1.07}')); eq($c->getRate('EUR', 'USD'), 1.07); });
check('missing key', function () { $c = new RateClient('', fake(200, '{}')); throwsLike('/No UniRate API key/', function () use ($c) { $c->getRates('USD'); }); });
check('401', function () { $c = new RateClient('k', fake(401, '{"error":"Invalid API key"}')); throwsLike('/rejected the API key/', function () use ($c) { $c->getRates('USD'); }); });
check('429', function () { $c = new RateClient('k', fake(429, '')); throwsLike('/rate limit/', function () use ($c) { $c->getRates('USD'); }); });
check('500 html', function () { $c = new RateClient('k', fake(500, '<html>')); throwsLike('/HTTP 500/', function () use ($c) { $c->getRates('USD'); }); });
check('invalid json', function () { $c = new RateClient('k', fake(200, '<html>')); throwsLike('/invalid response/', function () use ($c) { $c->getRates('USD'); }); });
check('no rates key', function () { $c = new RateClient('k', fake(200, '{"error":"x"}')); throwsLike('/no rates/', function () use ($c) { $c->getRates('USD'); }); });
check('no rate', function () { $c = new RateClient('k', fake(200, '{"rate":null}')); throwsLike('/no rate/', function () use ($c) { $c->getRate('USD', 'EUR'); }); });

if (getenv('UNIRATE_LIVE') === '1') {
    check('live free-tier', function () {
        $c = new RateClient(getenv('UNIRATE_API_KEY'), function ($url) {
            $ctx = stream_context_create(array('http' => array('ignore_errors' => true, 'user_agent' => 'matomo-unirate-test')));
            $data = file_get_contents($url, false, $ctx);
            preg_match('#HTTP/\S+ (\d+)#', $http_response_header[0], $m);
            return array('status' => (int) $m[1], 'data' => $data);
        });
        $r = $c->getRates('USD');
        eq(isset($r['EUR']) && $r['EUR'] > 0.3 && $r['EUR'] < 3, true);
        eq($c->getRate('EUR', 'USD') > 0.3, true);
    });
}
if (getenv('FORCE_FAIL') === '1') {
    check('forced failure', function () { throw new Exception('negative control'); });
}
echo "$passed passed, $failed failed\n";
exit($failed ? 1 : 0);
