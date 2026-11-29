<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/habitual_credit.php';
require __DIR__.'/../private/dte.php';
require __DIR__.'/../private/dte_original_verifications.php';
function vcheck(bool $v):void{if(!$v)throw new RuntimeException('Verificación incorrecta');}
function vreject(callable $fn):void{$ok=false;try{$fn();}catch(HttpError $e){$ok=true;}vcheck($ok);}
$b=['local_status'=>'matched','reported_status'=>'accepted','reported_source'=>'sii','checked_on'=>'2026-11-28','evidence_reference'=>'Consulta de prueba','notes'=>'Cotejo conforme','confirmed_identity_lines'=>true,'confirmed_manual'=>true];
$v=dteVerificationData($b,'2026-11-27','2026-11-28',null);vcheck(!dteVerificationBlocked($v));
vreject(fn()=>dteVerificationData(array_replace($b,['reported_source'=>'none']),'2026-11-27','2026-11-28',null));
vreject(fn()=>dteVerificationData(array_replace($b,['confirmed_identity_lines'=>false]),'2026-11-27','2026-11-28',null));
vreject(fn()=>dteVerificationData(array_replace($b,['checked_on'=>'2026-11-26']),'2026-11-27','2026-11-28',null));
$bad=array_replace($v,['reported_status'=>'rejected']);vcheck(dteVerificationBlocked($bad));
vreject(fn()=>dteVerificationData(array_replace($b,['local_status'=>'pending','reported_status'=>'not_checked','reported_source'=>'none']),'2026-11-27','2026-11-28',$bad));
vcheck(!dteVerificationBlocked(dteVerificationData($b,'2026-11-27','2026-11-28',$bad)));
echo "OK: historial de verificación\n";
