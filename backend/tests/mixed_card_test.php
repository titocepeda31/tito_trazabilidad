<?php
require_once __DIR__.'/../private/mixed_payments.php';
function cardCheck($x){if(!$x)throw new RuntimeException('Card gate regression');}
foreach(['debito','tarjeta_credito'] as $m){
 $p=['financed_clp'=>0,'lines'=>[['method'=>'efectivo','amount_clp'=>400],['method'=>$m,'amount_clp'=>600,'reference'=>'QA-CARD']]];
 cardCheck(mixedCashCardPilotPlan($p));cardCheck(!mixedCashTransferPilotPlan($p));cardCheck(!mixedPaymentPilotAllowed(999,$p));
 putenv('TITO_MIXED_CASH_CARD_QA_999=1');cardCheck(mixedPaymentPilotAllowed(999,$p));cardCheck(!mixedPaymentPilotAllowed(998,$p));
 $p['financed_clp']=1;cardCheck(!mixedCashCardPilotPlan($p));$p['financed_clp']=0;$p['lines'][1]['reference']=null;cardCheck(!mixedCashCardPilotPlan($p));
 putenv('TITO_MIXED_CASH_CARD_QA_999');
}
echo "Cash/card independent company gate PASS\n";
