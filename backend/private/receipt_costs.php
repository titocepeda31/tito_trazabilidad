<?php
declare(strict_types=1);

function receiptCostReady(PDO $db):bool {
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='receipt_cost_snapshots'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function receiptCostTreatment(mixed $v):string {
    if(!is_string($v)||!in_array($v,['vat_recoverable','vat_nonrecoverable','vat_unknown','exempt'],true))fail('Selecciona el tratamiento de IVA de cada línea.',422);
    return $v;
}
// Only the explicitly confirmed, still-current CLP commercial price is comparable.
// Historic/UF prices are references, not a tax basis.
function receiptCostSaleNet(?array $p,int $catalog):?int{
    if(!$p||$p['price_unit']!=='CLP'||(int)$p['reference_clp']!==$catalog||(int)$p['final_amount']!==$catalog)return null;
    if(in_array($p['tax_treatment'],['exempt','non_taxable'],true))return $catalog;
    if($p['tax_treatment']!=='vat19')return null;
    $net=$p['source_basis']==='net'?(int)$p['source_amount']:($p['source_basis']==='gross'?intdiv($catalog*100+59,119):null);
    if($net===null||$net+intdiv($net*19+50,100)!==$catalog)return null;
    return $net;
}
// Document rounding: cumulative taxable base; the allocated IVA always sums
// to the rounded document IVA. No inference of recoverability for XML.
function receiptCostCalculate(array $rows):array {
    $base=0;$taxable=0;$vat=0;$effective=0;$known=true;$out=[];
    foreach($rows as $key=>$r){
        $amount=(int)$r['base_clp'];$kind=receiptCostTreatment($r['tax_treatment']);
        $before=$vat;
        if($kind!=='exempt'){$taxable+=$amount;$vat=intdiv($taxable*19+50,100);}
        $tax=$vat-$before;$gross=$amount+$tax;$base+=$amount;
        $cost=$kind==='vat_unknown'?null:($kind==='vat_nonrecoverable'?$gross:$amount);
        if($cost===null)$known=false;else $effective+=$cost;
        $saleUnit=$r['sale_net_unit_clp']??null;
        $saleNet=$saleUnit===null?null:(int)round((float)$r['quantity']*$saleUnit,0,PHP_ROUND_HALF_UP);
        $margin=$cost!==null&&$saleNet!==null&&$saleNet>0?$saleNet-$cost:null;
        $out[$key]=$r+['vat_clp'=>$tax,'gross_clp'=>$gross,'effective_cost_clp'=>$cost,'sale_net_clp'=>$saleNet,'reference_margin_clp'=>$margin,'reference_margin_percent'=>$margin===null?null:round(100*$margin/$saleNet,2)];
    }
    return ['base_clp'=>$base,'vat_clp'=>$vat,'gross_clp'=>$base+$vat,'effective_cost_clp'=>$known?$effective:null,'lines'=>$out];
}
function receiptCostSave(PDO $db,int $biz,int $id,string $source,array $rows,?array $xml):array {
    $result=receiptCostCalculate($rows);
    if($xml!==null&&($result['base_clp']!==$xml['net']+$xml['exempt']||$result['vat_clp']!==$xml['vat']||$result['gross_clp']!==$xml['total']))fail('Desglose de recepción no concilia con XML.',422);
    $s=$db->prepare('INSERT INTO receipt_cost_snapshots(receipt_id,business_id,source,base_clp,vat_clp,gross_clp,effective_cost_clp,lines_json) VALUES(?,?,?,?,?,?,?,?)');
    $s->execute([$id,$biz,$source,$result['base_clp'],$result['vat_clp'],$result['gross_clp'],$result['effective_cost_clp'],json_encode($result['lines'],JSON_THROW_ON_ERROR)]);
    unset($result['lines']);return $result;
}
function receiptCostLookup(PDO $db,int $biz,array $ids):array {
    $ids=array_values(array_unique(array_map('intval',$ids)));
    if(!$ids||!receiptCostReady($db))return [];
    $s=$db->prepare('SELECT receipt_id,source,base_clp,vat_clp,gross_clp,effective_cost_clp,lines_json FROM receipt_cost_snapshots WHERE business_id=? AND receipt_id IN ('.implode(',',array_fill(0,count($ids),'?')).')');
    $s->execute(array_merge([$biz],$ids));$out=[];
    foreach($s->fetchAll() as $r){$r['lines']=json_decode($r['lines_json'],true,512,JSON_THROW_ON_ERROR);unset($r['lines_json']);$out[(int)$r['receipt_id']]=$r;}
    $s->closeCursor();return $out;
}
function receiptCostEnrichLines(PDO $db,int $biz,array $rows,string $idKey='line_id'):array {
    $snap=receiptCostLookup($db,$biz,array_column($rows,'receipt_id'));
    foreach($rows as &$r)$r['cost_breakdown']=$snap[(int)$r['receipt_id']]['lines'][(int)$r[$idKey]]??null;
    unset($r);return $rows;
}

// Latest acquisition by receipt date, then receipt/line id. No legacy cost
// inference: an unclassified most recent receipt must not reuse an older cost.
function receiptCostAttachLatest(PDO $db,int $biz,array $products):array {
    if(!$products)return [];
    $ids=array_map('intval',array_column($products,'id'));
    $st=$db->prepare('SELECT p.id AS product_id,i.id,i.receipt_id,i.quantity,r.received_at FROM products p JOIN goods_receipt_items i ON i.id=(SELECT li.id FROM goods_receipt_items li JOIN goods_receipts lr ON lr.id=li.receipt_id AND lr.business_id=p.business_id WHERE li.product_id=p.id ORDER BY lr.received_at DESC,lr.id DESC,li.id DESC LIMIT 1) JOIN goods_receipts r ON r.id=i.receipt_id AND r.business_id=p.business_id WHERE p.business_id=? AND p.id IN ('.implode(',',array_fill(0,count($ids),'?')).')');
    $st->execute(array_merge([$biz],$ids));$rows=$st->fetchAll();$st->closeCursor();
    $by=[];
    foreach(receiptCostEnrichLines($db,$biz,$rows,'id') as $row){
        $line=$row['cost_breakdown'];$qty=(float)$row['quantity'];
        $by[(int)$row['product_id']]=[
            'receipt_id'=>(int)$row['receipt_id'],'received_at'=>$row['received_at'],
            'unit_base_clp'=>$qty>0&&isset($line['base_clp'])?(float)$line['base_clp']/$qty:null,
            'unit_effective_clp'=>$qty>0&&isset($line['effective_cost_clp'])?(float)$line['effective_cost_clp']/$qty:null,
            'tax_treatment'=>$line['tax_treatment']??null
        ];
    }
    foreach($products as &$product)$product['latest_acquisition']=$by[(int)$product['id']]??null;
    unset($product);return $products;
}
