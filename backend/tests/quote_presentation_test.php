<?php
declare(strict_types=1);
require __DIR__.'/../private/quote_presentation.php';
function checkPresentation(bool $ok):void{if(!$ok)throw new RuntimeException('Presentación inválida');}
checkPresentation(quotePresentationExtras(null,null)===['bank'=>null,'logo'=>null,'conditions'=>null]);
$raw=json_encode(['bank'=>['holder'=>'Demo','bank'=>'Banco demo','account_type'=>'Cuenta corriente','account_number'=>'000123','email'=>'demo@example.invalid'],'conditions'=>'Condiciones de prueba']);
$r=quotePresentationExtras($raw,'https://example.invalid/logo.png');
checkPresentation($r['bank']['account_number']==='000123'&&$r['logo']===null&&$r['conditions']==='Condiciones de prueba');
checkPresentation(quotePresentationExtras('{"bank":{"account_number":"1"}}',null)['bank']===null);
checkPresentation(quotePresentationExtras(null,'data:image/svg+xml;base64,AAAA')['logo']===null);
echo "OK presentación de cotización\n";
