<?php
declare(strict_types=1);
require __DIR__.'/../../scripts/openfactura/sandbox.php';
function actionsCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function actionsReject(callable $call):void{try{$call();}catch(Throwable){return;}throw new RuntimeException('Expected rejection.');}
function actionsXml(array $payload,int $folio):string{
    $p=$payload['dte'];$p['Encabezado']['IdDoc']['Folio']=$folio;
    $doc=new DOMDocument('1.0','UTF-8');$root=$doc->createElement('DTE');$doc->appendChild($root);$node=$doc->createElement('Documento');$root->appendChild($node);
    $add=static function(DOMElement $parent,string $key,mixed $value)use(&$add,$doc):void{
        if(is_array($value)&&array_is_list($value)){foreach($value as $v)$add($parent,$key,$v);return;}
        $el=$doc->createElement($key);$parent->appendChild($el);
        if(is_array($value))foreach($value as $k=>$v)$add($el,$k,$v);else $el->appendChild($doc->createTextNode((string)$value));
    };
    foreach($p as $k=>$v)$add($node,$k,$v);return $doc->saveXML();
}
$fixture=['test_only'=>true,'issuer'=>['rut'=>'76795561-8','name'=>'EMISOR DEMO','activity'=>'COMERCIO','activity_code'=>'479100','address'=>'CALLE DEMO','commune'=>'Curico','branch_code'=>'81303347'],'recipient'=>['rut'=>'76430498-5','name'=>'RECEPTOR DEMO','activity'=>'COMERCIO','address'=>'CALLE DEMO','commune'=>'Curico','contact'=>'CONTACTO PRUEBA'],'transport'=>['test_only'=>true,'carrier_rut'=>'76430498-5','driver_rut'=>'76430498-5','driver_name'=>'CONDUCTOR DEMO','vehicle_plate'=>'ABCD12']];
$fixture=ofActionsFixture(dteSandboxJson($fixture));
[$demoKey,$demoFixture]=ofActionsCredentials('public_demo','','');
actionsCheck($demoKey!==''&&$demoFixture['issuer']['rut']==='76795561-8'&&$demoFixture['test_only']===true,'Published demo profile must validate');
actionsReject(fn()=>ofActionsCredentials('private','',''));actionsReject(fn()=>ofActionsCredentials('auto','',''));
$context=['event'=>'workflow_dispatch','ref'=>'refs/heads/main','run_id'=>'123','attempt'=>'1','repository'=>'qa/example'];
$key='QA-LOCAL-NOT-A-CREDENTIAL';
function actionsHarness(array $context,array $fixture,string $scenario='ok',array $initial=[]):array{
    $calls=new ArrayObject();$snapshots=new ArrayObject();$documents=new ArrayObject($initial);$pdfReads=[];
    $checkpoint=static function(array $s)use($snapshots):void{$snapshots[]=unserialize(serialize($s));};
    $http=static function(string $method,string $path,string $key,?string $body,?string $rid)use($calls,$snapshots,$documents,$fixture,$scenario,&$pdfReads):array{
        ofActionsPath($path,$method);$calls[]=[$method,$path];
        if($path==='/v2/dte/organization')return $scenario==='unauthorized'?[401,'{}']:[200,json_encode(['rut'=>$scenario==='wrong_org'?$fixture['recipient']['rut']:$fixture['issuer']['rut']])];
        if($method==='POST'){
            $last=$snapshots[count($snapshots)-1]??[];$records=$last['cases']??[];actionsCheck($records!==[]&&$records[array_key_last($records)]['status']==='reserved','Journal must exist before POST');
            if($scenario==='timeout')throw new RuntimeException('DO_NOT_PRINT_PROVIDER_SECRET');
            if($scenario==='uncertain')return [200,'{"FOLIO":99}'];
            if($scenario==='429')return [429,'{}'];
            if($scenario==='redirect')return [302,'{"TOKEN":"DO_NOT_PRINT_PROVIDER_SECRET","FOLIO":99}'];
            $folio=100+count($documents);$documents[$folio]=json_decode($body,true,32,JSON_THROW_ON_ERROR);
            return [200,json_encode(['TOKEN'=>'DO_NOT_PRINT_PROVIDER_SECRET','FOLIO'=>$folio])];
        }
        preg_match('#/(\d+)/(xml|pdf)$#D',$path,$m);$folio=(int)$m[1];$kind=$m[2];
        if($scenario==='missing_file')return [404,'{}'];
        if($kind==='pdf'&&$scenario==='pdf_always_pending')return [404,'{}'];
        if($kind==='pdf'&&$scenario==='pdf_pending'&&($pdfReads[$folio]??0)===0){$pdfReads[$folio]=1;return [404,'{}'];}
        $xml=actionsXml($documents[$folio],$folio);
        if($scenario==='bad_xml')$xml=str_replace('<MntTotal>1190</MntTotal>','<MntTotal>1191</MntTotal>',$xml);
        $bytes=$kind==='xml'?$xml:"%PDF-1.4\nQA ONLY\n%%EOF";
        return [200,json_encode([$kind=>base64_encode($bytes)])];
    };
    return [new OpenFacturaActionsRunner($http,$checkpoint,$context,static function(int $seconds):void{}),$calls,$snapshots,$documents];
}
foreach([['event'=>'pull_request'],['ref'=>'refs/heads/feature'],['attempt'=>'2']] as $bad)actionsReject(fn()=>ofActionsContext(array_replace($context,$bad),'emit','EMITIR SOLO SANDBOX'));
actionsReject(fn()=>ofActionsContext($context,'emit',''));actionsReject(fn()=>ofActionsFixture('{}'));actionsReject(fn()=>ofActionsFixture(dteSandboxJson(array_replace($fixture,['test_only'=>false]))));
foreach([['POST','https://api.haulmer.com/v2/dte/document'],['GET','/v2/dte/document/issued'],['GET','/v2/dte/document/123-4/33/1/pdf?redirect=x'],['DELETE','/v2/dte/organization']] as [$method,$path])actionsReject(fn()=>ofActionsPath($path,$method));
[$r,$calls]=actionsHarness($context,$fixture);$r->run('connection','invoice',$fixture,$key,$context,'');actionsCheck(count($calls)===1&&$r->report['outcome']==='passed'&&$r->state['cases']===[],'Connection must not emit');
foreach(['unauthorized','wrong_org'] as $scenario){[$r,$calls]=actionsHarness($context,$fixture,$scenario);actionsReject(fn()=>$r->run('emit','invoice',$fixture,$key,$context,'EMITIR SOLO SANDBOX'));actionsCheck(count($calls)===1,'Bad organization must not emit');}
[$r,$calls]=actionsHarness($context,$fixture);$bad=$fixture;unset($bad['transport']);actionsReject(fn()=>$r->run('emit','suite',$bad,$key,$context,'EMITIR SOLO SANDBOX'));actionsCheck(count($calls)===0,'Validate all cases before first request');
[$r,$calls,$snapshots,$documents]=actionsHarness($context,$fixture);$r->run('emit','suite',$fixture,$key,$context,'EMITIR SOLO SANDBOX');
actionsCheck($r->report['outcome']==='passed'&&count($r->state['cases'])===6&&count($calls)===19,'Six documents plus one probe and two files each');
foreach($r->state['cases'] as $record)actionsCheck($record['status']==='files_validated'&&count($record['files'])===2,'Every document must reconcile both files');
$state=$r->state;
foreach([2=>30,3=>60] as $index=>$days){$id=$state['cases'][$index]['payload']['dte']['Encabezado']['IdDoc'];actionsCheck($id['FmaPago']===2&&$id['FchVenc']===(new DateTimeImmutable($id['FchEmis']))->modify('+'.$days.' days')->format('Y-m-d'),'Credit term mismatch');}
$ref=$state['cases'][5]['payload']['dte']['Referencia'][0];actionsCheck($ref['TpoDocRef']==='33'&&(int)$ref['FolioRef']===$state['cases'][0]['folio'],'NC must reference its confirmed invoice');
actionsCheck(!str_contains(dteSandboxJson($state).dteSandboxJson($r->report),'DO_NOT_PRINT_PROVIDER_SECRET')&&!str_contains(dteSandboxJson($state),$key),'Journal/report must not store key/token');
$recoverContext=array_replace($context,['run_id'=>'124']);[$r,$calls]=actionsHarness($recoverContext,$fixture,'ok',$documents->getArrayCopy());$r->run('recover','invoice',$fixture,$key,$recoverContext,'',$state,'123');
actionsCheck($r->report['outcome']==='passed'&&count($calls)===13&&!in_array('POST',array_column($calls->getArrayCopy(),0)),'Recovery is GET-only');
foreach(['timeout','uncertain','429','redirect','bad_xml','missing_file'] as $scenario){
    [$r,$calls]=actionsHarness($context,$fixture,$scenario);actionsReject(fn()=>$r->run('emit','suite',$fixture,$key,$context,'EMITIR SOLO SANDBOX'));
    actionsCheck(count(array_filter($calls->getArrayCopy(),fn($c)=>$c[0]==='POST'))===1,'Failure must stop without retry or further issue');
    actionsCheck(count($r->state['cases'])===1&&$r->report['outcome']==='failed','Failure keeps original journal');
    actionsCheck(!str_contains(dteSandboxJson($r->report).dteSandboxJson($r->state),'DO_NOT_PRINT_PROVIDER_SECRET'),'Exception must be sanitized');
}
// Continue exactly the unfinished cases, retaining the original invoice/NC reference.
$prefix=$state;$prefix['cases']=[$state['cases'][0]];
$initial=[$prefix['cases'][0]['folio']=>$prefix['cases'][0]['payload']];
[$r,$calls]=actionsHarness($recoverContext,$fixture,'ok',$initial);
$r->run('continue','suite',$fixture,$key,$recoverContext,'EMITIR SOLO SANDBOX',$prefix,'123');
actionsCheck($r->report['outcome']==='passed'&&count($r->state['cases'])===6,'Continue completes suite');
actionsCheck(count(array_filter($calls->getArrayCopy(),fn($c)=>$c[0]==='POST'))===5,'Continue never re-emits the original invoice');
actionsCheck($r->state['cases'][0]['folio']===$prefix['cases'][0]['folio']&&(int)$r->state['cases'][5]['payload']['dte']['Referencia'][0]['FolioRef']===$prefix['cases'][0]['folio'],'Original folio and NC link retained');
[$r,$calls]=actionsHarness($recoverContext,$fixture,'ok',$documents->getArrayCopy());
$r->run('continue','suite',$fixture,$key,$recoverContext,'EMITIR SOLO SANDBOX',$state,'123');
actionsCheck(count(array_filter($calls->getArrayCopy(),fn($c)=>$c[0]==='POST'))===0,'Complete suite cannot re-emit');
$wrongPrefix=$state;$wrongPrefix['cases']=[$state['cases'][1]];
[$r,$calls]=actionsHarness($recoverContext,$fixture);actionsReject(fn()=>$r->run('continue','suite',$fixture,$key,$recoverContext,'EMITIR SOLO SANDBOX',$wrongPrefix,'123'));
actionsCheck(count($calls)===0,'Invalid suite prefix rejected before provider');
actionsReject(fn()=>ofActionsContext(array_replace($context,['attempt'=>'2']),'continue','EMITIR SOLO SANDBOX'));
actionsReject(fn()=>ofActionsContext($context,'continue',''));
[$r,$calls]=actionsHarness($context,$fixture,'pdf_pending');$r->run('emit','invoice',$fixture,$key,$context,'EMITIR SOLO SANDBOX');
actionsCheck($r->report['outcome']==='passed'&&count($calls)===5&&count($r->state['cases'][0]['file_attempts']['pdf'])===2,'Delayed PDF retries GET only');
[$r,$calls]=actionsHarness($context,$fixture,'pdf_always_pending');actionsReject(fn()=>$r->run('emit','invoice',$fixture,$key,$context,'EMITIR SOLO SANDBOX'));
actionsCheck(count($r->state['cases'][0]['file_attempts']['pdf'])===3&&count(array_filter($calls->getArrayCopy(),fn($c)=>$c[0]==='POST'))===1,'PDF retries bounded; emission remains unique');
// Independent work excludes the blocked receipt entirely; reuse only the known invoice.
[$r,$calls]=actionsHarness($recoverContext,$fixture,'ok',$initial);
$r->run('independent','suite',$fixture,$key,$recoverContext,'EMITIR SOLO SANDBOX',$prefix,'123');
actionsCheck($r->report['outcome']==='passed'&&array_column($r->state['cases'],'name')===['invoice','credit30','credit60','guide','credit_note'],'Independent cases exclude receipt');
actionsCheck(count(array_filter($calls->getArrayCopy(),fn($c)=>$c[0]==='POST'))===4,'Only four unattempted cases emitted');
foreach($r->state['cases'] as $rec)actionsCheck($rec['payload']['dte']['Encabezado']['IdDoc']['TipoDTE']!==39,'No blocked boleta emission in independent mode');
[$r,$calls]=actionsHarness($recoverContext,$fixture);actionsReject(fn()=>$r->run('independent','suite',$fixture,$key,$recoverContext,'EMITIR SOLO SANDBOX',$wrongPrefix,'123'));
actionsCheck(count($calls)===0,'Independent mode cannot import unrelated receipt source');
$corrupt=$state;$corrupt['cases'][0]['payload_sha256']='invalid';actionsReject(fn()=>ofActionsValidateState($corrupt,'qa/example','123'));
actionsReject(fn()=>ofActionsValidateState($state,'other/repo','123'));actionsReject(fn()=>ofActionsValidateState($state,'qa/example','999'));
$uncertain=$state;$uncertain['cases'][0]['status']='uncertain';$uncertain['cases'][0]['folio']=null;
[$r,$calls]=actionsHarness($recoverContext,$fixture);actionsReject(fn()=>$r->run('recover','invoice',$fixture,$key,$recoverContext,'',$uncertain,'123'));
actionsCheck(count(array_filter($calls->getArrayCopy(),fn($c)=>$c[0]==='POST'))===0,'Uncertain recovery never re-emits');
echo "OK: OpenFactura Actions manual/main guards, six cases, 30/60 terms, XML/PDF, journal, GET-only recovery, stop-on-uncertainty and no secret leakage (local fake transport only)\n";
