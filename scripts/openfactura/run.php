<?php
declare(strict_types=1);
require_once __DIR__.'/sandbox.php';
umask(0077);ini_set('display_errors','0');ini_set('log_errors','0');
$output=__DIR__.'/../../openfactura-sandbox-output';
if(file_exists($output)){fwrite(STDERR,"Output already exists; refusing to overwrite an attempt.\n");exit(1);}
if(!mkdir($output,0700)){exit(1);}
$save=static function(array $state)use($output):void{
    $json=dteSandboxJson($state);$temp=$output.'/state.tmp';
    if(file_put_contents($temp,$json,LOCK_EX)===false||!rename($temp,$output.'/state.json'))throw new RuntimeException('Cannot persist sandbox attempt.');
};
$context=['event'=>(string)getenv('GITHUB_EVENT_NAME'),'ref'=>(string)getenv('GITHUB_REF'),'run_id'=>(string)getenv('GITHUB_RUN_ID'),'attempt'=>(string)getenv('GITHUB_RUN_ATTEMPT'),'repository'=>(string)getenv('GITHUB_REPOSITORY')];
$http=new OpenFacturaActionsHttp();$runner=new OpenFacturaActionsRunner($http->request(...),$save,$context);$exit=0;
$runner->report['configuration']=['api_key_present'=>trim((string)getenv('OPENFACTURA_SANDBOX_API_KEY'))!=='','fixture_present'=>trim((string)getenv('OPENFACTURA_SANDBOX_FIXTURE'))!==''];
$profile=(string)(getenv('OF_CREDENTIAL_PROFILE')?:'private');
$runner->report['credential_profile']=in_array($profile,['private','public_demo'],true)?$profile:'invalid';
$runner->state['credential_profile']=$runner->report['credential_profile'];
try{
    $mode=(string)getenv('OF_ACTION_MODE');ofActionsContext($context,$mode,(string)getenv('OF_ACTION_CONFIRMATION'));
    [$key,$fixture]=ofActionsCredentials($profile,(string)getenv('OPENFACTURA_SANDBOX_API_KEY'),(string)getenv('OPENFACTURA_SANDBOX_FIXTURE'));
    $runner->report['configuration']=['api_key_present'=>trim($key)!=='','fixture_present'=>true];
    $source=(string)getenv('OF_SOURCE_RUN_ID');$recovery=null;
    if(in_array($mode,['recover','continue','independent'],true)){
        $path=__DIR__.'/../../openfactura-recovery/state.json';
        ofActionsGuard(is_file($path)&&filesize($path)<=262144,'missing_or_large_recovery_state');
        $recovery=json_decode(file_get_contents($path),true,32,JSON_THROW_ON_ERROR);
    }
    $runner->run($mode,(string)getenv('OF_TEST_CASE'),$fixture,$key,$context,(string)getenv('OF_ACTION_CONFIRMATION'),$recovery,$source);
}catch(Throwable $e){
    $exit=1;$runner->report['outcome']='failed';$runner->report['failure']=$e instanceof OpenFacturaActionsError?$e->getMessage():'local_contract_validation_failed';
}
fwrite(STDOUT,'OpenFactura sandbox config: key='.($runner->report['configuration']['api_key_present']?'present':'absent').', fixture='.($runner->report['configuration']['fixture_present']?'present':'absent')."\n");
$report=$runner->report;
file_put_contents($output.'/report.json',json_encode($report,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n");
$summary="# OpenFactura — sandbox oficial\n\n";
$summary.='Resultado: **'.$report['outcome']."**. Producción: deshabilitada. Aceptación SII: no certificada.\n\n";
$summary.='Perfil: '.$report['credential_profile'].".\n";
$summary.='Conexión: '.$report['connection'].".\n";
if(isset($report['failure']))$summary.='Código: `'.$report['failure']."`. No reemitir para recuperar un intento incierto.\n";
$summary.="\n| Caso | Tipo | Estado | XML | PDF |\n| --- | --- | --- | --- | --- |\n";
foreach($report['cases'] as $r)$summary.='| '.$r['case'].' | '.$r['type'].' | '.$r['status'].' | '.(isset($r['files']['xml'])?'cotejado':'pendiente').' | '.(isset($r['files']['pdf'])?'estructura validada':'pendiente')." |\n";
$summary.="\nEl informe y diario no contienen API keys, tokens del proveedor ni XML/PDF. El diario conserva únicamente solicitudes con la ficha ficticia autorizada para recuperación. No se conectó a la base de datos de la aplicación.\n";
file_put_contents($output.'/summary.md',$summary);
$target=getenv('GITHUB_STEP_SUMMARY');if(is_string($target)&&$target!=='')file_put_contents($target,$summary,FILE_APPEND);
fwrite(STDOUT,'OpenFactura sandbox: '.$report['outcome'].(isset($report['failure'])?' ('.$report['failure'].')':'')."\n");exit($exit);
