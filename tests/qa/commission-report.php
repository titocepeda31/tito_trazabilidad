<?php
declare(strict_types=1);
// Standalone disposable MariaDB fixture: never invoke against an installed database.
require __DIR__.'/../../backend/private/bootstrap.php';
require __DIR__.'/../../backend/private/commission_monthly_report.php';
$db=new PDO('mysql:host=127.0.0.1;port='.(int)getenv('QA_COMMISSION_PORT').';dbname=commission_qa','root','commission_fixture_only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$db->exec("SET time_zone='+00:00'");
foreach([
'CREATE TABLE users(id BIGINT PRIMARY KEY,business_id BIGINT,email VARCHAR(254))',
'CREATE TABLE sales(id BIGINT PRIMARY KEY,business_id BIGINT,created_at DATETIME,status VARCHAR(20),voided_at DATETIME NULL)',
'CREATE TABLE sale_commission_snapshots(sale_id BIGINT PRIMARY KEY,business_id BIGINT,seller_id BIGINT,seller_email VARCHAR(254),base_total_clp BIGINT,commission_clp BIGINT NULL)',
'CREATE TABLE customer_returns(id BIGINT PRIMARY KEY,business_id BIGINT,sale_id BIGINT,request_id VARCHAR(36),resolution VARCHAR(20),amount_clp BIGINT,created_at TIMESTAMP)',
'CREATE TABLE credit_accounts(id BIGINT PRIMARY KEY,business_id BIGINT,sale_id BIGINT)',
'CREATE TABLE credit_adjustments(id BIGINT PRIMARY KEY,business_id BIGINT,account_id BIGINT,kind VARCHAR(10),amount_clp BIGINT,created_at TIMESTAMP)',
'CREATE TABLE advance_reversal_executions(id BIGINT PRIMARY KEY,business_id BIGINT,sale_id BIGINT,request_id VARCHAR(36))',
'CREATE TABLE return_operation_requests(id BIGINT PRIMARY KEY,business_id BIGINT,sale_id BIGINT,result_return_id BIGINT,operation_kind VARCHAR(10),status VARCHAR(20))',
"INSERT INTO users VALUES(11,1,'seller-a'),(12,1,'seller-b'),(21,2,'other')",
"INSERT INTO sales VALUES(1,1,'2026-11-10','voided','2026-12-20'),(2,1,'2026-11-10','completed',NULL),(3,1,'2026-11-10','voided',NULL),(4,1,'2026-12-10','completed',NULL),(5,1,'2026-11-10','completed',NULL),(6,1,'2026-11-10','completed',NULL),(7,1,'2026-11-10','completed',NULL),(8,2,'2026-12-10','completed',NULL),(9,1,'2026-11-10','completed',NULL),(10,1,'2026-11-10','voided',NULL)",
"INSERT INTO sale_commission_snapshots VALUES(1,1,11,'old',1000000,50000),(2,1,11,'old',1000000,50000),(3,1,11,'old',1000000,50000),(4,1,12,'seller-b',1000000,50000),(5,1,12,'seller-b',1000000,NULL),(6,1,12,'seller-b',1000000,0),(8,2,21,'other',1000000,50000),(9,1,12,'seller-b',1000000,50000),(10,1,12,'seller-b',1000000,50000)",
"INSERT INTO customer_returns VALUES(1,1,1,'r1','refund',200000,'2026-11-20'),(2,1,1,'r2','refund',400000,'2026-12-10'),(3,1,1,'r3','refund',400000,'2026-12-20'),(4,1,4,'r4','refund',1000000,'2026-12-20'),(5,1,5,'r5','refund',200000,'2026-12-20'),(6,1,6,'r6','refund',200000,'2026-12-20'),(7,1,7,'r7','refund',200000,'2026-12-20'),(8,1,9,'qa','refund',200000,'2026-12-20'),(9,1,9,'exchange','exchange',200000,'2026-12-20'),(10,1,9,'repair','repair',200000,'2026-12-20'),(11,2,8,'other','refund',200000,'2026-12-20')",
"INSERT INTO return_operation_requests VALUES(1,1,1,3,'void','completed')",
"INSERT INTO advance_reversal_executions VALUES(1,1,9,'qa')",
"INSERT INTO credit_accounts VALUES(1,1,2),(2,1,3),(3,1,10)",
"INSERT INTO credit_adjustments VALUES(1,1,1,'return',200000,'2026-12-20'),(2,1,2,'void',1000000,'2026-12-20'),(3,1,3,'void',1000000,'2027-01-10')"
] as $sql)$db->exec($sql);
function eq(mixed $got,mixed $expected):void{if($got!==$expected)throw new RuntimeException(json_encode(['got'=>$got,'expected'=>$expected]));}
$now=new DateTimeImmutable('2027-01-20T12:00:00-03:00');
$nov=titoCommissionReport($db,1,titoCommissionMonthWindow('2026-11',$now));
eq($nov['totals']['void_count'],0);eq($nov['voids_without_date'],0);eq($nov['totals']['return_clp'],10000);
$dec=titoCommissionReport($db,1,titoCommissionMonthWindow('2026-12',$now));
eq($dec['partial_returns_included'],true);
eq(count($dec['rows']),2);
eq($dec['rows'][0]['seller_id'],11);eq($dec['rows'][0]['void_count'],2);eq($dec['rows'][0]['void_clp'],70000);eq($dec['rows'][0]['return_count'],2);eq($dec['rows'][0]['return_clp'],30000);
eq($dec['rows'][1]['gross_clp'],50000);eq($dec['rows'][1]['return_count'],3);eq($dec['rows'][1]['return_clp'],50000);eq($dec['rows'][1]['unconfigured_return_count'],1);
eq($dec['returns_without_snapshot'],1);eq($dec['totals']['after_adjustments_clp'],-100000);eq($dec['voids_without_date'],0);
eq(titoCommissionReport($db,2,titoCommissionMonthWindow('2026-12',$now))['totals']['after_adjustments_clp'],40000);
eq(titoCommissionReport($db,1,titoCommissionMonthWindow('2027-01',$now))['totals']['void_clp'],50000);
eq(titoCommissionReport($db,1,titoCommissionMonthWindow('2026-12',$now)),$dec);
echo "QA MariaDB: historical attribution, return/void once, credit, QA exclusion, no snapshot, rate 0/NULL, month and company isolation passed\n";
