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
