<?php
declare(strict_types=1);

function dbManagerStateDirectory():string { return __DIR__.'/../runtime/db-manager'; }
function dbManagerIsOperationsPath(string $path):bool {
    $decoded=rawurldecode($path);
    if(str_contains($decoded,'\\')||preg_match('~(?:^|/)\.\.?(?:/|$)|[\x00-\x20\x7f]~',$decoded))return false;
    return $path==='/tito-trazabilidad-api/ops/db'
        || str_starts_with($path,'/tito-trazabilidad-api/ops/db/');
}
/** Setup is same-origin only, never covered by the POS cross-origin policy. */
function dbManagerIsSetupPath(string $path):bool {
    return dbManagerIsOperationsPath($path)&&($path==='/tito-trazabilidad-api/ops/db/setup'||str_starts_with($path,'/tito-trazabilidad-api/ops/db/setup/'));
}
/** Shared gate acquired before the first business connection, including CLI/background writers. */
function dbManagerGuardConnection():void {
    static $held=null;
    if($held!==null)return;
    if(PHP_SAPI==='cli' && defined('TITO_DB_MANAGER_WORKER') && TITO_DB_MANAGER_WORKER===true)return;
    $path=parse_url((string)($_SERVER['REQUEST_URI']??''),PHP_URL_PATH);
    if(PHP_SAPI!=='cli' && is_string($path) && dbManagerIsOperationsPath($path))return;
    $directory=dbManagerStateDirectory();$flag=$directory.'/maintenance.flag';$lock=$directory.'/requests.lock';
    if((config()['db_manager_enabled']??false)!==true && !file_exists($flag) && !file_exists($lock))return;
    if(is_link($directory)||is_link($lock)||is_link($flag))fail('Mantenimiento de base de datos no disponible.',503);
    if(!is_dir($directory)&&!mkdir($directory,0700,true)&&!is_dir($directory))fail('Mantenimiento de base de datos no disponible.',503);
    $root=realpath($_SERVER['DOCUMENT_ROOT']??'/nonexistent');$real=realpath($directory);
    if(!$real||($root&&($real===$root||str_starts_with($real,$root.'/'))))fail('Mantenimiento de base de datos no disponible.',503);
    $handle=fopen($lock,'c+');
    if(!$handle)fail('Mantenimiento de base de datos no disponible.',503);
    chmod($lock,0600);
    if(!flock($handle,LOCK_SH|LOCK_NB)||is_file($flag)){
        flock($handle,LOCK_UN);fclose($handle);
        fail('La base de datos está en mantenimiento. Reintenta más tarde.',503);
    }
    $held=$handle;
    register_shutdown_function(static function()use($handle):void{flock($handle,LOCK_UN);fclose($handle);});
}
