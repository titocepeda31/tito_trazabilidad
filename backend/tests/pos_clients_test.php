<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/habitual_credit.php';
require __DIR__.'/../private/pos_clients.php';
posRequireCustomerChoice(['customer_mode'=>'consumer_final'],null);
posRequireCustomerChoice([],2);
foreach([[],['customer_mode'=>'registered'],['customer_mode'=>'']] as $b){$ok=false;try{posRequireCustomerChoice($b,null);}catch(HttpError $e){$ok=$e->status===422;}if(!$ok)throw new RuntimeException('Venta anónima implícita aceptada');}
$f=posClientFields(['name'=>'Cliente prueba','rut'=>'12.345.678-5','client_type'=>'person']);if($f[0]!=='Cliente prueba'||$f[4]!=='12345678-5'||$f[10]!==1)throw new RuntimeException('Campos inválidos');
foreach([['name'=>'X','credit_enabled'=>true],['name'=>'X','is_active'=>false],['name'=>'X','credit_limit_clp'=>1000]] as $b){$ok=false;try{posClientFields($b);}catch(HttpError $e){$ok=$e->status===422;}if(!$ok)throw new RuntimeException('Privilegio no permitido');}
echo "OK cliente explícito y campos restringidos; integración DB pendiente\n";
