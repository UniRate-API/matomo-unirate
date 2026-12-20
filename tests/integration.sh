#!/bin/sh
set -e
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq >/dev/null && apt-get install -y -qq mariadb-server curl >/dev/null 2>&1
mkdir -p /run/mysqld && chown mysql /run/mysqld
(mysqld_safe >/dev/null 2>&1 &) ; sleep 6
mysql -e "CREATE DATABASE matomo; CREATE USER 'm'@'localhost' IDENTIFIED BY 'mpw'; GRANT ALL ON matomo.* TO 'm'@'localhost';"
# matomo image copies sources at entrypoint; do it here
[ -f /var/www/html/index.php ] || tar cf - --one-file-system -C /usr/src/matomo . | tar xf - -C /var/www/html
chown -R www-data /var/www/html
(apache2-foreground >/dev/null 2>&1 &) ; sleep 3
B=http://127.0.0.1; J=/tmp/cj; C="curl -s -b $J -c $J"
$C "$B/index.php" -o /tmp/s0.html; echo "s0 $(grep -o '<title>[^<]*' /tmp/s0.html)"
for a in systemCheck databaseSetup; do $C "$B/index.php?action=$a" -o /tmp/$a.html; done
$C -X POST "$B/index.php?action=databaseSetup" -d host=127.0.0.1 -d username=m -d password=mpw -d dbname=matomo -d tables_prefix=matomo_ -d adapter=PDO\\MYSQL -d type=InnoDB -d submit=Next -o /tmp/db.html -w "db %{http_code} %{redirect_url}\n"
$C "$B/index.php?action=tablesCreation&module=Installation" -o /tmp/tc.html; grep -o 'Tables created[^<]*' /tmp/tc.html || true
$C "$B/index.php?action=setupSuperUser&module=Installation" -o /tmp/su0.html
$C -X POST "$B/index.php?action=setupSuperUser&module=Installation" -d login=admin -d password=Adminpass123! -d password_bis=Adminpass123! -d email=rob@unirateapi.com -d submit=Next -o /tmp/su.html -w "su %{http_code}\n"
$C -X POST "$B/index.php?action=firstWebsiteSetup&module=Installation" -d siteName=Shop -d url=https://shop.example -d timezone=UTC -d ecommerce=1 -d submit=Next -o /tmp/ws.html -w "ws %{http_code}\n"
$C "$B/index.php?action=trackingCode&module=Installation" -o /tmp/tr.html
$C -X POST "$B/index.php?action=finished&module=Installation" -d do_not_track=1 -d anonymise_ip=1 -d submit=Continue -o /tmp/fin.html -w "fin %{http_code}\n"
ls /var/www/html/config/config.ini.php && grep -c installation_in_progress /var/www/html/config/config.ini.php || true
mkdir -p /var/www/html/plugins/UniRate && tar cf - -C /plugin --exclude=.out --exclude=.git . | tar xf - -C /var/www/html/plugins/UniRate; true /var/www/html/plugins/UniRate; chown -R www-data /var/www/html/plugins/UniRate
cd /var/www/html; set +e
su -s /bin/sh www-data -c "./console plugin:activate UniRate" 2>&1 | tail -3
su -s /bin/sh www-data -c "./console config:set --section=General --key=enable_trusted_host_check --value=0" >/dev/null 2>&1 || true

$C "$B/index.php?module=Login" -o /out/login.html; grep -o "[a-z_]*nonce[^>]\{0,80\}" /out/login.html | head -3
NONCE=$($C "$B/index.php?module=Login" | grep -o "name=\"form_nonce\"[^>]*value=\"[^\"]*\"\|id=\"login_form_nonce\"[^>]*value=\"[^\"]*\"" | grep -o "value=\"[^\"]*" | cut -d\" -f2); LOGIN=$($C -X POST "$B/index.php?module=Login" -d form_login=admin --data-urlencode form_password="Adminpass123!" -d form_nonce=$NONCE -d form_rememberme=0 -o /dev/null -w "%{http_code}")
echo "login $LOGIN"
# set api key via settings API (as superuser session token)
TA=$($C "$B/index.php?module=Widgetize&action=iframe&moduleToWidgetize=UniRate&actionToWidgetize=getExchangeRates&idSite=1&period=day&date=yesterday&disableLink=1&widget=1" | grep -o 'token_auth = "[a-f0-9]*' | grep -o '[a-f0-9]\{32\}')
echo "token ${TA:+found}"
$C -X POST "$B/index.php?module=API&method=CorePluginsAdmin.setSystemSettings&format=json" -d token_auth=$TA -d force_api_session=1 --data-urlencode passwordConfirmation=Adminpass123! \
  --data-urlencode "settingValues[UniRate][0][name]=apiKey" --data-urlencode "settingValues[UniRate][0][value]=$UNIRATE_API_KEY" \
  --data-urlencode "settingValues[UniRate][1][name]=baseCurrency" --data-urlencode "settingValues[UniRate][1][value]=USD" \
  --data-urlencode "settingValues[UniRate][2][name]=currencies" --data-urlencode "settingValues[UniRate][2][value]=EUR,GBP,JPY,CAD,AUD,CHF"; echo
$C -X POST "$B/index.php?module=API&method=UniRate.getRates&format=json" -d token_auth=$TA -d force_api_session=1; echo
$C -X POST "$B/index.php?module=API&method=UniRate.convert&amount=100&from=USD&to=EUR&format=json" -d token_auth=$TA -d force_api_session=1; echo
$C -X POST "$B/index.php?module=API&method=API.getWidgetMetadata&idSite=1&format=json" -d token_auth=$TA -d force_api_session=1 | grep -o '"name":"Exchange rates (UniRate)"[^}]*' | head -2; echo
$C "$B/index.php?module=Widgetize&action=iframe&moduleToWidgetize=UniRate&actionToWidgetize=getExchangeRates&idSite=1&period=day&date=yesterday&disableLink=1&widget=1" -o /out/widget.html -w "widget %{http_code}\n"
grep -o 'uniRateWidget\|alert-warning[^<]*<\|<td>[A-Z]\{3\}</td>' /out/widget.html | head -10
tail -5 /var/www/html/tmp/logs/matomo.log 2>/dev/null || true
