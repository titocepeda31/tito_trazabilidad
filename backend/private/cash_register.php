<?php
declare(strict_types=1);
require_once __DIR__.'/mixed_refunds.php';
require_once __DIR__.'/credit_refund_allocations.php';

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

/**
 * Caja MVP: sesión de custodia vinculada al cajero y gaveta, NO al terminal.
 * Todas las escrituras de venta/caja se ejecutan bajo transacción MySQL.
 * No representa un documento tributario ni confirma cobros bancarios.
 */
function titoCashInt(mixed $v,string $label,int $limit=100000000000): int {
    if(!is_int($v)||$v<0||$v>$limit)fail($label.' debe ser un entero CLP entre cero y el máximo permitido.',422);
    return $v;
}
function titoCashUuid(mixed $v): string {
    if(!is_string($v)||!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i',$v))fail('Identificador de operación inválido.',422);
    return strtolower($v);
}
function titoCashReady(PDO $db): bool {
    static $ready=null;
    if($ready!==null)return $ready;
    $st=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('cash_sessions','cash_drawers','cash_movements','cash_policy')");
    return $ready=((int)$st->fetchColumn()===4);
}
/** SQL 084: NULL significa sin configuración, nunca equivale a $0. */
function titoCashFundReady(PDO $db): bool {
    static $ready=null;
    if($ready!==null)return $ready;
    $st=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND ((TABLE_NAME='cash_drawers' AND COLUMN_NAME IN ('default_opening_clp','opening_fund_set_by','opening_fund_set_at')) OR (TABLE_NAME='cash_sessions' AND COLUMN_NAME IN ('opening_authorized_by','opening_authorized_at')))");
    $ready=(int)$st->fetchColumn()===5;$st->closeCursor();return $ready;
}
/** RT-001.3: no se permite modificar fondos sin poder registrar la auditoría. */
function titoCashFundHistoryReady(PDO $db): bool {
    $st=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cash_drawer_fund_history' AND COLUMN_NAME IN ('id','business_id','drawer_id','previous_clp','new_clp','changed_by','actor_email','reason','changed_at')");
    $ready=(int)$st->fetchColumn()===9;$st->closeCursor();return $ready;
}
function titoCashFundReason(array $body): string {
    $reason=requireString($body,'reason',250);
    if(mb_strlen($reason)<5)fail('Ingresa un motivo de al menos 5 caracteres.',422);
    return $reason;
}
function titoCashFundPrevious(mixed $actual,mixed $expected): ?int {
    $old=$actual===null?null:(int)$actual;
    if($expected!==null)titoCashInt($expected,'Fondo anterior');
    if($old!==$expected)fail('El fondo cambió desde que lo consultaste. Actualiza la pantalla antes de continuar.',409);
    return $old;
}
function titoCashFundLog(PDO $db,int $biz,int $drawer,?int $old,int $new,array $actor,string $reason): void {
    if(!$db->inTransaction())throw new RuntimeException('Auditoría de fondo sin transacción.');
    $st=$db->prepare('INSERT INTO cash_drawer_fund_history(business_id,drawer_id,previous_clp,new_clp,changed_by,actor_email,reason,changed_at) VALUES(?,?,?,?,?,?,?,UTC_TIMESTAMP())');
    $st->execute([$biz,$drawer,$old,$new,(int)$actor['id'],(string)$actor['email'],$reason]);
}
function titoCashFixedFund(array $drawer,int $received,mixed $confirmed): int {
    if($drawer['default_opening_clp']===null||empty($drawer['opening_fund_set_by'])||empty($drawer['opening_fund_set_at']))
        fail('El administrador debe configurar el fondo fijo antes de abrir caja.',409);
    $authorized=(int)$drawer['default_opening_clp'];
    titoCashInt($authorized,'Fondo autorizado');
    if($confirmed!==true)fail('Confirma haber recibido físicamente el fondo autorizado.',422);
    if($received!==$authorized)fail('El fondo recibido no coincide con el autorizado. Solicita al administrador que regularice el fondo antes de abrir.',409);
    return $authorized;
}
function titoCashRequired(PDO $db,int $businessId): bool {
    if(!titoCashReady($db))return false;
    $st=$db->prepare('SELECT require_open_session FROM cash_policy WHERE business_id=?');
    $st->execute([$businessId]);$v=$st->fetchColumn();$st->closeCursor();
    return $v!==false&&(int)$v===1;
}
/**
 * Debe llamarse dentro de transacción, después de titoSaleLocation.
 * Si el cajero posee sesión en otra sucursal, se bloquea siempre, incluso
 * con el modo obligatorio desactivado: nunca mezclar efectivo entre locales.
 */
/** RT-001: el turno propio determina la gaveta; no se vincula al equipo. */
function titoCashDrawerForTerminal(PDO $db,array $user,?Request $request): ?int {
    return null;
}
function titoCashSessionForSale(PDO $db,array $user,int $warehouseId,?Request $request=null): ?int {
    if(!titoCashReady($db))fail('Gestión de caja no instalada.',503);
    if(!$db->inTransaction())throw new RuntimeException('Las ventas con caja requieren transacción.');
    $businessId=(int)$user['business_id'];$userId=(int)$user['id'];
    $linked=titoCashDrawerForTerminal($db,$user,$request);
    if($linked===0)fail('El administrador debe asignar la gaveta de esta caja a tu usuario.',409);
    $st=$db->prepare("SELECT cs.id,cs.warehouse_id,cs.drawer_id,cd.is_active,cd.assigned_cashier_id
       FROM cash_sessions cs JOIN cash_drawers cd ON cd.id=cs.drawer_id AND cd.business_id=cs.business_id
       WHERE cs.business_id=? AND cs.cashier_id=? AND cs.status='open' FOR UPDATE");
    $st->execute([$businessId,$userId]);$session=$st->fetch();$st->closeCursor();
    if(!$session){
        fail('Abre tu turno de caja antes de registrar esta venta.',409);
    }
    if($linked!==null&&(int)$session['drawer_id']!==$linked)fail('Tu turno abierto corresponde a otra caja. Ciérralo antes de vender aquí.',409);
    if((int)$session['warehouse_id']!==$warehouseId)fail('La gaveta activa pertenece a otra sucursal. Cierra o entrega tu turno antes de vender aquí.',409);
    if((int)$session['is_active']!==1||(int)$session['assigned_cashier_id']!==$userId)fail('Gaveta inactiva o asignada a otra persona.',409);
    return (int)$session['id'];
}
/** El ingreso de efectivo solo se reconoce cuando una venta se confirma realmente. */
function titoCashRegisterSale(PDO $db,int $businessId,int $cashierId,?int $sessionId,int $saleId,string $requestId,int $amount,string $payment): void {
    if($sessionId===null)return;
    if(!$db->inTransaction())throw new RuntimeException('Registro monetario sin transacción.');
    if($payment!=='efectivo')return; // Tarjetas/transferencias NO ingresan a la gaveta.
    if($amount<0||$amount>100000000000)fail('Monto de venta inválido.',422);
    $st=$db->prepare("INSERT INTO cash_movements(business_id,cash_session_id,request_id,movement_type,amount_delta_clp,source_sale_id,actor_id,reason)
       VALUES(?,?,?,'cash_sale',?,?,?,'Venta en efectivo confirmada')");
    $st->execute([$businessId,$sessionId,$requestId,$amount,$saleId,$cashierId]);
}
/**
 * Genera un identificador de movimiento estable y separado del UUID de
 * origen. Permite reintentos sin contabilizar dos veces un abono/reembolso.
 */
function titoCashSourceRequestId(string $kind,int $sourceId): string {
    $h=hash('sha256','tito-cash-ledger-v1|'.$kind.'|'.$sourceId);
    return substr($h,0,8).'-'.substr($h,8,4).'-5'.substr($h,13,3).'-8'.substr($h,17,3).'-'.substr($h,20,12);
}
/** Se invoca después de bloquear la cuenta/devolución, dentro de la misma transacción. */
function titoCashSessionForReceipt(PDO $db,array $user,Request $request): ?int {
    if(!titoCashReady($db))return null;
    if(!$db->inTransaction())throw new RuntimeException('La recaudación requiere transacción.');
    $location=titoSaleLocation($db,$user,null,false,$request);
    return titoCashSessionForSale($db,$user,$location,$request);
}
/** Efectivo real: abono suma; devoluciones y reembolsos restan. */
function titoCashRegisterExternal(PDO $db,int $businessId,int $actorId,?int $sessionId,string $kind,int $sourceId,int $amount): void {
    if($sessionId===null)return; // Modo compatible: nunca atribuir a un turno inexistente.
    if(!$db->inTransaction())throw new RuntimeException('Movimiento monetario sin transacción.');
    if($sourceId<1||$amount<=0||$amount>100000000000)fail('Movimiento de caja inválido.',422);
    $sources=[
      'credit_payment'=>['source_credit_payment_id',1,'Abono de fiado #'],
      'customer_refund'=>['source_customer_return_id',-1,'Devolución a cliente #'],
      'credit_refund'=>['source_credit_refund_id',-1,'Devolución de crédito #'],
      'quote_advance'=>['source_quote_advance_id',1,'Anticipo cotización #'],
      'quote_advance_refund'=>['source_quote_advance_id',-1,'Reembolso anticipo #']
    ];
    if(!isset($sources[$kind]))throw new RuntimeException('Fuente de movimiento desconocida.');
    [$source,$sign,$label]=$sources[$kind];
    if($sign<0){
        // Bloquear la sesión para impedir cierre concurrente y comprobar liquidez.
        $balance=titoCashBalance($db,$businessId,$sessionId);
        if((int)$balance['current_expected_clp']<$amount)
            fail('La gaveta no tiene efectivo esperado suficiente para este reembolso; ingresa fondo documentado antes de pagar.',409);
    }
    $sql="INSERT INTO cash_movements
       (business_id,cash_session_id,request_id,movement_type,amount_delta_clp,$source,actor_id,reason)
       VALUES(?,?,?,?,?,?,?,?)";
    $st=$db->prepare($sql);
    $st->execute([$businessId,$sessionId,titoCashSourceRequestId($kind,$sourceId),
       $kind,$amount*$sign,$sourceId,$actorId,$label.$sourceId]);
}
function titoCashBalance(PDO $db,int $businessId,int $sessionId): array {
    $fundFields=titoCashFundReady($db)?",cs.opening_authorized_by,cs.opening_authorized_at,(SELECT email FROM users au WHERE au.id=cs.opening_authorized_by AND au.business_id=cs.business_id) AS opening_authorized_email":"";
    $st=$db->prepare("SELECT cs.id,cs.business_id,cs.warehouse_id,cs.drawer_id,cs.cashier_id,cs.status,
      cs.opening_clp,cs.opened_at,cs.closed_at,cs.closing_counted_clp,cs.closing_expected_clp,
      cs.closing_difference_clp,cs.closing_reason,cd.code AS drawer_code,cd.name AS drawer_name,
      w.name AS warehouse_name,u.email AS cashier_email".$fundFields."
      FROM cash_sessions cs JOIN cash_drawers cd ON cd.id=cs.drawer_id AND cd.business_id=cs.business_id
      JOIN warehouses w ON w.id=cs.warehouse_id AND w.business_id=cs.business_id
      JOIN users u ON u.id=cs.cashier_id AND u.business_id=cs.business_id
      WHERE cs.business_id=? AND cs.id=?");
    $st->execute([$businessId,$sessionId]);$session=$st->fetch();$st->closeCursor();
    if(!$session)fail('Sesión de caja no encontrada.',404);
    $st=$db->prepare("SELECT movement_type,COALESCE(SUM(amount_delta_clp),0) AS delta
      FROM cash_movements WHERE business_id=? AND cash_session_id=? GROUP BY movement_type");
    $st->execute([$businessId,$sessionId]);$movements=$st->fetchAll();$st->closeCursor();
    $advanceCash=0;$advanceRefund=0;$cash=0;$creditReceived=0;$customerRefunds=0;$creditRefunds=0;$withdrawals=0;$additions=0;
    foreach($movements as $movement){
       $v=(int)$movement['delta'];
       if($movement['movement_type']==='cash_sale')$cash+=$v;
       elseif($movement['movement_type']==='credit_payment')$creditReceived+=$v;
       elseif($movement['movement_type']==='customer_refund')$customerRefunds-= $v;
       elseif($movement['movement_type']==='credit_refund')$creditRefunds-= $v;
       elseif($movement['movement_type']==='quote_advance')$advanceCash+=$v;
       elseif($movement['movement_type']==='quote_advance_refund')$advanceRefund-=$v;
       elseif($movement['movement_type']==='withdrawal')$withdrawals-= $v;
       elseif($movement['movement_type']==='addition')$additions+=$v;
    }
    $methodTotals=mixedPaymentCashMethodTotals($db,$businessId,$sessionId);
    $expected=(int)$session['opening_clp']+$cash+$creditReceived+$advanceCash+$additions-$withdrawals-$customerRefunds-$creditRefunds-$advanceRefund;
    $session['quote_advance_cash_clp']=$advanceCash;$session['quote_advance_refund_cash_clp']=$advanceRefund;
    $session['cash_sales_clp']=$cash;
    $session['credit_received_cash_clp']=$creditReceived;
    $session['customer_refunds_cash_clp']=$customerRefunds;
    $session['credit_refunds_cash_clp']=$creditRefunds;
    $session['withdrawals_clp']=$withdrawals;
    $session['additions_clp']=$additions;
    $session['current_expected_clp']=$expected;
    $session['sales_by_method']=$methodTotals;
    $creditPay=creditInstrumentSql($db,'payment');
    $st=$db->prepare("SELECT {$creditPay['method']} AS method,COUNT(*) AS n,COALESCE(SUM(p.amount_clp),0) AS total
      FROM {$creditPay['from']} WHERE p.business_id=? AND p.cash_session_id=? GROUP BY {$creditPay['method']}");
    $st->execute([$businessId,$sessionId]);$session['credit_payments_by_method']=$st->fetchAll();$st->closeCursor();
    $hasMixedRefund=mixedRefundReady($db);
    $refundSql="SELECT r.refund_method AS method,r.id AS return_id,r.amount_clp FROM customer_returns r WHERE r.business_id=? AND r.refund_cash_session_id=? AND r.refund_status='confirmed'";
    $refundParams=[$businessId,$sessionId];
    if($hasMixedRefund){
        $refundSql.=" AND NOT EXISTS(SELECT 1 FROM sale_refund_lines l WHERE l.business_id=r.business_id AND l.return_id=r.id) UNION ALL SELECT p.method,r.id,l.amount_clp FROM sale_refund_lines l JOIN customer_returns r ON r.id=l.return_id AND r.business_id=l.business_id JOIN sale_payment_lines p ON p.id=l.payment_line_id AND p.business_id=l.business_id AND p.sale_id=r.sale_id WHERE r.business_id=? AND r.refund_cash_session_id=? AND r.refund_status='confirmed'";
        array_push($refundParams,$businessId,$sessionId);
    }
    $st=$db->prepare("SELECT x.method,COUNT(DISTINCT x.return_id) AS n,COALESCE(SUM(x.amount_clp),0) AS total FROM ($refundSql) x GROUP BY x.method");
    $st->execute($refundParams);$session['customer_refunds_by_method']=$st->fetchAll();$st->closeCursor();
    $creditRefund=creditInstrumentSql($db,'refund');
    $st=$db->prepare("SELECT {$creditRefund['method']} AS method,COUNT(*) AS n,COALESCE(SUM(p.amount_clp),0) AS total
      FROM {$creditRefund['from']} WHERE p.business_id=? AND p.cash_session_id=? GROUP BY {$creditRefund['method']}");
    $st->execute([$businessId,$sessionId]);$session['credit_refunds_by_method']=$st->fetchAll();$st->closeCursor();
    return $session;
}
/**
 * El libro de caja se calcula íntegramente en el servidor. Solo un administrador
 * puede consultar sus importes de conciliación una vez cerrado el turno.
 * La lista permitida evita exponer totales o nuevos campos contables por error.
 */
function titoCashCanViewReconciliation(array $session,array $user): bool {
    return ($user['role']??'')==='admin'&&($session['status']??'')==='closed';
}
function titoCashPublicSession(array $session,array $user): array {
    if(titoCashCanViewReconciliation($session,$user))return $session;
    $fields=['id','business_id','warehouse_id','drawer_id','cashier_id','status',
      'opening_clp','opened_at','closed_at','drawer_code','drawer_name','warehouse_name',
      'cashier_email','opening_authorized_by','opening_authorized_at','opening_authorized_email'];
    if(($session['status']??'')==='closed')array_push($fields,'closing_counted_clp','closing_reason');
    return array_intersect_key($session,array_flip($fields));
}
/** SQL116: rectificaciones posteriores al cierre, sin alterar el arqueo original. */
function titoCashRectificationReady(PDO $db): bool {
    $st=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cash_closure_rectifications' AND COLUMN_NAME IN ('id','business_id','cash_session_id','request_id','previous_rectification_id','previous_counted_clp','new_counted_clp','expected_clp','reason','created_by','actor_email','created_at')");
    $ready=(int)$st->fetchColumn()===12;$st->closeCursor();return $ready;
}
function titoCashRectificationAdmin(array $user): bool {
    return ($user['role']??'')==='admin'&&empty($user['custom_role']);
}
function titoCashRectificationHistory(PDO $db,int $biz,int $sid): array {
    $st=$db->prepare("SELECT id,previous_rectification_id,previous_counted_clp,new_counted_clp,expected_clp,reason,created_by,actor_email,created_at FROM cash_closure_rectifications WHERE business_id=? AND cash_session_id=? ORDER BY id DESC LIMIT 100");
    $st->execute([$biz,$sid]);$rows=$st->fetchAll();$st->closeCursor();return $rows;
}
function titoCashRectificationView(array $session,array $rows): array {
    if(($session['status']??'')!=='closed')return $session;
    $session['rectification_id']=(int)($rows[0]['id']??0);
    if($rows){
        $session['original_closing_counted_clp']=$session['closing_counted_clp'];
        $session['original_closing_difference_clp']=$session['closing_difference_clp'];
        $session['closing_counted_clp']=(int)$rows[0]['new_counted_clp'];
        $session['closing_difference_clp']=$session['closing_counted_clp']-(int)$session['closing_expected_clp'];
    }
    return $session;
}
/** SQL 108: la ausencia de tabla no impide rendir o abrir turnos existentes. */
function titoCashDiscrepancyReady(PDO $db): bool {
    $st=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cash_fund_discrepancies'");
    $ready=(int)$st->fetchColumn()===1;$st->closeCursor();return $ready;
}
function titoCashDiscrepancyPending(PDO $db,int $biz,int $drawer): bool {
    if(!titoCashDiscrepancyReady($db))return false;
    $st=$db->prepare("SELECT id FROM cash_fund_discrepancies WHERE business_id=? AND drawer_id=? AND status='pending' LIMIT 1");
    $st->execute([$biz,$drawer]);$pending=$st->fetchColumn()!==false;$st->closeCursor();return $pending;
}
function titoCashDiscrepancyNotify(PDO $db,int $biz): void {
    try{
        $st=$db->prepare("SELECT s.subscription_id FROM onesignal_push_subscriptions s JOIN users u ON u.id=s.admin_user_id AND u.business_id=s.business_id WHERE s.business_id=? AND u.role='admin' AND u.is_active=1 ORDER BY s.id LIMIT 100");
        $st->execute([$biz]);$ids=$st->fetchAll(PDO::FETCH_COLUMN);$st->closeCursor();
        if($ids)titoOneSignalSend($ids,'Tito POS · Diferencia de fondo','Un cajero reportó una diferencia. Abre Caja y gavetas para revisar.',TITO_PUSH_ORIGIN);
    }catch(Throwable $e){error_log('Aviso de diferencia de fondo no enviado.');}
}
function registerCashRoutes(RouteCollectorProxy $group): void {
    $group->get('/cash/current',static function(Request $request,Response $response): Response {
        $u=$request->getAttribute('currentUser');$db=db();$biz=(int)$u['business_id'];
        if(!titoCashReady($db))fail('Gestión de caja no instalada.',503);
        $warehouseId=titoSaleLocation($db,$u,null,false,$request);
        $st=$db->prepare("SELECT id FROM cash_sessions WHERE business_id=? AND cashier_id=? AND status='open'");
        $st->execute([$biz,(int)$u['id']]);$sid=$st->fetchColumn();$st->closeCursor();
        $linked=titoCashDrawerForTerminal($db,$u,$request);
        $fundReady=titoCashFundReady($db);
        $st=$db->prepare('SELECT id,code,name'.($fundReady?',default_opening_clp,opening_fund_set_by,opening_fund_set_at':'').' FROM cash_drawers WHERE business_id=? AND warehouse_id=? AND assigned_cashier_id=? AND is_active=1'.($linked!==null?' AND id=?':'').' ORDER BY name');
        $params=[$biz,$warehouseId,(int)$u['id']];if($linked!==null)$params[]=$linked;
        $st->execute($params);$drawers=$st->fetchAll();$st->closeCursor();
        return respond($response,[
          'warehouse_id'=>$warehouseId,'required'=>true,'linked_drawer_id'=>$linked,'fixed_fund_ready'=>$fundReady,
          'drawers'=>$drawers,'session'=>$sid===false?null:titoCashPublicSession(titoCashBalance($db,$biz,(int)$sid),$u)
        ]);
    });
    $group->get('/cash/history',static function(Request $request,Response $response): Response {
        $u=$request->getAttribute('currentUser');$biz=(int)$u['business_id'];
        $db=db();$rectify=titoCashRectificationAdmin($u)&&titoCashRectificationReady($db);
        $q=$request->getQueryParams();$closed=($q['closed']??null)==='1';
        if($closed&&!titoCashRectificationAdmin($u))fail('Solo administración puede consultar cierres históricos.',403);
        $amounts=$rectify?"COALESCE(r.new_counted_clp,cs.closing_counted_clp) AS closing_counted_clp, CASE WHEN r.id IS NULL THEN cs.closing_difference_clp ELSE CAST(r.new_counted_clp AS SIGNED)-cs.closing_expected_clp END AS closing_difference_clp, COALESCE(r.id,0) AS rectification_id":"cs.closing_counted_clp,cs.closing_difference_clp";
        $join=$rectify?" LEFT JOIN cash_closure_rectifications r ON cs.status='closed' AND r.business_id=cs.business_id AND r.cash_session_id=cs.id AND r.id=(SELECT MAX(rr.id) FROM cash_closure_rectifications rr WHERE rr.business_id=cs.business_id AND rr.cash_session_id=cs.id)":"";
        $sql="SELECT cs.id,cs.drawer_id,cs.warehouse_id,cs.opened_at,cs.closed_at,cs.status,cs.opening_clp,
          cs.closing_expected_clp,".$amounts.",
          cd.name AS drawer_name,w.name AS warehouse_name,us.email AS cashier_email
          FROM cash_sessions cs JOIN cash_drawers cd ON cd.id=cs.drawer_id
          JOIN warehouses w ON w.id=cs.warehouse_id JOIN users us ON us.id=cs.cashier_id".$join."
          WHERE cs.business_id=?";
        $args=[$biz];
        if(($u['role']??'')!=='admin'){$sql.=' AND cs.cashier_id=?';$args[]=(int)$u['id'];}
        if(!$closed){
            $st=$db->prepare($sql.' ORDER BY cs.id DESC LIMIT 100');$st->execute($args);
            return respond($response,['sessions'=>array_map(static fn(array $session): array=>titoCashPublicSession($session,$u),$st->fetchAll())]);
        }
        // Closed history: filter by the closing date in Chile, independently of opening date.
        $sql.=" AND cs.status='closed' AND cs.closed_at IS NOT NULL";
        $tz=new DateTimeZone('America/Santiago');$utc=new DateTimeZone('UTC');$dates=[];
        foreach(['from','to'] as $key){
            $value=$q[$key]??'';
            if($value==='')continue;
            if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value))fail('Fecha inválida.',422);
            $d=DateTimeImmutable::createFromFormat('!Y-m-d',$value,$tz);
            if(!$d||$d->format('Y-m-d')!==$value)fail('Fecha inválida.',422);
            $dates[$key]=$d;
        }
        if(isset($dates['from'],$dates['to'])&&$dates['from']>$dates['to'])fail('El rango de fechas no es válido.',422);
        if(isset($dates['from'])){$sql.=' AND cs.closed_at>=?';$args[]=$dates['from']->setTimezone($utc)->format('Y-m-d H:i:s');}
        if(isset($dates['to'])){$sql.=' AND cs.closed_at<?';$args[]=$dates['to']->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');}
        foreach(['warehouse_id','cashier_id','drawer_id','cursor'] as $key){
            $value=$q[$key]??'';
            if($value==='')continue;
            if(!is_string($value)||!preg_match('/^[1-9][0-9]{0,17}$/D',$value))fail('Filtro inválido.',422);
            $sql.=$key==='cursor'?' AND cs.id<?':" AND cs.$key=?";$args[]=$value;
        }
        $st=$db->prepare($sql.' ORDER BY cs.id DESC LIMIT 51');$st->execute($args);$rows=$st->fetchAll();$st->closeCursor();
        $hasMore=count($rows)>50;if($hasMore)array_pop($rows);
        $options=[];
        foreach(['warehouses'=>['warehouses','warehouse_id','name'],'cashiers'=>['users','cashier_id','email']] as $key=>[$table,$column,$label]){
            $st=$db->prepare("SELECT DISTINCT t.id,t.$label AS label FROM cash_sessions cs JOIN $table t ON t.id=cs.$column AND t.business_id=cs.business_id WHERE cs.business_id=? AND cs.status='closed' ORDER BY label,t.id");
            $st->execute([$biz]);$options[$key]=$st->fetchAll();$st->closeCursor();
        }
        return respond($response,['sessions'=>array_map(static fn(array $session): array=>titoCashPublicSession($session,$u),$rows),'next_cursor'=>$hasMore?(string)$rows[count($rows)-1]['id']:null,'filters'=>$options]);
    });
    $group->get('/cash/sessions/{id:[0-9]+}',static function(Request $request,Response $response,array $args): Response {
        $u=$request->getAttribute('currentUser');$biz=(int)$u['business_id'];$sid=(int)$args['id'];$db=db();
        $session=titoCashBalance($db,$biz,$sid);
        if(($u['role']??'')!=='admin'&&(int)$session['cashier_id']!==(int)$u['id'])fail('No puedes consultar la caja de otro cajero.',403);
        if(!titoCashCanViewReconciliation($session,$u))
            return respond($response,['session'=>titoCashPublicSession($session,$u),'movements'=>[]]);
        $st=$db->prepare("SELECT m.id,m.movement_type,m.amount_delta_clp,m.source_sale_id,m.source_credit_payment_id,m.source_customer_return_id,m.source_credit_refund_id,m.source_quote_advance_id,m.actor_id,m.reason,m.reference,m.created_at,u.email AS actor_email,a.sale_id AS credit_sale_id
          FROM cash_movements m LEFT JOIN users u ON u.id=m.actor_id AND u.business_id=m.business_id
          LEFT JOIN credit_payments p ON p.id=m.source_credit_payment_id AND p.business_id=m.business_id
          LEFT JOIN credit_accounts a ON a.id=p.account_id AND a.business_id=p.business_id
          WHERE m.business_id=? AND m.cash_session_id=? ORDER BY m.id DESC LIMIT 200");
        $st->execute([$biz,$sid]);$entries=$st->fetchAll();$st->closeCursor();
        $data=['session'=>$session,'movements'=>$entries];
        if(titoCashRectificationAdmin($u)){
            $data['rectification_ready']=titoCashRectificationReady($db);
            $data['rectifications']=$data['rectification_ready']?titoCashRectificationHistory($db,$biz,$sid):[];
            $data['session']=titoCashRectificationView($session,$data['rectifications']);
        }
        return respond($response,$data);
    });
    $group->get('/cash/drawers',static function(Request $request,Response $response): Response {
        $admin=adminOnly($request);$db=db();$integrated=titoTerminalDrawerReady($db)&&titoTerminalRegistryReady($db);
        $fundReady=titoCashFundReady($db);
        $boxFields=$integrated?',t.id AS terminal_id,t.label AS terminal_label':'';
        if($fundReady)$boxFields.=',cd.default_opening_clp,cd.opening_fund_set_by,cd.opening_fund_set_at';
        $boxJoin=$integrated?' LEFT JOIN pos_terminals t ON t.cash_drawer_id=cd.id AND t.business_id=cd.business_id AND t.archived_at IS NULL':'';
        $st=$db->prepare("SELECT cd.id,cd.warehouse_id,cd.code,cd.name,cd.is_active,cd.assigned_cashier_id,
            w.name AS warehouse_name,u.email AS assigned_email,u.is_active AS assigned_user_active,
            (SELECT COUNT(*) FROM cash_sessions cs WHERE cs.drawer_id=cd.id AND cs.business_id=cd.business_id AND cs.status='open') AS active_sessions,
            (SELECT cs.id FROM cash_sessions cs WHERE cs.drawer_id=cd.id AND cs.business_id=cd.business_id AND cs.status='open' ORDER BY cs.id DESC LIMIT 1) AS active_session_id".$boxFields."
            FROM cash_drawers cd JOIN warehouses w ON w.id=cd.warehouse_id AND w.business_id=cd.business_id
            LEFT JOIN users u ON u.id=cd.assigned_cashier_id AND u.business_id=cd.business_id
            ".$boxJoin." WHERE cd.business_id=? ORDER BY cd.id DESC");
        $st->execute([(int)$admin['business_id']]);
        return respond($response,['drawers'=>$st->fetchAll(),'terminal_drawer_ready'=>false,'fixed_fund_ready'=>$fundReady,'fund_history_ready'=>titoCashFundHistoryReady($db)]);
    });
    $group->post('/cash/drawers',static function(Request $request,Response $response): Response {
        $admin=adminOnly($request);$b=requestBody($request);
        if(!titoTerminalDrawerReady(db())||!titoTerminalRegistryReady(db()))fail('Falta instalar el esquema de cajas (SQL 081 y 083).',503);
        if(!titoCashFundReady(db()))fail('Falta aplicar SQL 084 de fondo fijo.',503);
        if(!titoCashFundHistoryReady(db()))fail('Falta aplicar SQL 085 de auditoría de fondos.',503);
        $fund=titoCashInt($b['default_opening_clp']??null,'Fondo fijo');
        $reason=titoCashFundReason($b);
        if(array_diff(array_keys($b),['warehouse_id','code','name','cashier_id','default_opening_clp','reason']))fail('Campos de gaveta inesperados.',422);
        $warehouseId=$b['warehouse_id']??null;
        if(!is_int($warehouseId)||$warehouseId<1)fail('Sucursal inválida.',422);
        $code=requireString($b,'code',32);$name=requireString($b,'name',100);$cashierId=$b['cashier_id']??null;
        if(!is_int($cashierId)||$cashierId<1)fail('Selecciona un cajero.',422);
        if(!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,31}$/D',$code))fail('Código de gaveta inválido.',422);
        $db=db();$biz=(int)$admin['business_id'];
        $st=$db->prepare('SELECT id FROM warehouses WHERE id=? AND business_id=? AND is_sales_location=1 AND is_active=1');
        $st->execute([$warehouseId,$biz]);if($st->fetchColumn()===false)fail('La gaveta debe pertenecer a un local de venta activo.',422);
        $st=$db->prepare("SELECT id FROM users WHERE id=? AND business_id=? AND role IN ('admin','cashier') AND is_active=1");
        $st->execute([$cashierId,$biz]);if($st->fetchColumn()===false)fail('Cajero inexistente o inactivo en esta empresa.',422);
        try{
            $db->beginTransaction();
            $st=$db->prepare('SELECT id FROM businesses WHERE id=? FOR UPDATE');$st->execute([$biz]);$st->closeCursor();
            $st=$db->prepare('SELECT id FROM warehouses WHERE id=? AND business_id=? AND is_sales_location=1 AND is_active=1 FOR UPDATE');$st->execute([$warehouseId,$biz]);$valid=$st->fetchColumn()!==false;$st->closeCursor();if(!$valid)fail('La ubicación no está habilitada para ventas.',409);
            $st=$db->prepare('INSERT INTO cash_drawers(business_id,warehouse_id,code,name,assigned_cashier_id,created_by,default_opening_clp,opening_fund_set_by,opening_fund_set_at) VALUES(?,?,?,?,?,?,?,?,UTC_TIMESTAMP())');
            $st->execute([$biz,$warehouseId,strtoupper($code),$name,$cashierId,(int)$admin['id'],$fund,(int)$admin['id']]);
            $drawerId=(int)$db->lastInsertId();
            titoCashFundLog($db,$biz,$drawerId,null,$fund,$admin,$reason);
            // Identidad lógica para conservar referencias de puntos comerciales.
            // El hash aleatorio no tiene credencial de cliente ni se entrega.
            $kind=titoTerminalPermanentReady($db)?'permanent':'fixed';
            $st=$db->prepare("INSERT INTO pos_terminals(business_id,warehouse_id,activated_by,kind,label,token_hash,expires_at,registered_only,cash_drawer_id) VALUES(?,?,?,?,?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY),1,?)");
            $st->execute([$biz,$warehouseId,(int)$admin['id'],$kind,mb_substr($name,0,80),hash('sha256',random_bytes(32)),$drawerId]);
            $boxId=(int)$db->lastInsertId();$db->commit();
            return respond($response,['ok'=>true,'drawer_id'=>$drawerId,'box_id'=>$boxId],201);
        }catch(Throwable $e){
            if($db->inTransaction())$db->rollBack();
            if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Ya existe ese código de caja en el local.',409);
            throw $e;
        }
    });
    $group->get('/cash/drawers/{id:[0-9]+}/fund-history',static function(Request $request,Response $response,array $args): Response {
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$db=db();
        if(!titoCashFundReady($db)||!titoCashFundHistoryReady($db))fail('Falta aplicar SQL 084/085 de fondos.',503);
        $st=$db->prepare('SELECT id,name,default_opening_clp,opening_fund_set_by,opening_fund_set_at FROM cash_drawers WHERE id=? AND business_id=?');
        $st->execute([$id,$biz]);$drawer=$st->fetch();$st->closeCursor();
        if(!$drawer)fail('Caja no encontrada.',404);
        $before=$request->getQueryParams()['before_id']??null;
        if($before!==null&&(!is_string($before)||!preg_match('/^[1-9][0-9]{0,17}$/D',$before)))fail('Cursor de historial inválido.',422);
        $st=$db->prepare('SELECT id,previous_clp,new_clp,changed_by,actor_email,reason,changed_at FROM cash_drawer_fund_history WHERE business_id=? AND drawer_id=?'.($before!==null?' AND id<?':'').' ORDER BY id DESC LIMIT 51');
        $st->execute($before!==null?[$biz,$id,$before]:[$biz,$id]);$rows=$st->fetchAll();$st->closeCursor();
        $more=count($rows)>50;if($more)array_pop($rows);
        return respond($response,['drawer'=>$drawer,'changes'=>$rows,'next_before_id'=>$more?(string)$rows[count($rows)-1]['id']:null]);
    });
    // Configuración independiente: nunca altera el fondo de un turno ya abierto.
    $group->post('/cash/drawers/{id:[0-9]+}/opening-fund',static function(Request $request,Response $response,array $args): Response {
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$b=requestBody($request);$db=db();
        if(!titoCashFundReady($db))fail('Falta aplicar SQL 084 de fondo fijo.',503);
        if(!titoCashFundHistoryReady($db))fail('Falta aplicar SQL 085 de auditoría de fondos.',503);
        if(array_diff(array_keys($b),['default_opening_clp','expected_previous_clp','reason'])||!array_key_exists('expected_previous_clp',$b))fail('Campos de fondo fijo inválidos.',422);
        $fund=titoCashInt($b['default_opening_clp']??null,'Fondo fijo');
        $reason=titoCashFundReason($b);
        try{
            $db->beginTransaction();
            $st=$db->prepare('SELECT id FROM businesses WHERE id=? FOR UPDATE');$st->execute([$biz]);$st->closeCursor();
            $st=$db->prepare('SELECT id,default_opening_clp FROM cash_drawers WHERE id=? AND business_id=? FOR UPDATE');
            $st->execute([$id,$biz]);$found=$st->fetch();$st->closeCursor();
            if(!$found)fail('Caja no encontrada.',404);
            $old=titoCashFundPrevious($found['default_opening_clp'],$b['expected_previous_clp']);
            if($old===$fund){$db->commit();return respond($response,['ok'=>true,'unchanged'=>true,'drawer_id'=>$id,'default_opening_clp'=>$fund]);}
            $st=$db->prepare('UPDATE cash_drawers SET default_opening_clp=?,opening_fund_set_by=?,opening_fund_set_at=UTC_TIMESTAMP() WHERE business_id=? AND id=?');
            $st->execute([$fund,(int)$a['id'],$biz,$id]);
            titoCashFundLog($db,$biz,$id,$old,$fund,$a,$reason);
            $db->commit();return respond($response,['ok'=>true,'drawer_id'=>$id,'default_opening_clp'=>$fund]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/cash/drawers/{id:[0-9]+}/update',static function(Request $request,Response $response,array $args): Response {
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$b=requestBody($request);$db=db();
        if(!$b||array_diff(array_keys($b),['name','is_active']))fail('Campos de caja inválidos.',422);
        $name=array_key_exists('name',$b)?requireString($b,'name',100):null;
        if(array_key_exists('is_active',$b)&&!is_bool($b['is_active']))fail('Estado inválido.',422);
        try{
            $db->beginTransaction();
            $st=$db->prepare('SELECT id FROM businesses WHERE id=? FOR UPDATE');$st->execute([$biz]);$st->closeCursor();
            $st=$db->prepare('SELECT id,name,is_active FROM cash_drawers WHERE id=? AND business_id=? FOR UPDATE');$st->execute([$id,$biz]);$row=$st->fetch();$st->closeCursor();
            if(!$row)fail('Caja no encontrada.',404);
            $active=array_key_exists('is_active',$b)?(int)$b['is_active']:(int)$row['is_active'];
            if(!$active){
                $st=$db->prepare("SELECT id FROM cash_sessions WHERE business_id=? AND drawer_id=? AND status='open' FOR UPDATE");$st->execute([$biz,$id]);$open=$st->fetchColumn();$st->closeCursor();
                if($open!==false)fail('Cierra el turno antes de desactivar la caja.',409);
            }
            $name=$name??$row['name'];
            $st=$db->prepare('UPDATE cash_drawers SET name=?,is_active=? WHERE id=? AND business_id=?');$st->execute([$name,$active,$id,$biz]);
            if(titoTerminalDrawerReady($db)){
                $st=$db->prepare('UPDATE pos_terminals SET label=? WHERE business_id=? AND cash_drawer_id=?');$st->execute([mb_substr($name,0,80),$biz,$id]);
            }
            $db->commit();return respond($response,['ok'=>true,'drawer_id'=>$id]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/cash/drawers/{id:[0-9]+}/assign',static function(Request $request,Response $response,array $args): Response {
        $admin=adminOnly($request);$biz=(int)$admin['business_id'];$drawerId=(int)$args['id'];
        $b=requestBody($request);
        if(array_keys($b)!==['cashier_id']||!is_int($b['cashier_id'])||$b['cashier_id']<1)fail('Cajero inválido.',422);
        $db=db();
        try{
            $db->beginTransaction();
            $st=$db->prepare('SELECT id FROM businesses WHERE id=? FOR UPDATE');
            $st->execute([$biz]);if($st->fetchColumn()===false)fail('Empresa inexistente.',404);
            $st=$db->prepare('SELECT id FROM cash_drawers WHERE id=? AND business_id=? FOR UPDATE');
            $st->execute([$drawerId,$biz]);if($st->fetchColumn()===false)fail('Gaveta no encontrada.',404);
            $st=$db->prepare("SELECT id FROM cash_sessions WHERE business_id=? AND drawer_id=? AND status='open' FOR UPDATE");
            $st->execute([$biz,$drawerId]);if($st->fetchColumn()!==false)fail('Esta gaveta está en uso. Cierra el turno antes de reasignar.',409);
            $st=$db->prepare("SELECT id FROM users WHERE id=? AND business_id=? AND role IN ('admin','cashier') AND is_active=1");
            $st->execute([$b['cashier_id'],$biz]);if($st->fetchColumn()===false)fail('Cajero inexistente o inactivo.',422);
            $st=$db->prepare('UPDATE cash_drawers SET assigned_cashier_id=? WHERE id=? AND business_id=?');
            $st->execute([$b['cashier_id'],$drawerId,$biz]);
            $db->commit();return respond($response,['ok'=>true,'drawer_id'=>$drawerId,'cashier_id'=>$b['cashier_id']]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->get('/cash/fund-discrepancies',static function(Request $request,Response $response): Response {
        $u=$request->getAttribute('currentUser');$biz=(int)$u['business_id'];$uid=(int)$u['id'];$db=db();
        if(!in_array($u['role']??'',['admin','cashier'],true)||!empty($u['custom_role']))fail('Sin permiso de caja.',403);
        if(!titoCashDiscrepancyReady($db))return respond($response,['ready'=>false,'rows'=>[]]);
        $admin=$u['role']==='admin';
        $st=$db->prepare("SELECT f.*,d.name AS drawer_name,d.default_opening_clp AS current_fund_clp,d.opening_fund_set_at AS current_fund_set_at,u.email AS reporter_email FROM cash_fund_discrepancies f JOIN cash_drawers d ON d.id=f.drawer_id AND d.business_id=f.business_id JOIN users u ON u.id=f.reported_by AND u.business_id=f.business_id WHERE f.business_id=?".($admin?'':' AND f.reported_by=?')." ORDER BY f.status ASC,f.id DESC LIMIT 100");
        $st->execute($admin?[$biz]:[$biz,$uid]);$rows=$st->fetchAll();$st->closeCursor();
        return respond($response,['ready'=>true,'rows'=>$rows]);
    });
    $group->post('/cash/fund-discrepancies',static function(Request $request,Response $response): Response {
        $u=$request->getAttribute('currentUser');$biz=(int)$u['business_id'];$uid=(int)$u['id'];$db=db();
        if(!in_array($u['role']??'',['admin','cashier'],true)||!empty($u['custom_role']))fail('Sin permiso de caja.',403);
        if(!titoCashDiscrepancyReady($db)||!titoCashFundReady($db))fail('Falta aplicar SQL 108 de solicitudes de fondo.',503);
        $b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','drawer_id','expected_fund_clp','received_clp','expected_fund_set_at','reason']))fail('Campos no permitidos.',422);
        $rid=titoCashUuid($b['request_id']??null);$drawerId=$b['drawer_id']??null;
        if(!is_int($drawerId)||$drawerId<1)fail('Gaveta inválida.',422);
        $expected=titoCashInt($b['expected_fund_clp']??null,'Fondo autorizado');$received=titoCashInt($b['received_clp']??null,'Efectivo recibido');
        $at=requireString($b,'expected_fund_set_at',30);$reason=titoCashFundReason($b);
        if($expected===$received)fail('El efectivo recibido coincide con el fondo autorizado.',422);
        try{
            $db->beginTransaction();
            $st=$db->prepare('SELECT id FROM businesses WHERE id=? FOR UPDATE');$st->execute([$biz]);$st->fetchColumn();$st->closeCursor();
            $st=$db->prepare('SELECT * FROM cash_fund_discrepancies WHERE business_id=? AND request_id=?');$st->execute([$biz,$rid]);$prior=$st->fetch();$st->closeCursor();
            if($prior){
                if((int)$prior['reported_by']!==$uid||(int)$prior['drawer_id']!==$drawerId||(int)$prior['authorized_clp']!==$expected||(int)$prior['received_clp']!==$received||$prior['fund_set_at']!==$at||$prior['reason']!==$reason)fail('Identificador usado con otros datos.',409);
                $db->commit();return respond($response,['ok'=>true,'id'=>(int)$prior['id'],'status'=>$prior['status'],'already_recorded'=>true]);
            }
            $warehouse=titoSaleLocation($db,$u,null,false,$request);
            $linked=titoCashDrawerForTerminal($db,$u,$request);
            $st=$db->prepare('SELECT * FROM cash_drawers WHERE id=? AND business_id=? FOR UPDATE');$st->execute([$drawerId,$biz]);$drawer=$st->fetch();$st->closeCursor();
            if(!$drawer||(int)$drawer['is_active']!==1||(int)$drawer['warehouse_id']!==$warehouse||(int)$drawer['assigned_cashier_id']!==$uid||($linked!==null&&$linked!==$drawerId))fail('Gaveta no asignada a tu usuario y sucursal.',409);
            titoCashFixedFund($drawer,$expected,true);
            if($drawer['opening_fund_set_at']!==$at)fail('El fondo cambió. Actualiza antes de continuar.',409);
            $st=$db->prepare("SELECT id FROM cash_sessions WHERE business_id=? AND (drawer_id=? OR cashier_id=?) AND status='open' LIMIT 1");$st->execute([$biz,$drawerId,$uid]);$open=$st->fetchColumn()!==false;$st->closeCursor();
            if($open)fail('Ya existe un turno abierto.',409);
            if(titoCashDiscrepancyPending($db,$biz,$drawerId))fail('Ya existe una solicitud pendiente para esta gaveta.',409);
            $st=$db->prepare("INSERT INTO cash_fund_discrepancies(business_id,drawer_id,reported_by,request_id,authorized_clp,received_clp,fund_set_at,reason,created_at) VALUES(?,?,?,?,?,?,?,?,UTC_TIMESTAMP())");
            $st->execute([$biz,$drawerId,$uid,$rid,$expected,$received,$at,$reason]);$id=(int)$db->lastInsertId();$db->commit();
            titoCashDiscrepancyNotify($db,$biz);
            return respond($response,['ok'=>true,'id'=>$id,'status'=>'pending'],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/cash/fund-discrepancies/{id:[0-9]+}/resolve',static function(Request $request,Response $response,array $args): Response {
        $u=adminOnly($request);$biz=(int)$u['business_id'];$uid=(int)$u['id'];$db=db();$id=(int)$args['id'];
        if(!titoCashDiscrepancyReady($db))fail('Falta aplicar SQL 108.',503);
        $b=requestBody($request);
        if(array_diff(array_keys($b),['expected_current_clp','expected_current_set_at','confirmed_regularization','reason']))fail('Campos no permitidos.',422);
        $expected=titoCashInt($b['expected_current_clp']??null,'Fondo vigente');
        $at=requireString($b,'expected_current_set_at',30);$reason=titoCashFundReason($b);
        if(($b['confirmed_regularization']??false)!==true)fail('Confirma la regularización física del efectivo.',422);
        try{
            $db->beginTransaction();
            $st=$db->prepare('SELECT id FROM businesses WHERE id=? FOR UPDATE');$st->execute([$biz]);$st->fetchColumn();$st->closeCursor();
            $st=$db->prepare('SELECT * FROM cash_fund_discrepancies WHERE business_id=? AND id=? FOR UPDATE');$st->execute([$biz,$id]);$row=$st->fetch();$st->closeCursor();
            if(!$row)fail('Solicitud no encontrada.',404);
            if($row['status']==='resolved'){
                if((int)$row['resolved_by']!==$uid||$row['resolution_note']!==$reason||(int)$row['resolved_fund_clp']!==$expected||$row['resolved_fund_set_at']!==$at)fail('Solicitud ya resuelta con otros datos.',409);
                $db->commit();return respond($response,['ok'=>true,'id'=>$id,'already_recorded'=>true]);
            }
            $st=$db->prepare('SELECT * FROM cash_drawers WHERE business_id=? AND id=? FOR UPDATE');$st->execute([$biz,(int)$row['drawer_id']]);$drawer=$st->fetch();$st->closeCursor();
            if(!$drawer)fail('Gaveta no encontrada.',404);
            titoCashFixedFund($drawer,$expected,true);
            if($drawer['opening_fund_set_at']!==$at)fail('El fondo cambió. Actualiza antes de resolver.',409);
            $st=$db->prepare("UPDATE cash_fund_discrepancies SET status='resolved',resolved_by=?,resolved_at=UTC_TIMESTAMP(),resolution_note=?,resolved_fund_clp=?,resolved_fund_set_at=? WHERE business_id=? AND id=?");
            $st->execute([$uid,$reason,$expected,$at,$biz,$id]);$db->commit();
            return respond($response,['ok'=>true,'id'=>$id]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/cash/sessions/open',static function(Request $request,Response $response): Response {
        $u=$request->getAttribute('currentUser');$biz=(int)$u['business_id'];$uid=(int)$u['id'];
        $b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','drawer_id','opening_clp','confirmed_receipt']))fail('Campos de apertura inesperados.',422);
        $rid=titoCashUuid($b['request_id']??null);$drawerId=$b['drawer_id']??null;
        if(!is_int($drawerId)||$drawerId<1)fail('Gaveta inválida.',422);
        $opening=titoCashInt($b['opening_clp']??null,'Fondo inicial');
        $db=db();
        if(!titoCashFundReady($db))fail('Falta aplicar SQL 084 de fondo fijo. Los turnos existentes se pueden rendir.',503);
        $warehouseId=titoSaleLocation($db,$u,null,false,$request);
        try{
            $db->beginTransaction();
            // Bloquear el negocio serializa apertura concurrente antes de evaluar
            // la unicidad de cajero y gaveta; los índices únicos son la segunda barrera.
            $st=$db->prepare('SELECT id FROM businesses WHERE id=? FOR UPDATE');
            $st->execute([$biz]);if($st->fetchColumn()===false)fail('Empresa no encontrada.',404);
            $linked=titoCashDrawerForTerminal($db,$u,$request);
            if($linked!==null&&$linked!==$drawerId)fail('Selecciona la gaveta asignada a esta caja y a tu usuario.',409);
            $st=$db->prepare('SELECT id,warehouse_id,is_active,assigned_cashier_id,default_opening_clp,opening_fund_set_by,opening_fund_set_at FROM cash_drawers WHERE id=? AND business_id=? FOR UPDATE');
            $st->execute([$drawerId,$biz]);$drawer=$st->fetch();$st->closeCursor();
            if(!$drawer||(int)$drawer['is_active']!==1||(int)$drawer['warehouse_id']!==$warehouseId||(int)$drawer['assigned_cashier_id']!==$uid)
                fail('La gaveta no pertenece a la sucursal activa de esta caja.',409);
            $st=$db->prepare('SELECT id,drawer_id,opening_clp,cashier_id FROM cash_sessions WHERE business_id=? AND open_request_id=?');
            $st->execute([$biz,$rid]);$prior=$st->fetch();$st->closeCursor();
            if($prior){
                if((int)$prior['drawer_id']!==$drawerId||(int)$prior['opening_clp']!==$opening||(int)$prior['cashier_id']!==$uid)
                    fail('Identificador de apertura usado con otros datos.',409);
                $db->commit();
                return respond($response,['ok'=>true,'session_id'=>(int)$prior['id'],'already_recorded'=>true]);
            }
            if(titoCashDiscrepancyPending($db,$biz,$drawerId))fail('Existe una solicitud de regularización pendiente. Espera al administrador.',409);
            $authorized=titoCashFixedFund($drawer,$opening,$b['confirmed_receipt']??false);
            $st=$db->prepare("INSERT INTO cash_sessions(business_id,warehouse_id,drawer_id,cashier_id,opened_by,open_request_id,opening_clp,opening_authorized_by,opening_authorized_at)
              VALUES(?,?,?,?,?,?,?,?,?)");
            $st->execute([$biz,$warehouseId,$drawerId,$uid,$uid,$rid,$authorized,(int)$drawer['opening_fund_set_by'],$drawer['opening_fund_set_at']]);
            $sid=(int)$db->lastInsertId();$db->commit();
            return respond($response,['ok'=>true,'session_id'=>$sid,'warehouse_id'=>$warehouseId],201);
        }catch(Throwable $e){
            if($db->inTransaction())$db->rollBack();
            if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)
                fail('La gaveta ya está abierta o el cajero tiene otro turno activo.',409);
            throw $e;
        }
    });
    $group->post('/cash/sessions/{id:[0-9]+}/withdraw',static function(Request $request,Response $response,array $args): Response {
        $admin=adminOnly($request);$biz=(int)$admin['business_id'];$sid=(int)$args['id'];
        $b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','amount_clp','receiver','reason']))fail('Campos de recaudación no permitidos.',422);
        $rid=titoCashUuid($b['request_id']??null);
        $amount=titoCashInt($b['amount_clp']??null,'Recaudación');
        if($amount===0)fail('El retiro debe ser mayor a cero.',422);
        $receiver=requireString($b,'receiver',120);
        $reason=requireString($b,'reason',250);
        $db=db();
        try{
          $db->beginTransaction();
          $st=$db->prepare('SELECT id,status FROM cash_sessions WHERE business_id=? AND id=? FOR UPDATE');
          $st->execute([$biz,$sid]);$session=$st->fetch();$st->closeCursor();
          if(!$session||$session['status']!=='open')fail('La gaveta no está abierta.',409);
          $st=$db->prepare('SELECT id,cash_session_id,amount_delta_clp,reference,reason FROM cash_movements WHERE business_id=? AND request_id=?');
          $st->execute([$biz,$rid]);$prior=$st->fetch();$st->closeCursor();
          if($prior){
             if((int)$prior['cash_session_id']!==$sid||(int)$prior['amount_delta_clp']!==-$amount||
                (string)$prior['reference']!==$receiver||(string)$prior['reason']!==$reason)
                fail('Identificador de recaudación reutilizado con datos diferentes.',409);
             $db->commit();
             return respond($response,['ok'=>true,'movement_id'=>(int)$prior['id'],'already_recorded'=>true]);
          }
          $balance=titoCashBalance($db,$biz,$sid);
          if($amount>(int)$balance['current_expected_clp'])fail('El retiro excede el efectivo esperado en la gaveta.',409);
          $st=$db->prepare("INSERT INTO cash_movements(business_id,cash_session_id,request_id,movement_type,amount_delta_clp,actor_id,reference,reason) VALUES(?,?,?,'withdrawal',?,?,?,?)");
          $st->execute([$biz,$sid,$rid,-$amount,(int)$admin['id'],$receiver,$reason]);
          $id=(int)$db->lastInsertId();
          $db->commit();
          return respond($response,['ok'=>true,'movement_id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/cash/sessions/{id:[0-9]+}/close',static function(Request $request,Response $response,array $args): Response {
        $u=$request->getAttribute('currentUser');$biz=(int)$u['business_id'];$uid=(int)$u['id'];$sid=(int)$args['id'];
        $b=requestBody($request);
        if(array_diff(array_keys($b),['counted_clp','reason']))fail('Campos de cierre no permitidos.',422);
        $count=titoCashInt($b['counted_clp']??null,'Efectivo contado');
        $reason=$b['reason']??null;
        if($reason!==null&&(!is_string($reason)||mb_strlen(trim($reason))>250))fail('Justificación inválida.',422);
        $reason=is_string($reason)?trim($reason):'';
        $db=db();
        try{
          $db->beginTransaction();
          $st=$db->prepare('SELECT id,status,cashier_id FROM cash_sessions WHERE business_id=? AND id=? FOR UPDATE');
          $st->execute([$biz,$sid]);$locked=$st->fetch();$st->closeCursor();
          if(!$locked||$locked['status']!=='open')fail('Este turno ya está cerrado o no existe.',409);
          if(($u['role']??'')!=='admin'&&(int)$locked['cashier_id']!==$uid)fail('No puedes cerrar el turno de otro cajero.',403);
          $session=titoCashBalance($db,$biz,$sid);
          $expected=(int)$session['current_expected_clp'];
          $difference=$count-$expected;
          $st=$db->prepare("UPDATE cash_sessions SET status='closed',closed_at=UTC_TIMESTAMP(),
            closing_counted_clp=?,closing_expected_clp=?,closing_difference_clp=?,closing_reason=?,closed_by=?
            WHERE id=? AND business_id=? AND status='open'");
          $st->execute([$count,$expected,$difference,$reason?:null,$uid,$sid,$biz]);
          if($st->rowCount()!==1)throw new RuntimeException('No fue posible finalizar el cierre.');
          $db->commit();
          $result=['ok'=>true,'session_id'=>$sid,'counted_clp'=>$count];
          if(titoCashCanViewReconciliation(['status'=>'closed'],$u)){
              $result['expected_clp']=$expected;
              $result['difference_clp']=$difference;
          }
          return respond($response,$result);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/cash/sessions/{id:[0-9]+}/rectify',static function(Request $request,Response $response,array $args): Response {
        $u=adminOnly($request);
        if(!titoCashRectificationAdmin($u))fail('Solo administradores pueden rectificar cierres.',403);
        $biz=(int)$u['business_id'];$uid=(int)$u['id'];$sid=(int)$args['id'];$db=db();
        if(!titoCashRectificationReady($db))fail('Rectificaciones no disponibles. Falta aplicar SQL116.',503);
        $b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','expected_rectification_id','counted_clp','reason','confirmed_recount']))fail('Campos de rectificación no permitidos.',422);
        $rid=titoCashUuid($b['request_id']??null);$count=titoCashInt($b['counted_clp']??null,'Efectivo recontado');
        $revision=$b['expected_rectification_id']??null;
        if(!is_int($revision)||$revision<0)fail('Revisión de cierre inválida.',422);
        $reason=titoCashFundReason($b);
        if(($b['confirmed_recount']??false)!==true)fail('Confirma el recuento físico del efectivo del cierre.',422);
        try{
            $db->beginTransaction();
            // Serializa identificadores por empresa y rectificaciones de la caja; no modifica el turno ni su efectivo.
            $st=$db->prepare('SELECT id FROM businesses WHERE id=? FOR UPDATE');$st->execute([$biz]);$st->fetchColumn();$st->closeCursor();
            $st=$db->prepare('SELECT id,status,closed_at,closing_counted_clp,closing_expected_clp,closing_difference_clp FROM cash_sessions WHERE id=? AND business_id=? FOR UPDATE');
            $st->execute([$sid,$biz]);$session=$st->fetch();$st->closeCursor();
            if(!$session)fail('Sesión de caja no encontrada.',404);
            if($session['status']!=='closed'||!$session['closed_at']||$session['closing_counted_clp']===null||$session['closing_expected_clp']===null||$session['closing_difference_clp']===null)fail('Solo se rectifica un cierre definitivo con arqueo registrado.',409);
            $expected=(int)$session['closing_expected_clp'];
            if((int)$session['closing_counted_clp']-$expected!==(int)$session['closing_difference_clp'])fail('Cierre original inconsistente. Requiere revisión técnica.',409);
            $st=$db->prepare('SELECT id,cash_session_id,previous_rectification_id,new_counted_clp,expected_clp,reason,created_by FROM cash_closure_rectifications WHERE business_id=? AND request_id=?');
            $st->execute([$biz,$rid]);$prior=$st->fetch();$st->closeCursor();
            if($prior){
                if((int)$prior['cash_session_id']!==$sid||(int)$prior['previous_rectification_id']!==$revision||(int)$prior['new_counted_clp']!==$count||$prior['reason']!==$reason||(int)$prior['created_by']!==$uid)fail('Identificador de operación usado con otros datos.',409);
                $db->commit();return respond($response,['ok'=>true,'rectification_id'=>(int)$prior['id'],'already_recorded'=>true]);
            }
            $st=$db->prepare('SELECT id,new_counted_clp FROM cash_closure_rectifications WHERE business_id=? AND cash_session_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE');
            $st->execute([$biz,$sid]);$latest=$st->fetch();$st->closeCursor();
            if((int)($latest['id']??0)!==$revision)fail('El cierre fue rectificado mientras lo revisabas. Actualiza el detalle.',409);
            $previous=$latest?(int)$latest['new_counted_clp']:(int)$session['closing_counted_clp'];
            if($previous===$count)fail('El nuevo conteo coincide con el vigente.',422);
            $st=$db->prepare('INSERT INTO cash_closure_rectifications(business_id,cash_session_id,request_id,previous_rectification_id,previous_counted_clp,new_counted_clp,expected_clp,reason,created_by,actor_email,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())');
            $st->execute([$biz,$sid,$rid,$revision,$previous,$count,$expected,$reason,$uid,(string)$u['email']]);
            $id=(int)$db->lastInsertId();$db->commit();
            return respond($response,['ok'=>true,'rectification_id'=>$id,'counted_clp'=>$count,'difference_clp'=>$count-$expected],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/cash/policy',static function(Request $request,Response $response): Response {
       $admin=adminOnly($request);$b=requestBody($request);
       if(array_keys($b)!==['required']||!is_bool($b['required']))fail('Política inválida.',422);
       $db=db();$biz=(int)$admin['business_id'];
       try{
         $db->beginTransaction();
         $st=$db->prepare('SELECT id FROM businesses WHERE id=? FOR UPDATE');
         $st->execute([$biz]);if($st->fetchColumn()===false)fail('Empresa inexistente.',404);
         if($b['required']){
           $st=$db->prepare("SELECT COUNT(*) FROM users u WHERE u.business_id=? AND u.is_active=1
             AND u.role IN ('admin','cashier') AND NOT EXISTS (
                SELECT 1 FROM cash_drawers d
                WHERE d.business_id=u.business_id AND d.assigned_cashier_id=u.id AND d.is_active=1
             )");
           $st->execute([$biz]);if((int)$st->fetchColumn()!==0)
             fail('Asigna una gaveta activa a cada usuario antes de exigir turnos de caja.',409);
           $st=$db->prepare("SELECT COUNT(*) FROM cash_sessions WHERE business_id=? AND status='open'");
           $st->execute([$biz]);if((int)$st->fetchColumn()===0)fail('Abre y prueba al menos una caja antes de hacer obligatorio el turno.',409);
         }
         $st=$db->prepare('INSERT INTO cash_policy(business_id,require_open_session,updated_by) VALUES(?,?,?) ON DUPLICATE KEY UPDATE require_open_session=VALUES(require_open_session),updated_by=VALUES(updated_by),updated_at=UTC_TIMESTAMP()');
         $st->execute([$biz,$b['required']?1:0,(int)$admin['id']]);
         $db->commit();
         return respond($response,['ok'=>true,'required'=>$b['required']]);
       }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
