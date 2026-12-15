<?php
declare(strict_types=1);

// RT-010/013: alertas derivadas de la cartera, sin duplicar deuda ni registrar cobros.
function creditAlertRows(array $accounts,string $today,string $through):array{
    $rows=[];
    foreach($accounts as $a){
        if(($a['status']??null)!=='active')continue;
        $indexed=($a['credit_mode']??'CLP_FIXED')==='UF_INDEXED';
        if($indexed?(int)($a['uf_balance']['remaining_micros']??0)<=0:(int)($a['balance_clp']??0)<=0)continue;
        $base=['account_id'=>(int)$a['id'],'sale_id'=>(int)$a['sale_id'],'client_id'=>(int)($a['client_id']??0),'client_name'=>$a['client_name'],'responsible'=>$a['created_by_email']??null,'credit_mode'=>$indexed?'UF_INDEXED':'CLP_FIXED'];
        $plan=$a['installment_plan']??null;
        $dues=$plan!==null?array_map(static fn($q)=>['number'=>(int)$q['number'],'due_on'=>$q['due_on'],'amount_clp'=>(int)$q['balance_clp'],'amount_uf'=>null],$plan['rows']):[['number'=>null,'due_on'=>$a['due_date']??null,'amount_clp'=>$a['balance_clp']===null?null:(int)$a['balance_clp'],'amount_uf'=>$indexed?($a['uf_balance']['remaining_uf']??null):null]];
        foreach($dues as $q){
            if($q['amount_clp']!==null&&$q['amount_clp']<=0&&!$indexed)continue;
            $date=$q['due_on'];
            if($date!==null&&$date>$through)continue;
            $status=$date===null?'undated':($date<$today?'overdue':($date===$today?'today':'upcoming'));
            $rows[]=$base+$q+['status'=>$status,'key'=>$base['account_id'].':'.($q['number']??'account')];
        }
    }
    usort($rows,static fn($a,$b)=>[$a['due_on']??'9999-12-31',$a['account_id'],$a['number']??0]<=>[$b['due_on']??'9999-12-31',$b['account_id'],$b['number']??0]);
    return $rows;
}
function creditAlertSummary(array $rows):array{
    $summary=[];
    foreach(['overdue','today','upcoming','undated'] as $k)$summary[$k]=['count'=>0,'known_clp'=>0,'unknown_uf_count'=>0,'accounts'=>[]];
    foreach($rows as $r){
        $v=&$summary[$r['status']];$v['count']++;$v['accounts'][$r['account_id']]=true;
        if($r['amount_clp']===null)$v['unknown_uf_count']++;else $v['known_clp']+=$r['amount_clp'];
        unset($v);
    }
    foreach($summary as &$v){$v['account_count']=count($v['accounts']);unset($v['accounts']);$v['amount_clp']=$v['unknown_uf_count']?null:$v['known_clp'];}unset($v);
    return $summary;
}
function creditAlertPage(array $rows,string $status,int $page,int $perPage):array{
    $selected=$status==='all'?$rows:array_values(array_filter($rows,static fn($r)=>$r['status']===$status));
    $total=count($selected);$pages=max(1,(int)ceil($total/$perPage));$page=min($page,$pages);
    return ['summary'=>creditAlertSummary($rows),'total'=>$total,'page'=>$page,'pages'=>$pages,'per_page'=>$perPage,'rows'=>array_slice($selected,($page-1)*$perPage,$perPage)];
}
