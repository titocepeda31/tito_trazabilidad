<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/users_sales.php';
foreach([[1190000,500,59500],[1000000,250,25000],[100,50,1],[99,50,0],[0,10000,0],[1000000000000,10000,1000000000000],[10000,0,0]] as [$base,$bps,$expected]){
 if(titoSaleCommissionAmount($base,$bps)!==$expected)throw new RuntimeException('Comisión incorrecta.');
}
foreach([[-1,1],[1000000000001,1],[100,10001]] as [$base,$bps]){
 $ok=false;try{titoSaleCommissionAmount($base,$bps);}catch(HttpError $e){$ok=$e->status===422;}if(!$ok)throw new RuntimeException('Comisión inválida aceptada.');
}
// Guardas estructurales: las tres rutas registran antes de confirmar; pruebas reales en BD pendientes.
foreach(['../public/index.php','../private/quotes.php','../private/habitual_credit.php'] as $file){
 $source=file_get_contents(__DIR__.'/'.$file);
 if(substr_count($source,'titoRecordSaleCommission(')!==1)throw new RuntimeException('Falta integración de comisión: '.$file);
}
echo "OK cálculo CLP, redondeo y conexión de tres rutas\n";
