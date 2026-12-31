<?php
declare(strict_types=1);
// Private CLI entry point. No HTTP route and no token/email logging.
if(PHP_SAPI!=='cli'||realpath($_SERVER['SCRIPT_FILENAME']??'')!==__FILE__)return;
require __DIR__.'/bootstrap.php';
require __DIR__.'/company_mail.php';
require __DIR__.'/quote_mail.php';
require __DIR__.'/users_sales.php';
require __DIR__.'/password_recovery.php';
$dir=__DIR__.'/../runtime';if(!is_dir($dir))mkdir($dir,0700,true);
$lock=fopen($dir.'/password-reset-worker.lock','c+');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))exit(0);
try{echo json_encode(passwordRecoveryDeliver(db(),'companyMailSmtpSend'),JSON_THROW_ON_ERROR)."\n";}
catch(Throwable $e){fwrite(STDERR,"password_recovery worker_unavailable\n");exit(1);}
finally{flock($lock,LOCK_UN);fclose($lock);}
