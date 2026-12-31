<?php
declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;

/** Only the existing private PHP array; no .env, HTTP parameters or credential logging. */
function dbManagerDatabaseParameters(array $config):array {
    $fields=['db_host'=>'host','db_port'=>'port','db_user'=>'user','db_password'=>'password','db_name'=>'dbname'];
    $params=[];
    foreach($config as $key=>$value){
        $normalized=strtolower((string)$key);
        if(!isset($fields[$normalized]))continue;
        $field=$fields[$normalized];
        if($field==='port'){
            if((!is_int($value)&&!is_string($value))||!preg_match('/^[0-9]{1,5}$/D',(string)$value)||(int)$value<1||(int)$value>65535)throw new RuntimeException('DB Manager database configuration invalid.');
            $value=(int)$value;
        }elseif(!is_string($value)||($field!=='password'&&trim($value)==='')){
            throw new RuntimeException('DB Manager database configuration invalid.');
        }
        if(array_key_exists($field,$params)&&$params[$field]!==$value)throw new RuntimeException('DB Manager database aliases conflict.');
        $params[$field]=$value;
    }
    foreach(['host','user','password','dbname'] as $field)if(!array_key_exists($field,$params))throw new RuntimeException('DB Manager database configuration incomplete.');
    $params['port']??=3306;
    // Existing opt-in dedicated credentials remain available; the DB target is never caller-supplied.
    foreach(['db_manager_db_user'=>'user','db_manager_db_password'=>'password'] as $key=>$field){
        if(!isset($config[$key]))continue;
        if(!is_string($config[$key])||($field==='user'&&trim($config[$key])===''))throw new RuntimeException('DB Manager database configuration invalid.');
        $params[$field]=$config[$key];
    }
    return $params;
}
function dbManagerLoadPackage(bool $setup=false):string {
    $privateSetup=(PHP_SAPI==='cli'&&defined('TITO_DB_MANAGER_SETUP')&&TITO_DB_MANAGER_SETUP===true)
        ||($setup&&(config()['db_manager_setup_enabled']??false)===true&&(config()['db_manager_enabled']??null)===false);
    if((config()['db_manager_enabled']??false)!==true&&!$privateSetup)throw new RuntimeException('DB Manager disabled.');
    $path=config()['db_manager_autoload']??'';
    $publicRoot=config()['db_manager_public_root']??null;
    if(!is_string($publicRoot)||!str_starts_with($publicRoot,'/')||!is_dir($publicRoot))throw new RuntimeException('DB Manager public root required.');
    $root=realpath($publicRoot);
    if(!$root||$root==='/')throw new RuntimeException('DB Manager public root required.');
    $real=is_string($path)?realpath($path):false;
    if(!$root||!$real||!str_starts_with($path,'/')||is_link($path)||$real===$root||str_starts_with($real,$root.'/')||basename($real)!=='autoload.php')throw new RuntimeException('DB Manager private installation required.');
    require_once $real;
    if(!class_exists(\TitoLabs\DbManager\Runtime::class)||!class_exists(\TitoLabs\DbManager\TechnicalAccess::class))throw new RuntimeException('DB Manager package unavailable.');
    return $root;
}
function dbManagerApprovalSettings(array $config):array {
    $environment=$config['db_manager_environment']??null;
    $required=array_key_exists('db_manager_require_totp',$config)?$config['db_manager_require_totp']:true;
    $isolated=array_key_exists('db_manager_isolated_environment',$config)?$config['db_manager_isolated_environment']:false;
    if(!is_string($environment)||!in_array($environment,['development','staging','production'],true)||!is_bool($required)||!is_bool($isolated))throw new RuntimeException('DB Manager approval environment configuration invalid.');
    if(!$required&&($environment==='production'||!$isolated))throw new RuntimeException('DB Manager requires TOTP outside isolated nonproduction.');
    return ['environment'=>$environment,'require_totp'=>$required,'isolated_environment'=>$isolated];
}
function dbManagerPackageConfig(bool $setup=false):array {
    $c=config();$policy=dbManagerApprovalSettings($c);$root=dbManagerLoadPackage($setup);
    // Cron may supply an empty DOCUMENT_ROOT (realpath('') resolves the working directory).
    // State is constructed by MaintenanceGate before Runtime sets the configured public root.
    // In HTTP preserve the server root for the gate's original containment check.
    if(PHP_SAPI==='cli')$_SERVER['DOCUMENT_ROOT']=$root;
    $gate=new \TitoLabs\DbManager\MaintenanceGate(dbManagerStateDirectory(),'/tito-trazabilidad-api/ops/db');
    return $policy+[
        'public_root'=>$root,
        'operations_enabled'=>($c['db_manager_enabled']??false)===true,
        'state_dir'=>dbManagerStateDirectory(),
        'backup_dir'=>__DIR__.'/../backups/db-manager',
        'dump_binary'=>$c['db_manager_dump_binary']??'/usr/bin/mysqldump',
        'installation_id'=>$c['db_manager_installation_id']??'',
        'key_base64'=>$c['db_manager_key_base64']??'',
        'db'=>dbManagerDatabaseParameters($c),
        'technical_principals'=>$c['db_manager_principals']??[],
        'maintenance'=>$gate->set(...),
    ];
}
function dbManagerRuntime():\TitoLabs\DbManager\Runtime {
    static $runtime=null;
    if($runtime===null){
        // Resolve the private package/autoloader before PHP resolves the Runtime class.
        $package=dbManagerPackageConfig();
        $runtime=new \TitoLabs\DbManager\Runtime($package);
    }
    return $runtime;
}
function registerDbManager(App $app):void {
    $c=config();
    if(($c['db_manager_setup_enabled']??false)===true&&($c['db_manager_enabled']??null)===false){
        dbManagerLoadPackage(true);
        if(!class_exists(\TitoLabs\DbManager\SetupApi::class))throw new RuntimeException('Updated DB Manager setup package required.');
        $origin=$c['db_manager_setup_origin']??null;if(!is_string($origin))throw new RuntimeException('Explicit DB Manager setup origin required.');
        (new \TitoLabs\DbManager\SetupApi(dbManagerSetupContext(...),$origin))->register($app,'/ops/db/setup');
    }
    if(($c['db_manager_enabled']??false)===true)dbManagerRuntime()->api()->register($app,'/ops/db');
}

