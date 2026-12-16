<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
require_once __DIR__.'/credit_cheque_collections.php';

// RT-012 phase 1: custody of documents, not a receipt of money.
function creditChequeReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND ((TABLE_NAME='credit_cheques' AND COLUMN_NAME IN ('id','business_id','account_id','client_id','bank_name','cheque_number','amount_clp','cheque_on','received_on','expected_collection_on','status','created_by','created_at')) OR (TABLE_NAME='credit_cheque_events' AND COLUMN_NAME IN ('id','business_id','cheque_id','actor_id','request_id','payload_hash','previous_status','new_status','reference','reason','created_at')))");
    $ok=(int)$s->fetchColumn()===24;$s->closeCursor();return $ok;
}
function creditChequeParse(array $b,string $today):array{
    if(array_diff(array_keys($b),['request_id','account_id','bank_name','cheque_number','amount_clp','cheque_on','expected_collection_on']))fail('Campos de cheque no permitidos.',422);
    $bank=titoCreditString($b,'bank_name',80,true);
    $bank=mb_strtoupper(preg_replace('/\s+/u',' ',$bank)??$bank);
    $number=titoCreditString($b,'cheque_number',60,true);
    if(!preg_match('/^[0-9A-Za-z-]{1,60}$/D',$number))fail('Número de cheque inválido; conserva los ceros iniciales.',422);
    $date=titoCreditDate($b['cheque_on']??null);$due=titoCreditDate($b['expected_collection_on']??null);
    if(!$date||!$due||$due<$date||$due<$today)fail('Indica fecha del cheque y fecha de cobro prevista no anterior a ambas fechas.',422);
    return ['account_id'=>titoCreditUnsigned($b['account_id']??null,'cuenta',1),'bank_name'=>$bank,'cheque_number'=>strtoupper($number),'amount_clp'=>titoCreditUnsigned($b['amount_clp']??null,'cheque',1),'cheque_on'=>$date,'expected_collection_on'=>$due];
}
function creditChequeTransition(string $from,string $to,?string $reference,?string $reason):void{
    $allowed=['received'=>['deposited','cancelled','rejected'],'deposited'=>['rejected','collected']];
    if(!in_array($to,$allowed[$from]??[],true))fail('Cambio de estado no permitido.',409);
    if(in_array($to,['deposited','collected'],true)&&$reference===null)fail('Indica la referencia bancaria del movimiento.',422);
    if(in_array($to,['rejected','cancelled'],true)&&($reason===null||mb_strlen($reason)<5))fail('Indica el motivo (al menos cinco caracteres).',422);
}
function creditChequeCoverage(int $balance,int $held,int $amount):void{
    if($balance<=0||$held<0||$held>$balance||$amount<=0||$amount>$balance-$held)fail('El cheque supera el saldo sin respaldo de documentos. Revisa los abonos existentes.',409);
}
function creditChequeEventPrior(PDO $db,int $biz,string $rid,string $hash):?int{
    $s=$db->prepare('SELECT cheque_id,payload_hash FROM credit_cheque_events WHERE business_id=? AND request_id=?');$s->execute([$biz,$rid]);$r=$s->fetch();$s->closeCursor();
    if(!$r)return null;
    if(!hash_equals($r['payload_hash'],$hash))fail('Identificador de operación reutilizado con otros datos.',409);
    return (int)$r['cheque_id'];
}
function creditChequeEvent(PDO $db,int $biz,int $id,int $uid,string $rid,string $hash,?string $from,string $to,?string $ref,?string $reason):void{
    if(!$db->inTransaction())throw new RuntimeException('Evento fuera de transacción.');
    $s=$db->prepare('INSERT INTO credit_cheque_events(business_id,cheque_id,actor_id,request_id,payload_hash,previous_status,new_status,reference,reason) VALUES(?,?,?,?,?,?,?,?,?)');$s->execute([$biz,$id,$uid,$rid,$hash,$from,$to,$ref,$reason]);$s->closeCursor();
}
function creditChequeHash(array $data):string{return hash('sha256',json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));}
function registerCreditChequeRoutes(RouteCollectorProxy $group):void{
    $group->get('/credit/cheques',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$db=db();
        if(!creditChequeReady($db))return respond($response,['ready'=>false,'cheques'=>[],'total'=>0,'page'=>1]);
        $q=$request->getQueryParams();if(array_diff(array_keys($q),['page','status','q']))fail('Filtro inválido.',422);
        $page=filter_var($q['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
        $state=$q['status']??'all';$needle=titoCreditString($q,'q',100);
        if($page===false||!in_array($state,['all','received','deposited','collected','rejected','cancelled','overdue'],true))fail('Filtro inválido.',422);
        $from=' FROM credit_cheques x JOIN credit_accounts c ON c.id=x.account_id AND c.business_id=x.business_id AND c.client_id=x.client_id JOIN habitual_clients h ON h.id=x.client_id AND h.business_id=x.business_id WHERE x.business_id=?';
        $args=[$biz];if($state==='overdue'){$from.=" AND x.status IN ('received','deposited') AND x.expected_collection_on<?";$args[]=quoteToday();}elseif($state!=='all'){$from.=' AND x.status=?';$args[]=$state;}
        if($needle!==null){$from.=' AND (LOCATE(?,h.name)>0 OR LOCATE(?,x.cheque_number)>0 OR CAST(c.sale_id AS CHAR)=?)';array_push($args,$needle,$needle,$needle);}
        $s=$db->prepare('SELECT COUNT(*)'.$from);$s->execute($args);$total=(int)$s->fetchColumn();$s->closeCursor();
        $offset=($page-1)*50;$s=$db->prepare('SELECT x.*,h.name AS client_name,c.sale_id,c.status AS account_status'.$from." ORDER BY x.expected_collection_on,x.id LIMIT 50 OFFSET ".$offset);$s->execute($args);$rows=$s->fetchAll();$s->closeCursor();
        return respond($response,['ready'=>true,'cheques'=>$rows,'total'=>$total,'page'=>$page,'today'=>quoteToday(),'collection_ready'=>creditChequeCollectionReady($db)]);
    });
    $group->get('/credit/cheques/{id:[0-9]+}/events',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$db=db();$id=(int)$args['id'];if(!creditChequeReady($db))fail('Instala SQL 098.',503);
        $s=$db->prepare('SELECT id FROM credit_cheques WHERE business_id=? AND id=?');$s->execute([$biz,$id]);$exists=$s->fetchColumn();$s->closeCursor();if(!$exists)fail('Cheque no encontrado.',404);
        $s=$db->prepare('SELECT e.id,e.previous_status,e.new_status,e.reference,e.reason,e.created_at,u.email AS actor FROM credit_cheque_events e JOIN users u ON u.id=e.actor_id AND u.business_id=e.business_id WHERE e.business_id=? AND e.cheque_id=? ORDER BY e.id DESC');$s->execute([$biz,$id]);return respond($response,['events'=>$s->fetchAll()]);
    });
    $group->post('/credit/cheques',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$db=db();if(!creditChequeReady($db))fail('Instala SQL 098.',503);
        $b=requestBody($request);$rid=titoCreditUuid($b['request_id']??null);$today=quoteToday();
        // Parse dates without applying today's boundary to an exact retry.
        $p=creditChequeParse($b,'0001-01-01');$hash=creditChequeHash(['receive',$p]);
        try{
            $db->beginTransaction();originLockCompany($db,$biz);
            $prior=creditChequeEventPrior($db,$biz,$rid,$hash);if($prior!==null){$db->commit();return respond($response,['cheque_id'=>$prior,'already_recorded'=>true]);}
            if($p['expected_collection_on']<$today)fail('La fecha de cobro prevista no puede ser anterior a hoy.',422);
            $account=titoCreditAccountLock($db,$biz,$p['account_id']);if($account['status']!=='active'||$account['sale_status']!=='completed')fail('La venta a crédito debe estar vigente.',409);
            $tot=titoCreditTotals($db,$biz,$p['account_id'],(int)$account['original_total_clp']);
            $s=$db->prepare("SELECT COALESCE(SUM(amount_clp),0) FROM credit_cheques WHERE business_id=? AND account_id=? AND status IN ('received','deposited')");$s->execute([$biz,$p['account_id']]);$held=(int)$s->fetchColumn();$s->closeCursor();
            creditChequeCoverage($tot['balance_clp'],$held,$p['amount_clp']);
            $s=$db->prepare('SELECT id FROM credit_cheques WHERE business_id=? AND client_id=? AND bank_name=? AND cheque_number=?');$s->execute([$biz,$account['client_id'],$p['bank_name'],$p['cheque_number']]);$duplicate=$s->fetchColumn();$s->closeCursor();if($duplicate)fail('Este número de cheque ya está registrado para el cliente y banco.',409);
            $s=$db->prepare("INSERT INTO credit_cheques(business_id,account_id,client_id,bank_name,cheque_number,amount_clp,cheque_on,received_on,expected_collection_on,created_by) VALUES(?,?,?,?,?,?,?,?,?,?)");
            $s->execute([$biz,$p['account_id'],$account['client_id'],$p['bank_name'],$p['cheque_number'],$p['amount_clp'],$p['cheque_on'],$today,$p['expected_collection_on'],$uid]);$id=(int)$db->lastInsertId();$s->closeCursor();
            creditChequeEvent($db,$biz,$id,$uid,$rid,$hash,null,'received',null,null);$db->commit();return respond($response,['cheque_id'=>$id,'status'=>'received','money_received'=>false],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/credit/cheques/{id:[0-9]+}/status',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$db=db();$id=(int)$args['id'];if(!creditChequeReady($db))fail('Instala SQL 098.',503);
        $b=requestBody($request);if(array_diff(array_keys($b),['request_id','status','reference','reason','collection_confirmed']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$to=$b['status']??null;if(!is_string($to)||!in_array($to,['deposited','rejected','cancelled','collected'],true))fail('Estado no habilitado.',422);
        $ref=titoCreditString($b,'reference',120);$reason=titoCreditString($b,'reason',250);$confirmed=$b['collection_confirmed']??false;if(!is_bool($confirmed)||($to==='collected'&&!$confirmed)||($to!=='collected'&&$confirmed))fail('Confirmación de cobro inválida.',422);$canonical=['state',$id,$to,$ref,$reason];if($to==='collected')$canonical[]=$confirmed;$hash=creditChequeHash($canonical);
        try{
            $db->beginTransaction();originLockCompany($db,$biz);
            $prior=creditChequeEventPrior($db,$biz,$rid,$hash);if($prior!==null){$db->commit();return respond($response,['cheque_id'=>$prior,'already_recorded'=>true]);}
            $s=$db->prepare('SELECT status,account_id,amount_clp FROM credit_cheques WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$id]);$r=$s->fetch();$s->closeCursor();if(!$r)fail('Cheque no encontrado.',404);
            creditChequeTransition($r['status'],$to,$ref,$reason);
            if($to==='deposited'){$account=titoCreditAccountLock($db,$biz,(int)$r['account_id']);if($account['status']!=='active'||$account['sale_status']!=='completed')fail('Cuenta no vigente: revisa el documento antes de depositar.',409);}
            $payment=null;
            if($to==='collected'){
                if(!creditChequeCollectionReady($db))fail('Instala SQL 099.',503);
                $account=titoCreditAccountLock($db,$biz,(int)$r['account_id']);
                if($account['status']!=='active'||$account['sale_status']!=='completed')fail('Cuenta no vigente: requiere regularización manual.',409);
                if(creditMixedPieRead($db,$biz,(int)$r['account_id']))fail('Cheque en cuenta con pie mixto requiere integrar primero las reversas de ambos instrumentos.',409);
                $tot=titoCreditTotals($db,$biz,(int)$r['account_id'],(int)$account['original_total_clp']);
                creditChequeCollectionCheck($r['status'],(int)$r['amount_clp'],$tot['balance_clp'],$ref,$confirmed);
                $payment=creditChequeCollectionStore($db,$biz,$uid,$id,$r,$tot['balance_clp'],$rid,$hash,$ref);
            }
            $s=$db->prepare('UPDATE credit_cheques SET status=? WHERE business_id=? AND id=? AND status=?');$s->execute([$to,$biz,$id,$r['status']]);if($s->rowCount()!==1)fail('Estado del cheque cambió.',409);$s->closeCursor();
            creditChequeEvent($db,$biz,$id,$uid,$rid,$hash,$r['status'],$to,$ref,$reason);$db->commit();return respond($response,['cheque_id'=>$id,'status'=>$to,'money_received'=>$payment!==null,'payment_id'=>$payment]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
