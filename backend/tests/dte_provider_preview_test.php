<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/dte_provider_preview.php';
function checkPreview(bool $ok):void{if(!$ok)throw new RuntimeException('Precio fiscal incorrecto.');}
checkPreview(dteProviderUnit(1000000,'1.000')===['quantity'=>1,'price'=>1000000]);
checkPreview(dteProviderUnit(100,'2.500')===['quantity'=>2.5,'price'=>40]);
checkPreview(dteProviderUnit(1,'8')===['quantity'=>8,'price'=>0.125]);
foreach([[100,'3'],[0,'1'],[100,'0'],[100,'1e2']] as [$amount,$quantity]){
 $rejected=false;try{dteProviderUnit($amount,$quantity);}catch(HttpError $e){$rejected=true;}checkPreview($rejected);
}
checkPreview(dteProviderReviewContent(['expected_review_id'=>3,'preview_hash'=>'x','lines'=>[1]])===['lines'=>[1]]);
echo "OK: vista previa de precio fiscal\n";
