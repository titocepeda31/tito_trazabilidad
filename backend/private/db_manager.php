<?php
declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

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
function dbManagerActors(array $config):array {
    $actors=[];
    foreach($config['db_manager_owners']??[] as $owner){
        if(!is_array($owner))throw new RuntimeException('DB Manager owners configuration.');
        foreach(['business_id','user_id'] as $key)if(!preg_match('/^[1-9][0-9]{0,17}$/D',(string)($owner[$key]??'')))throw new RuntimeException('DB Manager owners configuration.');
        $actors[]='tito:'.$owner['business_id'].':'.$owner['user_id'];
    }
    if(!$actors)throw new RuntimeException('DB Manager explicit owner required.');
    return array_values(array_unique($actors));
}
function dbManagerLoadPackage():void {
    $privateSetup=PHP_SAPI==='cli'&&defined('TITO_DB_MANAGER_SETUP')&&TITO_DB_MANAGER_SETUP===true;
    if((config()['db_manager_enabled']??false)!==true&&!$privateSetup)throw new RuntimeException('DB Manager disabled.');
    $path=config()['db_manager_autoload']??'';$root=realpath(config()['db_manager_public_root']??'');
    $real=is_string($path)?realpath($path):false;
    if(!$root||!$real||!str_starts_with($path,'/')||is_link($path)||$real===$root||str_starts_with($real,$root.'/')||basename($real)!=='autoload.php')throw new RuntimeException('DB Manager private installation required.');
    require_once $real;
    if(!class_exists(\TitoLabs\DbManager\Runtime::class))throw new RuntimeException('DB Manager package unavailable.');
}
function dbManagerApprovalSettings(array $config):array {
    $environment=$config['db_manager_environment']??null;
    $required=array_key_exists('db_manager_require_totp',$config)?$config['db_manager_require_totp']:true;
    $isolated=array_key_exists('db_manager_isolated_environment',$config)?$config['db_manager_isolated_environment']:false;
    if(!is_string($environment)||!in_array($environment,['development','staging','production'],true)||!is_bool($required)||!is_bool($isolated))throw new RuntimeException('DB Manager approval environment configuration invalid.');
    if(!$required&&($environment==='production'||!$isolated))throw new RuntimeException('DB Manager requires TOTP outside isolated nonproduction.');
    return ['environment'=>$environment,'require_totp'=>$required,'isolated_environment'=>$isolated];
}
function dbManagerAuthenticate(Request $request):?string {
    try{
        $db=db();$user=accessIdentity($db,authUser($request,$db));accessEnforce($request,$user);
        if(($user['role']??null)!=='admin'||!empty($user['custom_role']))return null;
        return 'tito:'.(int)$user['business_id'].':'.(int)$user['id'];
    }catch(Throwable){return null;}
}
function dbManagerCanExecute(string $actor):bool {
    if(!in_array($actor,dbManagerActors(config()),true)||!preg_match('/^tito:([1-9][0-9]*):([1-9][0-9]*)$/D',$actor,$m))return false;
    $db=db();$s=$db->prepare('SELECT u.id,u.business_id,u.email,u.role,b.name AS business_name FROM users u JOIN businesses b ON b.id=u.business_id LEFT JOIN business_access_state bas ON bas.business_id=b.id WHERE u.business_id=? AND u.id=? AND u.is_active=1 AND COALESCE(bas.is_active,1)=1');
    $s->execute([(int)$m[1],(int)$m[2]]);$row=$s->fetch();$s->closeCursor();if(!$row)return false;
    $user=accessIdentity($db,$row);return ($user['role']??null)==='admin'&&empty($user['custom_role']);
}
function dbManagerPackageConfig():array {
    $c=config();$policy=dbManagerApprovalSettings($c);dbManagerLoadPackage();
    $gate=new \TitoLabs\DbManager\MaintenanceGate(dbManagerStateDirectory(),'/tito-trazabilidad-api/ops/db');
    return $policy+[
        'public_root'=>$c['db_manager_public_root'],
        'state_dir'=>dbManagerStateDirectory(),
        'backup_dir'=>__DIR__.'/../backups/db-manager',
        'dump_binary'=>$c['db_manager_dump_binary']??'/usr/bin/mysqldump',
        'installation_id'=>$c['db_manager_installation_id']??'',
        'key_base64'=>$c['db_manager_key_base64']??'',
        'db'=>dbManagerDatabaseParameters($c),
        'allowed_actors'=>dbManagerActors($c),
        'authenticate'=>'dbManagerAuthenticate','can_execute'=>'dbManagerCanExecute','maintenance'=>$gate->set(...),
    ];
}
function dbManagerRuntime():\TitoLabs\DbManager\Runtime {
    static $runtime=null;
    if($runtime===null)$runtime=new \TitoLabs\DbManager\Runtime(dbManagerPackageConfig());
    return $runtime;
}
function registerDbManager(App $app):void {
    if((config()['db_manager_enabled']??false)!==true)return;
    dbManagerRuntime()->api()->register($app,'/ops/db');
}
function registerDbManagerStatusRoutes(RouteCollectorProxy $group):void {
    $group->get('/admin/db-manager/status',static function(Request $request,Response $response):Response{
        $user=$request->getAttribute('currentUser');
        if(($user['role']??null)!=='admin'||!empty($user['custom_role']))fail('Acceso no autorizado.',403);
        if((config()['db_manager_enabled']??false)!==true)return respond($response,['enabled'=>false,'can_manage'=>false]);
        $actor=dbManagerAuthenticate($request);
        return respond($response,['enabled'=>true,'can_manage'=>$actor!==null&&in_array($actor,dbManagerActors(config()),true)]);
    });
}
