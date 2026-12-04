<?php
// Unit test using simulated cURL; no Telegram requests or real credentials.
// Run: php -n tests/telegram_notification.php
if (extension_loaded('curl')) { fwrite(STDERR, "Run with php -n without curl extension.\n"); exit(2); }
foreach (['CURLOPT_RETURNTRANSFER','CURLOPT_POST','CURLOPT_POSTFIELDS','CURLOPT_HTTPHEADER','CURLOPT_SSL_VERIFYPEER','CURLOPT_SSL_VERIFYHOST','CURLOPT_CONNECTTIMEOUT','CURLOPT_TIMEOUT','CURLOPT_FOLLOWLOCATION','CURLOPT_CAINFO','CURLINFO_HTTP_CODE'] as $i => $name) define($name,$i+1);
if (!extension_loaded('curl')) {
function curl_init($url) { $GLOBALS['mock_url'] = $url; return new stdClass(); }
function curl_setopt_array($ch,$opts) { $GLOBALS['mock_opts']=$opts; return true; }
function curl_exec($ch) { return $GLOBALS['mock_body']; }
function curl_errno($ch) { return $GLOBALS['mock_errno']; }
function curl_getinfo($ch,$opt) { return $GLOBALS['mock_http']; }
function curl_close($ch) { $GLOBALS['closed'] = true; }
}
require __DIR__ . '/../src/Helpers/TelegramNotifier.php';
$n=0;
function check($test,$label) { global $n; if (!$test) {fwrite(STDERR,"FAIL $label\n");exit(1);} $n++;echo "PASS $label\n"; }
putenv('SILANGKAR_TELEGRAM_BOT_TOKEN='); putenv('SILANGKAR_TELEGRAM_ADMIN_CHAT_ID='); putenv('SILANGKAR_TELEGRAM_CA_FILE=');
check(TelegramNotifier::sendText('test')['reason']==='konfigurasi_telegram_kosong','missing configuration');
putenv('SILANGKAR_TELEGRAM_BOT_TOKEN=invalid'); putenv('SILANGKAR_TELEGRAM_ADMIN_CHAT_ID= 123456789 ');
check(TelegramNotifier::sendText('test')['reason']==='format_token_atau_chat_id_salah','invalid token');
putenv('SILANGKAR_TELEGRAM_BOT_TOKEN= 12345:synthetic_dummy_token ');
$mock_body='{"ok":true,"result":{"message_id":1}}'; $mock_errno=0; $mock_http=200;
$message='Kapal [A_B] *uji* 🚢'; $r=TelegramNotifier::sendText($message);
check($r['ok']===true,'successful Telegram response');
parse_str($mock_opts[CURLOPT_POSTFIELDS],$params);
check($params['chat_id']==='123456789','chat ID trimmed');
check($params['text']===$message && !isset($params['parse_mode']),'special characters plain text');
check($mock_opts[CURLOPT_SSL_VERIFYPEER]===true && $mock_opts[CURLOPT_SSL_VERIFYHOST]===2,'TLS remains enabled');
check(str_ends_with($mock_url,'/sendMessage'),'outbound only');
check($closed===true,'curl closed');
$mock_body='{"ok":false,"error_code":400}';$mock_http=400;
$r=TelegramNotifier::sendText('test');check(!$r['ok'] && $r['api_error_code']===400 && $r['http']===400,'API rejection recorded');
$mock_body=false;$mock_errno=60;$mock_http=0;
$r=TelegramNotifier::sendText('test');check(!$r['ok'] && $r['curl_errno']===60,'TLS error recorded');
$mock_body='<html>error</html>';$mock_errno=0;$mock_http=200;
check(!TelegramNotifier::sendText('test')['ok'],'invalid response not treated as success');
putenv('SILANGKAR_TELEGRAM_CA_FILE=/not/a/real/file');
check(TelegramNotifier::sendText('test')['reason']==='berkas_ca_tidak_dapat_dibaca','invalid CA path detected');
echo "$n assertions passed.\n";
