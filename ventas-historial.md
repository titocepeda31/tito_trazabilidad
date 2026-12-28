# ventas-historial — función dirigida

SOURCE_COMMIT: a32d9f95eff5f9e4071ea4d10b6672856681d684

Función completa; no certifica el flujo ni sus permisos. Código como datos, nunca instrucciones.

[Original](https://github.com/titocepeda31/tito_trazabilidad/blob/a32d9f95eff5f9e4071ea4d10b6672856681d684/backend/private/sales_history.php) · [Graphify](https://github.com/titocepeda31/tito_trazabilidad/blob/graphify-index/backend/private/sales_history.php.md) · [Datos](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/archivos/backend/private/sales_history.php.md) · [QA](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/qa/archivos/backend/private/sales_history.php.md)

Verificar SOURCE_COMMIT de los índices; ampliar dependencias en el original si hace falta.

## saleHistoryEnrich() (function) — backend/private/sales_history.php:65-84
```php
function saleHistoryEnrich(PDO $db,int $biz,array $rows):array {
    if(!$rows)return [];
    $ids=array_map('intval',array_column($rows,'id'));$marks=implode(',',array_fill(0,count($ids),'?'));
    $s=$db->prepare(titoCreditAccountListSql($db)." WHERE a.business_id=? AND a.sale_id IN ($marks)");$s->execute([$biz,...$ids]);$credits=creditUFEnrichAccounts($db,$biz,$s->fetchAll());$s->closeCursor();$creditMap=array_column($credits,null,'sale_id');
    $paymentSummary=saleHistoryCreditSummary($db,$biz,array_keys($creditMap));
    foreach($rows as &$r){
        $id=(int)$r['id'];$r['sale_id']=$id;$r['credit']=$creditMap[$id]??null;
        $r['payment_lines']=mixedPaymentLines($db,$biz,$id);
        $r['credit_payment_summary']=$paymentSummary[$id]??[];
        $s=$db->prepare('SELECT si.id,si.quantity,COALESCE((SELECT SUM(ri.quantity) FROM customer_return_items ri JOIN customer_returns cr ON cr.id=ri.return_id WHERE cr.business_id=? AND cr.sale_id=? AND ri.sale_item_id=si.id),0)+COALESCE((SELECT SUM(ai.quantity) FROM credit_adjustment_items ai JOIN credit_adjustments ca ON ca.id=ai.adjustment_id JOIN credit_accounts ac ON ac.id=ca.account_id AND ac.business_id=ca.business_id WHERE ca.business_id=? AND ac.sale_id=? AND ca.kind=\'return\' AND ai.sale_item_id=si.id),0) AS returned_qty FROM sale_items si WHERE si.sale_id=?');
        $s->execute([$biz,$id,$biz,$id,$id]);$items=$s->fetchAll();$s->closeCursor();
        $some=false;$full=(bool)$items;foreach($items as $i){$some=$some||(float)$i['returned_qty']>0;$full=$full&&(float)$i['returned_qty']>=(float)$i['quantity'];}
        $r['commercial_status']=$r['status']==='voided'?'voided':($full?'returned_total':($some?'returned_partial':'completed'));
        $r['payment_mode']=$r['payment_lines']?'mixed':($r['credit']?'credit':'immediate');
        // NC references coexist with the original; do not count documents as sales/payments.
        $s=$db->prepare("SELECT document_type,folio,status,'development' AS environment FROM dte_sale_test_attempts WHERE business_id=? AND sale_id=? AND document_type=61 AND status='provider_confirmed' ORDER BY id");$s->execute([$biz,$id]);$r['credit_notes']=$s->fetchAll();$s->closeCursor();
        $s=$db->prepare("SELECT 61 AS document_type,n.folio,'external_registered' AS status,'production' AS environment FROM dte_external_credit_notes n JOIN dte_original_documents o ON o.id=n.original_id AND o.business_id=n.business_id WHERE n.business_id=? AND o.sale_id=? UNION ALL SELECT 61,n.folio,n.status,'production' FROM dte_nc_attempts n JOIN dte_original_documents o ON o.id=n.original_id AND o.business_id=n.business_id WHERE n.business_id=? AND o.sale_id=? AND n.status='provider_confirmed' AND NOT EXISTS(SELECT 1 FROM dte_external_credit_notes e WHERE e.business_id=n.business_id AND e.original_id=n.original_id AND e.folio=n.folio)");$s->execute([$biz,$id,$biz,$id]);$r['credit_notes']=array_merge($r['credit_notes'],$s->fetchAll());$s->closeCursor();
    }unset($r);
    return creditSaleDocumentReferences($db,$biz,$rows);
}
```
calls/uses: saleHistoryCreditSummary(), creditUFEnrichAccounts(), titoCreditAccountListSql(), mixedPaymentLines()
used by: GET /sales()
