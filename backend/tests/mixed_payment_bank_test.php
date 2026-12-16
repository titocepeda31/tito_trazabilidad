<?php
declare(strict_types=1);
require_once __DIR__.'/../private/bootstrap.php';
require_once __DIR__.'/../private/bank_reconciliation.php';
require_once __DIR__.'/../private/bank_card_settlements.php';
function mixedBankCheck(bool $ok,string $msg):void{if(!$ok)throw new RuntimeException($msg);}
function mixedBankReject(callable $f):void{try{$f();}catch(HttpError $e){return;}throw new RuntimeException('Movimiento inválido aceptado.');}
mixedBankCheck(bankReconInstrument('debito')==='tarjeta'&&bankReconInstrument('tarjeta_credito')==='tarjeta','Compatibilidad con liquidación de tarjetas');
mixedBankCheck(bankReconInstrument('transferencia')==='transferencia','Transferencia mantiene su tipo');
$base=['kind'=>'sale_payment_line','id'=>1,'instrument'=>'debito','method'=>'tarjeta','direction'=>'in','source_status'=>'completed','date'=>'2026-12-15','match_id'=>null,'amount_clp'=>150000];
$second=array_replace($base,['id'=>2,'instrument'=>'tarjeta_credito','amount_clp'=>250000]);
mixedBankCheck(bankReconExpected($base,3000)===147000,'Conciliación individual neta de comisión');
mixedBankCheck(bankCardAmounts([$base,$second],8000,392000,'2026-12-16')===['gross'=>400000,'fee'=>8000,'net'=>392000],'Liquidación de componentes por monto real');
mixedBankReject(fn()=>bankCardAmounts([$base,$second],8000,391999,'2026-12-16'));
mixedBankReject(fn()=>bankCardAmounts([$base,array_replace($second,['match_id'=>42])],8000,392000,'2026-12-16'));
mixedBankReject(fn()=>bankReconExpected(array_replace($base,['method'=>'transferencia']),3000));
echo "OK conciliación de componentes mixtos\n";
