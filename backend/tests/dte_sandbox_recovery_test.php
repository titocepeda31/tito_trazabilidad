<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/habitual_credit.php';
require __DIR__.'/../private/currency_units.php';
require __DIR__.'/../private/dte_sandbox_recovery.php';
function recoverCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Resultado recuperación incorrecto');}
$origin=['recipient'=>'76430498-5','day'=>'2026-11-28','type'=>33,'total'=>1190,'net'=>1000,'vat'=>190];
$a=['status'=>'uncertain','provider_token'=>'abc','sandbox_folio'=>null];
$row=['RUTRecep'=>76430498,'DV'=>'5','TipoDTE'=>33,'FchEmis'=>'2026-11-28','Folio'=>25,'MntTotal'=>1190,'MntNeto'=>1000,'IVA'=>190,'MntExe'=>0,'token'=>'abc'];
function testList(array $rows):string{return json_encode(['current_page'=>1,'last_page'=>1,'total'=>count($rows),'data'=>$rows],JSON_THROW_ON_ERROR);}
$r=dteSandboxQueryResult(200,testList([$row]),$origin,$a,1);recoverCheck($r['status']==='token_match'&&$r['candidates'][0]['folio']===25&&!isset($r['candidates'][0]['token']));
recoverCheck(dteSandboxQueryResult(200,testList([$row]),$origin,array_replace($a,['provider_token'=>null]),1)['status']==='candidates');
recoverCheck(dteSandboxQueryResult(200,testList([array_replace($row,['MntTotal'=>1200])]),$origin,$a,1)['status']==='no_match');
recoverCheck(dteSandboxQueryResult(200,testList([$row,array_replace($row,['Folio'=>26])]),$origin,$a,1)['status']==='conflict');
recoverCheck(dteSandboxQueryResult(429,null,$origin,$a,1)['status']==='provider_error');
recoverCheck(dteSandboxQueryResult(200,'{}',$origin,$a,1)['status']==='invalid_response');
echo "OK: consulta de recuperación DTE\n";
