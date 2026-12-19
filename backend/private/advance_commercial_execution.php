<?php
declare(strict_types=1);

/** Match only commercial returns recorded by this ledger. Never import a legacy return implicitly. */
function advanceCheckReturnOrigins(PDO $db,int $biz,int $sale):void{
    $returns=advanceReversalRows($db,'SELECT * FROM customer_returns WHERE business_id=? AND sale_id=? FOR UPDATE',[$biz,$sale]);
    $serials=advanceReversalRows($db,'SELECT * FROM serial_sale_reversals WHERE business_id=? AND sale_id=? FOR UPDATE',[$biz,$sale]);
    $known=[];
    foreach(advanceReversalRows($db,'SELECT id,request_id,snapshot_json,snapshot_sha256 FROM advance_reversal_executions WHERE business_id=? AND sale_id=? FOR UPDATE',[$biz,$sale]) as $e){
        if(!hash_equals($e['snapshot_sha256'],hash('sha256',$e['snapshot_json'])))fail('Registro de reversión inconsistente.',409);
        $s=json_decode($e['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
        if(($s['kind']??null)!=='advance_commercial_v1')continue;
        $known[$s['return_id']]=[$e['request_id'],$s['amount_clp'],(int)$e['id']];
    }
    if(count($known)!==count($returns))fail('Devolución anterior sin conciliar.',409);
    foreach($returns as $r){
        $ref=$known[$r['id']]??null;
        if(!$ref||$ref[0]!==$r['request_id']||$ref[1]!== (int)$r['amount_clp'])fail('Origen financiero inconsistente.',409);
    }
    foreach($serials as $u){
        $ref=$known[$u['return_id']??0]??null;
        if(!$ref||!advanceReversalRows($db,'SELECT u.unit_id FROM advance_reversal_execution_units u JOIN advance_reversal_execution_items i ON i.business_id=u.business_id AND i.id=u.execution_item_id WHERE i.business_id=? AND i.execution_id=? AND u.unit_id=? FOR UPDATE',[$biz,$ref[2],$u['unit_id']]))fail('Reversión serial ajena al registro.',409);
    }
}

function advanceCommercialExecution(PDO $db,array $actor,int $sale,int $plan,int $warehouse,string $digest):array{
    $biz=(int)$actor['business_id'];$uid=(int)$actor['id'];
    $db->beginTransaction();
    try{
        originLockCompany($db,$biz);
        $old=advanceReversalRows($db,'SELECT id,executed_by,snapshot_json,snapshot_sha256 FROM advance_reversal_executions WHERE business_id=? AND sale_id=? AND plan_id=? FOR UPDATE',[$biz,$sale,$plan]);
        if($old){
            $r=$old[0];$s=json_decode($r['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
            if(!hash_equals($r['snapshot_sha256'],hash('sha256',$r['snapshot_json']))||($s['kind']??null)!=='advance_commercial_v1'||(int)$r['executed_by']!==$uid||$s['warehouse_id']!==$warehouse||!hash_equals($s['proposal_sha256'],$digest))fail('Ejecución previa distinta.',409);
            $db->commit();return ['id'=>(int)$r['id'],'already_recorded'=>true,'result'=>$s];
        }
        $candidate=advanceExecutionCandidate($db,$biz,$sale,$plan);
        $ctx=$candidate['context'];$proposal=$candidate['snapshot'];
        if($warehouse!==$ctx['warehouse_id']||!hash_equals(advanceReversalDigest($proposal),$digest))fail('Bodega o propuesta distinta.',409);
        $finance=advanceFinancePreview($db,$biz,$sale,$ctx,$proposal);
        if(!$finance['available']||$finance['estimated_gross_clp']<1)fail('Monto no conciliado.',409);
        $amount=$finance['estimated_gross_clp'];$request=$proposal['request_id'];
        $reason=$proposal['reason'];$balances=$ctx['balances'];$warranties=[];$modes=[];
        foreach($proposal['lines'] as $l){
            $balances[$l['sale_item_id']]['cancelled']=$l['cancelled_after'];
            $mode=$l['return_milli']>0?'return':'cancel';
            if(isset($modes[$l['sale_item_id']])&&$modes[$l['sale_item_id']]!==$mode)fail('Separa anulación y devolución de un mismo producto en dos propuestas.',409);
            $modes[$l['sale_item_id']]=$mode;
            if($l['return_milli']){
                if($l['unit_ids'])advanceSerialReturnReadiness($db,$biz,$sale,$warehouse,$l);
                $warranties[]=advanceWarrantyReturnEvidence($db,$biz,$sale,$l);
            }
        }
        $state=advanceCommitmentState($balances);
        $db->prepare("INSERT INTO customer_returns(business_id,sale_id,created_by,request_id,payload_hash,return_kind,item_condition,resolution,reason,amount_clp,refund_status) VALUES(?,?,?,?,?,'commercial','resellable','refund',?,?,'pending')")
           ->execute([$biz,$sale,$uid,$request,$digest,$reason,$amount]);
        $return=(int)$db->lastInsertId();
        $snapshot=['kind'=>'advance_commercial_v1','environment'=>'development','sale_id'=>$sale,'plan_id'=>$plan,'warehouse_id'=>$warehouse,'proposal_sha256'=>$digest,'return_id'=>$return,'amount_clp'=>$amount,'commitment_state'=>$state,'warranty_evidence'=>$warranties,'refund_confirmed'=>false,'fiscal_confirmed'=>false,'commission_confirmed'=>false];
        $db->prepare('INSERT INTO advance_reversal_executions(business_id,sale_id,plan_id,executed_by,request_id,snapshot_json,snapshot_sha256) VALUES(?,?,?,?,?,?,?)')
           ->execute([$biz,$sale,$plan,$uid,$request,advanceReversalJson($snapshot),advanceReversalDigest($snapshot)]);
        $id=(int)$db->lastInsertId();$items=[];
        foreach($proposal['lines'] as $k=>$l){
            $pid=$l['product_id'];$line=$l['sale_item_id'];$qty=$l['return_milli'];$movement=null;
            if($qty){
                $e=advanceReturnPhysicalEvidence($db,$biz,$sale,$warehouse,$l);
                if($l['unit_ids']){
                    serialReconcile($db,$biz,$pid,$e['global_before']/1000);
                    serialRestoreUnits($db,$actor,$sale,$line,$pid,$warehouse,$e['serial_numbers'],'commercial',$return,$reason);
                    $stock=titoRestoreSerialLocationStock($db,$biz,$pid,$warehouse,$qty/1000);
                    serialReconcile($db,$biz,$pid,(float)$stock);
                }else $stock=titoApplyLocationStock($db,$biz,$pid,$warehouse,$qty/1000);
                if(advanceMilli($stock)!==$e['global_after_if_restock'])fail('Reposición inconsistente.',409);
                move($db,$biz,$pid,$sale,$uid,'adjustment',advanceExecutionDecimal($qty),$stock,'Devolución anticipada #'.$return);
                $movement=(int)$db->lastInsertId();
            }
            $db->prepare('INSERT INTO advance_reversal_execution_items(business_id,execution_id,sale_id,sale_item_id,product_id,dispatch_id,cancelled_quantity,returned_quantity,stock_movement_id) VALUES(?,?,?,?,?,?,?,?,?)')
               ->execute([$biz,$id,$sale,$line,$pid,$l['dispatch_id'],advanceExecutionDecimal($l['cancel_milli']),advanceExecutionDecimal($qty),$movement]);
            $item=(int)$db->lastInsertId();
            foreach($l['unit_ids'] as $unit)$db->prepare('INSERT INTO advance_reversal_execution_units(business_id,execution_item_id,dispatch_id,product_id,unit_id) VALUES(?,?,?,?,?)')->execute([$biz,$item,$l['dispatch_id'],$pid,$unit]);
            $items[$line]??=['pid'=>$pid,'qty'=>0,'amount'=>0,'restock'=>0];
            $items[$line]['qty']+=$qty+$l['cancel_milli'];$items[$line]['amount']+=$finance['lines'][$k]['estimated_gross_clp'];$items[$line]['restock']+=$qty;
        }
        foreach($items as $line=>$i){
            $price=advanceReversalRows($db,'SELECT unit_price_clp FROM sale_items WHERE sale_id=? AND id=? FOR UPDATE',[$sale,$line])[0]['unit_price_clp'];
            $db->prepare('INSERT INTO customer_return_items(return_id,sale_item_id,product_id,quantity,unit_price_clp,amount_clp,restocked) VALUES(?,?,?,?,?,?,?)')->execute([$return,$line,$i['pid'],advanceExecutionDecimal($i['qty']),$price,$i['amount'],(int)($i['restock']===$i['qty'])]);
        }
        if($state!=='pending')$db->prepare("UPDATE serial_reservations SET status=?,closed_by=?,closed_at=UTC_TIMESTAMP() WHERE id=? AND business_id=? AND status='pending'")->execute([$state,$uid,$ctx['reservation_id'],$biz]);
        advanceReversalContext($db,$biz,$sale);
        $db->commit();return ['id'=>$id,'already_recorded'=>false,'result'=>$snapshot];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
