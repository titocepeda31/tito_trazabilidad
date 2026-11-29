<?php
declare(strict_types=1);
// Independiente de bootstrap y de proveedor; no realiza peticiones.
class SandboxFileTestError extends RuntimeException {}
function fail(string $m,int $status=400):never{throw new SandboxFileTestError($m,$status);}
require __DIR__.'/../private/dte_sandbox_files.php';
function fileCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Archivo incorrecto');}
function fileReject(callable $f):void{$ok=false;try{$f();}catch(SandboxFileTestError $e){$ok=true;}fileCheck($ok);}
$pdf="%PDF-1.4\nprueba\n%%EOF\n";
fileCheck(dteSandboxFileDecode(json_encode(['pdf'=>base64_encode($pdf)]),'pdf')===$pdf);
dteSandboxPdfCheck($pdf);
fileReject(fn()=>dteSandboxPdfCheck('not pdf'));
fileReject(fn()=>dteSandboxFileDecode('{"pdf":"bad!"}','pdf'));
fileReject(fn()=>dteSandboxFileDecode('{"xml":"YQ=="}','pdf'));
fileReject(fn()=>dteSandboxFileDecode(json_encode(['pdf'=>base64_encode(str_repeat('a',2097153))]),'pdf'));
echo "OK decodificación y cabecera PDF (no prueba DOM ni API)\n";
