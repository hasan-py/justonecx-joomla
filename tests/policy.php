<?php
/** @license GPL-2.0-or-later */
define('_JEXEC',1);
require __DIR__.'/../extension/src/Policy/PublicPage.php';
use JustOneCX\Plugin\System\JustOneCX\Policy\PublicPage as P;
function check($condition, $name): void {
    if (!$condition) throw new RuntimeException("FAILED ".$name);
}
$key='pk_'.str_repeat('A',32);
$conf=P::configuration($key,'www.example.test',"/\n/pricing\n/docs/start\n",'manual');
check($conf!==null,'valid configuration');
check(P::allows($conf,'https','www.example.test',443,'/pricing'),'exact HTTPS path');
check(P::allows($conf,'https','www.example.test',null,'/'),'default port');
foreach (['http','ftp'] as $scheme) check(!P::allows($conf,$scheme,'www.example.test',443,'/'),'protocol');
foreach (['other.example.test','example.test','WWW.example.test'] as $host) check(!P::allows($conf,'https',$host,443,'/'),'host');
foreach ([80,8443] as $port) check(!P::allows($conf,'https','www.example.test',$port,'/'),'port');
foreach (['/pricing/','/pricing?x','/pricing#x','/checkout','/accounts','/admin','/private','/unknown','/pr%69cing'] as $path)
    check(!P::allows($conf,'https','www.example.test',443,$path),'bad or unlisted path '.$path);
foreach (['/account','/user/profile','/auth','/login','/checkout','/payment','/dashboard','/private','/foo//bar','/foo/../bar','/foo%2fbar','/UPPER','/a?x','/a#x','/a*','/a b'] as $path)
    check(P::configuration($key,'www.example.test',"/\n".$path,'manual')===null,'unsafe config '.$path);
foreach (['*.example.test','https://example.test','example.test:443','localhost','127.0.0.1','EXAMPLE.test','x..test','-x.test'] as $host)
    check(P::configuration($key,$host,'/','manual')===null,'unsafe host '.$host);
foreach (['','sk_secret','pk_short', 'pk_'.str_repeat('<',32)] as $bad)
    check(P::configuration($bad,'www.example.test','/','manual')===null,'unsafe key');
check(P::configuration($key,'example.test','/','disabled')===null,'disabled');
check(P::configuration($key,'example.test',"/\n\n/a",'cmp')===null,'blank path');
echo "PublicPage policy assertions passed\n";
