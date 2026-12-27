<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/schema_diagnostics.php';
function sdAssert(bool $condition,string $message): void {if(!$condition)throw new RuntimeException($message);}
$manifest=schemaDiagnosticsManifest();$tables=[];
sdAssert(in_array(realpath(__DIR__.'/../private/schema_diagnostics_manifest.php'),array_map('realpath',glob(__DIR__.'/../private/*.php')),true),'Manifest excluded from cPanel PHP package.');
foreach($manifest['migrations'] as $m){
 sdAssert(hash_file('sha256',__DIR__.'/../../'.$m['file'])===$m['source_sha256'],'Manifest source drift.');
 foreach($m['tables'] as $table=>$requirements){
  $tables[$table]??=['engine'=>'InnoDB','kind'=>'BASE TABLE','collation'=>'utf8mb4_unicode_ci','columns'=>[],'indexes'=>[],'foreign_keys'=>[]];
  $tables[$table]['columns']+=$requirements['columns'];
  foreach($requirements['indexes'] as $i=>$index)$tables[$table]['indexes']['idx'.$i]=$index+['full_columns'=>true];
  foreach($requirements['foreign_keys'] as $i=>$fk)$tables[$table]['foreign_keys']['fk'.$i]=$fk+['local_reference'=>true,'update_rule'=>'RESTRICT','delete_rule'=>'RESTRICT'];
 }
}
$report=schemaDiagnosticsReport($tables,$manifest);
sdAssert($report['structure_complete']===true,'Valid manifest rejected.');
sdAssert($report['migration_execution_history_verified']===false,'Structure must not certify migration history.');
foreach($report['tables'] as $t)foreach($t['columns'] as $c)sdAssert(!array_key_exists('default',$c),'Defaults leaked.');
$changed=$tables;unset($changed['cash_fund_discrepancies']);$r=schemaDiagnosticsReport($changed,$manifest);
sdAssert($r['migrations'][2]['status']==='missing'&&!$r['structure_complete'],'Missing108 accepted.');
$changed=$tables;unset($changed['cash_drawers']['columns']['default_opening_clp']);$r=schemaDiagnosticsReport($changed,$manifest);
sdAssert($r['migrations'][0]['status']==='incomplete'&&in_array('084',$r['migrations'][2]['dependencies_not_complete'],true),'Dependencies not checked.');
foreach(['type','nullable','auto_increment','default','collation'] as $field){
 $changed=$tables;$changed['cash_fund_discrepancies']['columns']['request_id'][$field]='invalid';
 sdAssert(schemaDiagnosticsReport($changed,$manifest)['migrations'][2]['status']==='incomplete','Column mismatch accepted: '.$field);
}
foreach(['indexes','foreign_keys'] as $field){
 $changed=$tables;$changed['cash_fund_discrepancies'][$field]=[];
 sdAssert(!schemaDiagnosticsReport($changed,$manifest)['structure_complete'],'Missing constraints accepted.');
}
$changed=$tables;$changed['cash_fund_discrepancies']['indexes']['idx0']['primary']=false;
sdAssert(!schemaDiagnosticsReport($changed,$manifest)['structure_complete'],'Unique is not primary.');
$changed=$tables;$changed['cash_fund_discrepancies']['indexes']['idx1']['full_columns']=false;
sdAssert(!schemaDiagnosticsReport($changed,$manifest)['structure_complete'],'Prefix index accepted.');
$changed=$tables;$changed['cash_fund_discrepancies']['foreign_keys']['fk0']['delete_rule']='CASCADE';
sdAssert(!schemaDiagnosticsReport($changed,$manifest)['structure_complete'],'Cascade accepted.');
$changed=$tables;$changed['cash_fund_discrepancies']['foreign_keys']['fk0']['local_reference']=false;
sdAssert(!schemaDiagnosticsReport($changed,$manifest)['structure_complete'],'Other schema reference accepted.');
sdAssert(schemaDiagnosticsDefault('NULL')===null,'MariaDB NULL default mismatch.');
sdAssert(schemaDiagnosticsType('bigint(20) unsigned')==='bigint unsigned','MariaDB display width mismatch.');
sdAssert(schemaDiagnosticsDefault("'pending'")==='pending'&&schemaDiagnosticsDefault('current_timestamp()')==='current_timestamp','Default normalization mismatch.');
$user=['id'=>1,'business_id'=>1,'role'=>'admin','custom_role'=>null];schemaDiagnosticsAuthorize($user,'1','1');
foreach([[$user,false,false],[$user,'1','2'],[$user,'2','1'],[$user,'01','1'],[$user,'1','1e0'],[array_replace($user,['role'=>'cashier']),'1','1'],[array_replace($user,['custom_role'=>['id'=>3]]),'1','1']] as [$u,$b,$a]){
 $blocked=false;try{schemaDiagnosticsAuthorize($u,$b,$a);}catch(HttpError $e){$blocked=$e->status===403;}sdAssert($blocked,'Unauthorized principal accepted.');
}
sdAssert(schemaDiagnosticsName("odd' name")==="odd' name",'Bound names unnecessarily restricted.');
foreach([null,[],str_repeat('x',65),"users\n",''] as $bad){$blocked=false;try{schemaDiagnosticsName($bad);}catch(HttpError $e){$blocked=$e->status===422;}sdAssert($blocked,'Invalid name accepted.');}
// No SQL from inputs; every source query is bounded and addresses information_schema.
$source=file_get_contents(__DIR__.'/../private/schema_diagnostics.php');
sdAssert(!preg_match('/\b(?:INSERT INTO|UPDATE |DELETE FROM|ALTER TABLE|CREATE TABLE|SHOW CREATE|TRIGGER_DEFINITION)\b/',$source),'Unexpected data/DDL query.');
echo "SCHEMA88: manifest hashes, types/defaults, indexes/FKs, dependencies, privacy and owner gates passed\n";
