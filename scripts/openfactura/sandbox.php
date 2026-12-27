<?php
declare(strict_types=1);
// CLI-only test harness. No application configuration, network keys or sales DB is loaded.
foreach(['bootstrap','habitual_credit','dte','dte_provider_preview','dte_sandbox','dte_lab','dte_sandbox_files','dte_commercial_files','dte_commercial_reconciliation','dte_guide_reconciliation','dte_lookup'] as $module)require_once __DIR__.'/../../backend/private/'.$module.'.php';

final class OpenFacturaActionsError extends RuntimeException {}
function ofActionsGuard(bool $ok,string $code):void{if(!$ok)throw new OpenFacturaActionsError($code);}
function ofActionsContext(array $context,string $mode,string $confirmation):void{
    ofActionsGuard(in_array($mode,['connection','emit','recover','continue','independent'],true),'invalid_mode');
    ofActionsGuard(($context['event']??'')==='workflow_dispatch'&&($context['ref']??'')==='refs/heads/main','manual_main_only');
    ofActionsGuard(preg_match('/^[1-9][0-9]{0,15}$/D',(string)($context['run_id']??''))===1,'invalid_run');
    if(in_array($mode,['emit','continue','independent'],true))ofActionsGuard(($context['attempt']??'')==='1'&&$confirmation==='EMITIR SOLO SANDBOX','emission_confirmation_or_rerun_blocked');
}
function ofActionsFixture(string $raw):array{
    ofActionsGuard(strlen($raw)>0&&strlen($raw)<=8192,'missing_or_large_fixture');
    try{$f=json_decode($raw,true,16,JSON_THROW_ON_ERROR);}catch(Throwable){throw new OpenFacturaActionsError('invalid_fixture_json');}
    ofActionsGuard(is_array($f)&&($f['test_only']??null)===true&&!array_diff(array_keys($f),['test_only','issuer','recipient','transport']),'test_fixture_required');
    // Reuse application validators; never normalize or infer real customer data.
    dteLabValidatePayload(dteSandboxFixturePayload($f,'2026-12-22'),33,'2026-12-22');
    return $f;
}
function ofActionsCredentials(string $profile,string $privateKey,string $privateFixture):array{
    ofActionsGuard(in_array($profile,['private','public_demo'],true),'invalid_credential_profile');
    if($profile==='private')return [$privateKey,ofActionsFixture($privateFixture)];
    // Explicit opt-in to the provider's published development account, never a missing-secret fallback.
    $demo=json_decode(file_get_contents(__DIR__.'/public-demo.json'),true,16,JSON_THROW_ON_ERROR);
    ofActionsGuard(($demo['source']??'')==='https://docsapi-openfactura.haulmer.com/'&&is_string($demo['public_documentation_key']??null),'invalid_public_demo_source');
    return [$demo['public_documentation_key'],ofActionsFixture(dteSandboxJson($demo['fixture']))];
}
function ofActionsDatabase():PDO{
    // Local in-memory lab reference only; no credentials, MariaDB or migrations.
    $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec('CREATE TABLE dte_lab_attempts(id INTEGER PRIMARY KEY,business_id INTEGER,payload_json TEXT,payload_sha256 TEXT,sandbox_rut TEXT,document_type INTEGER,issue_on TEXT,status TEXT,folio INTEGER,xml_bytes BLOB,xml_sha256 TEXT)');
    return $db;
}
function ofActionsPayload(PDO $db,array $fixture,string $case,string $day,string $uuid):array{
    $map=['invoice'=>33,'receipt'=>39,'credit30'=>33,'credit60'=>33,'guide'=>52,'credit_note'=>61];
    ofActionsGuard(isset($map[$case]),'invalid_case');
    $biz=900001; // Private namespace in this short-lived CLI process, not an application business.
    putenv('TITO_OPENFACTURA_DEV_FIXTURE_'.$biz.'='.dteSandboxJson($fixture));
    putenv('TITO_OPENFACTURA_DEV_LAB_TRANSPORT_'.$biz.'='.dteSandboxJson($fixture['transport']??[]));
    try{$p=dteLabPayload($db,$biz,$map[$case],$uuid,$case==='credit_note'?1:null,$day);}
    finally{putenv('TITO_OPENFACTURA_DEV_FIXTURE_'.$biz);putenv('TITO_OPENFACTURA_DEV_LAB_TRANSPORT_'.$biz);}
    if(in_array($case,['credit30','credit60'],true)){
        $days=$case==='credit30'?30:60;$due=(new DateTimeImmutable($day,new DateTimeZone('America/Santiago')))->modify('+'.$days.' days')->format('Y-m-d');
        $total=$p['dte']['Encabezado']['Totales']['MntTotal'];
        $payment=['commercial_method'=>'otro','credit_account_id'=>1,'due_date'=>$due,'credit_reference'=>['account_id'=>1,'mode'=>'CLP_FIXED','original_total_clp'=>$total,'due_date'=>$due,'unpaid_at_preview'=>true]];
        $id=&$p['dte']['Encabezado']['IdDoc'];unset($id['FmaPago']);$id+=dteInvoicePayment($payment,$total,$day);unset($id);
    }
    dteLabValidatePayload($p,$map[$case],$day);return $p;
}
function ofActionsReference(PDO $db,array $record,string $xml):void{
    $h=$record['payload']['dte']['Encabezado'];
    $db->prepare('INSERT INTO dte_lab_attempts VALUES(1,900001,?,?,?,?,?,?,?,?,?)')->execute([
        dteSandboxJson($record['payload']),$record['payload_sha256'],$h['Emisor']['RUTEmisor'],33,$h['IdDoc']['FchEmis'],'provider_confirmed',$record['folio'],$xml,hash('sha256',$xml)
    ]);
}
function ofActionsPath(string $path,string $method):void{
    $valid=$method==='POST'?$path==='/v2/dte/document':($method==='GET'&&($path==='/v2/dte/organization'||preg_match('#^/v2/dte/document/[0-9]+-[0-9K]/(?:33|39|52|61)/[1-9][0-9]{0,9}/(?:xml|pdf)$#D',$path)));
    ofActionsGuard((bool)$valid,'sandbox_route_rejected');
}
final class OpenFacturaActionsHttp {
    public function request(string $method,string $path,string $key,?string $body=null,?string $requestId=null):array{
        ofActionsPath($path,$method);
        ofActionsGuard($key!==''&&strlen($key)<=512&&!preg_match('/[\x00-\x20\x7f]/',$key),'invalid_api_key');
        if($method==='POST')ofActionsGuard(is_string($requestId)&&preg_match('/^[a-f0-9-]{36}$/D',$requestId)===1,'invalid_request_id');
        // Stay below the documented query limits. No automatic retry, even on 429/timeout.
        usleep(700000);
        $ch=curl_init('https://dev-api.haulmer.com'.$path);$raw='';
        $headers=['Accept: application/json','apikey: '.$key];
        if($method==='POST'){$headers[]='Content-Type: application/json';$headers[]='Idempotency-Key: '.$requestId;}
        curl_setopt_array($ch,[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>3000000)return 0;$raw.=$chunk;return strlen($chunk);}]);
        if($body!==null)curl_setopt($ch,CURLOPT_POSTFIELDS,$body);
        $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        return [$http,$ok===false?null:$raw];
    }
}
function ofActionsCheckXml(string $xml,array $record):void{
    $h=$record['payload']['dte']['Encabezado'];
    dteReconcileXml($xml,['issuer_rut'=>$h['Emisor']['RUTEmisor'],'recipient_rut'=>$h['Receptor']['RUTRecep'],'document_type'=>$h['IdDoc']['TipoDTE'],'folio'=>$record['folio'],'issue_on'=>$h['IdDoc']['FchEmis']],$record['payload']);
    if($h['IdDoc']['TipoDTE']===52)dteGuideReconcileTransport($xml,$record['payload']);
}
function ofActionsValidateState(array $s,string $repository,string $sourceRun):void{
    ofActionsGuard(($s['version']??null)===1&&($s['environment']??'')==='development'&&($s['host']??'')==='dev-api.haulmer.com'&&($s['repository']??'')===$repository&&($s['run_id']??'')===$sourceRun,'untrusted_recovery_state');
    ofActionsGuard(is_array($s['cases']??null)&&count($s['cases'])>=1&&count($s['cases'])<=6,'invalid_recovery_cases');
    $seen=[];
    foreach($s['cases'] as $r){
        ofActionsGuard(is_array($r)&&isset($r['payload'],$r['payload_sha256'],$r['name'],$r['status'])&&!isset($seen[$r['name']]),'invalid_recovery_record');$seen[$r['name']]=true;
        ofActionsGuard(in_array($r['name'],['invoice','receipt','credit30','credit60','guide','credit_note'],true)&&hash_equals(dteSandboxHash($r['payload']),$r['payload_sha256']),'invalid_recovery_hash');
        $h=$r['payload']['dte']['Encabezado'];$day=$h['IdDoc']['FchEmis'];
        ofActionsGuard(is_string($day)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day)===1,'invalid_recovery_date');
        dteLabValidatePayload($r['payload'],$h['IdDoc']['TipoDTE'],$day);
        ofActionsGuard(in_array($r['status'],['reserved','uncertain','provider_confirmed','files_validated'],true),'invalid_recovery_status');
        if(in_array($r['status'],['provider_confirmed','files_validated'],true))ofActionsGuard(is_int($r['folio']??null)&&$r['folio']>0&&$r['folio']<=9999999999,'invalid_recovery_folio');
    }
}
final class OpenFacturaActionsRunner {
    public array $state;
    public array $report=['environment'=>'development','production_enabled'=>false,'sii_acceptance'=>'not_certified','connection'=>'not_checked','outcome'=>'not_started','cases'=>[]];
    public function __construct(private Closure $http,private Closure $checkpoint,array $context,private ?Closure $pause=null){
        $this->state=['version'=>1,'host'=>'dev-api.haulmer.com','environment'=>'development','repository'=>$context['repository'],'run_id'=>$context['run_id'],'cases'=>[]];
    }
    private function save():void{($this->checkpoint)($this->state);}
    private function files(array &$record,string $key):string{
        $h=$record['payload']['dte']['Encabezado'];$base='/v2/dte/document/'.$h['Emisor']['RUTEmisor'].'/'.$h['IdDoc']['TipoDTE'].'/'.$record['folio'].'/';$xml='';
        foreach(['xml','pdf'] as $kind){
            foreach([0,3,8] as $attempt=>$delay){
                if($delay>0){if($this->pause)($this->pause)($delay);else sleep($delay);}
                [$status,$raw]=($this->http)('GET',$base.$kind,$key,null,null);
                $record['file_attempts'][$kind][]=['http_status'=>$status];$this->save();
                // Only delayed PDF reads may be retried; emission POSTs are never retried.
                if($kind!=='pdf'||!in_array($status,[0,404,429,500,502,503,504],true)||$attempt===2)break;
            }
            ofActionsGuard($status>=200&&$status<300&&is_string($raw),'file_fetch_failed');
            $bytes=dteSandboxFileDecode($raw,$kind);
            if($kind==='xml'){ofActionsCheckXml($bytes,$record);$xml=$bytes;}else dteSandboxPdfCheck($bytes);
            $record['files'][$kind]=['sha256'=>hash('sha256',$bytes),'bytes'=>strlen($bytes)];$this->save();
        }
        $record['status']='files_validated';$this->save();return $xml;
    }
    public function run(string $mode,string $selection,array $fixture,string $key,array $context,string $confirmation,?array $recovery=null,string $sourceRun=''):void{
        try{
            ofActionsContext($context,$mode,$confirmation);
            ofActionsGuard($key!==''&&strlen($key)<=512&&!preg_match('/[\x00-\x20\x7f]/',$key),'missing_or_invalid_api_key');
            ofActionsGuard(in_array($selection,['suite','invoice','receipt','credit30','credit60','guide'],true),'invalid_case_selection');
            $day=(new DateTimeImmutable('now',new DateTimeZone('America/Santiago')))->format('Y-m-d');
            $db=ofActionsDatabase();$cases=$selection==='suite'?['invoice','receipt','credit30','credit60','guide','credit_note']:[$selection];
            if($mode==='independent'){ofActionsGuard($selection==='suite','independent_requires_suite');$cases=['invoice','credit30','credit60','guide','credit_note'];}
            // Validate every independent case before the first outbound request/POST.
            if(in_array($mode,['emit','continue','independent'],true))foreach($cases as $case)if($case!=='credit_note')ofActionsPayload($db,$fixture,$case,$day,dteSandboxUuid());
            if(in_array($mode,['recover','continue','independent'],true)){
                ofActionsGuard(is_array($recovery),'missing_recovery_state');ofActionsValidateState($recovery,$context['repository'],$sourceRun);
                $this->state['source_run_id']=$sourceRun;$this->state['cases']=$recovery['cases'];
                foreach($this->state['cases'] as $r){$h=$r['payload']['dte']['Encabezado'];ofActionsGuard($h['Emisor']['RUTEmisor']===titoCommercialRut($fixture['issuer']['rut'])&&$h['Receptor']['RUTRecep']===titoCommercialRut($fixture['recipient']['rut']),'recovery_fixture_mismatch');}
                if(in_array($mode,['continue','independent'],true)){
                    ofActionsGuard($selection==='suite'&&array_column($this->state['cases'],'name')===array_slice($cases,0,count($this->state['cases'])),'continuation_requires_suite_prefix');
                    foreach($this->state['cases'] as $r)ofActionsGuard(in_array($r['status'],['provider_confirmed','files_validated'],true),'uncertain_requires_provider_reconciliation_no_resend');
                }
            }
            [$status,$raw]=($this->http)('GET','/v2/dte/organization',$key,null,null);
            $org=is_string($raw)?json_decode($raw,true,16):null;
            ofActionsGuard($status===200&&is_array($org)&&!array_key_exists('error',$org),'organization_connection_failed');
            ofActionsGuard(titoCommercialRut($org['rut']??null)===titoCommercialRut($fixture['issuer']['rut']),'organization_issuer_mismatch');
            $this->report['connection']='confirmed';
            if($mode==='connection'){$this->report['outcome']='passed';return;}
            if(in_array($mode,['recover','continue','independent'],true)){
                foreach($this->state['cases'] as &$record){
                    ofActionsGuard(in_array($record['status'],['provider_confirmed','files_validated'],true),'uncertain_requires_provider_reconciliation_no_resend');
                    $xml=$this->files($record,$key);
                    if(in_array($mode,['continue','independent'],true)&&$record['name']==='invoice')ofActionsReference($db,$record,$xml);
                }unset($record);
            }
            $remaining=in_array($mode,['continue','independent'],true)?array_slice($cases,count($this->state['cases'])):$cases;
            if($mode!=='recover')foreach($remaining as $case){
                $uuid=dteSandboxUuid();$payload=ofActionsPayload($db,$fixture,$case,$day,$uuid);
                $this->state['cases'][]=['name'=>$case,'request_id'=>$uuid,'payload'=>$payload,'payload_sha256'=>dteSandboxHash($payload),'status'=>'reserved','folio'=>null,'files'=>[]];
                $index=count($this->state['cases'])-1;$record=&$this->state['cases'][$index];
                $this->save(); // Durable local journal BEFORE POST, exported even on normal failure.
                [$status,$raw]=($this->http)('POST','/v2/dte/document',$key,dteSandboxJson($payload),$uuid);
                $result=dteSandboxResult($status,$raw); // Never store/print raw response or provider token.
                $record['http_status']=$result['http_status'];$record['provider_code']=$result['provider_code'];$record['status']=$result['status'];$record['folio']=$result['sandbox_folio'];$this->save();
                ofActionsGuard($record['status']==='provider_confirmed','uncertain_requires_provider_reconciliation_no_resend');
                $xml=$this->files($record,$key);
                if($case==='invoice')ofActionsReference($db,$record,$xml);
                unset($record);
            }
            $this->report['outcome']='passed';
        }catch(Throwable $e){
            $this->report['outcome']='failed';
            // Only our fixed codes may reach logs; application/provider messages can carry identity data.
            $this->report['failure']=$e instanceof OpenFacturaActionsError?$e->getMessage():'local_contract_validation_failed';
            throw $e;
        }finally{
            $this->report['cases']=array_map(static fn($r)=>['case'=>$r['name'],'type'=>$r['payload']['dte']['Encabezado']['IdDoc']['TipoDTE'],'status'=>$r['status'],'folio'=>$r['folio'],'files'=>$r['files']??[]],$this->state['cases']);
            $this->save();
        }
    }
}
