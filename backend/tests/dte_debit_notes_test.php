<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/dte_tax.php';
require __DIR__.'/../private/dte_debit_notes.php';
function ndCheck(bool $ok):void{if(!$ok)throw new RuntimeException('ND incorrecta');}
function ndReject(callable $f):void{$ok=false;try{$f();}catch(HttpError $e){$ok=true;}ndCheck($ok);}
$o=['declared'=>['document_type'=>33,'folio'=>380,'issue_on'=>'2026-11-28','issuer_rut'=>'11111111-1','recipient_rut'=>'22222222-2','total_clp'=>1190000],'lines'=>[['sale_item_id'=>1,'product_id'=>2,'product_name'=>'Cocina','treatment'=>'vat19'],['sale_item_id'=>2,'product_id'=>3,'product_name'=>'Exento','treatment'=>'exempt']]];
$in=['reason'=>'Diferencia acordada','evidence_reference'=>'Prueba','lines'=>[['sale_item_id'=>1,'increase_clp'=>100000]]];
$p=dteNdBuild($o,$in);ndCheck($p['document_type']===56&&$p['totals']['vat_clp']===19000&&$p['totals']['total_clp']===119000&&$p['hypothetical_corrected_clp']===1309000&&!$p['emission_enabled']&&!$p['commercial_effect']);
$in['lines']=[['sale_item_id'=>2,'increase_clp'=>20000]];$p=dteNdBuild($o,$in);ndCheck($p['totals']['exempt_clp']===20000&&$p['totals']['vat_clp']===0);
ndReject(fn()=>dteNdBuild($o,array_replace($in,['lines'=>[['sale_item_id'=>5,'increase_clp'=>100]]])));
ndReject(fn()=>dteNdBuild($o,array_replace($in,['lines'=>[['sale_item_id'=>1,'increase_clp'=>0]]])));
ndReject(fn()=>dteNdBuild(array_replace($o,['declared'=>array_replace($o['declared'],['document_type'=>39])]),$in));
echo "OK ND propuestas\n";
