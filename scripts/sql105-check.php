<?php
declare(strict_types=1);
require __DIR__.'/../backend/private/management_dashboard.php';
function expect(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$port=filter_var($argv[1]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>65535]]);
if(!$port)throw new RuntimeException('Pass the disposable Docker port.');
$db=new PDO('mysql:host=127.0.0.1;port='.$port.';dbname=maderas7_ttrazabilidad;charset=utf8mb4','rt003_fixture','rt003_fixture_only',[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false
]);
expect(familyReady($db),'SQL 105');
$where="s.business_id=? AND s.status='completed' AND s.id=?";
$rows=familyRanking($db,$where,[1,100]);
expect(count($rows)===2 && $rows[0]['name']==='Cocinas' && (int)$rows[0]['gross_clp']===200 && $rows[1]['id']===null,'Ranking including unassigned');
expect(familyRanking($db,$where,[2,100])===[],'Tenant isolation');
$db->exec("UPDATE products SET category_id=1,sale_unit='kg',is_active=0 WHERE id=10");
$rows=familyRanking($db,$where,[1,100]);
expect(count($rows)===1 && (int)$rows[0]['sales_count']===1 && (int)$rows[0]['gross_clp']===300 && (float)$rows[0]['kg']===5.0 && (float)$rows[0]['units']===3.0,'Distinct sale and mixed quantities');
echo "PASS family report\n";

function fail(string $message,int $code):never{throw new RuntimeException($message,$code);}
$db->beginTransaction();
try{
    applyFamilyChange($db,1,11,['action'=>'create','name'=>'Hornos']);
    $id=(int)$db->lastInsertId();
    $assign=['action'=>'assign','product_id'=>10,'category_id'=>$id];
    applyFamilyChange($db,1,11,$assign);
    applyFamilyChange($db,1,11,$assign);
    expect(dashboardCount($db,'SELECT COUNT(*) n FROM product_changes WHERE product_id=10 AND changed_by=11',[])===1,'Single audit on repeated assignment');
    try{
        applyFamilyChange($db,1,11,array_replace($assign,['category_id'=>2]));
        throw new RuntimeException('Cross-company family accepted');
    }catch(RuntimeException $e){if($e->getCode()!==422)throw $e;}
    expect(familyRanking($db,$where,[1,100])[1]['name']==='Hornos','New family in sales');
    applyFamilyChange($db,1,11,array_replace($assign,['category_id'=>null]));
    expect(familyRanking($db,$where,[1,100])[1]['id']===null,'Clear assignment');
}finally{$db->rollBack();}
echo "PASS family creation, assignment, isolation and removal\n";
