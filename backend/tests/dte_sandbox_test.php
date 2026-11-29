<?php
declare(strict_types=1);
require __DIR__.'/../private/dte_sandbox.php';
function sandboxCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Estado sandbox incorrecto');}
sandboxCheck(dteSandboxResult(200,'{"TOKEN":"test-token","FOLIO":12}')['status']==='provider_confirmed');
foreach([[200,'{"FOLIO":12}'],[200,'{"TOKEN":"x","FOLIO":0}'],[200,'{"TOKEN":"x","FOLIO":12,"error":{"code":"OF-06"}}'],[200,'{"TOKEN":"x","FOLIO":10000000000}'],[429,'{}'],[0,null],[500,'{"TOKEN":"x","FOLIO":12}'],[400,'{"error":{"code":"OF-06"}}']] as [$h,$r])sandboxCheck(dteSandboxResult($h,$r)['status']==='uncertain');
sandboxCheck(dteSandboxResult(400,'{"error":{"code":"OF-06"}}')['provider_code']==='OF-06');
sandboxCheck(dteSandboxHash(['a'=>1])===dteSandboxHash(['a'=>1]));
sandboxCheck(preg_match('/^[a-f0-9-]{36}$/D',dteSandboxUuid())===1);
echo "OK sandbox result classification\n";
