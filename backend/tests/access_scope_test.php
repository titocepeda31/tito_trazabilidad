<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/access_roles.php';
accessAssertNoResidualScope(false);
foreach([1,'2',0,null] as $owner){
    $blocked=false;
    try{accessAssertNoResidualScope($owner);}catch(HttpError $e){$blocked=$e->status===403;}
    if(!$blocked)throw new RuntimeException('Alcance residual permitió acceso.');
}
if(accessRoutePermission('GET','/access/branch-inventory')!=='inventory.view'||accessRoutePermission('POST','/users')!==null)throw new RuntimeException('Permisos de ruta inconsistentes.');
echo "OK controles de alcance de sucursal\n";
