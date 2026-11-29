<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/dte_sandbox_mail.php';
function mailCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Correo de prueba incorrecto');}
function mailReject(callable $f):void{$ok=false;try{$f();}catch(HttpError $e){$ok=true;}mailCheck($ok);}
$pdf=['content'=>'PDF test','sha256'=>hash('sha256','PDF test')];$xml=['content'=>'XML test','sha256'=>hash('sha256','XML test')];
$cfg=['sender'=>'sender@example.test','recipient'=>'receiver@example.test'];
$uuid='00000000-0000-4000-8000-000000000001';
$m=dteMailMIME($cfg,1,10,$pdf,$xml,$uuid);
mailCheck($m['to']===$cfg['recipient']&&str_contains($m['subject'],'PRUEBA NO TRIBUTARIA')&&str_contains($m['body'],base64_encode($pdf['content']))&&str_contains($m['body'],base64_encode($xml['content']))&&str_contains($m['body'],'PRUEBA_NO_TRIBUTARIA_1_33_10.pdf'));
mailReject(fn()=>dteMailAddress("a@example.test\r\nBcc: b@example.test"));
mailReject(fn()=>dteMailAddress('a@example.test,b@example.test'));
mailReject(fn()=>dteMailMIME($cfg,1,10,array_replace($pdf,['content'=>'tampered']),$xml,$uuid));
echo "OK MIME de prueba; no se envia correo\n";
