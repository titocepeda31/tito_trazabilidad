<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/dte_external_credit_notes.php';
function extCheck(bool $ok):void{if(!$ok)throw new RuntimeException('NC externa incorrecta');}
function extReject(callable $fn):void{$ok=false;try{$fn();}catch(HttpError $e){$ok=true;}extCheck($ok);}
$drafts=[['id'=>1,'total_clp'=>595000],['id'=>2,'total_clp'=>119000]];
$b=dteExternalNcBalances(1190000,$drafts,[['draft_id'=>1,'total_clp'=>595000]]);
extCheck($b['registered_external_clp']===595000&&$b['reserved_pending_clp']===119000&&$b['available_clp']===476000);
extReject(fn()=>dteExternalNcBalances(1190000,$drafts,[['draft_id'=>1,'total_clp'=>595001]]));
extReject(fn()=>dteExternalNcBalances(1190000,$drafts,[['draft_id'=>3,'total_clp'=>595000]]));
extReject(fn()=>dteExternalNcBalances(100,$drafts,[]));
$o=['declared'=>['document_type'=>33,'folio'=>380,'issue_on'=>'2026-11-28','issuer_rut'=>'11111111-1','recipient_rut'=>'22222222-2']];
$p=['document_type'=>61,'emission_enabled'=>false,'reference_code'=>3,'reference'=>$o['declared'],'totals'=>['net_clp'=>500000,'vat_clp'=>95000,'exempt_clp'=>0,'non_taxable_clp'=>0,'total_clp'=>595000]];
$d=['reference_type'=>33,'reference_folio'=>380,'reference_on'=>'2026-11-28','issue_on'=>'2026-11-28','issuer_rut'=>'11111111-1','recipient_rut'=>'22222222-2','reference_code'=>3,'net_clp'=>500000,'vat_clp'=>95000,'exempt_clp'=>0,'total_clp'=>595000];
dteExternalNcMatch($d,$p,$o);
extReject(fn()=>dteExternalNcMatch(array_replace($d,['reference_code'=>1]),$p,$o));
extReject(fn()=>dteExternalNcMatch(array_replace($d,['reference_folio'=>381]),$p,$o));
extReject(fn()=>dteExternalNcMatch(array_replace($d,['total_clp'=>595001]),$p,$o));
echo "OK NC externas y saldo sin duplicación\n";
