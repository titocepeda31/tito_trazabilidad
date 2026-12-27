<?php
declare(strict_types=1);
require_once __DIR__.'/../private/dte_transport.php';
require_once __DIR__.'/../private/dte_commercial_emission.php';
function fail(string $message,int $status):never{throw new RuntimeException($message,$status);}
putenv('TITO_DTE_PROVIDER');
$transport=titoDteTransport();
putenv('TITO_DTE_PROVIDER= OpenFactura ');
if(titoDteTransport()!==$transport)throw new RuntimeException('Provider selection mismatch');
foreach(['unknown','','https://invalid.example'] as $bad){
    putenv('TITO_DTE_PROVIDER='.$bad);
    try{titoDteTransport();throw new RuntimeException('Invalid provider accepted');}
    catch(RuntimeException $e){if($e->getCode()!==503)throw $e;}
}
putenv('TITO_DTE_PROVIDER=openfactura');
if(!$transport instanceof TitoOpenFacturaTransport||$transport!==titoDteTransport())throw new RuntimeException('Unexpected transport');
foreach(glob(__DIR__.'/../private/dte*.php') as $file){
    if(basename($file)!=='dte_openfactura_transport.php'&&preg_match('/\bcurl_init\s*\(/',file_get_contents($file)))throw new RuntimeException('Direct outbound DTE call: '.basename($file));
}
if(dteCommercialEmissionEnabled(1))throw new RuntimeException('Live transmission must stay disabled for this test');
try{dteCommercialTransmit(1,'','test','{}');throw new RuntimeException('Commercial emission allowed');}
catch(RuntimeException $e){if($e->getCode()!==503)throw $e;}
echo "PASS isolated provider and commercial gate\n";
