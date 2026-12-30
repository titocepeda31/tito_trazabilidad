<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;

const PASSWORD_RECOVERY_MESSAGE='Si la cuenta está activa y el correo está habilitado, recibirás un enlace para restablecer tu contraseña. Revisa también spam.';
function passwordRecoveryReady(PDO $db):bool{
 $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='password_reset_tokens'");$ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function passwordRecoveryOrigin():?string{
 return passwordRecoveryAllowedOrigin(getenv('TITO_PASSWORD_RESET_PUBLIC_URL')?:'https://titotrazabilidad.vercel.app',config()['allowed_origins']??[]);
}
function passwordRecoveryAllowedOrigin(string $url,array $allowed):?string{
 if(!is_string($url)||strlen($url)>500||preg_match('/[\x00-\x20\x7f]/',$url)||!filter_var($url,FILTER_VALIDATE_URL))return null;
 $p=parse_url($url);$origin=isset($p['host'])?'https://'.$p['host'].(isset($p['port'])?':'.$p['port']:''):'';
 if(($p['scheme']??'')!=='https'||isset($p['user'])||isset($p['pass'])||isset($p['query'])||isset($p['fragment'])||!in_array($origin,$allowed,true)||!in_array($p['path']??'',['','/'],true))return null;
 return rtrim($url,'/');
}
function passwordRecoveryKey(int $biz):?string{
 $key=companyMailKey($biz);return $key===null?null:hash_hmac('sha256','tito-password-reset-delivery-v1',$key,true);
}
/** Private per-IP and per-address rate buckets; public result remains identical. */
function passwordRecoveryRate(string $key,int $maximum):bool{
 $dir=__DIR__.'/../runtime/password-recovery';
 if(is_link($dir)||!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))return false;
 $file=$dir.'/'.hash('sha256',$key).'.json';if(is_link($file))return false;
 $fp=fopen($file,'c+');if(!$fp)return false;chmod($file,0600);
 try{
  if(!flock($fp,LOCK_EX))return false;
  $data=json_decode(stream_get_contents($fp)?:'{}',true);if(!is_array($data)||($data['since']??0)<time()-3600)$data=['since'=>time(),'count'=>0];
  $allowed=(int)($data['count']??0)<$maximum;$data['count']=min($maximum,(int)($data['count']??0)+1);
  rewind($fp);ftruncate($fp,0);fwrite($fp,json_encode($data,JSON_THROW_ON_ERROR));fflush($fp);return $allowed;
 }finally{flock($fp,LOCK_UN);fclose($fp);}
}
/** Lock order shared with login: business, access state, user, recovery token. */
function passwordRecoveryLock(PDO $db,int $biz,int $uid):?array{
 $s=$db->prepare('SELECT id FROM businesses WHERE id=? FOR UPDATE');$s->execute([$biz]);if(!$s->fetchColumn()){$s->closeCursor();return null;}$s->closeCursor();
 $s=$db->prepare('SELECT is_active FROM business_access_state WHERE business_id=? FOR UPDATE');$s->execute([$biz]);$active=$s->fetchColumn();$s->closeCursor();if($active!==false&&(int)$active!==1)return null;
 $s=$db->prepare('SELECT id,email,password_hash,is_active FROM users WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$uid]);$u=$s->fetch();$s->closeCursor();return $u&&(int)$u['is_active']===1?$u:null;
}
function passwordRecoveryQueue(PDO $db,string $email):void{
 if(!passwordRecoveryReady($db)||!passwordRecoveryOrigin()||!companyMailReady($db))return;
 $s=$db->prepare('SELECT id,business_id FROM users WHERE email=? AND is_active=1 LIMIT 1');$s->execute([$email]);$target=$s->fetch();$s->closeCursor();if(!$target)return;
 $biz=(int)$target['business_id'];$key=passwordRecoveryKey($biz);if(!$key)return;
 $mail=companyMailRow($db,$biz);if(!$mail||!(bool)$mail['enabled']||$mail['test_status']!=='accepted'||!companyMailRuntime($mail,$biz))return;
 $db->beginTransaction();try{
  $u=passwordRecoveryLock($db,$biz,(int)$target['id']);if(!$u||strtolower($u['email'])!==$email){$db->rollBack();return;}
  $s=$db->prepare('SELECT COUNT(*) AS n,MAX(requested_at) AS latest FROM password_reset_tokens WHERE business_id=? AND user_id=? AND requested_at>DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 HOUR)');$s->execute([$biz,(int)$u['id']]);$recent=$s->fetch();$s->closeCursor();
  if((int)$recent['n']>=3||$recent['latest']&&strtotime($recent['latest'].' UTC')>time()-60){$db->rollBack();return;}
  $token=bin2hex(random_bytes(32));
  $s=$db->prepare('INSERT INTO password_reset_tokens(business_id,user_id,token_hash,credential_fingerprint,email_snapshot,delivery_box,expires_at) VALUES(?,?,?,?,?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE))');
  $s->execute([$biz,(int)$u['id'],hash('sha256',$token),hash('sha256',$u['password_hash']),$u['email'],companyMailSeal($token,$key)]);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function passwordRecoveryReset(PDO $db,string $token,string $password):void{
 $hash=newPasswordHash($password);
 if(!preg_match('/^[a-f0-9]{64}$/D',$token)||!passwordRecoveryReady($db))fail('El enlace no es válido o ya venció. Solicita uno nuevo.',400);
 $s=$db->prepare('SELECT id,business_id,user_id FROM password_reset_tokens WHERE token_hash=?');$s->execute([hash('sha256',$token)]);$target=$s->fetch();$s->closeCursor();if(!$target)fail('El enlace no es válido o ya venció. Solicita uno nuevo.',400);
 $db->beginTransaction();try{
  $biz=(int)$target['business_id'];$uid=(int)$target['user_id'];$u=passwordRecoveryLock($db,$biz,$uid);
  $s=$db->prepare('SELECT *,expires_at>UTC_TIMESTAMP() AS fresh FROM password_reset_tokens WHERE id=? AND business_id=? AND user_id=? FOR UPDATE');$s->execute([(int)$target['id'],$biz,$uid]);$r=$s->fetch();$s->closeCursor();
  if(!$u||!$r||!(bool)$r['fresh']||$r['consumed_at']||$r['revoked_at']||$r['delivery_status']!=='sent'||$u['email']!==$r['email_snapshot']||!hash_equals($r['credential_fingerprint'],hash('sha256',$u['password_hash'])))fail('El enlace no es válido o ya venció. Solicita uno nuevo.',400);
  if(password_verify($password,$u['password_hash']))fail('La nueva contraseña debe ser distinta de la anterior.',422);
  $db->prepare('UPDATE users SET password_hash=? WHERE id=? AND business_id=?')->execute([$hash,$uid,$biz]);
  $db->prepare('UPDATE password_reset_tokens SET consumed_at=CASE WHEN id=? THEN UTC_TIMESTAMP() ELSE consumed_at END,revoked_at=UTC_TIMESTAMP(),delivery_box=NULL WHERE user_id=? AND business_id=? AND revoked_at IS NULL')->execute([(int)$r['id'],$uid,$biz]);
  $db->prepare('DELETE FROM sessions WHERE user_id=?')->execute([$uid]);
  $db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
/** CLI worker calls this with the existing SMTP transport; tests supply a local capture. */
function passwordRecoveryDeliver(PDO $db,callable $send):array{
 if(!passwordRecoveryReady($db))return ['processed'=>0,'sent'=>0];
 $db->exec('DELETE FROM password_reset_tokens WHERE expires_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 7 DAY)');
 $db->exec("UPDATE password_reset_tokens SET delivery_box=NULL,revoked_at=COALESCE(revoked_at,UTC_TIMESTAMP()) WHERE expires_at<=UTC_TIMESTAMP() AND delivery_box IS NOT NULL");
 $s=$db->query("SELECT id,business_id,user_id FROM password_reset_tokens WHERE delivery_status='queued' AND expires_at>UTC_TIMESTAMP() AND revoked_at IS NULL ORDER BY id LIMIT 20");$pending=$s->fetchAll();$s->closeCursor();$sent=0;
 foreach($pending as $p){
  $biz=(int)$p['business_id'];$uid=(int)$p['user_id'];$id=(int)$p['id'];$r=null;$cfg=null;$token=null;
  $db->beginTransaction();try{
   $u=passwordRecoveryLock($db,$biz,$uid);
   $s=$db->prepare('SELECT *,expires_at>UTC_TIMESTAMP() AS fresh FROM password_reset_tokens WHERE id=? FOR UPDATE');$s->execute([$id]);$r=$s->fetch();$s->closeCursor();
   if(!$r||$r['delivery_status']!=='queued'){$db->rollBack();continue;}
   $key=passwordRecoveryKey($biz);$token=$key&&$r['delivery_box']?companyMailOpen($r['delivery_box'],$key):null;
   $mail=companyMailRow($db,$biz);$cfg=$mail&&(bool)$mail['enabled']&&$mail['test_status']==='accepted'?companyMailRuntime($mail,$biz):null;
   $valid=$u&&$r['fresh']&&!$r['revoked_at']&&$r['email_snapshot']===$u['email']&&hash_equals($r['credential_fingerprint'],hash('sha256',$u['password_hash']))&&is_string($token)&&hash_equals($r['token_hash'],hash('sha256',$token))&&$cfg&&passwordRecoveryOrigin();
   $db->prepare('UPDATE password_reset_tokens SET delivery_status=?,delivery_box=CASE WHEN ?=1 THEN delivery_box ELSE NULL END WHERE id=?')->execute([$valid?'sending':'failed',(int)(bool)$valid,$id]);$db->commit();
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
  if(!$valid)continue;
  $url=passwordRecoveryOrigin().'/#password-reset='.$token;
  $body="Recibimos una solicitud para restablecer tu contraseña de Tito Trazabilidad.\n\nAbre este enlace y elige una nueva contraseña:\n".$url."\n\nEl enlace vence a los 15 minutos de solicitarlo y solo puede usarse una vez. Si no lo solicitaste, ignora este mensaje; tu contraseña no ha cambiado. Nunca compartas este enlace.";
  try{$ok=(bool)$send($cfg,$r['email_snapshot'],'Restablecer contraseña · Tito Trazabilidad',$body,'password-reset-'.$id);}catch(Throwable $e){$ok=false;}
  $db->prepare("UPDATE password_reset_tokens SET delivery_status=?,delivery_box=NULL WHERE id=? AND delivery_status='sending'")->execute([$ok?'sent':'failed',$id]);
  if($ok)$sent++;
 }
 return ['processed'=>count($pending),'sent'=>$sent];
}
function registerPasswordRecoveryRoutes(App $app):void{
 $app->post('/auth/password/forgot',static function(Request $request,Response $response):Response{
  $b=requestBody($request);if(array_diff(array_keys($b),['email']))fail('Campos no permitidos.',422);
  $email=is_string($b['email']??null)?strtolower(trim($b['email'])):'';
  try{
   $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
   $ipOk=passwordRecoveryRate('ip:'.$ip,20);$emailOk=$ipOk&&strlen($email)<=190&&quoteMailAddress($email)&&passwordRecoveryRate('email:'.$email,5);
   if($ipOk&&$emailOk&&strlen($email)<=190&&quoteMailAddress($email))passwordRecoveryQueue(db(),$email);
  }catch(Throwable $e){error_log('password_recovery queue_unavailable');}
  return respond($response,['ok'=>true,'message'=>PASSWORD_RECOVERY_MESSAGE],202);
 });
 $app->post('/auth/password/reset',static function(Request $request,Response $response):Response{
  $b=requestBody($request);if(array_diff(array_keys($b),['token','password'])||!is_string($b['token']??null)||!is_string($b['password']??null))fail('Solicitud inválida.',422);
  if(!passwordRecoveryRate('reset-ip:'.(string)($_SERVER['REMOTE_ADDR']??'unknown'),30))fail('Demasiados intentos. Reintenta más tarde.',429);
  passwordRecoveryReset(db(),$b['token'],$b['password']);return respond($response,['ok'=>true,'relogin_required'=>true]);
 });
}
