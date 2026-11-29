<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/http.php';
function objectCheck(bool $ok):void{if(!$ok)throw new RuntimeException('JSON object regression');}
objectCheck(decodeRequestObject('{}')===[]);
objectCheck(decodeRequestObject(" \n { \"value\": [1,2] }")===['value'=>[1,2]]);
foreach(['[]','[1]','null','true','"test"','123','{',''] as $raw){
    $rejected=false;try{decodeRequestObject($raw);}catch(HttpError $e){$rejected=true;}objectCheck($rejected);
}
echo "OK JSON object decoding\n";
