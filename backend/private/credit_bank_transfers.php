<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

// Phase 1: registration and preview only. No financial ledger writes.
function creditTransferReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='credit_bank_transfers' AND COLUMN_NAME IN ('id','business_id','client_id','bank_reference','amount_clp','transferred_on','created_by','request_id','payload_hash','created_at')");
    $ok=(int)$s->fetchColumn()===10;$s->closeCursor();return $ok;
}
function creditTransferParse(array $b):array{
    if(array_diff(array_keys($b),['request_id','client_id','bank_reference','amount_clp','transferred_on']))fail('Campos de transferencia inválidos.',422);
    $ref=$b['bank_reference']??null;
    if(!is_string($ref)||!preg_match('/^[A-Za-z0-9._-]{1,100}$/D',trim($ref)))fail('Referencia bancaria inválida.',422);
    $date=titoCreditDate($b['transferred_on']??null);
    if(!$date)fail('Indica la fecha de transferencia.',422);
    return ['client_id'=>titoCreditUnsigned($b['client_id']??null,'cliente',1),'bank_reference'=>strtoupper(trim($ref)),'amount_clp'=>titoCreditUnsigned($b['amount_clp']??null,'transferencia',1),'transferred_on'=>$date];
}
function creditTransferAllocation(mixed $rows,int $available):array{
    if($available<0||!is_array($rows)||!array_is_list($rows)||count($rows)<1||count($rows)>50)fail('Selecciona entre 1 y 50 ventas.',422);
    $out=[];$remaining=$available;
    foreach($rows as $row){
        if(!is_array($row)||array_diff(array_keys($row),['account_id','amount_clp']))fail('Campos de aplicación inválidos.',422);
        $id=titoCreditUnsigned($row['account_id']??null,'cuenta',1);
        $amount=titoCreditUnsigned($row['amount_clp']??null,'abono',1);
        if(isset($out[$id]))fail('La venta está repetida.',422);
        if($amount>$remaining)fail('La distribución supera el monto disponible.',409);
        $out[$id]=$amount;$remaining-=$amount;
    }
    ksort($out,SORT_NUMERIC);
    return ['amounts'=>$out,'allocated_clp'=>$available-$remaining,'remaining_clp'=>$remaining];
}
function registerCreditTransferRoutes(RouteCollectorProxy $group):void{
    $group->get('/credit/transfers',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$db=db();
        if(!creditTransferReady($db))return respond($response,['ready'=>false,'transfers'=>[],'total'=>0,'page'=>1]);
        $q=$request->getQueryParams();
        $page=filter_var($q['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
        if($page===false||array_diff(array_keys($q),['page']))fail('Filtro inválido.',422);
        $s=$db->prepare('SELECT COUNT(*) FROM credit_bank_transfers WHERE business_id=?');$s->execute([$biz]);$total=(int)$s->fetchColumn();$s->closeCursor();
        $s=$db->prepare('SELECT t.id,t.client_id,t.bank_reference,t.amount_clp,t.transferred_on,t.created_at,c.name AS client_name FROM credit_bank_transfers t JOIN habitual_clients c ON c.id=t.client_id AND c.business_id=t.business_id WHERE t.business_id=? ORDER BY t.id DESC LIMIT 50 OFFSET '.(($page-1)*50));$s->execute([$biz]);$rows=$s->fetchAll();$s->closeCursor();
        return respond($response,['ready'=>true,'transfers'=>$rows,'total'=>$total,'page'=>$page,'preview_only'=>true]);
    });
    $group->post('/credit/transfers',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$db=db();
        if(!creditTransferReady($db))fail('Instala SQL 100 en pruebas.',503);
        $b=requestBody($request);$rid=titoCreditUuid($b['request_id']??null);$p=creditTransferParse($b);
        $hash=hash('sha256',json_encode([$uid,$p],JSON_THROW_ON_ERROR));
        try{
            $db->beginTransaction();originLockCompany($db,$biz);
            $s=$db->prepare('SELECT id,payload_hash FROM credit_bank_transfers WHERE business_id=? AND request_id=?');$s->execute([$biz,$rid]);$prior=$s->fetch();$s->closeCursor();
            if($prior){if(!hash_equals($prior['payload_hash'],$hash))fail('Identificador reutilizado con otros datos.',409);$db->commit();return respond($response,['transfer_id'=>(int)$prior['id'],'already_recorded'=>true,'money_received'=>false]);}
            if($p['transferred_on']>quoteToday())fail('La fecha no puede ser futura.',422);
            $s=$db->prepare('SELECT id FROM habitual_clients WHERE business_id=? AND id=?');$s->execute([$biz,$p['client_id']]);$exists=$s->fetchColumn();$s->closeCursor();if(!$exists)fail('Cliente no encontrado.',404);
            $s=$db->prepare('SELECT id FROM credit_bank_transfers WHERE business_id=? AND bank_reference=?');$s->execute([$biz,$p['bank_reference']]);$duplicate=$s->fetchColumn();$s->closeCursor();if($duplicate)fail('Referencia ya registrada en esta empresa.',409);
            $s=$db->prepare('INSERT INTO credit_bank_transfers(business_id,client_id,bank_reference,amount_clp,transferred_on,created_by,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$p['client_id'],$p['bank_reference'],$p['amount_clp'],$p['transferred_on'],$uid,$rid,$hash]);$id=(int)$db->lastInsertId();$s->closeCursor();$db->commit();
            return respond($response,['transfer_id'=>$id,'money_received'=>false],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/credit/transfers/{id:[0-9]+}/preview',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$db=db();if(!creditTransferReady($db))fail('Instala SQL 100 en pruebas.',503);
        $b=requestBody($request);if(array_diff(array_keys($b),['allocations']))fail('Campos no permitidos.',422);
        try{
            $db->beginTransaction();originLockCompany($db,$biz);
            $s=$db->prepare('SELECT client_id,amount_clp FROM credit_bank_transfers WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,(int)$args['id']]);$t=$s->fetch();$s->closeCursor();if(!$t)fail('Transferencia no encontrada.',404);
            $plan=creditTransferAllocation($b['allocations']??null,(int)$t['amount_clp']);$rows=[];
            foreach($plan['amounts'] as $id=>$amount){
                $account=titoCreditAccountLock($db,$biz,$id);
                if((int)$account['client_id']!==(int)$t['client_id']||$account['status']!=='active'||$account['sale_status']!=='completed')fail('Selecciona cuentas vigentes del mismo cliente.',409);
                if(creditMixedPieRead($db,$biz,$id))fail('Cuenta con pie mixto no habilitada para esta distribución.',409);
                $tot=titoCreditTotals($db,$biz,$id,(int)$account['original_total_clp']);
                if($amount>$tot['balance_clp'])fail('El abono supera el saldo de una venta.',409);
                $rows[]=['account_id'=>$id,'sale_id'=>(int)$account['sale_id'],'amount_clp'=>$amount,'balance_before_clp'=>$tot['balance_clp'],'balance_after_clp'=>$tot['balance_clp']-$amount];
            }
            $db->commit();return respond($response,['preview_only'=>true,'allocations'=>$rows,'allocated_clp'=>$plan['allocated_clp'],'remaining_clp'=>$plan['remaining_clp']]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
