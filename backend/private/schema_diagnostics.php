<?php
declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

/** Explicit owner opt-in. This is NOT a new login or a generic SQL console. */
function schemaDiagnosticsAuthorize(array $user, mixed $business, mixed $admin): void {
    if(($user['role']??null)!=='admin'||!empty($user['custom_role']))fail('Diagnóstico no autorizado.',403);
    foreach([$business,$admin] as $id){
        if(!is_string($id)||!preg_match('/^[1-9][0-9]{0,17}$/D',$id))fail('Diagnóstico no habilitado.',403);
    }
    if((string)($user['business_id']??'')!==$business||(string)($user['id']??'')!==$admin)fail('Diagnóstico no autorizado.',403);
}
function schemaDiagnosticsManifest(): array {
    return json_decode((string)file_get_contents(__DIR__.'/schema_diagnostics_manifest.json'),true,32,JSON_THROW_ON_ERROR);
}
function schemaDiagnosticsType(string $type): string {
    // MySQL8 omits integer display widths; MariaDB still includes them.
    return preg_replace('/\b(bigint|int|smallint|tinyint|mediumint)\([0-9]+\)/','$1',strtolower(trim($type)));
}
function schemaDiagnosticsDefault(mixed $value): mixed {
    if($value===null)return null;
    $value=(string)$value;
    if(strtoupper($value)==='NULL')return null;
    if(preg_match('/^current_timestamp(?:\(\))?$/iD',$value))return 'current_timestamp';
    return trim($value,"'");
}
/** Only static information_schema queries; never query business rows, triggers or definitions. */
function schemaDiagnosticsRead(PDO $db, ?array $selected=null): array {
    $names=$selected??['cash_drawers','cash_sessions','cash_drawer_fund_history','cash_fund_discrepancies'];
    $queries=[
        'tables'=>['SELECT TABLE_NAME,ENGINE,TABLE_TYPE,TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND BINARY TABLE_NAME IN (?,?,?,?) ORDER BY TABLE_NAME LIMIT 5',4],
        'columns'=>['SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,EXTRA,COLUMN_DEFAULT,COLLATION_NAME,ORDINAL_POSITION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND BINARY TABLE_NAME IN (?,?,?,?) ORDER BY TABLE_NAME,ORDINAL_POSITION LIMIT 501',500],
        'indexes'=>['SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,COLUMN_NAME,SEQ_IN_INDEX,SUB_PART FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND BINARY TABLE_NAME IN (?,?,?,?) ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX LIMIT 501',500],
        'foreign_keys'=>['SELECT k.TABLE_NAME,k.CONSTRAINT_NAME,k.COLUMN_NAME,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,k.ORDINAL_POSITION,(k.REFERENCED_TABLE_SCHEMA=DATABASE()) AS LOCAL_REFERENCE,r.UPDATE_RULE,r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.TABLE_NAME=k.TABLE_NAME AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME WHERE k.TABLE_SCHEMA=DATABASE() AND BINARY k.TABLE_NAME IN (?,?,?,?) AND k.REFERENCED_TABLE_NAME IS NOT NULL ORDER BY k.TABLE_NAME,k.CONSTRAINT_NAME,k.ORDINAL_POSITION LIMIT 101',100]
    ];
    $raw=[];
    foreach($queries as $key=>[$sql,$limit]){
        $sql=str_replace('(?,?,?,?)','('.implode(',',array_fill(0,count($names),'?')).')',$sql);
        $st=$db->prepare($sql);$st->execute($names);$raw[$key]=$st->fetchAll(PDO::FETCH_ASSOC);$st->closeCursor();
        if(count($raw[$key])>$limit)throw new RuntimeException('Diagnostic metadata limit.');
    }
    $tables=[];
    foreach($raw['tables'] as $r)$tables[$r['TABLE_NAME']]=['engine'=>$r['ENGINE'],'kind'=>$r['TABLE_TYPE'],'collation'=>$r['TABLE_COLLATION'],'columns'=>[],'indexes'=>[],'foreign_keys'=>[]];
    foreach($raw['columns'] as $r){
        if(!isset($tables[$r['TABLE_NAME']]))throw new RuntimeException('Schema changed during diagnostic.');
        $tables[$r['TABLE_NAME']]['columns'][$r['COLUMN_NAME']]=['type'=>schemaDiagnosticsType($r['COLUMN_TYPE']),'nullable'=>$r['IS_NULLABLE']==='YES','auto_increment'=>str_contains(strtolower($r['EXTRA']),'auto_increment'),'default'=>schemaDiagnosticsDefault($r['COLUMN_DEFAULT']),'collation'=>$r['COLLATION_NAME']];
    }
    foreach($raw['indexes'] as $r){
        if(!isset($tables[$r['TABLE_NAME']]))throw new RuntimeException('Schema changed during diagnostic.');
        $i=&$tables[$r['TABLE_NAME']]['indexes'][$r['INDEX_NAME']];
        if(!isset($i))$i=['columns'=>[],'unique'=>(int)$r['NON_UNIQUE']===0,'primary'=>$r['INDEX_NAME']==='PRIMARY','full_columns'=>true];
        $i['columns'][]=$r['COLUMN_NAME'];if($r['SUB_PART']!==null)$i['full_columns']=false;unset($i);
    }
    foreach($raw['foreign_keys'] as $r){
        if(!isset($tables[$r['TABLE_NAME']]))throw new RuntimeException('Schema changed during diagnostic.');
        $fk=&$tables[$r['TABLE_NAME']]['foreign_keys'][$r['CONSTRAINT_NAME']];
        if(!isset($fk))$fk=['columns'=>[],'referenced_table'=>$r['REFERENCED_TABLE_NAME'],'referenced_columns'=>[],'local_reference'=>(int)$r['LOCAL_REFERENCE']===1,'update_rule'=>$r['UPDATE_RULE'],'delete_rule'=>$r['DELETE_RULE']];
        $fk['columns'][]=$r['COLUMN_NAME'];$fk['referenced_columns'][]=$r['REFERENCED_COLUMN_NAME'];unset($fk);
    }
    return $tables;
}
function schemaDiagnosticsAssess(array $tables, array $manifest): array {
    $results=[];
    foreach($manifest['migrations'] as $m){
        $issues=[];$seen=0;
        foreach($m['tables'] as $name=>$expected){
            $actual=$tables[$name]??null;
            if($actual===null){$issues[]=['table'=>$name,'kind'=>'table_missing'];continue;}
            if($actual['kind']!=='BASE TABLE')$issues[]=['table'=>$name,'kind'=>'not_base_table'];
            if($expected['engine']!==null&&strcasecmp($actual['engine']??'',$expected['engine'])!==0)$issues[]=['table'=>$name,'kind'=>'engine_mismatch'];
            if(isset($expected['collation'])&&($actual['collation']??null)!==$expected['collation'])$issues[]=['table'=>$name,'kind'=>'collation_mismatch'];
            foreach($expected['columns'] as $column=>$definition){
                $value=$actual['columns'][$column]??null;
                if($value===null){$issues[]=['table'=>$name,'column'=>$column,'kind'=>'column_missing'];continue;}
                $seen++;
                foreach($definition as $field=>$wanted){
                    if(($value[$field]??null)!==$wanted)$issues[]=['table'=>$name,'column'=>$column,'kind'=>$field.'_mismatch'];
                }
            }
            foreach($expected['indexes'] as $index){
                $found=false;
                foreach($actual['indexes'] as $value){
                    if($value['columns']===$index['columns']&&$value['unique']===$index['unique']&&$value['primary']===$index['primary']&&$value['full_columns']){$found=true;break;}
                }
                if(!$found)$issues[]=['table'=>$name,'kind'=>'index_missing_or_incompatible','columns'=>$index['columns'],'unique'=>$index['unique']];
            }
            foreach($expected['foreign_keys'] as $foreign){
                $found=false;
                foreach($actual['foreign_keys'] as $value){
                    if($value['columns']===$foreign['columns']&&$value['referenced_table']===$foreign['referenced_table']&&$value['referenced_columns']===$foreign['referenced_columns']&&$value['local_reference']&&in_array($value['update_rule'],['RESTRICT','NO ACTION'],true)&&in_array($value['delete_rule'],['RESTRICT','NO ACTION'],true)){$found=true;break;}
                }
                if(!$found)$issues[]=['table'=>$name,'kind'=>'foreign_key_missing_or_incompatible','columns'=>$foreign['columns']];
            }
        }
        $status=!$issues?'complete':($seen===0?'missing':'incomplete');
        $dependencies=[];
        foreach($m['requires'] as $id)if(($results[$id]['status']??null)!=='complete')$dependencies[]=$id;
        $results[$m['id']]=['migration'=>$m['id'],'file'=>$m['file'],'source_sha256'=>$m['source_sha256'],'status'=>$status,'dependencies_not_complete'=>$dependencies,'issues'=>$issues,'execution_history'=>'not_verified'];
    }
    return array_values($results);
}
function schemaDiagnosticsReport(array $tables,array $manifest): array {
    $migrations=schemaDiagnosticsAssess($tables,$manifest);
    $complete=count(array_filter($migrations,fn($m)=>$m['status']==='complete'&&!$m['dependencies_not_complete']))===count($migrations);
    // Defaults can contain arbitrary constants; never export their values.
    $tables=schemaDiagnosticsExportTables($tables);
    return ['format_version'=>1,'profile'=>'cash88','observed_at'=>gmdate('c'),'read_only'=>true,'evidence'=>'structure_only','structure_complete'=>$complete,'migration_execution_history_verified'=>false,'metadata_visibility'=>'current_database_user','limitations'=>['Objects hidden from the database account cannot be distinguished from absent objects.','No business rows, push delivery or deployed application version are verified.','Concurrent DDL may invalidate a snapshot; repeat after maintenance.'],'migrations'=>$migrations,'schema_sha256'=>hash('sha256',json_encode($tables,JSON_THROW_ON_ERROR)),'tables'=>$tables];
}
function schemaDiagnosticsName(mixed $value): string {
    if(!is_string($value)||$value===''||strlen($value)>64||preg_match('/[\x00-\x1f\x7f]/',$value)||!preg_match('//u',$value))fail('Nombre de tabla inválido.',422);
    return $value;
}
function schemaDiagnosticsExportTables(array $tables): array {
    foreach($tables as &$table)foreach($table['columns'] as &$column)unset($column['default']);
    unset($table,$column);
    return $tables;
}
function schemaDiagnosticsAudit(array $user,string $profile): void {
    // Never log requested names, SQL, sessions or DEFAULT values.
    error_log('schema_diagnostics '.json_encode(['actor_id'=>(int)$user['id'],'business_id'=>(int)$user['business_id'],'profile'=>$profile],JSON_THROW_ON_ERROR));
}
function schemaDiagnosticsUnavailable(Response $response): Response {
    error_log('schema_diagnostics metadata_unavailable');
    return respond($response,['error'=>'No se pudo comprobar la estructura. No se confirma ninguna migración.','evidence'=>'unavailable'],503);
}
function schemaDiagnosticsOwner(Request $request): array {
    $user=adminOnly($request);
    schemaDiagnosticsAuthorize($user,getenv('TITO_SCHEMA_DIAGNOSTICS_BUSINESS_ID'),getenv('TITO_SCHEMA_DIAGNOSTICS_ADMIN_ID'));
    if((string)$request->getBody()!=='')fail('El diagnóstico no admite cuerpo ni SQL.',422);
    return $user;
}
function registerSchemaDiagnosticsRoutes(RouteCollectorProxy $group): void {
    $group->get('/admin/diagnostics/tables',static function(Request $request,Response $response): Response {
        $user=schemaDiagnosticsOwner($request);$query=$request->getQueryParams();
        if(array_diff(array_keys($query),['after','limit']))fail('Parámetros no admitidos.',422);
        $after=isset($query['after'])?schemaDiagnosticsName($query['after']):'';
        $limit=$query['limit']??'50';
        if(!is_string($limit)||!preg_match('/^(?:[1-9][0-9]?|100)$/D',$limit))fail('Límite inválido (1 a 100).',422);
        $limit=(int)$limit;
        try{
            $st=db()->prepare('SELECT TABLE_NAME,TABLE_TYPE,ENGINE,TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND BINARY TABLE_NAME>BINARY ? ORDER BY BINARY TABLE_NAME LIMIT 101');
            $st->execute([$after]);$rows=$st->fetchAll(PDO::FETCH_ASSOC);$st->closeCursor();
        }catch(Throwable $e){return schemaDiagnosticsUnavailable($response);}
        $more=count($rows)>$limit;$rows=array_slice($rows,0,$limit);
        $tables=array_map(fn($r)=>['name'=>$r['TABLE_NAME'],'kind'=>$r['TABLE_TYPE'],'engine'=>$r['ENGINE'],'collation'=>$r['TABLE_COLLATION']],$rows);
        schemaDiagnosticsAudit($user,'table_list');
        return respond($response,['format_version'=>1,'read_only'=>true,'evidence'=>'structure_only','observed_at'=>gmdate('c'),'metadata_visibility'=>'current_database_user','tables'=>$tables,'next_after'=>$more?$rows[count($rows)-1]['TABLE_NAME']:null])->withHeader('X-Robots-Tag','noindex, nofollow');
    });
    $group->get('/admin/diagnostics/schema',static function(Request $request,Response $response): Response {
        $user=schemaDiagnosticsOwner($request);$query=$request->getQueryParams();$profile=$query['profile']??'cash88';
        if(!is_string($profile)||!in_array($profile,['cash88','table'],true)||array_diff(array_keys($query),$profile==='table'?['profile','table']:['profile']))fail('Perfil o parámetros no admitidos; no se permite SQL.',422);
        $name=$profile==='table'?schemaDiagnosticsName($query['table']??null):null;
        try{
            $tables=schemaDiagnosticsRead(db(),$name===null?null:[$name]);
            if($profile==='cash88')$report=schemaDiagnosticsReport($tables,schemaDiagnosticsManifest());
            else{
                if(!$tables)return respond($response,['error'=>'Tabla no encontrada o no visible para la cuenta de BD.','evidence'=>'not_visible'],404);
                $tables=schemaDiagnosticsExportTables($tables);
                $report=['format_version'=>1,'profile'=>'table','observed_at'=>gmdate('c'),'read_only'=>true,'evidence'=>'structure_only','metadata_visibility'=>'current_database_user','migration_execution_history_verified'=>false,'schema_sha256'=>hash('sha256',json_encode($tables,JSON_THROW_ON_ERROR)),'tables'=>$tables];
            }
        }catch(Throwable $e){return schemaDiagnosticsUnavailable($response);}
        schemaDiagnosticsAudit($user,$profile);
        return respond($response,$report)->withHeader('X-Robots-Tag','noindex, nofollow');
    });
}
