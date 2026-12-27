<?php
declare(strict_types=1);

/** Build a non-emitting sandbox DTE 52 using only original invoice lines.
 * Round cumulative amounts so successive deliveries exhaust the line total.
 */
function advanceGuideDocument(array $draft,array $invoice,array $previous):array{
    $reference=advanceGuideFiscalReference($draft);
    if(!$draft['lines']||count($draft['lines'])>60)fail('Guía de prueba: máximo 60 líneas.',422);
    $t=$draft['transport'];$day=$t['departure_on'];
    if($day<$reference['FchRef'])fail('La salida no puede anteceder la factura.',409);
    $source=[];
    foreach($invoice['lines'] as $line){
        $key=(int)$line['sale_item_id'];
        if(isset($source[$key]))fail('Detalle de factura ambiguo.',409);
        $source[$key]=$line;
    }
    $lines=[];$total=0;$seen=[];
    foreach($draft['lines'] as $part){
        $key=$part['sale_item_id'];$l=$source[$key]??null;
        if(!$l||isset($seen[$key])||(int)$l['product_id']!==$part['product_id'])fail('Producto incompatible con la factura.',409);
        $seen[$key]=true;
        $sold=advanceMilli($l['quantity']);$before=advanceQuantity($previous[$key]??0);$qty=advanceMilli($part['quantity']);
        if(!$qty||$before+$qty>$sold)fail('Entrega excede la cantidad facturada.',409);
        if(($l['treatment']??null)!=='vat19')fail('Guía de prueba: requiere factura afecta de laboratorio.',409);
        $gross=advanceFinanceClp($l['commercial_clp']);
        $amount=advanceFinanceShare($gross,$before+$qty,$sold)-advanceFinanceShare($gross,$before,$sold);
        $total+=$amount;
        unset($l['tax_detail']);
        $l['commercial_clp']=$amount;$l['quantity']=$part['quantity'];$lines[]=$l;
    }
    $tax=dteSaleTestTax($lines,33,$total);$c=$tax['calculation'];$items=[];
    foreach($tax['lines'] as $i=>$l){
        $net=$l['tax_detail']['net_clp'];$u=dteProviderUnit($net,$l['quantity']);
        $unit=match($l['sale_unit']){'unidad'=>'UN','kg'=>'KG','litro'=>'LT',default=>null};
        if(!$unit)fail('Unidad de despacho no reconocida.',409);
        $item=['NroLinDet'=>$i+1,'NmbItem'=>$l['product_name'],'QtyItem'=>$u['quantity'],'UnmdItem'=>$unit,'PrcItem'=>$u['price'],'MontoItem'=>$net];
        $numbers=$draft['lines'][$i]['serial_numbers'];
        if($numbers)$item['DscItem']=dteProviderText('Series: '.implode(', ',$numbers),'series',1000);
        $items[]=$item;
    }
    $issuer=$invoice['fixture_issuer'];$issuer['DirOrigen']=$t['origin_address'];$issuer['CmnaOrigen']=$t['origin_commune'];
    unset($issuer['CiudadOrigen']);
    $h=['IdDoc'=>['TipoDTE'=>52,'Folio'=>0,'FchEmis'=>$day,'IndTraslado'=>1],
        'Emisor'=>$issuer,'Receptor'=>$invoice['fixture_recipient'],
        'Transporte'=>['Patente'=>$t['vehicle_plate'],'RUTTrans'=>$t['carrier_rut'],'Chofer'=>['RUTChofer'=>$t['driver_rut'],'NombreChofer'=>$t['driver_name']],'DirDest'=>$t['destination_address'],'CmnaDest'=>$t['destination_commune'],'FchSalida'=>$day],
        'Totales'=>['MntNeto'=>$c['net_clp'],'TasaIVA'=>19,'IVA'=>$c['vat_clp'],'MntTotal'=>$total]];
    return ['Encabezado'=>$h,'Detalle'=>$items,'Referencia'=>[$reference]];
}
function advanceGuideAttachDocument(PDO $db,int $biz,array $draft):array{
    $a=dteSaleTestAttempt($db,$biz,$draft['reference']['attempt_id']);
    $invoice=json_decode($a['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
    $q=$db->prepare('SELECT i.sale_item_id,SUM(i.quantity) AS delivered FROM advance_dispatch_items i
        JOIN advance_dispatches d ON d.id=i.dispatch_id AND d.business_id=i.business_id
        WHERE d.business_id=? AND d.sale_id=? AND d.id<? GROUP BY i.sale_item_id');
    $q->execute([$biz,$draft['sale_id'],$draft['dispatch_id']]);$previous=[];
    foreach($q->fetchAll() as $row)$previous[(int)$row['sale_item_id']]=advanceMilli($row['delivered']);
    $q->closeCursor();
    if(advanceReversalRows($db,'SELECT id FROM advance_reversal_execution_items WHERE business_id=? AND sale_id=? AND dispatch_id=? AND returned_quantity>0 LIMIT 1 FOR UPDATE',[$biz,$draft['sale_id'],$draft['dispatch_id']]))fail('Entrega con devolución. Revisar antes de preparar la guía.',409);
    $draft['dte_preview']=advanceGuideDocument($draft,$invoice,$previous);
    return $draft;
}
