<?php
declare(strict_types=1);
require __DIR__.'/../private/db_manager_gate.php';
require __DIR__.'/../private/db_manager.php';
function dmCheck(bool $ok,string $message):void { if(!$ok)throw new RuntimeException($message); }
foreach(['production','staging','development'] as $environment)dmCheck(dbManagerApprovalSettings(['db_manager_environment'=>$environment])['require_totp']===true,'TOTP default');
dmCheck(dbManagerApprovalSettings(['db_manager_environment'=>'staging','db_manager_require_totp'=>false,'db_manager_isolated_environment'=>true])['require_totp']===false,'Explicit isolated nonproduction');
foreach([[],['db_manager_environment'=>'unknown'],['db_manager_environment'=>'production','db_manager_require_totp'=>false],['db_manager_environment'=>'staging','db_manager_require_totp'=>false],['db_manager_environment'=>'staging','db_manager_require_totp'=>'false'],['db_manager_environment'=>'staging','db_manager_require_totp'=>null],['db_manager_environment'=>'staging','db_manager_isolated_environment'=>1]] as $bad){
    try{dbManagerApprovalSettings($bad);throw new LogicException('Unsafe policy accepted');}catch(RuntimeException){}
}
$dbFixture=['db_host'=>'localhost','db_port'=>3306,'db_user'=>'fixture_user','db_password'=>' synthetic secret with spaces ','db_name'=>'fixture_database'];
$expected=['host'=>'localhost','port'=>3306,'user'=>'fixture_user','password'=>' synthetic secret with spaces ','dbname'=>'fixture_database'];
foreach(['legacy','underscore','mixed'] as $style){
    $input=[];
    foreach($dbFixture as $key=>$value){
        $alias=match($style){'underscore'=>strtoupper($key),'mixed'=>ucwords($key,'_'),default=>$key};
        $input[$alias]=$key==='db_port'?(string)$value:$value;
    }
    dmCheck(dbManagerDatabaseParameters($input)===$expected,'Private PHP array aliases: '.$style);
}
dmCheck(dbManagerDatabaseParameters($dbFixture+['DB_PORT'=>'3306'])===$expected,'Equivalent duplicate aliases');
$defaultPort=$dbFixture;unset($defaultPort['db_port']);dmCheck(dbManagerDatabaseParameters($defaultPort)==$expected&&dbManagerDatabaseParameters($defaultPort)['port']===3306,'Default port3306');
dmCheck(dbManagerDatabaseParameters($dbFixture+['db_manager_db_user'=>'migration_user','db_manager_db_password'=>' dedicated secret '])['password']===' dedicated secret ','Dedicated credentials preserved exactly');
dmCheck(dbManagerDatabaseParameters($dbFixture+['db_manager_db_user'=>null,'db_manager_db_password'=>null])===$expected,'Null dedicated credentials preserve the existing connection');
dmCheck(dbManagerDatabaseParameters(array_replace($dbFixture,['db_password'=>'']))['password']==='','Empty password is a supplied value, not a missing field');
$invalid=[];$missing=$dbFixture;unset($missing['db_name']);$invalid[]=$missing;
$invalid[]=$dbFixture+['DB_HOST'=>'different_fixture_host'];
$invalid[]=array_replace($dbFixture,['db_port'=>'3306;bad']);
$invalid[]=array_replace($dbFixture,['db_port'=>65536]);
$invalid[]=array_replace($dbFixture,['db_password'=>['not a string']]);
foreach($invalid as $input){
    try{dbManagerDatabaseParameters($input);throw new LogicException('Invalid database config accepted');}
    catch(RuntimeException $error){dmCheck(!str_contains($error->getMessage(),'synthetic secret')&&!str_contains($error->getMessage(),'different_fixture_host'),'Errors must not expose configuration values');}
}
dmCheck(dbManagerActors(['db_manager_owners'=>[['business_id'=>2,'user_id'=>11]]])===['tito:2:11'],'Explicit owner tuple');
foreach([[],['db_manager_owners'=>[['business_id'=>'0','user_id'=>11]]],['db_manager_owners'=>[['business_id'=>1,'user_id'=>'11 OR 1']]]] as $bad){
    try{dbManagerActors($bad);throw new LogicException('Invalid owner accepted');}catch(RuntimeException $e){if($e instanceof LogicException)throw $e;}
}
dmCheck(dbManagerIsOperationsPath('/tito-trazabilidad-api/ops/db/migrations'),'Operations gate exception');
dmCheck(!dbManagerIsOperationsPath('/tito-trazabilidad-api/ops/db-other'),'Prefix confusion rejected');
dmCheck(!dbManagerIsOperationsPath('/tito-trazabilidad-api/ops/db/../../sales'),'Dot traversal rejected');
dmCheck(!dbManagerIsOperationsPath('/tito-trazabilidad-api/ops/db/%2e%2e/sales'),'Encoded dot traversal rejected');
$temporary=sys_get_temp_dir().'/tito-dbm-gate-'.bin2hex(random_bytes(8));mkdir($temporary,0700);
$fixture=<<<'PHP'
<?php
declare(strict_types=1);
function config():array{return ['db_manager_enabled'=>!in_array($GLOBALS['scenario'],['disabled','paused-off','stale-off'],true)];}
function fail(string $message,int $status=400):never{throw new RuntimeException($message,$status);}
require __DIR__.'/private/gate.php';
$scenario=$argv[1];$directory=dbManagerStateDirectory();
if($scenario!=='disabled')mkdir($directory,0700,true);
if(in_array($scenario,['paused-off','worker'],true))file_put_contents($directory.'/maintenance.flag','paused');
if($scenario==='stale-off')file_put_contents($directory.'/requests.lock','');
if($scenario==='worker')define('TITO_DB_MANAGER_WORKER',true);
if($scenario==='symlink'){file_put_contents(__DIR__.'/other','');symlink(__DIR__.'/other',$directory.'/maintenance.flag');}
try{
 dbManagerGuardConnection();
 if(in_array($scenario,['paused-off','symlink'],true))throw new LogicException('Guard bypass');
 if($scenario==='disabled'&&is_dir($directory))throw new LogicException('Disabled feature wrote runtime');
 if(in_array($scenario,['active','stale-off'],true)){
  $fp=fopen($directory.'/requests.lock','c+');
  if(flock($fp,LOCK_EX|LOCK_NB))throw new LogicException('Business writer did not hold shared gate');
  fclose($fp);
 }
 echo "PASS\n";
}catch(RuntimeException $e){if(in_array($scenario,['paused-off','symlink'],true)&&$e->getCode()===503)echo "PASS\n";else throw $e;}
PHP;
try{
    foreach(['disabled','paused-off','active','stale-off','worker','symlink'] as $scenario){
        $dir=$temporary.'/'.$scenario;mkdir($dir.'/private',0700,true);mkdir($dir.'/runtime',0700);
        copy(__DIR__.'/../private/db_manager_gate.php',$dir.'/private/gate.php');file_put_contents($dir.'/fixture.php',$fixture);
        $process=proc_open([PHP_BINARY,$dir.'/fixture.php',$scenario],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
        dmCheck(proc_close($process)===0&&trim($out)==='PASS','Gate scenario '.$scenario.': '.$error);
    }
    echo "DB Manager host: private PHP config aliases/validation, explicit owners, path boundaries, disabled default, persisted maintenance, shared writer lock and private CLI exception passed.\n";
}finally{
    $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temporary,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach($it as $f){$f->isDir()&&!$f->isLink()?rmdir($f->getPathname()):unlink($f->getPathname());}rmdir($temporary);
}
