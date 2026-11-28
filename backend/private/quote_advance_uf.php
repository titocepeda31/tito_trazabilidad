<?php
declare(strict_types=1);

/** Los pagos UF conservan el dinero recibido y las millonésimas de UF amortizadas. */
function quoteAdvanceUFReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='quote_advance_uf_snapshots'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function quoteAdvanceUFScaled(string $v):int{
    if(!preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,6})?$/D',$v))fail('Saldo UF fuera de rango.',422);
    return titoCurrencyScaled($v,6,12);
}
function quoteAdvanceUFClp(int $micros,int $cents):int{
    if($micros<0||$cents<=0||$cents>99999999)fail('Referencia UF inválida.',422);
    $whole=intdiv($micros,100000000);
    if($whole>intdiv(1000000000000,$cents))fail('Importe UF fuera de rango.',422);
    return $whole*$cents+titoCommercialRound(($micros%100000000)*$cents,100000000);
}
function quoteAdvanceUFCredit(int $amount,int $cents,int $remaining):int{
    if($amount<=0||$remaining<=0||$cents<=0||$cents>99999999)fail('No queda saldo UF por anticipar.',422);
    $closing=quoteAdvanceUFClp($remaining,$cents);
    if($amount>$closing)fail('El anticipo supera el saldo pendiente en UF.',422);
    if($amount===$closing)return $remaining;
    $whole=intdiv($amount,$cents);
    if($whole>intdiv(PHP_INT_MAX-100000000,100000000))fail('Anticipo fuera de rango.',422);
    $micros=$whole*100000000+titoCommercialRound(($amount%$cents)*100000000,$cents);
    if($micros<=0||$micros>=$remaining)fail('Importe insuficiente o redondeo inválido.',422);
    return $micros;
}
function quoteAdvanceUFBook(PDO $db,int $biz,int $qid,array $v,array $cash):array{
    if(!quoteAdvanceUFReady($db))fail('Instala SQL 044 para anticipos UF.',503);
    $s=$db->prepare("SELECT m.id,m.kind,m.amount_clp,m.created_at,u.quote_version_id,u.movement_date,u.reference_date,u.uf_rate_id,u.clp_per_uf,u.amount_uf,u.reverses_movement_id FROM quote_advance_movements m LEFT JOIN quote_advance_uf_snapshots u ON u.movement_id=m.id AND u.business_id=m.business_id AND u.quote_id=m.quote_id WHERE m.business_id=? AND m.quote_id=? ORDER BY m.id");
    $s->execute([$biz,$qid]);$rows=$s->fetchAll();$s->closeCursor();
    $receipts=[];$reversed=[];$paid=0;$receivedClp=0;
    foreach($rows as $r){
        if($r['uf_rate_id']===null||(int)$r['quote_version_id']!==(int)$v['version_id'])fail('Historial UF incompleto o versión inconsistente.',409);
        $id=(int)$r['id'];$u=quoteAdvanceUFScaled((string)$r['amount_uf']);$clp=(int)$r['amount_clp'];
        if($r['kind']==='receipt'){
            if($r['reverses_movement_id']!==null||$u<=0||$paid>PHP_INT_MAX-$u)fail('Anticipo UF inconsistente.',409);
            $receipts[$id]=$r;$paid+=$u;$receivedClp+=$clp;
        }else{
            $ref=(int)$r['reverses_movement_id'];$old=$receipts[$ref]??null;
            if(!$old||isset($reversed[$ref])||$u!==quoteAdvanceUFScaled((string)$old['amount_uf'])||$clp!==(int)$old['amount_clp']||(int)$r['uf_rate_id']!==(int)$old['uf_rate_id'])fail('Reversión UF inconsistente.',409);
            $reversed[$ref]=true;$paid-=$u;$receivedClp-=$clp;
        }
    }
    $total=quoteAdvanceUFScaled((string)$v['total_uf']);
    if($paid<0||$paid>$total||$receivedClp!==$cash['available_clp']||$cash['applied_clp']!==0)fail('Libro de anticipos UF inconsistente.',409);
    $remaining=$total-$paid;$day=quoteToday();$rate=titoCurrencyRate($db,$biz,$day);
    $cents=$rate?titoCurrencyScaled((string)$rate['clp_per_uf'],2,6):0;
    return ['total_uf'=>titoDraftDecimal($total,6),'paid_uf'=>titoDraftDecimal($paid,6),'remaining_uf'=>titoDraftDecimal($remaining,6),'available_clp'=>$receivedClp,'remaining_clp'=>$rate?quoteAdvanceUFClp($remaining,$cents):null,'rate'=>$rate,'date'=>$day,'refundable'=>array_values(array_filter($receipts,static fn($r)=>!isset($reversed[(int)$r['id']]))),'movements'=>$rows];
}
/** Conciliación comercial informativa: no modifica venta, caja ni deuda. */
function quoteAdvanceUFSettlementReview(array $book,int $todayReference):array{
    $total=quoteAdvanceUFScaled((string)$book['total_uf']);
    $paid=quoteAdvanceUFScaled((string)$book['paid_uf']);
    $remaining=quoteAdvanceUFScaled((string)$book['remaining_uf']);
    $cash=(int)$book['available_clp'];
    if(!$book['rate']||$book['remaining_clp']===null)fail('No hay UF registrada para liquidar hoy.',409);
    if($paid>$total||$remaining!==$total-$paid||$cash<0||$cash>1000000000000||$todayReference<0||$todayReference>1000000000000)fail('Conciliación UF inconsistente.',409);
    $rate=$book['rate'];
    $cents=titoCurrencyScaled((string)$rate['clp_per_uf'],2,6);
    $due=quoteAdvanceUFClp($remaining,$cents);
    if($due!==(int)$book['remaining_clp']||$due<0||$due>1000000000000-$cash)fail('Importe de liquidación inconsistente.',409);
    $effective=$cash+$due;
    return ['preview_only'=>true,'total_uf'=>$book['total_uf'],'paid_uf'=>$book['paid_uf'],'remaining_uf'=>$book['remaining_uf'],'paid_clp'=>$cash,'remaining_clp'=>$due,'effective_total_clp'=>$effective,'today_reference_clp'=>$todayReference,'difference_clp'=>$effective-$todayReference,'reference_date'=>$book['date'],'rate_id'=>(int)$rate['id'],'clp_per_uf'=>(string)$rate['clp_per_uf'],'receipts'=>array_map(static fn($r)=>['movement_id'=>(int)$r['id'],'movement_date'=>$r['movement_date'],'amount_clp'=>(int)$r['amount_clp'],'amount_uf'=>$r['amount_uf'],'clp_per_uf'=>$r['clp_per_uf']],$book['refundable'])];
}
function quoteAdvanceUFPrepare(PDO $db,int $biz,int $qid,array $v,array $cash,array $body,string $kind,int $amount):array{
    $book=quoteAdvanceUFBook($db,$biz,$qid,$v,$cash);
    if($kind==='receipt'){
        if(isset($body['reverses_movement_id']))fail('No corresponde indicar reversión.',422);
        $rate=$book['rate'];$rateId=$body['uf_rate_id']??null;
        if(!$rate||!is_int($rateId)||$rateId!==(int)$rate['id'])fail('Revisa la UF del día antes de recibir el anticipo.',409);
        $micros=quoteAdvanceUFCredit($amount,titoCurrencyScaled((string)$rate['clp_per_uf'],2,6),quoteAdvanceUFScaled($book['remaining_uf']));
        return ['movement_date'=>$book['date'],'uf_rate_id'=>$rateId,'reference_date'=>$rate['rate_on'],'clp_per_uf'=>$rate['clp_per_uf'],'amount_uf'=>titoDraftDecimal($micros,6),'reverses_movement_id'=>null];
    }
    if(isset($body['uf_rate_id']))fail('La devolución usa la referencia histórica del anticipo.',422);
    $ref=originId($body['reverses_movement_id']??null,'reverses_movement_id');
    foreach($book['refundable'] as $r)if((int)$r['id']===$ref){
        if($amount!==(int)$r['amount_clp'])fail('Por ahora la devolución UF debe revertir íntegramente un anticipo.',422);
        return ['movement_date'=>$book['date'],'uf_rate_id'=>(int)$r['uf_rate_id'],'reference_date'=>$r['reference_date'],'clp_per_uf'=>$r['clp_per_uf'],'amount_uf'=>$r['amount_uf'],'reverses_movement_id'=>$ref];
    }
    fail('Anticipo no disponible para devolución.',409);
}
function quoteAdvanceUFStore(PDO $db,int $biz,int $qid,int $mid,array $v,array $snap):void{
    $s=$db->prepare('INSERT INTO quote_advance_uf_snapshots(movement_id,business_id,quote_id,quote_version_id,movement_date,uf_rate_id,reference_date,clp_per_uf,amount_uf,reverses_movement_id) VALUES(?,?,?,?,?,?,?,?,?,?)');
    $s->execute([$mid,$biz,$qid,$v['version_id'],$snap['movement_date'],$snap['uf_rate_id'],$snap['reference_date'],$snap['clp_per_uf'],$snap['amount_uf'],$snap['reverses_movement_id']]);
}
