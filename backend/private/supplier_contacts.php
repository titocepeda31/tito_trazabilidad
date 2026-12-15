<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function supplierContactsReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_contacts'");$ready=(int)$s->fetchColumn()===1;$s->closeCursor();return $ready;
}
function supplierContactValues(array $body):array{
    if(array_diff(array_keys($body),['name','role_label','email','phone','is_active','revision','request_id']))fail('Campos no permitidos.',422);
    $v=[];
    foreach(['name'=>120,'role_label'=>100,'email'=>160,'phone'=>40] as $k=>$max){
        $v[$k]=originText($body,$k,$max,$k==='name');
        if(preg_match('/[\x00-\x1F\x7F]/',$v[$k]))throw new HttpError('Campo inválido.',422,$k);
    }
    if($v['email']!==''&&!filter_var($v['email'],FILTER_VALIDATE_EMAIL))throw new HttpError('Correo electrónico inválido.',422,'email');
    if($v['email']===''&&$v['phone']==='')throw new HttpError('Ingresa correo o teléfono de contacto.',422,'phone');
    if(!is_bool($body['is_active']??null))fail('Estado inválido.',422);
    $v['is_active']=(int)$body['is_active'];return $v;
}
function supplierContactPublic(array $row):array{
    return array_intersect_key($row,array_flip(['id','supplier_id','name','role_label','email','phone','is_active','revision','created_at','updated_at']));
}
function registerSupplierContactRoutes(RouteCollectorProxy $group):void{
    $group->get('/origin-catalog/suppliers/{supplier:[0-9]+}/contacts',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$sid=(int)$args['supplier'];
        $s=$db->prepare('SELECT id,name,contact_name,email,phone,is_active FROM suppliers WHERE business_id=? AND id=?');$s->execute([$biz,$sid]);$supplier=$s->fetch();$s->closeCursor();if(!$supplier)fail('Proveedor no encontrado.',404);
        if(!supplierContactsReady($db))return respond($response,['available'=>false,'supplier'=>$supplier,'contacts'=>[]]);
        $s=$db->prepare('SELECT id,supplier_id,name,role_label,email,phone,is_active,revision,created_at,updated_at FROM supplier_contacts WHERE business_id=? AND supplier_id=? ORDER BY is_active DESC,name,id');$s->execute([$biz,$sid]);$rows=$s->fetchAll();$s->closeCursor();
        return respond($response,['available'=>true,'supplier'=>$supplier,'contacts'=>$rows]);
    });
    $save=static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$uid=(int)$u['id'];$db=db();$sid=(int)$args['supplier'];$id=isset($args['contact'])?(int)$args['contact']:null;
        if(!supplierContactsReady($db))fail('Falta instalar SQL 090 de contactos de proveedores.',503);
        $b=requestBody($request);$v=supplierContactValues($b);$rid=$b['request_id']??null;$rev=$b['revision']??null;
        if($id===null){if($rev!==null||!is_string($rid)||!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD',$rid))fail('Identificador de creación inválido.',422);$rid=strtolower($rid);}
        elseif(!is_int($rev)||$rev<1||$rid!==null)fail('Revisión de contacto inválida.',422);
        $hash=hash('sha256',json_encode([$sid,$v],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        $db->beginTransaction();
        try{
            originLockCompany($db,$biz);$supplier=originRow($db,'suppliers',$biz,$sid,'supplier_id',false);
            $old=null;
            if($id===null){
                $s=$db->prepare('SELECT id,payload_hash FROM supplier_contacts WHERE business_id=? AND request_id=? FOR UPDATE');$s->execute([$biz,$rid]);$prior=$s->fetch();$s->closeCursor();
                if($prior){if(!hash_equals($prior['payload_hash'],$hash))fail('Identificador reutilizado con datos distintos.',409);$db->commit();return respond($response,['ok'=>true,'id'=>(int)$prior['id'],'already_recorded'=>true]);}
            }else{
                $s=$db->prepare('SELECT * FROM supplier_contacts WHERE business_id=? AND supplier_id=? AND id=? FOR UPDATE');$s->execute([$biz,$sid,$id]);$old=$s->fetch();$s->closeCursor();
                if(!$old)fail('Contacto no encontrado.',404);
                if((int)$old['revision']!==$rev)fail('El contacto cambió. Actualiza antes de editar.',409);
            }
            if((int)$supplier['is_active']!==1&&($id===null||$v['is_active']===1))fail('El proveedor está inactivo.',409);
            if($id===null){
                $s=$db->prepare('INSERT INTO supplier_contacts(business_id,supplier_id,name,role_label,email,phone,is_active,request_id,payload_hash,created_by,updated_by) VALUES(?,?,?,?,?,?,?,?,?,?,?)');$s->execute(array_merge([$biz,$sid],array_values($v),[$rid,$hash,$uid,$uid]));$id=(int)$db->lastInsertId();$revision=1;
            }else{
                $s=$db->prepare('UPDATE supplier_contacts SET name=?,role_label=?,email=?,phone=?,is_active=?,revision=revision+1,updated_by=? WHERE business_id=? AND supplier_id=? AND id=?');$s->execute(array_merge(array_values($v),[$uid,$biz,$sid,$id]));$revision=$rev+1;
            }
            originEvent($db,$u,'supplier_contact',$id,['supplier_id'=>$sid,'before'=>$old?supplierContactPublic($old):null,'after'=>array_merge($v,['revision'=>$revision])]);$db->commit();
            return respond($response,['ok'=>true,'id'=>$id,'revision'=>$revision]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    };
    $group->post('/origin-catalog/suppliers/{supplier:[0-9]+}/contacts',$save);
    $group->post('/origin-catalog/suppliers/{supplier:[0-9]+}/contacts/{contact:[0-9]+}/update',$save);
}
