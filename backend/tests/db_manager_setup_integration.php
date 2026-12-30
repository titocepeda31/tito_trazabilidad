<?php
declare(strict_types=1);
// Explicit package autoload from a reviewed checkout; synthetic config only.
$autoload=$argv[1]??'';if(!is_file($autoload))throw new RuntimeException('Reviewed test package autoload required.');require $autoload;
use Slim\Factory\AppFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
function config():array{return $GLOBALS['dmFixture'];}
$root=sys_get_temp_dir().'/dm-host-setup-'.bin2hex(random_bytes(8));mkdir($root.'/private',0700,true);mkdir($root.'/public',0700);
try{
 copy(__DIR__.'/../private/db_manager.php',$root.'/private/adapter.php');copy(__DIR__.'/../private/db_manager_gate.php',$root.'/private/gate.php');
 require $root.'/private/gate.php';require $root.'/private/adapter.php';
 $_SERVER['DOCUMENT_ROOT']=$root.'/public';$token='dbm_'.bin2hex(random_bytes(32));$grantToken=bin2hex(random_bytes(32));
 $grant=['id'=>bin2hex(random_bytes(16)),'actor'=>'tech:host-test','operation'=>'enroll','token_sha256'=>hash('sha256',$grantToken),'issued_at'=>time(),'expires_at'=>time()+900];
 file_put_contents($root.'/private/grant.json',json_encode($grant));chmod($root.'/private/grant.json',0600);
 $GLOBALS['dmFixture']=['db_manager_enabled'=>false,'db_manager_setup_enabled'=>true,'db_manager_environment'=>'production',
  'db_manager_setup_origin'=>'https://example.invalid','db_manager_setup_grant_file'=>$root.'/private/grant.json',
  'db_manager_autoload'=>realpath($autoload),'db_manager_public_root'=>$root.'/public','db_manager_key_base64'=>base64_encode(random_bytes(32)),
  'db_manager_principals'=>['tech:host-test'=>['token_sha256'=>hash('sha256',$token),'expires_at'=>time()+3600,'active'=>true]],
  'db_host'=>'synthetic-do-not-connect.invalid','db_user'=>'synthetic','db_password'=>'','db_name'=>'synthetic'];
 $app=AppFactory::create();registerDbManager($app);$factory=new ServerRequestFactory();
 $req=$factory->createServerRequest('GET','https://example.invalid/ops/db/setup');$response=$app->handle($req);
 if($response->getStatusCode()!==200||!str_contains((string)$response->getBody(),'Configurar Google Authenticator'))throw new RuntimeException('Host setup page unavailable');
 $send=static function(string $path,array $body,string $authorization,string $csrf='',string $cookie='')use($app,$factory){
  $r=$factory->createServerRequest('POST','https://example.invalid/ops/db/setup/'.$path)->withHeader('Origin','https://example.invalid')->withHeader('Content-Type','application/json')->withHeader('Authorization','Bearer '.$authorization)->withHeader('X-Setup-CSRF',$csrf)->withCookieParams(['__Host-dbmanager_setup'=>$cookie]);
  $r->getBody()->write(json_encode((object)$body));return $app->handle($r);
 };
 $response=$send('redeem',['token'=>$grantToken],'pos-session-token');if($response->getStatusCode()!==401)throw new RuntimeException('POS session accepted');
 $response=$send('redeem',['token'=>$grantToken],$token);$data=json_decode((string)$response->getBody(),true);
 if($response->getStatusCode()!==200||$data['state']!=='setup_authorized')throw new RuntimeException('Technical bootstrap rejected');
 preg_match('/__Host-dbmanager_setup=([a-f0-9]{64})/',$response->getHeaderLine('Set-Cookie'),$cookie);
 $response=$send('begin',[],$token,$data['csrf'],$cookie[1]);$data=json_decode((string)$response->getBody(),true);
 if($response->getStatusCode()!==200||!preg_match('/^[A-Z2-7]{32}$/D',$data['manual_secret']??''))throw new RuntimeException('Technical enrollment unavailable');
 $response=$send('confirm',['code'=>\OTPHP\TOTP::create($data['manual_secret'])->now()],$token,$data['csrf'],$cookie[1]);$data=json_decode((string)$response->getBody(),true);
 if($response->getStatusCode()!==200||$data['state']!=='factor_enabled')throw new RuntimeException('Technical confirmation failed');
 $response=$send('finish',[],$token,$data['csrf'],$cookie[1]);if($response->getStatusCode()!==200)throw new RuntimeException('Technical setup completion failed');
 echo "Host wizard: page, POS rejection, technical bootstrap, immediate TOTP confirmation and close passed; no DB connection.\n";
}finally{
 $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach($it as $f){$f->isDir()&&!$f->isLink()?rmdir($f->getPathname()):unlink($f->getPathname());}rmdir($root);
}
