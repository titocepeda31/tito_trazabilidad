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
dmCheck(dbManagerIsSetupPath('/tito-trazabilidad-api/ops/db/setup'),'Setup same-origin policy path');
dmCheck(dbManagerIsSetupPath('/tito-trazabilidad-api/ops/db/setup/confirm'),'Setup action policy path');
foreach(['/tito-trazabilidad-api/ops/db/setup-other','/tito-trazabilidad-api/ops/db/setup/../../sales','/tito-trazabilidad-api/ops/db/setup/%2e%2e/sales'] as $path)dmCheck(!dbManagerIsSetupPath($path),'No setup policy path confusion');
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

/** Regression of the host adapter's ordering. Package stand-ins assert the root
 * observed by MaintenanceGate at construction, before Runtime is ever created.
 * No connection to MySQL, no real credentials, no package installation needed. */
$cronFixture=<<<'PHP'
<?php
declare(strict_types=1);
function config():array{return $GLOBALS['dmConfig'];}
require __DIR__.'/private/gate.php';
require __DIR__.'/private/adapter.php';
$scenario=$argv[1];
$root=__DIR__.'/public_html';
$state=dbManagerStateDirectory();
mkdir($state,0700,true);
mkdir($root,0700);
chdir(__DIR__);
$_SERVER['DOCUMENT_ROOT']=$scenario==='home'?__DIR__:'';
define('TITO_DB_MANAGER_SETUP',true);
$GLOBALS['dmConfig']=[
 'db_manager_enabled'=>$scenario==='runtime','db_manager_environment'=>'production',
 'db_manager_autoload'=>dirname(__DIR__).'/package/autoload.php',
 'db_manager_public_root'=>match($scenario){
  'missing'=>'','relative'=>'public_html','invalid'=>__DIR__.'/absent','filesystem-root'=>'/','inside'=>__DIR__,default=>$root
 },
 'db_host'=>'localhost','db_user'=>'fixture','db_password'=>'','db_name'=>'fixture'
];
try{
 if($scenario==='runtime'){
  if(class_exists(\TitoLabs\DbManager\Runtime::class,false))throw new LogicException('Cold-start fixture preloaded Runtime');
  $runtime=dbManagerRuntime();
  if(!$runtime instanceof \TitoLabs\DbManager\Runtime||$runtime!==dbManagerRuntime())throw new LogicException('Runtime initialization or caching failed');
  if($runtime->config['public_root']!==realpath($root)||$runtime->config['operations_enabled']!==true)throw new LogicException('Runtime configuration invalid');
  echo "PASS\n";
  exit(0);
 }
 $config=dbManagerPackageConfig();
 if(!in_array($scenario,['empty','home'],true))throw new LogicException('Unsafe root accepted');
 if($config['public_root']!==realpath($root)||$_SERVER['DOCUMENT_ROOT']!==realpath($root))throw new LogicException('Incorrect canonical root');
 if($config['state_dir']!==$state)throw new LogicException('State path changed');
 echo "PASS\n";
}catch(RuntimeException $e){
 $expected=$scenario==='inside'?'state_must_be_outside_public_root':'DB Manager public root required.';
 if(!in_array($scenario,['missing','relative','invalid','filesystem-root','inside'],true)||$e->getMessage()!==$expected)throw $e;
 echo "PASS\n";
}
PHP;
$setupFixture=<<<'PHP'
<?php
declare(strict_types=1);
namespace Slim { class App {} }
namespace {
 function config():array{return $GLOBALS['dmConfig'];}
 require __DIR__.'/private/gate.php';require __DIR__.'/private/adapter.php';
 $scenario=$argv[1];$GLOBALS['dmConfig']=match($scenario){
  'disabled'=>['db_manager_enabled'=>false],
  'string'=>['db_manager_enabled'=>false,'db_manager_setup_enabled'=>'true'],
  'operations-missing'=>['db_manager_setup_enabled'=>true],
  default=>[]
 };
 registerDbManager(new \Slim\App());
 try{dbManagerSetupContext();throw new \LogicException('Unauthorized setup context');}
 catch(\RuntimeException $e){if($e->getMessage()!=='DB Manager setup disabled.')throw $e;}
 echo "PASS\n";
}
PHP;
$packageFixture=<<<'PHP'
<?php
namespace TitoLabs\DbManager;
final class Runtime { public function __construct(public array $config) {} }
final class TechnicalAccess {}
final class MaintenanceGate {
 public function __construct(string $directory,string $prefix) {
  $real=realpath($directory);$root=realpath($_SERVER['DOCUMENT_ROOT']??'/nonexistent');
  if($real===false||($root!==false&&($real===$root||str_starts_with($real,$root.'/'))))throw new \RuntimeException('state_must_be_outside_public_root');
 }
 public function set(bool $paused):bool{return true;}
}
PHP;
try{
    mkdir($temporary.'/package',0700);
    file_put_contents($temporary.'/package/autoload.php',$packageFixture);
    foreach(['empty','home','missing','relative','invalid','filesystem-root','inside','runtime'] as $scenario){
        $dir=$temporary.'/cron-'.$scenario;mkdir($dir.'/private',0700,true);
        copy(__DIR__.'/../private/db_manager_gate.php',$dir.'/private/gate.php');
        copy(__DIR__.'/../private/db_manager.php',$dir.'/private/adapter.php');
        file_put_contents($dir.'/fixture.php',$cronFixture);
        $process=proc_open([PHP_BINARY,$dir.'/fixture.php',$scenario],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
        dmCheck(proc_close($process)===0&&trim($out)==='PASS','Cron root scenario '.$scenario.': '.$error);
    }
    foreach(['disabled','string','operations-missing'] as $scenario){
        $dir=$temporary.'/setup-'.$scenario;mkdir($dir.'/private',0700,true);
        copy(__DIR__.'/../private/db_manager_gate.php',$dir.'/private/gate.php');copy(__DIR__.'/../private/db_manager.php',$dir.'/private/adapter.php');
        file_put_contents($dir.'/fixture.php',$setupFixture);
        $process=proc_open([PHP_BINARY,$dir.'/fixture.php',$scenario],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
        dmCheck(proc_close($process)===0&&trim($out)==='PASS','Setup gate '.$scenario.': '.$error);
    }
    echo "DB Manager Cron: empty/home document root and five unsafe root configurations and enabled cold Runtime start passed.\n";
    foreach(['disabled','paused-off','active','stale-off','worker','symlink'] as $scenario){
        $dir=$temporary.'/'.$scenario;mkdir($dir.'/private',0700,true);mkdir($dir.'/runtime',0700);
        copy(__DIR__.'/../private/db_manager_gate.php',$dir.'/private/gate.php');file_put_contents($dir.'/fixture.php',$fixture);
        $process=proc_open([PHP_BINARY,$dir.'/fixture.php',$scenario],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
        dmCheck(proc_close($process)===0&&trim($out)==='PASS','Gate scenario '.$scenario.': '.$error);
    }
    echo "DB Manager host: private PHP config aliases/validation, technical adapter, path boundaries, disabled default, persisted maintenance, shared writer lock and private CLI exception passed.\n";
}finally{
    $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temporary,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach($it as $f){$f->isDir()&&!$f->isLink()?rmdir($f->getPathname()):unlink($f->getPathname());}rmdir($temporary);
}
