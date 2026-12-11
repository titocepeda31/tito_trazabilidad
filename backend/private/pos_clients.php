<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function posRequireCustomerChoice(array $body,?int $client):void {
    // Registered legacy clients are explicit; anonymous sales must choose consumer final.
    if($client===null&&($body['customer_mode']??null)!=='consumer_final')fail('Selecciona cliente o consumidor final antes de confirmar.',422);
}
function posClientFields(array $b):array{
    if(array_diff(array_keys($b),['name','rut','client_type','phone','billing_email','business_activity','address','commune','contact_name']))fail('Campos de cliente no permitidos en caja.',422);
    $fields=titoCommercialFields($b+['is_active'=>true]);
    if($fields[4]===null||$fields[4]==='66666666-6')fail('Ingresa el RUT real del cliente; para consumidor final deja el campo vacío.',422);
    return $fields;
}
function registerPosClientRoutes(RouteCollectorProxy $group):void{
    $group->get('/sales/clients/by-rut',static function(Request $request,Response $response):Response{
        $u=$request->getAttribute('currentUser');if(!is_array($u)||!in_array($u['role']??'',['admin','cashier'],true)||!empty($u['custom_role']))fail('No tienes acceso a la búsqueda de clientes en caja.',403);
        $rut=titoCommercialRut($request->getQueryParams()['rut']??null);if($rut===null||$rut==='66666666-6')fail('Ingresa un RUT real o deja el campo vacío para consumidor final.',422);
        $s=db()->prepare('SELECT id,name,rut,is_active,credit_enabled FROM habitual_clients WHERE business_id=? AND rut=? LIMIT 1');$s->execute([(int)$u['business_id'],$rut]);$c=$s->fetch();$s->closeCursor();if($c&&!(int)$c['is_active'])fail('El cliente está inactivo. Solicita al administrador que revise su ficha.',409);
        return respond($response,['client'=>$c?:null,'rut'=>$rut]);
    });
    $group->post('/sales/clients',static function(Request $request,Response $response):Response{
        $u=$request->getAttribute('currentUser');
        if(!is_array($u)||!in_array($u['role']??'',['admin','cashier'],true)||!empty($u['custom_role']))fail('No tienes acceso al alta de clientes en caja.',403);
        $biz=(int)$u['business_id'];$uid=(int)$u['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','warehouse_id','client'])||!is_array($b['client']??null))fail('Datos inválidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$wid=originId($b['warehouse_id']??null,'warehouse_id');if(!$wid)fail('Selecciona una bodega de venta.',422);
        $fields=posClientFields($b['client']);$hash=hash('sha256',json_encode([$uid,$wid,$fields],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));$db=db();
        $st=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pos_client_requests'");$ready=(int)$st->fetchColumn()===1;$st->closeCursor();if(!$ready)fail('El registro rápido de clientes aún no está disponible.',503);
        try{$db->beginTransaction();originLockCompany($db,$biz);
            $st=$db->prepare('SELECT r.actor_id,r.payload_hash,c.id,c.name,c.rut,c.is_active,c.credit_enabled FROM pos_client_requests r JOIN habitual_clients c ON c.id=r.client_id AND c.business_id=r.business_id WHERE r.business_id=? AND r.request_id=? FOR UPDATE');
            $st->execute([$biz,$rid]);$old=$st->fetch();$st->closeCursor();
            if($old){if((int)$old['actor_id']!==$uid||!hash_equals($old['payload_hash'],$hash))fail('Identificador de cliente reutilizado con otros datos.',409);if(!(int)$old['is_active'])fail('El cliente registrado ya no está activo.',409);$db->commit();return respond($response,['ok'=>true,'client'=>['id'=>(int)$old['id'],'name'=>$old['name'],'rut'=>$old['rut'],'is_active'=>1,'credit_enabled'=>(int)$old['credit_enabled']],'already_recorded'=>true]);}
            $wid=titoSaleLocation($db,$u,$wid,true,$request);$session=titoCashSessionForSale($db,$u,$wid,$request);
            $st=$db->prepare('INSERT INTO habitual_clients(business_id,name,phone,notes,client_type,rut,business_activity,address,commune,contact_name,billing_email,is_active,credit_enabled,credit_limit_clp) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,0,0)');
            $st->execute([$biz,...$fields]);$id=(int)$db->lastInsertId();
            $st=$db->prepare('INSERT INTO pos_client_requests(business_id,request_id,actor_id,warehouse_id,cash_session_id,client_id,payload_hash) VALUES(?,?,?,?,?,?,?)');$st->execute([$biz,$rid,$uid,$wid,$session,$id,$hash]);
            $db->commit();return respond($response,['ok'=>true,'client'=>['id'=>$id,'name'=>$fields[0],'rut'=>$fields[4],'is_active'=>1,'credit_enabled'=>0]],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Ya existe un cliente con ese RUT. Búscalo antes de crear otro.',409);throw $e;}
    });
}
