<?php
declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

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
    if((config()['db_manager_enabled']??false)!==true)throw new RuntimeException('DB Manager disabled.');
    $path=config()['db_manager_autoload']??'';$root=realpath(config()['db_manager_public_root']??'');
    $real=is_string($path)?realpath($path):false;
    if(!$root||!$real||!str_starts_with($path,'/')||is_link($path)||$real===$root||str_starts_with($real,$root.'/')||basename($real)!=='autoload.php')throw new RuntimeException('DB Manager private installation required.');
    require_once $real;
    if(!class_exists(\TitoLabs\DbManager\Runtime::class))throw new RuntimeException('DB Manager package unavailable.');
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
    dbManagerLoadPackage();$c=config();
    $gate=new \TitoLabs\DbManager\MaintenanceGate(dbManagerStateDirectory(),'/tito-trazabilidad-api/ops/db');
    return [
        'public_root'=>$c['db_manager_public_root'],
        'state_dir'=>dbManagerStateDirectory(),
        'backup_dir'=>__DIR__.'/../backups/db-manager',
        'dump_binary'=>$c['db_manager_dump_binary']??'/usr/bin/mysqldump',
        'installation_id'=>$c['db_manager_installation_id']??'',
        'key_base64'=>$c['db_manager_key_base64']??'',
        'db'=>['host'=>$c['db_host'],'port'=>(int)($c['db_port']??3306),'dbname'=>$c['db_name'],
            'user'=>$c['db_manager_db_user']??$c['db_user'],'password'=>$c['db_manager_db_password']??$c['db_password']],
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
