<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteMailReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_sandbox_mail'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok&&dteSandboxFilesReady($db);
}
function dteMailAddress(mixed $v):string{
    if(!is_string($v)||strlen($v)>254||!preg_match('/^[A-Za-z0-9._+-]+@[A-Za-z0-9.-]+$/D',$v)||!filter_var($v,FILTER_VALIDATE_EMAIL))fail('Dirección de correo privada no válida.',503);
    return $v;
}
function dteMailConfig(int $biz):?array{
    if(getenv('TITO_DTE_TEST_MAIL_ENABLED_'.$biz)!=='1')return null;
    if(!function_exists('mail'))fail('Transporte local de correo no disponible.',503);
    return ['sender'=>dteMailAddress(getenv('TITO_DTE_TEST_MAIL_FROM_'.$biz)),'recipient'=>dteMailAddress(getenv('TITO_DTE_TEST_MAIL_TO_'.$biz))];
}
function dteMailMIME(array $cfg,int $id,int $folio,array $pdf,array $xml,string $uuid):array{
    $from=dteMailAddress($cfg['sender']);$to=dteMailAddress($cfg['recipient']);
    if($id<=0||$folio<=0||!preg_match('/^[a-f0-9-]{36}$/D',$uuid))fail('Identidad de correo inválida.',409);
    $boundary='tito-test-'.bin2hex(random_bytes(24));
    $domain=substr(strrchr($from,'@'),1);$messageId='<tito-test-'.$uuid.'@'.$domain.'>';
    $subject='[PRUEBA NO TRIBUTARIA] Tito DTE 33 - folio '.$folio;
    $body="--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 7bit\r\n\r\nMensaje de prueba de Tito Trazabilidad.\r\nLos archivos son del ambiente de desarrollo y no tienen uso tributario.\r\nNo corresponde a una venta ni a una solicitud de pago.\r\n";
    foreach(['pdf'=>$pdf,'xml'=>$xml] as $kind=>$f){
        $bytes=$f['content']??null;
        if(!is_string($bytes)||strlen($bytes)<1||strlen($bytes)>2097152||!hash_equals((string)($f['sha256']??''),hash('sha256',$bytes)))fail('Integridad de adjunto inválida.',409);
        $name='PRUEBA_NO_TRIBUTARIA_'.$id.'_33_'.$folio.'.'.$kind;
        $body.="--$boundary\r\nContent-Type: application/octet-stream; name=\"$name\"\r\nContent-Disposition: attachment; filename=\"$name\"\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($bytes),76,"\r\n");
    }
    $body.="--$boundary--\r\n";
    return ['to'=>$to,'subject'=>$subject,'body'=>$body,'message_id'=>$messageId,'headers'=>['From'=>$from,'MIME-Version'=>'1.0','Content-Type'=>'multipart/mixed; boundary="'.$boundary.'"','Message-ID'=>$messageId,'Auto-Submitted'=>'auto-generated']];
}
function dteMailExisting(PDO $db,int $biz,int $id):?array{
    return dteOne($db,'SELECT id,recipient,sender,status,created_at,finished_at,message_id,pdf_sha256,xml_sha256 FROM dte_sandbox_mail WHERE business_id=? AND attempt_id=?',[$biz,$id]);
}
function dteMailPreview(PDO $db,int $biz,int $id):array{
    $a=dteSandboxFileAttempt($db,$biz,$id);
    $cfg=dteMailConfig($biz);if(!$cfg)return ['configured'=>false,'ready'=>false];
    $pdf=dteSandboxStoredFile($db,$biz,$a,'pdf');$xml=dteSandboxStoredFile($db,$biz,$a,'xml');
    if(!$pdf||!$xml)return ['configured'=>true,'ready'=>false,'recipient'=>$cfg['recipient']];
    $p=['configured'=>true,'ready'=>true,'recipient'=>$cfg['recipient'],'sender'=>$cfg['sender'],'attempt_id'=>$id,'folio'=>(int)$a['sandbox_folio'],'pdf_sha256'=>$pdf['sha256'],'xml_sha256'=>$xml['sha256'],'origin_sha256'=>$a['payload_sha256']];
    return $p+['preview_hash'=>dteSandboxHash($p)];
}
function registerDteSandboxMailRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/sandbox/attempts/{id:[0-9]+}/mail',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$db=db();
        if(!dteMailReady($db))return respond($response,['enabled'=>false]);
        dteSandboxFileAttempt($db,$biz,$id);
        $existing=dteMailExisting($db,$biz,$id);
        return respond($response,['enabled'=>true,'environment'=>'development','production_enabled'=>false,'record'=>$existing,'preview'=>$existing?null:dteMailPreview($db,$biz,$id)]);
    });
    $group->post('/dte/sandbox/attempts/{id:[0-9]+}/mail',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','preview_hash','confirmed_test_only'])||($b['confirmed_test_only']??false)!==true)fail('Confirma envío exclusivamente de prueba.',422);
        $rid=titoCreditUuid($b['request_id']??null);$sha=$b['preview_hash']??null;
        if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha))fail('Consulta primero destinatario y adjuntos.',422);
        $hash=dteSandboxHash([$uid,$id,$sha]);$db=db();if(!dteMailReady($db))fail('Instala SQL 060.',503);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,attempt_id,payload_hash,status FROM dte_sandbox_mail WHERE business_id=? AND request_id=?',[$biz,$rid]);
            if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'mail_id'=>(int)$old['id'],'status'=>$old['status'],'reused'=>true]);}
            $attempt=dteSandboxFileAttempt($db,$biz,$id,true);
            if(dteMailExisting($db,$biz,$id))fail('Ya hay un envío registrado para este intento. Consulta el historial; no reenviar.',409);
            $p=dteMailPreview($db,$biz,$id);
            if(!$p['ready']||!hash_equals($sha,$p['preview_hash']))fail('Configuración o archivos cambiaron. Consulta nuevamente.',409);
            $cfg=dteMailConfig($biz);
            if(!$cfg||$cfg['sender']!==$p['sender']||$cfg['recipient']!==$p['recipient'])fail('Configuración cambió.',409);
            $pdf=dteSandboxStoredFile($db,$biz,$attempt,'pdf');$xml=dteSandboxStoredFile($db,$biz,$attempt,'xml');
            if(!$pdf||!$xml||!hash_equals($p['pdf_sha256'],$pdf['sha256'])||!hash_equals($p['xml_sha256'],$xml['sha256']))fail('Adjuntos cambiaron.',409);
            $m=dteMailMIME($cfg,$id,(int)$attempt['sandbox_folio'],$pdf,$xml,$rid);
            $s=$db->prepare('INSERT INTO dte_sandbox_mail(business_id,attempt_id,actor_id,request_id,payload_hash,sender,recipient,pdf_sha256,xml_sha256,message_id) VALUES(?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$id,$uid,$rid,$hash,$cfg['sender'],$cfg['recipient'],$pdf['sha256'],$xml['sha256'],$m['message_id']]);$mid=(int)$db->lastInsertId();$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        // Reserva persistente antes del efecto externo. No reintentos automáticos.
        $status='uncertain';
        try{if(@mail($m['to'],$m['subject'],$m['body'],$m['headers']))$status='submitted';}catch(Throwable $e){}
        $s=$db->prepare("UPDATE dte_sandbox_mail SET status=?,finished_at=UTC_TIMESTAMP() WHERE business_id=? AND id=? AND status='reserved'");$s->execute([$status,$biz,$mid]);
        if($s->rowCount()!==1)fail('Resultado incierto; consulta historial, no reenviar.',409);
        return respond($response,['ok'=>true,'mail_id'=>$mid,'status'=>$status,'environment'=>'development','production_enabled'=>false],201);
    });
}
