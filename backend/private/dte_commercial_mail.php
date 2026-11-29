<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteCommercialMailReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_commercial_mail'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteCommercialMailEnabled(int $biz):bool{
    // Independent release gate. Verify actual transport, recipients and provider PDFs before activation.
    return false;
}
function dteCommercialMailDocument(PDO $db,int $biz,int $type,string $folio):array{
    $profile=dteProfile($db,$biz);$rut=titoCommercialRut($profile['tax_id']??null);
    if(!$rut)fail('Configura el emisor de la empresa.',409);
    if(in_array($type,[33,34,39,41],true)){
        if(!dteCommercialReconciliationReady($db))fail('Instala SQL 062.',503);
        $sql="SELECT a.*,r.xml_bytes,r.xml_sha256,r.byte_size FROM dte_commercial_attempts a JOIN dte_commercial_reconciliations r ON r.business_id=a.business_id AND r.attempt_id=a.id WHERE a.business_id=? AND a.issuer_rut=? AND a.folio=? AND a.document_type=?";
        $p=[$biz,$rut,$folio,$type];
    }elseif($type===61){
        if(!dteNcReconciliationReady($db))fail('Instala SQL 065.',503);
        $sql="SELECT a.*,o.sale_id,r.xml_bytes,r.xml_sha256,r.byte_size FROM dte_nc_attempts a JOIN dte_nc_reconciliations r ON r.business_id=a.business_id AND r.attempt_id=a.id JOIN dte_original_documents o ON o.business_id=a.business_id AND o.id=a.original_id WHERE a.business_id=? AND a.issuer_rut=? AND a.folio=?";
        $p=[$biz,$rut,$folio];
    }elseif($type===56){
        if(!dteNdReconciliationReady($db))fail('Instala SQL 068.',503);
        $sql="SELECT a.*,o.sale_id,r.xml_bytes,r.xml_sha256,r.byte_size FROM dte_nd_attempts a JOIN dte_nd_reconciliations r ON r.business_id=a.business_id AND r.attempt_id=a.id JOIN dte_original_documents o ON o.business_id=a.business_id AND o.id=a.original_id WHERE a.business_id=? AND a.issuer_rut=? AND a.folio=?";
        $p=[$biz,$rut,$folio];
    }else{
        if($type!==52||!dteGuideReconciliationReady($db))fail('Instala SQL 070.',503);
        $sql="SELECT a.*,g.sale_id,r.xml_bytes,r.xml_sha256,r.byte_size FROM dte_guide_attempts a JOIN dte_guide_reconciliations r ON r.business_id=a.business_id AND r.attempt_id=a.id JOIN dte_dispatch_guide_drafts g ON g.business_id=a.business_id AND g.id=a.draft_id AND g.dispatch_id=a.dispatch_id WHERE a.business_id=? AND a.issuer_rut=? AND a.folio=?";
        $p=[$biz,$rut,$folio];
    }
    $a=dteOne($db,$sql,$p);
    if(!$a||$a['status']!=='provider_confirmed'||!$a['provider_token'])fail('Solo se envían documentos conciliados y vinculados a esta empresa.',409);
    $xml=$a['xml_bytes'];if(!is_string($xml)||strlen($xml)!==(int)$a['byte_size']||strlen($xml)<1||strlen($xml)>2097152||!hash_equals($a['xml_sha256'],hash('sha256',$xml))||!hash_equals($a['payload_sha256'],hash('sha256',$a['payload_json'])))fail('Evidencia histórica inconsistente.',409);
    $payload=json_decode($a['payload_json'],true,64,JSON_THROW_ON_ERROR);$h=$payload['dte']['Encabezado'];
    $recipient=titoCommercialRut($h['Receptor']['RUTRecep']??null);
    if(!$recipient||$recipient==='66666666-6'||($h['IdDoc']['TipoDTE']??null)!==$type||titoCommercialRut($h['Emisor']['RUTEmisor']??null)!==$rut)fail('Receptor o documento no admite envío automático.',409);
    dteReconcileXml($xml,$a+['document_type'=>$type,'recipient_rut'=>$recipient],$payload);
    if($type===52)dteGuideReconcileTransport($xml,$payload);
    $s=dteOne($db,'SELECT s.client_rut_snapshot,c.rut,c.billing_email FROM sales s JOIN habitual_clients c ON c.business_id=s.business_id AND c.id=s.client_id WHERE s.business_id=? AND s.id=?',[$biz,$a['sale_id']]);
    if(!$s||titoCommercialRut($s['client_rut_snapshot'])!==$recipient||titoCommercialRut($s['rut'])!==$recipient)fail('Cliente histórico no coincide con receptor del DTE.',409);
    $to=dteMailAddress($s['billing_email']);
    // If the historical document includes a contact address, do not silently redirect.
    $historic=$h['Receptor']['Contacto']??null;
    if($historic!==null&&(!is_string($historic)||strcasecmp($historic,$to)!==0))fail('El correo histórico difiere de la ficha actual. Requiere revisión administrativa.',409);
    return ['sale_id'=>(int)$a['sale_id'],'issuer_rut'=>$rut,'recipient_rut'=>$recipient,'recipient'=>$to,'document_type'=>$type,'folio'=>$folio,'xml'=>$xml,'xml_sha256'=>$a['xml_sha256'],'payload_sha256'=>$a['payload_sha256']];
}
function dteCommercialMailSender(int $biz):string{
    return dteMailAddress(getenv('TITO_DTE_COMMERCIAL_MAIL_FROM_'.$biz));
}
function dteCommercialMailHistory(PDO $db,int $biz,string $rut,int $type,string $folio):?array{
    return dteOne($db,'SELECT id,sale_id,sender,recipient,status,message_id,pdf_sha256,xml_sha256,created_at,finished_at FROM dte_commercial_mail WHERE business_id=? AND issuer_rut=? AND document_type=? AND folio=?',[$biz,$rut,$type,$folio]);
}
function dteCommercialMailPreview(array $d,string $sender,string $pdf):array{
    $p=['environment'=>'production','sale_id'=>$d['sale_id'],'issuer_rut'=>$d['issuer_rut'],'recipient_rut'=>$d['recipient_rut'],'document_type'=>$d['document_type'],'folio'=>$d['folio'],'sender'=>$sender,'recipient'=>$d['recipient'],'pdf_sha256'=>hash('sha256',$pdf),'xml_sha256'=>$d['xml_sha256'],'payload_sha256'=>$d['payload_sha256']];
    return $p+['preview_hash'=>dteSandboxHash($p)];
}
function dteCommercialMailPdf(PDO $db,int $biz,array $d):string{
    [$rut,$key]=dteLookupIdentity($db,$biz,'production');
    if($rut!==$d['issuer_rut'])fail('Organización no coincide.',409);
    $xml=dteCommercialFileFetch($rut,$d['document_type'],$d['folio'],'xml',$key);
    if(!hash_equals($d['xml_sha256'],hash('sha256',$xml)))fail('XML actual difiere de la evidencia conciliada.',409);
    $pdf=dteCommercialFileFetch($rut,$d['document_type'],$d['folio'],'pdf',$key);dteSandboxPdfCheck($pdf);return $pdf;
}
function dteCommercialMailMime(array $p,string $pdf,string $xml,string $uuid):array{
    $from=dteMailAddress($p['sender']);$to=dteMailAddress($p['recipient']);
    $boundary='tito-dte-'.bin2hex(random_bytes(24));$domain=substr(strrchr($from,'@'),1);$messageId='<tito-dte-'.$uuid.'@'.$domain.'>';
    $subject='Documento tributario '.$p['document_type'].' - folio '.$p['folio'];
    $body="--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 7bit\r\n\r\nEstimado cliente:\r\nAdjuntamos su documento tributario en PDF y XML.\r\nSaludos.\r\n";
    foreach(['pdf'=>$pdf,'xml'=>$xml] as $kind=>$bytes){
        if(strlen($bytes)<1||strlen($bytes)>2097152||!hash_equals($p[$kind.'_sha256'],hash('sha256',$bytes)))fail('Adjunto inconsistente.',409);
        $name='DTE_'.$p['issuer_rut'].'_'.$p['document_type'].'_'.$p['folio'].'.'.$kind;
        $body.="--$boundary\r\nContent-Type: ".($kind==='pdf'?'application/pdf':'application/xml')."; name=\"$name\"\r\nContent-Disposition: attachment; filename=\"$name\"\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($bytes),76,"\r\n");
    }
    $body.="--$boundary--\r\n";return ['to'=>$to,'subject'=>$subject,'body'=>$body,'message_id'=>$messageId,'headers'=>['From'=>$from,'MIME-Version'=>'1.0','Content-Type'=>'multipart/mixed; boundary="'.$boundary.'"','Message-ID'=>$messageId,'Auto-Submitted'=>'auto-generated']];
}
function registerDteCommercialMailRoutes(RouteCollectorProxy $group):void{
    $root='/dte/commercial-mail/{type:[0-9]+}/{folio:[0-9]+}';
    $group->get($root,static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$i=dteLookupInput($args);
        if(!dteCommercialMailReady($db))return respond($response,['ready'=>false,'enabled'=>false]);
        $d=dteCommercialMailDocument($db,$biz,$i['type'],$i['folio']);
        $record=dteCommercialMailHistory($db,$biz,$d['issuer_rut'],$i['type'],$i['folio']);
        return respond($response->withHeader('Cache-Control','no-store'),['ready'=>true,'enabled'=>dteCommercialMailEnabled($biz),'sender_configured'=>is_string(getenv('TITO_DTE_COMMERCIAL_MAIL_FROM_'.$biz))&&getenv('TITO_DTE_COMMERCIAL_MAIL_FROM_'.$biz)!=='','recipient'=>$d['recipient'],'record'=>$record]);
    });
    $group->post($root.'/preview',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$i=dteLookupInput($args);
        if(requestBody($request)!==[])fail('Sin destinatarios o adjuntos externos.',422);
        if(!dteCommercialMailReady($db))fail('Instala SQL 071.',503);
        $d=dteCommercialMailDocument($db,$biz,$i['type'],$i['folio']);
        if(dteCommercialMailHistory($db,$biz,$d['issuer_rut'],$i['type'],$i['folio']))fail('Ya existe registro de correo; consulta historial.',409);
        $sender=dteCommercialMailSender($biz);$pdf=dteCommercialMailPdf($db,$biz,$d);
        return respond($response->withHeader('Cache-Control','no-store'),dteCommercialMailPreview($d,$sender,$pdf)+['enabled'=>dteCommercialMailEnabled($biz)]);
    });
    $group->post($root.'/send',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$actor=(int)$u['id'];$db=db();$i=dteLookupInput($args);$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','preview_hash','confirmed_recipient'])||($b['confirmed_recipient']??false)!==true)fail('Confirma destinatario y archivos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$sha=$b['preview_hash']??null;
        if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha))fail('Prepara el correo primero.',422);
        if(!dteCommercialMailReady($db))fail('Instala SQL 071.',503);
        if(!dteCommercialMailEnabled($biz)||!function_exists('mail'))fail('Correo comercial deshabilitado. No se realizó envío.',503);
        $d=dteCommercialMailDocument($db,$biz,$i['type'],$i['folio']);$sender=dteCommercialMailSender($biz);$pdf=dteCommercialMailPdf($db,$biz,$d);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $current=dteCommercialMailDocument($db,$biz,$i['type'],$i['folio']);$p=dteCommercialMailPreview($current,dteCommercialMailSender($biz),$pdf);
            if(!hash_equals($sha,$p['preview_hash'])||$d['xml_sha256']!==$current['xml_sha256']||$sender!==$p['sender'])fail('Destinatario o adjuntos cambiaron.',409);
            $hash=dteSandboxHash([$actor,$i,$sha]);$old=dteOne($db,'SELECT id,status,payload_hash FROM dte_commercial_mail WHERE business_id=? AND request_id=?',[$biz,$rid]);
            if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'mail_id'=>(int)$old['id'],'status'=>$old['status'],'reused'=>true]);}
            if(dteCommercialMailHistory($db,$biz,$p['issuer_rut'],$i['type'],$i['folio']))fail('Ya existe registro de envío. No reenviar.',409);
            $m=dteCommercialMailMime($p,$pdf,$current['xml'],$rid);
            $s=$db->prepare('INSERT INTO dte_commercial_mail(business_id,sale_id,document_type,issuer_rut,folio,actor_id,request_id,payload_hash,sender,recipient,pdf_sha256,xml_sha256,message_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$p['sale_id'],$i['type'],$p['issuer_rut'],$i['folio'],$actor,$rid,$hash,$p['sender'],$p['recipient'],$p['pdf_sha256'],$p['xml_sha256'],$m['message_id']]);$id=(int)$db->lastInsertId();$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        $status='uncertain';try{if(@mail($m['to'],$m['subject'],$m['body'],$m['headers']))$status='submitted';}catch(Throwable $e){}
        $s=$db->prepare("UPDATE dte_commercial_mail SET status=?,finished_at=UTC_TIMESTAMP() WHERE business_id=? AND id=? AND status='reserved'");$s->execute([$status,$biz,$id]);
        if($s->rowCount()!==1)fail('Resultado incierto; consulta historial, no reenviar.',409);
        return respond($response,['ok'=>true,'mail_id'=>$id,'status'=>$status],201);
    });
}
