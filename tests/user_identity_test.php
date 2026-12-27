<?php
declare(strict_types=1);
class HttpError extends RuntimeException { public function __construct(string $message,public int $status,public string $field){parent::__construct($message);} }
require __DIR__.'/../backend/private/user_identity.php';
function check(bool $ok):void { if(!$ok)throw new RuntimeException('Identity assertion failed'); }
check(userFullNameValue(null)===null);
check(userFullNameValue('   ')===null);
check(userFullNameValue(' María   José Muñoz ')==='María José Muñoz');
check(userFullNameValue("José\u{00A0}Pérez")==='José Pérez');
check(userFullNameValue("O'Connor-Álvarez")==="O'Connor-Álvarez");
check(mb_strlen(userFullNameValue(str_repeat('Á',160)))===160);
foreach([str_repeat('Á',161),[],false,42,"Ana\nPérez","Ana\0Pérez","\xFF"] as $bad){
 try{userFullNameValue($bad);throw new RuntimeException('Invalid name accepted');}
 catch(HttpError $e){check($e->status===422&&$e->field==='full_name');}
}
echo "User name validation: 13 assertions passed\n";
