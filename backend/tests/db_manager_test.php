<?php
declare(strict_types=1);
require __DIR__.'/../private/db_manager_gate.php';
require __DIR__.'/../private/db_manager.php';
function dmCheck(bool $ok,string $message):void { if(!$ok)throw new RuntimeException($message); }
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
    echo "DB Manager host: explicit owners, path boundaries, disabled default, persisted maintenance, shared writer lock and private CLI exception passed.\n";
}finally{
    $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temporary,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach($it as $f){$f->isDir()&&!$f->isLink()?rmdir($f->getPathname()):unlink($f->getPathname());}rmdir($temporary);
}