/** Lazy trusted factory; no DB credentials or filesystem locations come from HTTP. */
function dbManagerSetupContext():array {
    $c=config();
    if(($c['db_manager_setup_enabled']??false)!==true||($c['db_manager_enabled']??null)!==false)throw new RuntimeException('DB Manager setup disabled.');
    $package=dbManagerPackageConfig(true);
    $access=new \TitoLabs\DbManager\TechnicalAccess($package['technical_principals']);
    $grantFile=$c['db_manager_setup_grant_file']??null;if(!is_string($grantFile))throw new RuntimeException('Private setup grant required.');
    $grant=\TitoLabs\DbManager\SetupGrant::load($grantFile,$package['public_root']);
    if(!$access->canExecute($grant['actor']))throw new RuntimeException('Active technical setup identity required.');
    $state=new \TitoLabs\DbManager\State($package['state_dir']);
    $key=base64_decode($package['key_base64'],true);if(!is_string($key)||strlen($key)!==32)throw new RuntimeException('Private DB Manager key required.');
    $factor=new \TitoLabs\DbManager\SecondFactor($state,$key);
    $wizard=new \TitoLabs\DbManager\SetupWizard($state,$factor,$grant,
        static fn()=>\TitoLabs\DbManager\SetupDiagnostics::web(static fn()=>new \TitoLabs\DbManager\Runtime($package),$state),
        static fn(string $actor)=>\TitoLabs\DbManager\SetupDiagnostics::discardLegacyFiles($package['state_dir'],$actor));
    return ['access'=>$access,'wizard'=>$wizard,'state_dir'=>$package['state_dir']];
}
