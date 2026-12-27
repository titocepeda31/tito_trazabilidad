<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/habitual_credit.php';
require __DIR__.'/../private/dte_provider_preview.php';
require __DIR__.'/../private/dte_sandbox.php';
require __DIR__.'/../private/dte_lab.php';
$day='2026-11-29';
$f=['test_only'=>true,'issuer'=>['rut'=>'76795561-8','name'=>'EMISOR DEMO','activity'=>'COMERCIO','activity_code'=>479100,'address'=>'CALLE DEMO','commune'=>'Curicó','branch_code'=>'81303347'],'recipient'=>['rut'=>'76430498-5','name'=>'RECEPTOR DEMO','activity'=>'INFORMATICA','address'=>'CALLE DEMO','commune'=>'Curicó','contact'=>'CONTACTO DE PRUEBA']];
$base=dteSandboxFixturePayload($f,$day);
foreach([33,34,39,41,52,56,61] as $type){
    $p=$base;$h=&$p['dte']['Encabezado'];$line=&$p['dte']['Detalle'][0];$h['IdDoc']['TipoDTE']=$type;
    if(in_array($type,[34,41],true)){$h['Totales']=['MntExe'=>1000,'MntTotal'=>1000];$line['IndExe']=1;}
    if(in_array($type,[39,41],true)){
        unset($h['Totales']['TasaIVA']);
        $h['Emisor']['RznSocEmisor']='EMISOR DEMO';$h['Emisor']['GiroEmisor']='COMERCIO';
        $h['IdDoc']=['TipoDTE'=>$type,'Folio'=>0,'FchEmis'=>$day,'IndServicio'=>3,'MedioPago'=>1];
        if($type===39)$line['PrcItem']=$line['MontoItem']=1190;
    }
    if($type===52){$h['IdDoc']['IndTraslado']=1;$h['Transporte']=['Chofer'=>['NombreChofer'=>'DEMO'],'FchSalida'=>$day,'FchLlegada'=>$day];$line['UnmdItem']='UN';}
    if(in_array($type,[56,61],true))$p['dte']['Referencia']=[['NroLinRef'=>1,'TpoDocRef'=>'33','FolioRef'=>'1','FchRef'=>$day,'CodRef'=>$type===61?1:3]];
    unset($h,$line);
    dteLabValidatePayload($p,$type,$day);
    if(in_array($type,[39,41],true)){
        $bad=$p;$bad['dte']['Encabezado']['Totales']['TasaIVA']=19;
        $blocked=false;try{dteLabValidatePayload($bad,$type,$day);}catch(HttpError $e){$blocked=true;}
        if(!$blocked)throw new RuntimeException('TasaIVA de factura aceptado en boleta.');
    }
    if($type===52){
        $bad=$p;$bad['dte']['Encabezado']['IdDoc']['FchSalida']=$day;
        $blocked=false;try{dteLabValidatePayload($bad,$type,$day);}catch(HttpError $e){$blocked=true;}
        if(!$blocked)throw new RuntimeException('Fecha de traslado aceptada en IdDoc.');
        $bad=$p;unset($bad['dte']['Encabezado']['Transporte']['FchLlegada']);
        $blocked=false;try{dteLabValidatePayload($bad,$type,$day);}catch(HttpError $e){$blocked=true;}
        if(!$blocked)throw new RuntimeException('Guía fija de laboratorio sin llegada aceptada.');
    }
    $p['dte']['Encabezado']['Totales']['MntTotal']++;
    $blocked=false;try{dteLabValidatePayload($p,$type,$day);}catch(HttpError $e){$blocked=true;}
    if(!$blocked)throw new RuntimeException('Total incorrecto aceptado: '.$type);
}
foreach(['Contacto','CdgSIISucur'] as $k){
    $p=$base;unset($p['dte']['Encabezado'][$k==='Contacto'?'Receptor':'Emisor'][$k]);
    $blocked=false;try{dteLabValidatePayload($p,33,$day);}catch(HttpError $e){$blocked=true;}
    if(!$blocked)throw new RuntimeException('Campo requerido omitido: '.$k);
}
putenv('TITO_OPENFACTURA_DEV_FIXTURE_99999='.json_encode($f,JSON_THROW_ON_ERROR));
putenv('TITO_OPENFACTURA_DEV_EMIT_99999=0');putenv('TITO_OPENFACTURA_DEV_KEY_99999');
if(dteSandboxFixture(99999,$day,true)!==$base||dteLabEnabled(99999,33))throw new RuntimeException('Vista previa debe permanecer separada del envío.');
$blocked=false;try{dteSandboxFixture(99999,$day);}catch(HttpError $e){$blocked=true;}
if(!$blocked)throw new RuntimeException('Envío antiguo sin autorización.');
echo "OK prevalidaciones locales DTE\n";
