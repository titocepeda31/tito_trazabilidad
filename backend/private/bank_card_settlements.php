<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function bankCardReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('bank_card_settlements','bank_card_settlement_lines')");
    $n=(int)$s->fetchColumn();$s->closeCursor();if($n===1)fail('Instalación parcial de SQL 048; completa ambas tablas.',503);return $n===2;
}
function bankCardHistory(PDO $db,int $biz,string $month,string $sourceFrom,string $sourceTo):array{
    if(!bankCardReady($db))return [];
    $s=$db->prepare('SELECT g.id,g.bank_entry_id,g.period_month,g.gross_clp,g.fee_clp,g.net_clp,g.provider_reference,g.reason,g.created_by,g.created_at,g.active_slot,g.reversed_by,g.reversed_at,g.reverse_reason,b.booked_on,b.account_label,b.bank_reference FROM bank_card_settlements g JOIN bank_statement_entries b ON b.id=g.bank_entry_id AND b.business_id=g.business_id WHERE g.business_id=? AND (g.period_month=? OR EXISTS(SELECT 1 FROM bank_card_settlement_lines x WHERE x.business_id=g.business_id AND x.settlement_id=g.id AND x.source_on>=? AND x.source_on<?)) ORDER BY g.id DESC LIMIT 4001');
    $s->execute([$biz,$month,$sourceFrom,$sourceTo]);$groups=$s->fetchAll();$s->closeCursor();if(count($groups)>4000)fail('Historial de liquidaciones demasiado grande.',409);
    $s=$db->prepare('SELECT l.settlement_id,l.source_kind,l.source_id,l.source_on,l.amount_clp,l.active_slot FROM bank_card_settlement_lines l JOIN bank_card_settlements g ON g.id=l.settlement_id AND g.business_id=l.business_id WHERE l.business_id=? AND (g.period_month=? OR EXISTS(SELECT 1 FROM bank_card_settlement_lines x WHERE x.business_id=g.business_id AND x.settlement_id=g.id AND x.source_on>=? AND x.source_on<?)) ORDER BY l.id LIMIT 20001');
    $s->execute([$biz,$month,$sourceFrom,$sourceTo]);$rows=$s->fetchAll();$s->closeCursor();if(count($rows)>20000)fail('Historial de líneas demasiado grande.',409);$lines=[];
    foreach($rows as $r)$lines[(int)$r['settlement_id']][]=$r;
    foreach($groups as &$g){
        $g['lines']=$lines[(int)$g['id']]??[];
        if(count($g['lines'])<2||array_sum(array_map(static fn($r)=>(int)$r['amount_clp'],$g['lines']))!==(int)$g['gross_clp'])fail('Liquidación inconsistente.',409);
        foreach($g['lines'] as $l)if(($l['active_slot']===null)!==($g['active_slot']===null))fail('Estado de liquidación inconsistente.',409);
    }unset($g);return $groups;
}
function bankCardAmounts(array $sources,int $fee,int $bankAmount,string $bankDate):array{
    if(count($sources)<2||count($sources)>100)fail('Selecciona entre 2 y 100 cobros.',422);
    $gross=0;foreach($sources as $s){
        if($s['method']!=='tarjeta'||$s['direction']!=='in'||$s['source_status']==='voided'||$s['date']>$bankDate||$s['match_id'])fail('Cobro de tarjeta no elegible para liquidación agrupada.',409);
        $v=(int)$s['amount_clp'];if($v<=0||$gross>1000000000000-$v)fail('Monto de liquidación fuera de rango.',422);$gross+=$v;
    }
    if($fee<0||$fee>=$gross||$gross-$fee!==$bankAmount)fail('Bruto menos comisión debe coincidir exactamente con el depósito.',409);
    return ['gross'=>$gross,'fee'=>$fee,'net'=>$bankAmount];
}
function registerBankCardRoutes(RouteCollectorProxy $group):void{
    $group->post('/reports/bank-reconciliation/card-settlement',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','month','bank_entry_id','sources','fee_clp','provider_reference','reason','include_previous'])||!is_string($b['month']??null)||!is_array($b['sources']??null)||!array_is_list($b['sources'])||count($b['sources'])<2||count($b['sources'])>100)fail('Solicitud de liquidación inválida.',422);
        $w=titoMonthlyWindow($b['month']);$bid=titoCreditUnsigned($b['bank_entry_id']??null,'cartola',1);$fee=titoCreditUnsigned($b['fee_clp']??null,'comisión');$ref=titoCreditString($b,'provider_reference',120,true);$reason=titoCreditString($b,'reason',250,true);$rid=titoCreditUuid($b['request_id']??null);
        $keys=[];foreach($b['sources'] as $s){
            if(!is_array($s)||array_diff(array_keys($s),['kind','id'])||!in_array($s['kind']??null,['sale','credit_payment','advance_receipt','sale_payment_line'],true))fail('Origen inválido.',422);
            $id=titoCreditUnsigned($s['id']??null,'origen',1);$k=$s['kind'].':'.$id;if(isset($keys[$k]))fail('Origen repetido.',422);$keys[$k]=true;
        }ksort($keys,SORT_STRING);
        $previous=bankReconPrevious($b['include_previous']??false);$canonical=[$uid,$w['month'],$bid,array_keys($keys),$fee,$ref,$reason];if($previous)$canonical[]=['include_previous'=>true];$hash=hash('sha256',monthlyClosureJson($canonical));$db=db();$db->beginTransaction();try{
            originLockCompany($db,$biz);if(!bankReconReady($db)||!bankCardReady($db))fail('Instala SQL 047 y 048.',503);
            $s=$db->prepare('SELECT id,payload_hash FROM bank_card_settlements WHERE business_id=? AND request_id=?');$s->execute([$biz,$rid]);$prior=$s->fetch();$s->closeCursor();if($prior){if(!hash_equals($prior['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'settlement_id'=>(int)$prior['id']]);}
            $data=bankReconLoad($db,$biz,$w,$previous);$bank=null;$sources=[];foreach($data['entries'] as $r)if((int)$r['id']===$bid)$bank=$r;foreach($data['sources'] as $r)if(isset($keys[$r['kind'].':'.$r['id']]))$sources[]=$r;
            if(!$bank||$bank['match_id']||($bank['reserved_transfer_id']??null)!==null||$bank['direction']!=='in'||count($sources)!==count($keys))fail('Depósito o cobros no disponibles.',409);
            foreach($sources as $source)if($source['kind']==='sale_payment_line'&&!bankMixedSourceReady($db,'bank_card_settlement_lines'))fail('Falta SQL 094 para liquidar componentes de tarjeta.',503);
            $v=bankCardAmounts($sources,$fee,(int)$bank['amount_clp'],$bank['booked_on']);
            $s=$db->prepare('INSERT INTO bank_card_settlements(business_id,bank_entry_id,period_month,gross_clp,fee_clp,net_clp,provider_reference,reason,created_by,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$bid,$w['month'],$v['gross'],$v['fee'],$v['net'],$ref,$reason,$uid,$rid,$hash]);$id=(int)$db->lastInsertId();
            $s=$db->prepare('INSERT INTO bank_card_settlement_lines(business_id,settlement_id,source_kind,source_id,source_on,amount_clp) VALUES(?,?,?,?,?,?)');foreach($sources as $r)$s->execute([$biz,$id,$r['kind'],$r['id'],$r['date'],$r['amount_clp']]);
            $db->commit();return respond($response,['ok'=>true,'settlement_id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/reports/bank-reconciliation/card-settlement-reverse',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','settlement_id','reason']))fail('Solicitud inválida.',422);
        $id=titoCreditUnsigned($b['settlement_id']??null,'liquidación',1);$reason=titoCreditString($b,'reason',250,true);if(mb_strlen($reason)<5)fail('Explica motivo de desvinculación.',422);$rid=titoCreditUuid($b['request_id']??null);
        $hash=hash('sha256',monthlyClosureJson([$uid,$id,$reason]));$db=db();$db->beginTransaction();try{
            originLockCompany($db,$biz);if(!bankReconReady($db)||!bankCardReady($db))fail('Instala SQL 047 y 048.',503);
            $s=$db->prepare('SELECT id,reverse_payload_hash FROM bank_card_settlements WHERE business_id=? AND reverse_request_id=?');$s->execute([$biz,$rid]);$prior=$s->fetch();$s->closeCursor();if($prior){if(!hash_equals($prior['reverse_payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'settlement_id'=>(int)$prior['id']]);}
            $s=$db->prepare('UPDATE bank_card_settlements SET active_slot=NULL,reversed_by=?,reversed_at=CURRENT_TIMESTAMP,reverse_reason=?,reverse_request_id=?,reverse_payload_hash=? WHERE business_id=? AND id=? AND active_slot=1');$s->execute([$uid,$reason,$rid,$hash,$biz,$id]);if($s->rowCount()!==1)fail('Liquidación vigente no encontrada.',409);
            $s=$db->prepare('UPDATE bank_card_settlement_lines SET active_slot=NULL WHERE business_id=? AND settlement_id=? AND active_slot=1');$s->execute([$biz,$id]);if($s->rowCount()<2)fail('Liquidación inconsistente.',409);
            $db->commit();return respond($response,['ok'=>true,'settlement_id'=>$id]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
