<?php
declare(strict_types=1);
require __DIR__.'/../private/company_mail.php';
require __DIR__.'/../private/quote_mail.php';
function mailCheck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
putenv('TITO_MAIL_CONFIG_KEY='.base64_encode(str_repeat('x',32)));
$key=companyMailKey(1);$other=companyMailKey(2);
mailCheck(is_string($key)&&strlen($key)===32&&$key!==$other,'key isolation');
$box=companyMailSeal('fake-qa-secret',$key);
mailCheck(!str_contains($box,'fake-qa-secret')&&companyMailOpen($box,$key)==='fake-qa-secret','encrypted secret');
mailCheck(companyMailOpen($box,$other)===null,'cross tenant rejected');
mailCheck(companyMailSeal('fake-qa-secret',$key)!==$box,'random nonce');
foreach(['127.0.0.1','10.1.2.3','169.254.169.254','100.64.0.1','192.168.1.1','198.18.0.1','224.0.0.1','0.0.0.0'] as $ip)mailCheck(!companyMailPublicAddress($ip),'private address '.$ip);
mailCheck(companyMailPublicAddress('8.8.8.8'),'public IPv4');
putenv('TITO_MAIL_ALLOWED_HOSTS=smtp.example.invalid,127.0.0.1,https://x.test');
mailCheck(in_array('smtp.example.invalid',companyMailHosts(),true)&&!in_array('127.0.0.1',companyMailHosts(),true),'host validation');
putenv('TITO_QUOTE_PUBLIC_URL_1=http://example.invalid');
mailCheck(companyMailPublicUrl(1)===null,'https mandatory');
putenv('TITO_QUOTE_PUBLIC_URL_1=https://example.invalid/?query=1');
mailCheck(companyMailPublicUrl(1)===null,'no query');
putenv('TITO_QUOTE_PUBLIC_URL_1=https://example.invalid/');
mailCheck(companyMailPublicUrl(1)==='https://example.invalid/','canonical link');
$msg=companyMailMessage(['from'=>'qa@example.invalid','sender_name'=>'Empresa QA'],'test@example.invalid','Cotización','Hola QA','qa-id');
mailCheck(str_contains($msg,'Content-Transfer-Encoding: base64')&&str_contains($msg,base64_encode('Hola QA'))&&!str_contains($msg,'fake-qa-secret'),'MIME formatting');
echo "Company mail encryption, tenant isolation, host, HTTPS and MIME checks passed\n";
