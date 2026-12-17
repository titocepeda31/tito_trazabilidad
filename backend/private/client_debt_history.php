<?php
declare(strict_types=1);

// Perspectiva comercial del cliente: deuda negativa, reembolsos a favor por separado.
function clientDebtMetrics(array $rows,string $today):array{
    $out=['open_accounts'=>0,'overdue_accounts'=>0,'open_installments'=>0,'overdue_installments'=>0,'known_debt_clp'=>0,'known_overdue_clp'=>0,'unknown_uf_accounts'=>0,'unknown_overdue_uf_accounts'=>0,'refund_due_clp'=>0,'next_due_on'=>null];
    foreach($rows as $a){
        $out['refund_due_clp']+=(int)($a['refund_due_clp']??0);
        if(($a['status']??null)!=='active')continue;
        $indexed=($a['credit_mode']??'CLP_FIXED')==='UF_INDEXED';
        if($indexed?(int)($a['uf_balance']['remaining_micros']??0)<=0:(int)($a['balance_clp']??0)<=0)continue;
        $out['open_accounts']++;
        $balance=$a['balance_clp'];
        if($balance===null)$out['unknown_uf_accounts']++;else $out['known_debt_clp']+=(int)$balance;
        $plan=$a['installment_plan']??null;
        $due=$a['due_date']??null;
        if($plan!==null){
            foreach($plan['rows'] as $r){
                if((int)$r['balance_clp']<=0)continue;
                $out['open_installments']++;
                if($r['due_on']<$today)$out['overdue_installments']++;
            }
        }
        if($due!==null&&($out['next_due_on']===null||$due<$out['next_due_on']))$out['next_due_on']=$due;
        if($due!==null&&$due<$today){
            $out['overdue_accounts']++;
            if($balance===null)$out['unknown_overdue_uf_accounts']++;
            else $out['known_overdue_clp']+=(int)($plan['overdue_clp']??$balance);
        }
    }
    $out['debt_clp']=$out['unknown_uf_accounts']?null:$out['known_debt_clp'];
    $out['signed_balance_clp']=$out['debt_clp']===null?null:-$out['debt_clp'];
    $out['overdue_clp']=$out['unknown_overdue_uf_accounts']?null:$out['known_overdue_clp'];
    return $out;
}
function clientDebtSaleView(array $a):array{
    return ['account_id'=>(int)$a['id'],'credit_mode'=>$a['credit_mode']??'CLP_FIXED','balance_clp'=>$a['balance_clp']===null?null:(int)$a['balance_clp'],'signed_balance_clp'=>$a['balance_clp']===null?null:-(int)$a['balance_clp'],'due_date'=>$a['due_date'],'overdue_clp'=>$a['installment_plan']['overdue_clp']??null,'remaining_uf'=>$a['uf_balance']['remaining_uf']??null,'status'=>$a['status']];
}
