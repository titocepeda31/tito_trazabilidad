<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function companyMailReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='company_mail_settings'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function companyMailKey(int $biz):?string{
    $raw=getenv('TITO_MAIL_CONFIG_KEY') ?: (config()['mail_config_key']??'');
    if(!is_string($raw)||!function_exists('sodium_crypto_secretbox'))return null;
    $key=base64_decode($raw,true);
    return is_string($key)&&strlen($key)===32?hash_hmac('sha256','tito-company-mail-v1:'.$biz,$key,true):null;
}
function companyMailSeal(string $password,string $key):string{
    $nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return base64_encode($nonce.sodium_crypto_secretbox($password,$nonce,$key));
}
function companyMailOpen(string $box,string $key):?string{
    $raw=base64_decode($box,true);
    if(!is_string($raw)||strlen($raw)<SODIUM_CRYPTO_SECRETBOX_NONCEBYTES+SODIUM_CRYPTO_SECRETBOX_MACBYTES)return null;
    $plain=sodium_crypto_secretbox_open(substr($raw,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),substr($raw,0,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),$key);
    return is_string($plain)?$plain:null;
}
function companyMailHosts():array{
    $extra=explode(',',(string)getenv('TITO_MAIL_ALLOWED_HOSTS'));
    return array_values(array_unique(array_filter(array_merge(['smtp.gmail.com','smtp.office365.com'],array_map(static fn($v)=>strtolower(trim($v)),$extra)),static fn($v)=>preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/D',$v))));
}
function companyMailPublicUrl(int $biz):?string{
    $url=getenv('TITO_QUOTE_PUBLIC_URL_'.$biz) ?: (getenv('TITO_QUOTE_PUBLIC_URL') ?: 'https://titotrazabilidad.vercel.app');
    if(strlen($url)>500||preg_match('/[\x00-\x20\x7f]/',$url)||!filter_var($url,FILTER_VALIDATE_URL))return null;
    $p=parse_url($url);
    return ($p['scheme']??'')==='https'&&!empty($p['host'])&&!isset($p['user'])&&!isset($p['pass'])&&!isset($p['query'])&&!isset($p['fragment'])?$url:null;
}
function companyMailTransportReady():bool{
    return function_exists('curl_version')&&in_array('smtp',curl_version()['protocols']??[],true)&&in_array('smtps',curl_version()['protocols']??[],true);
}
function companyMailRow(PDO $db,int $biz,bool $lock=false):?array{
    $s=$db->prepare('SELECT * FROM company_mail_settings WHERE business_id=?'.($lock?' FOR UPDATE':''));
    $s->execute([$biz]);$r=$s->fetch();$s->closeCursor();return $r?:null;
}
function companyMailPublicAddress(string $ip):bool{
    // IPv4 only: pin DNS result to prevent rebinding; reject special-use addresses.
    if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))return false;
    $a=explode('.',$ip);$x=(int)$a[0];$y=(int)$a[1];
    return !($x===0||$x>=224||$x===100&&$y>=64&&$y<=127||$x===169&&$y===254||$x===192&&($y===0||$y===168)||$x===198&&($y===18||$y===19));
}
function companyMailMessage(array $cfg,string $recipient,string $subject,string $body,string $id):string{
    $name='=?UTF-8?B?'.base64_encode($cfg['sender_name']).'?=';
    $subject='=?UTF-8?B?'.base64_encode($subject).'?=';
    return "Date: ".gmdate('D, d M Y H:i:s').' +0000'."\r\nFrom: ".$name.' <'.$cfg['from'].">\r\nTo: <".$recipient.">\r\nSubject: ".$subject."\r\nMessage-ID: <".$id.'@'.substr(strrchr($cfg['from'],'@'),1).">\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($body),76,"\r\n");
}
function companyMailSmtpSend(array $cfg,string $recipient,string $subject,string $body,string $id):bool{
    $host=$cfg['smtp_host'];$port=(int)$cfg['smtp_port'];
    if(!companyMailTransportReady()||!in_array($host,companyMailHosts(),true)||!in_array($port,[465,587],true)||!quoteMailAddress($cfg['from'])||!quoteMailAddress($recipient))return false;
    $ips=gethostbynamel($host)?:[];
    if(!$ips||count(array_filter($ips,'companyMailPublicAddress'))!==count($ips))return false;
    $message=companyMailMessage($cfg,$recipient,$subject,$body,$id);
    $fp=fopen('php://temp','w+b');if(!$fp)return false;fwrite($fp,$message);rewind($fp);
    $ch=curl_init(($port===465?'smtps':'smtp').'://'.$host.':'.$port);
    if(!$ch){fclose($fp);return false;}
    try{
        curl_setopt_array($ch,[CURLOPT_PROTOCOLS=>CURLPROTO_SMTP|CURLPROTO_SMTPS,CURLOPT_PROXY=>'',CURLOPT_RESOLVE=>[$host.':'.$port.':'.$ips[0]],CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,CURLOPT_USE_SSL=>CURLUSESSL_ALL,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>20,CURLOPT_USERNAME=>$cfg['smtp_user'],CURLOPT_PASSWORD=>$cfg['password'],CURLOPT_MAIL_FROM=>'<'.$cfg['from'].'>',CURLOPT_MAIL_RCPT=>['<'.$recipient.'>'],CURLOPT_UPLOAD=>true,CURLOPT_INFILE=>$fp,CURLOPT_INFILESIZE=>strlen($message),CURLOPT_RETURNTRANSFER=>true]);
        return curl_exec($ch)!==false&&curl_errno($ch)===0;
    }finally{curl_close($ch);fclose($fp);}
}
function companyMailRuntime(array $r,int $biz):?array{
    $key=companyMailKey($biz);$url=companyMailPublicUrl($biz);
    if(!$key||!$url||!companyMailTransportReady()||!in_array($r['smtp_host'],companyMailHosts(),true))return null;
    $pw=companyMailOpen($r['password_box'],$key);if($pw===null)return null;
    return ['transport'=>'smtp','smtp_host'=>$r['smtp_host'],'smtp_port'=>(int)$r['smtp_port'],'smtp_user'=>$r['smtp_user'],'password'=>$pw,'from'=>$r['sender_email'],'sender_name'=>$r['sender_name'],'url'=>$url];
}
function companyMailView(?array $r,int $biz,string $email,bool $ready):array{
    $serverReady=companyMailKey($biz)!==null&&companyMailTransportReady()&&companyMailPublicUrl($biz)!==null;
    return ['ready'=>$ready,'server_ready'=>$serverReady,'hosts'=>companyMailHosts(),'public_url'=>companyMailPublicUrl($biz),'test_recipient'=>$email,'settings'=>$r?['smtp_host'=>$r['smtp_host'],'smtp_port'=>(int)$r['smtp_port'],'smtp_user'=>$r['smtp_user'],'sender_email'=>$r['sender_email'],'sender_name'=>$r['sender_name'],'revision'=>(int)$r['revision'],'enabled'=>(bool)$r['enabled'],'has_password'=>true,'test_status'=>$r['test_status'],'last_test_at'=>$r['last_test_at']]:null,'legacy_configured'=>!$r&&getenv('TITO_QUOTE_MAIL_ENABLED_'.$biz)==='1'];
}
function companyMailInput(array $b):array{
    if(array_diff(array_keys($b),['smtp_host','smtp_port','smtp_user','sender_email','sender_name','password','revision']))fail('Campos no permitidos.',422);
    $host=strtolower(requireString($b,'smtp_host',253));$port=$b['smtp_port']??null;
    if(!in_array($host,companyMailHosts(),true)||!in_array($port,[465,587],true))fail('Servidor o puerto SMTP no autorizado.',422);
    $user=requireString($b,'smtp_user',254);$from=quoteMailAddress($b['sender_email']??null);$name=requireString($b,'sender_name',120);
    $password=$b['password']??'';
    if(!$from||preg_match('/[\x00-\x1f\x7f]/',$user.$name)||!is_string($password)||strlen($password)>512||preg_match('/[\x00-\x1f\x7f]/',$password))fail('Datos de correo inválidos.',422);
    if(!is_int($b['revision']??null)||$b['revision']<0)fail('Revisión inválida.',422);
    return [$host,$port,$user,$from,$name,$password,$b['revision']];
}
function registerCompanyMailRoutes(RouteCollectorProxy $group):void{
    $group->get('/settings/mail',static function(Request $request,Response $response):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$ready=companyMailReady($db);
        return respond($response,companyMailView($ready?companyMailRow($db,$biz):null,$biz,$u['email'],$ready));
    });
    $group->post('/settings/mail',static function(Request $request,Response $response):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();if(!companyMailReady($db))fail('Instala SQL 107.',503);
        [$host,$port,$user,$from,$name,$password,$revision]=companyMailInput(requestBody($request));
        $key=companyMailKey($biz);if(!$key||!companyMailTransportReady()||!companyMailPublicUrl($biz))fail('Falta configurar el servidor de correo.',503);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);$r=companyMailRow($db,$biz,true);
            if((int)($r['revision']??0)!==$revision)fail('La configuración cambió. Actualiza.',409);
            if($password===''){
                if(!$r||$r['smtp_host']!==$host||(int)$r['smtp_port']!==$port||$r['smtp_user']!==$user||companyMailOpen($r['password_box'],$key)===null)fail('Ingresa la contraseña SMTP.',422);
                $box=$r['password_box'];
            }else $box=companyMailSeal($password,$key);
            $s=$db->prepare('INSERT INTO company_mail_settings(business_id,smtp_host,smtp_port,smtp_user,password_box,sender_email,sender_name,updated_by) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE smtp_host=VALUES(smtp_host),smtp_port=VALUES(smtp_port),smtp_user=VALUES(smtp_user),password_box=VALUES(password_box),sender_email=VALUES(sender_email),sender_name=VALUES(sender_name),updated_by=VALUES(updated_by),revision=revision+1,enabled=0,test_status=NULL');
            $s->execute([$biz,$host,$port,$user,$box,$from,$name,(int)$u['id']]);$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        return respond($response,companyMailView(companyMailRow($db,$biz),$biz,$u['email'],true));
    });
    $group->post('/settings/mail/test',static function(Request $request,Response $response):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();if(!companyMailReady($db))fail('Instala SQL 107.',503);
        $b=requestBody($request);if(array_keys($b)!==['revision']||!is_int($b['revision']))fail('Revisión inválida.',422);
        $recipient=quoteMailAddress($u['email']);if(!$recipient)fail('El administrador requiere correo válido.',422);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);$r=companyMailRow($db,$biz,true);
            if(!$r||(int)$r['revision']!==$b['revision'])fail('Guarda o actualiza la configuración.',409);
            if($r['last_test_at']&&strtotime($r['last_test_at'].' UTC')>time()-60)fail('Espera un minuto para repetir la prueba.',429);
            $cfg=companyMailRuntime($r,$biz);if(!$cfg)fail('Configuración SMTP no disponible.',503);
            $s=$db->prepare("UPDATE company_mail_settings SET test_status='pending',last_test_at=UTC_TIMESTAMP(),enabled=0 WHERE business_id=?");$s->execute([$biz]);$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        try{$sent=companyMailSmtpSend($cfg,$recipient,'Prueba de correo Tito Trazabilidad','Este es un correo de prueba. No registra ninguna venta ni emite documentos.', 'test-'.bin2hex(random_bytes(16)));}catch(Throwable $e){$sent=false;}
        $s=$db->prepare("UPDATE company_mail_settings SET test_status=? WHERE business_id=? AND revision=? AND test_status='pending'");
        $s->execute([$sent?'accepted':'failed',$biz,$b['revision']]);
        return respond($response,companyMailView(companyMailRow($db,$biz),$biz,$u['email'],true));
    });
    $group->post('/settings/mail/enable',static function(Request $request,Response $response):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();if(!companyMailReady($db))fail('Instala SQL 107.',503);
        $b=requestBody($request);if(array_diff(array_keys($b),['revision','enabled'])||!is_int($b['revision']??null)||!is_bool($b['enabled']??null))fail('Solicitud inválida.',422);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);$r=companyMailRow($db,$biz,true);
            if(!$r||(int)$r['revision']!==$b['revision'])fail('Actualiza la configuración.',409);
            if($b['enabled']&&($r['test_status']!=='accepted'||!companyMailRuntime($r,$biz)))fail('Primero realiza una prueba satisfactoria.',409);
            $s=$db->prepare('UPDATE company_mail_settings SET enabled=?,updated_by=? WHERE business_id=?');$s->execute([(int)$b['enabled'],(int)$u['id'],$biz]);$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        return respond($response,companyMailView(companyMailRow($db,$biz),$biz,$u['email'],true));
    });
}
