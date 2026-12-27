<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/password_recovery.php';
function prAssert(bool $ok,string $m):void{if(!$ok)throw new RuntimeException($m);}
$allowed=['https://titotrazabilidad.vercel.app'];
prAssert(passwordRecoveryAllowedOrigin($allowed[0],$allowed)===$allowed[0],'Configured origin rejected.');
foreach(['http://titotrazabilidad.vercel.app','https://evil.invalid','https://evil.invalid@titotrazabilidad.vercel.app','https://titotrazabilidad.vercel.app?next=evil','https://titotrazabilidad.vercel.app/#evil','https://titotrazabilidad.vercel.app/path',"https://titotrazabilidad.vercel.app\n"] as $url)prAssert(passwordRecoveryAllowedOrigin($url,$allowed)===null,'Untrusted recovery link accepted.');
$source=file_get_contents(__DIR__.'/../private/password_recovery.php');
prAssert(str_contains($source,'delivery_box')&&str_contains($source,'companyMailSeal'),'Queue must encrypt delivery token.');
prAssert(!str_contains($source,"getHeaderLine('Host')"),'Recovery links must not trust request Host.');
echo "PASSWORD RECOVERY: canonical HTTPS origin and private queue contract passed\n";
