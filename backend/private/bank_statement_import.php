<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

/** La cartola es evidencia declarada: importar jamás crea un pago ni una coincidencia. */
function bankImportNormalize(array $b):array{
    if(!is_string($b['month']??null)||!is_array($b['rows']??null)||!array_is_list($b['rows'])||count($b['rows'])<1||count($b['rows'])>500)fail('Importa entre 1 y 500 movimientos por lote.',422);
    $w=titoMonthlyWindow($b['month']);$account=titoCreditString($b,'account_label',80,true);$out=[];$lines=[];$refs=[];$ids=[];
    foreach($b['rows'] as $r){
        if(!is_array($r)||array_diff(array_keys($r),['line','request_id','bank_reference','booked_on','direction','amount_clp','note']))fail('Fila de cartola inválida.',422);
        $line=$r['line']??null;if(!is_int($line)||$line<1||$line>100000||isset($lines[$line]))fail('Número de fila inválido o repetido.',422);
        $lines[$line]=true;$rid=titoCreditUuid($r['request_id']??null);$ref=titoCreditString($r,'bank_reference',120,true);$day=titoCreditDate($r['booked_on']??null);$dir=$r['direction']??null;
        if(!$day||$day<$w['from_day']||$day>=$w['next_month_day']||$day>quoteToday()||!in_array($dir,['in','out'],true))fail('Fila '.$line.': fecha fuera del mes o sentido inválido.',422);
        $amount=titoCreditUnsigned($r['amount_clp']??null,'importe fila '.$line,1);$note=titoCreditString($r,'note',250);
        $key=mb_strtolower($ref,'UTF-8');if(isset($refs[$key])||isset($ids[$rid]))fail('Fila '.$line.': referencia o identificador repetido en el archivo.',422);
        $refs[$key]=true;$ids[$rid]=true;
        $out[]=['line'=>$line,'request_id'=>$rid,'bank_reference'=>$ref,'booked_on'=>$day,'direction'=>$dir,'amount_clp'=>$amount,'note'=>$note];
    }
    return ['month'=>$w['month'],'account_label'=>$account,'rows'=>$out];
}
function bankImportReview(PDO $db,int $biz,int $uid,array $data,bool $save=false):array{
    $account=$data['account_label'];$rows=[];$counts=['new'=>0,'existing'=>0,'conflict'=>0];
    $lookup=$db->prepare('SELECT id,booked_on,direction,amount_clp FROM bank_statement_entries WHERE business_id=? AND account_label=? AND bank_reference=?');
    $request=$db->prepare('SELECT id,payload_hash FROM bank_statement_entries WHERE business_id=? AND request_id=?');
    $insert=$save?$db->prepare('INSERT INTO bank_statement_entries(business_id,account_label,bank_reference,booked_on,direction,amount_clp,note,created_by,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?,?)'):null;
    foreach($data['rows'] as $r){
        $hash=hash('sha256',monthlyClosureJson([$uid,$account,$r['bank_reference'],$r['booked_on'],$r['direction'],$r['amount_clp'],$r['note']]));
        $request->execute([$biz,$r['request_id']]);$prior=$request->fetch();$request->closeCursor();
        $lookup->execute([$biz,$account,$r['bank_reference']]);$existing=$lookup->fetch();$lookup->closeCursor();
        $status='new';$message='Nuevo';
        if($prior&&(!hash_equals($prior['payload_hash'],$hash)||!$existing||(int)$prior['id']!==(int)$existing['id'])){$status='conflict';$message='Identificador de solicitud reutilizado.';}
        elseif($existing){
            $same=$existing['booked_on']===$r['booked_on']&&$existing['direction']===$r['direction']&&(int)$existing['amount_clp']===$r['amount_clp'];
            $status=$same?'existing':'conflict';$message=$same?'Ya existe: se omite sin modificar.':'Referencia existente con fecha, sentido o monto distinto.';
        }
        $counts[$status]++;$rows[]=['line'=>$r['line'],'bank_reference'=>$r['bank_reference'],'booked_on'=>$r['booked_on'],'direction'=>$r['direction'],'amount_clp'=>$r['amount_clp'],'status'=>$status,'message'=>$message,'entry_id'=>$existing?(int)$existing['id']:null];
        if($save&&$status==='conflict')fail('Conflicto en fila '.$r['line'].'. No se guardó el lote.',409);
        if($save&&$status==='new'){
            $insert->execute([$biz,$account,$r['bank_reference'],$r['booked_on'],$r['direction'],$r['amount_clp'],$r['note'],$uid,$r['request_id'],$hash]);
        }
    }
    return ['counts'=>$counts,'rows'=>$rows,'preview_hash'=>hash('sha256',monthlyClosureJson([$biz,$uid,$data]))];
}
function registerBankImportRoutes(RouteCollectorProxy $group):void{
    foreach(['preview','commit'] as $action){
        $group->post('/reports/bank-reconciliation/import/'.$action,static function(Request $request,Response $response)use($action):Response{
            $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$b=requestBody($request);
            $allowed=['month','account_label','rows'];if($action==='commit')$allowed[]='preview_hash';
            if(array_diff(array_keys($b),$allowed))fail('Campos de importación no permitidos.',422);
            $data=bankImportNormalize($b);$expected=hash('sha256',monthlyClosureJson([$biz,$uid,$data]));
            if($action==='commit'&&(!is_string($b['preview_hash']??null)||!hash_equals($expected,$b['preview_hash'])))fail('Los datos cambiaron; revisa nuevamente la vista previa.',409);
            $db=db();$db->beginTransaction();try{
                originLockCompany($db,$biz);if(!bankReconReady($db))fail('Instala SQL 047.',503);
                // Validar antes de escribir; si la colación SQL detecta un duplicado adicional
                // o falla una inserción, se revierte el lote completo.
                $review=bankImportReview($db,$biz,$uid,$data);
                if($action==='preview'){$db->rollBack();return respond($response,$review);}
                if($review['counts']['conflict'])fail('Hay referencias con datos distintos. Revisa el archivo.',409);
                $s=$db->prepare('SELECT COUNT(*) FROM bank_statement_entries WHERE business_id=? AND booked_on>=? AND booked_on<?');$w=titoMonthlyWindow($data['month']);$s->execute([$biz,$w['from_day'],$w['next_month_day']]);$n=(int)$s->fetchColumn();$s->closeCursor();
                if($n+$review['counts']['new']>2000)fail('El mes supera 2000 movimientos de cartola; requiere paginación.',409);
                $result=bankImportReview($db,$biz,$uid,$data,true);$db->commit();
                return respond($response,['ok'=>true,'created'=>$result['counts']['new'],'skipped'=>$result['counts']['existing']]);
            }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        });
    }
}
