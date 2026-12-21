<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

function quoteMailReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='quote_mail_deliveries'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function quoteMailAddress(mixed $v):?string{
    return is_string($v)&&strlen($v)<=254&&preg_match('/^[A-Za-z0-9._+-]+@[A-Za-z0-9.-]+$/D',$v)&&filter_var($v,FILTER_VALIDATE_EMAIL)?$v:null;
}
function quoteMailConfig(int $biz):?array{
    $db=db();if(companyMailReady($db)){
        $r=companyMailRow($db,$biz);
        if($r)return (bool)$r['enabled']&&$r['test_status']==='accepted'?companyMailRuntime($r,$biz):null;
    }
    if(getenv('TITO_QUOTE_MAIL_ENABLED_'.$biz)!=='1'||!function_exists('mail'))return null;
    $from=quoteMailAddress(getenv('TITO_QUOTE_MAIL_FROM_'.$biz));
    $url=getenv('TITO_QUOTE_PUBLIC_URL_'.$biz);
    if(!$from||!is_string($url)||strlen($url)>500||preg_match('/[\x00-\x20\x7f]/',$url)||!filter_var($url,FILTER_VALIDATE_URL))return null;
    $p=parse_url($url);
    if(($p['scheme']??'')!=='https'||empty($p['host'])||isset($p['user'])||isset($p['pass'])||isset($p['query'])||isset($p['fragment']))return null;
    return ['from'=>$from,'url'=>$url];
}
function quoteMailRow(PDO $db,string $where,array $params,bool $lock=false):?array{
    // Callers supply only fixed predicates; all values are bound.
    $s=$db->prepare("SELECT * FROM quote_mail_deliveries WHERE ".$where.($lock?" FOR UPDATE":""));
    $s->execute($params);$row=$s->fetch();$s->closeCursor();return $row?:null;
}
function quoteMailActiveClient(PDO $db,int $biz,array $q,bool $lock=false):bool{
    if(!$q['client_id'])return false;
    $s=$db->prepare("SELECT id FROM habitual_clients WHERE business_id=? AND id=? AND is_active=1".($lock?" FOR UPDATE":""));
    $s->execute([$biz,(int)$q['client_id']]);$ok=(bool)$s->fetchColumn();$s->closeCursor();return $ok;
}
function quoteMailRecipient(PDO $db,int $biz,array $q):?string{
    $historical=quoteMailAddress($q['customer_email']??null);if($historical)return $historical;
    if(!$q['client_id'])return null;
    $s=$db->prepare('SELECT billing_email FROM habitual_clients WHERE business_id=? AND id=? AND is_active=1');
    $s->execute([$biz,(int)$q['client_id']]);$email=$s->fetchColumn();$s->closeCursor();return quoteMailAddress($email);
}
function quoteMailSnapshot(PDO $db,int $biz,array $q):array{
    $commercial=quoteCommercialCurrent($db,$biz,(int)$q['id']);
    if($commercial&&$commercial['operation_unit']!=='CLP')fail('El envío directo está disponible solo para cotizaciones en pesos.',409);
    $s=$db->prepare('SELECT product_name_snapshot AS name,sale_unit AS unit,quantity,unit_price_clp,subtotal_clp FROM quote_items WHERE quote_id=? ORDER BY id');
    $s->execute([(int)$q['id']]);$rows=$s->fetchAll();$s->closeCursor();
    if(!$rows||count($rows)>50||array_sum(array_map(static fn($r)=>(int)$r['subtotal_clp'],$rows))!==(int)$q['total_clp'])fail('Los importes de la cotización no concilian.',409);
    $p=quotePresentation($db,$biz);
    return ['quote_id'=>(int)$q['id'],'net_estimated_clp'=>(int)round((int)$q['total_clp']*100/119),'vat_estimated_clp'=>(int)$q['total_clp']-(int)round((int)$q['total_clp']*100/119),'company'=>(string)$p['company']['name'],'customer'=>(string)$q['customer_name'],'valid_until'=>$q['valid_until'],'total_clp'=>(int)$q['total_clp'],'items'=>$rows,'notes'=>$q['notes']??null,'conditions'=>$p['conditions']??null];
}
function quoteMailMoney(int $n):string{return '$'.number_format($n,0,',','.');}
function quoteMailText(array $snapshot,string $url):string{
    $body="Cotización #".$snapshot['quote_id']."\r\n".$snapshot['company']."\r\nCliente: ".$snapshot['customer']."\r\nVigente hasta: ".$snapshot['valid_until']."\r\n\r\n";
    foreach($snapshot['items'] as $i)$body.=$i['name'].' | '.$i['quantity'].' '.$i['unit'].' x '.quoteMailMoney((int)$i['unit_price_clp']).' = '.quoteMailMoney((int)$i['subtotal_clp'])."\r\n";
    $body.="\r\nNeto estimado: ".quoteMailMoney($snapshot['net_estimated_clp'])."\r\nIVA estimado: ".quoteMailMoney($snapshot['vat_estimated_clp'])."\r\nTotal acordado CLP: ".quoteMailMoney($snapshot['total_clp'])."\r\nDesglose referencial IVA 19% incluido; verificar afectacion por producto.\r\n";
    if($snapshot['notes'])$body.="Observaciones: ".$snapshot['notes']."\r\n";
    if($snapshot['conditions'])$body.="Condiciones: ".$snapshot['conditions']."\r\n";
    return $body."\r\nRevisa la cotización y acepta o rechaza mediante este enlace personal:\r\n".$url."\r\n\r\nEste enlace corresponde a esta revisión. No constituye factura ni boleta. No compartas el enlace.\r\n";
}
function quoteMailSend(array $cfg,string $recipient,array $snapshot,string $token,string $rid):bool{
    $subject='Cotizacion #'.$snapshot['quote_id'].' - revise y responda';
    $url=$cfg['url'].'#cotizacion='.$token;
    if(($cfg['transport']??null)==='smtp')return companyMailSmtpSend($cfg,$recipient,$subject,quoteMailText($snapshot,$url),'quote-'.$rid);
    return mail($recipient,$subject,quoteMailText($snapshot,$url),['From'=>$cfg['from'],'MIME-Version'=>'1.0','Content-Type'=>'text/plain; charset=UTF-8','Content-Transfer-Encoding'=>'8bit','Message-ID'=>'<quote-'.$rid.'@'.substr(strrchr($cfg['from'],'@'),1).'>']);
}
function quoteMailPublicToken(array $b,array $allowed):string{
    if(array_diff(array_keys($b),$allowed)||!is_string($b['token']??null)||!preg_match('/^[a-f0-9]{64}$/D',$b['token']))fail('Enlace inválido o no disponible.',404);
    return hash('sha256',$b['token']);
}
function quoteMailPublicValid(array $r,array $q):bool{
    return $r['status']==='queued'&&$r['decision']===null&&$q['status']==='sent'&&(int)$q['revision']===(int)$r['quote_revision']&&$q['valid_until']>=quoteToday()&&$r['valid_until']>=quoteToday();
}
function registerQuoteMailRoutes(RouteCollectorProxy $group):void{
    $group->get('/quotes/{id:[0-9]+}/mail',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$qid=(int)$args['id'];$db=db();
        $s=$db->prepare('SELECT * FROM quotes WHERE business_id=? AND id=?');$s->execute([$biz,$qid]);$q=$s->fetch();$s->closeCursor();if(!$q)fail('Cotización no encontrada.',404);
        if(!quoteMailReady($db))return respond($response,['ready'=>false,'configured'=>false,'can_send'=>false,'recipient'=>null,'history'=>[]]);
        $cfg=quoteMailConfig($biz);$recipient=quoteMailRecipient($db,$biz,$q);$commercial=quoteCommercialCurrent($db,$biz,$qid);
        $s=$db->prepare('SELECT id,quote_revision,recipient,status,decision,created_at,finished_at,decided_at FROM quote_mail_deliveries WHERE business_id=? AND quote_id=? ORDER BY id DESC LIMIT 30');$s->execute([$biz,$qid]);$history=$s->fetchAll();$s->closeCursor();
        $target=(int)$q['revision']+($q['status']==='draft'?1:0);
        $existing=quoteMailRow($db,'business_id=? AND quote_id=? AND quote_revision=?',[$biz,$qid,$target]);
        $eligible=in_array($q['status'],['draft','sent'],true)&&$q['valid_until']>=quoteToday()&&quoteMailActiveClient($db,$biz,$q)&&(!$commercial||$commercial['operation_unit']==='CLP');
        return respond($response,['ready'=>true,'configured'=>$cfg!==null,'recipient'=>$recipient,'eligible'=>$eligible,'can_send'=>$cfg&&$recipient&&$eligible&&!$existing,'history'=>$history]);
    });
    $group->post('/quotes/{id:[0-9]+}/mail',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$uid=(int)$u['id'];$qid=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','revision','recipient'])||!quoteMailAddress($b['recipient']??null))fail('Confirma el destinatario de la cotización.',422);
        [$rid,$revision,$hash]=quoteCommand($b);$db=db();if(!quoteMailReady($db))fail('Instala SQL 106.',503);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);$q=quoteLock($db,$biz,$qid);
            $prior=quoteMailRow($db,'business_id=? AND request_id=?',[$biz,$rid],true);
            if($prior){if((int)$prior['actor_id']!==$uid||(int)$prior['quote_id']!==$qid||!hash_equals($prior['payload_hash'],$hash))fail('Solicitud reutilizada con otros datos.',409);$db->commit();return respond($response,['ok'=>true,'status'=>$prior['status'],'mail_id'=>(int)$prior['id'],'reused'=>true]);}
            $cfg=quoteMailConfig($biz);if(!$cfg)fail('Configura y activa el correo de esta empresa en Administración.',503);
            if((int)$q['revision']!==$revision||!in_array($q['status'],['draft','sent'],true)||$q['valid_until']<quoteToday()||!quoteMailActiveClient($db,$biz,$q,true))fail('Cotización modificada, vencida o no elegible.',409);
            $recipient=quoteMailRecipient($db,$biz,$q);if(!$recipient||$recipient!==$b['recipient'])fail('El correo registrado del cliente cambió o no es válido.',409);
            $target=$revision+($q['status']==='draft'?1:0);
            if(quoteMailRow($db,'business_id=? AND quote_id=? AND quote_revision=?',[$biz,$qid,$target],true))fail('Ya existe un intento para esta revisión. Consulta el historial; no repitas el envío.',409);
            $snap=quoteMailSnapshot($db,$biz,$q);
            $token=bin2hex(random_bytes(32));$tokenHash=hash('sha256',$token);
            $s=$db->prepare('INSERT INTO quote_mail_deliveries(business_id,quote_id,actor_id,request_id,payload_hash,quote_revision,token_hash,recipient,valid_until,snapshot_json) VALUES(?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$qid,$uid,$rid,$hash,$target,$tokenHash,$recipient,$q['valid_until'],json_encode($snap,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
            $id=(int)$db->lastInsertId();$from=$q['status'];$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        try{$sent=quoteMailSend($cfg,$recipient,$snap,$token,$rid);}catch(Throwable $e){$sent=false;}
        unset($token);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);$q=quoteLock($db,$biz,$qid);$row=quoteMailRow($db,'business_id=? AND id=?',[$biz,$id],true);
            if(!$row||$row['status']!=='reserved')fail('Resultado incierto; consulta historial.',409);
            $status=!$sent?'failed':(((int)$q['revision']===$revision&&$q['status']===$from&&$q['valid_until']>=quoteToday()&&quoteMailActiveClient($db,$biz,$q,true))?'queued':'stale');
            if($status==='queued'){
                if($from==='draft'){$s=$db->prepare("UPDATE quotes SET status='sent',revision=revision+1 WHERE business_id=? AND id=?");$s->execute([$biz,$qid]);}
                quoteEvent($db,$biz,$qid,$uid,$from==='draft'?'sent':'email_queued',$from,'sent','Correo aceptado por el transporte configurado; entrega no confirmada.',['source'=>'system_email','mail_id'=>$id,'recipient'=>$recipient],null,null);
            }
            $s=$db->prepare('UPDATE quote_mail_deliveries SET status=?,finished_at=UTC_TIMESTAMP() WHERE business_id=? AND id=?');$s->execute([$status,$biz,$id]);$db->commit();
            return respond($response,['ok'=>true,'status'=>$status,'mail_id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
function registerQuoteResponsePublicRoutes(App $app):void{
    $app->post('/public/quote/preview',static function(Request $request,Response $response):Response{
        $hash=quoteMailPublicToken(requestBody($request),['token']);$db=db();if(!quoteMailReady($db))fail('Enlace inválido o no disponible.',404);
        $r=quoteMailRow($db,'token_hash=?',[$hash]);if(!$r)fail('Enlace inválido o no disponible.',404);
        if($r['decision']!==null)return respond($response,['decision'=>$r['decision']]);
        $s=$db->prepare('SELECT * FROM quotes WHERE business_id=? AND id=?');$s->execute([(int)$r['business_id'],(int)$r['quote_id']]);$q=$s->fetch();$s->closeCursor();
        if(!$q||!quoteMailPublicValid($r,$q)||!quoteMailActiveClient($db,(int)$r['business_id'],$q))fail('Enlace vencido, reemplazado o no disponible.',409);
        return respond($response,['decision'=>null,'quote'=>json_decode($r['snapshot_json'],true,64,JSON_THROW_ON_ERROR)]);
    });
    $app->post('/public/quote/respond',static function(Request $request,Response $response):Response{
        $b=requestBody($request);$hash=quoteMailPublicToken($b,['token','decision','reason']);$decision=$b['decision']??null;$reason=$b['reason']??null;
        if(!in_array($decision,['accepted','rejected'],true)||($decision==='accepted'&&$reason!==null)||($decision==='rejected'&&(!is_string($reason)||trim($reason)===''||mb_strlen(trim($reason))>500)))fail('Confirma tu decisión e indica el motivo si rechazas.',422);
        $reason=$reason===null?null:trim($reason);$db=db();if(!quoteMailReady($db))fail('Enlace inválido o no disponible.',404);
        $r=quoteMailRow($db,'token_hash=?',[$hash]);if(!$r)fail('Enlace inválido o no disponible.',404);
        $biz=(int)$r['business_id'];$qid=(int)$r['quote_id'];$db->beginTransaction();try{
            originLockCompany($db,$biz);$q=quoteLock($db,$biz,$qid);$r=quoteMailRow($db,'token_hash=?',[$hash],true);
            if(!$r)fail('Enlace inválido o no disponible.',404);
            if($r['decision']!==null){if($r['decision']!==$decision||$r['decision_reason']!==$reason)fail('La respuesta ya fue registrada.',409);$db->commit();return respond($response,['decision'=>$decision,'reused'=>true]);}
            if(!quoteMailPublicValid($r,$q)||!quoteMailActiveClient($db,$biz,$q,true))fail('Enlace vencido, reemplazado o no disponible.',409);
            $s=$db->prepare('UPDATE quotes SET status=?,revision=revision+1 WHERE business_id=? AND id=?');$s->execute([$decision,$biz,$qid]);
            $s=$db->prepare('UPDATE quote_mail_deliveries SET decision=?,decision_reason=?,decided_at=UTC_TIMESTAMP() WHERE business_id=? AND id=?');$s->execute([$decision,$reason,$biz,(int)$r['id']]);
            // The existing actor FK records the responsible sender; source distinguishes the customer response.
            quoteEvent($db,$biz,$qid,(int)$r['actor_id'],$decision,'sent',$decision,$reason,['source'=>'customer_link','mail_id'=>(int)$r['id']],null,null);
            $db->commit();return respond($response,['decision'=>$decision]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
