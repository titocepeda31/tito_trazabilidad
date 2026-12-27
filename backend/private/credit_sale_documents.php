<?php
declare(strict_types=1);

/** Read-only display reference; the debt and all payments continue to target account_id.
 * One result per sale, never join document rows into the financial aggregation. */
function creditSaleDocumentReferences(PDO $db,int $biz,array $rows):array{
    $ids=array_values(array_unique(array_filter(array_map(static fn($r)=>(int)($r['sale_id']??0),$rows))));
    if(!$ids)return $rows;
    $s=$db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('dte_original_documents','dte_sale_test_attempts','dte_documents')");
    $tables=$s->fetchAll(PDO::FETCH_COLUMN);$s->closeCursor();
    $marks=implode(',',array_fill(0,count($ids),'?'));
    $refs=[];
    // Original registered locally takes precedence; sandbox never counts as a fiscal original.
    $queries=[
        'dte_original_documents'=>"SELECT sale_id,document_type,folio,source,'original' AS state FROM dte_original_documents WHERE business_id=? AND sale_id IN ($marks) AND environment='production' AND document_type IN (33,34,39,41) AND folio>0",
        'dte_sale_test_attempts'=>"SELECT sale_id,document_type,folio,'development' AS source,'test' AS state FROM dte_sale_test_attempts WHERE business_id=? AND sale_id IN ($marks) AND document_type IN (33,34,39,41) AND status='provider_confirmed' AND folio>0 ORDER BY id DESC",
        'dte_documents'=>"SELECT sale_id,document_type,NULL AS folio,NULL AS source,'draft' AS state FROM dte_documents WHERE business_id=? AND active_sale_id IN ($marks) AND active_sale_id=sale_id AND status='draft' AND document_type IN (33,34,39,41)"
    ];
    foreach($queries as $table=>$sql){
        if(!in_array($table,$tables,true))continue;
        $s=$db->prepare($sql);$s->execute([$biz,...$ids]);
        foreach($s->fetchAll() as $d){
            $sale=(int)$d['sale_id'];
            if(!isset($refs[$sale]))$refs[$sale]=['document_type'=>(int)$d['document_type'],'folio'=>$d['folio']===null?null:(string)$d['folio'],'state'=>$d['state'],'source'=>$d['source']];
        }
        $s->closeCursor();
    }
    foreach($rows as &$row)$row['sale_document']=$refs[(int)$row['sale_id']]??null;
    unset($row);return $rows;
}
