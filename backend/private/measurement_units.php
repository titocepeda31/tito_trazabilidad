<?php
declare(strict_types=1);

/** Canonical base measures. Presentations and currency are separate concepts. */
function measureUnits():array {
    return ['unidad'=>['label'=>'Unidad','symbol'=>'un','document'=>'UN','fraction'=>false],
        'kg'=>['label'=>'Kilogramo','symbol'=>'kg','document'=>'KG','fraction'=>true],
        'litro'=>['label'=>'Litro','symbol'=>'l','document'=>'LT','fraction'=>true],
        'metro'=>['label'=>'Metro','symbol'=>'m','document'=>'MT','fraction'=>true]];
}
function measureNormalize(mixed $value):?string {
    if(!is_string($value))return null;
    return ['unidad'=>'unidad','unidades'=>'unidad','un'=>'unidad','und'=>'unidad','u'=>'unidad',
        'kg'=>'kg','kilo'=>'kg','kilos'=>'kg','kilogramo'=>'kg','kilogramos'=>'kg',
        'litro'=>'litro','litros'=>'litro','l'=>'litro','lt'=>'litro',
        'metro'=>'metro','metros'=>'metro','m'=>'metro','mt'=>'metro','mtr'=>'metro'][strtolower(trim($value))]??null;
}
function measureFraction(mixed $unit):bool {
    if(!is_string($unit)||!isset(measureUnits()[$unit]))fail('Unidad de medida no reconocida.',422);
    return measureUnits()[$unit]['fraction'];
}
function measureDocument(mixed $unit):?string {return is_string($unit)?(measureUnits()[$unit]['document']??null):null;}
function measureExpansionEnabled(int $business):bool {return getenv('TITO_MEASURE_UNITS_QA_'.$business)==='1';}
function measureSchemaReady(PDO $db):bool {
    $s=$db->query("SELECT TABLE_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('products','quote_items') AND COLUMN_NAME='sale_unit'");$rows=$s->fetchAll(PDO::FETCH_ASSOC);$s->closeCursor();
    if(count($rows)!==2)return false;
    foreach($rows as $r)if($r['COLUMN_TYPE']!=="enum('unidad','kg','litro','metro')"||$r['IS_NULLABLE']!=='NO')return false;
    $trigger=$db->query("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME='tito_measure_unit_immutable' AND EVENT_OBJECT_TABLE='products' AND ACTION_TIMING='BEFORE' AND EVENT_MANIPULATION='UPDATE'");
    $ready=(int)$trigger->fetchColumn()===1;$trigger->closeCursor();return $ready;
}
function measureForCreation(PDO $db,int $business,mixed $raw):string {
    $unit=measureNormalize($raw);if($unit===null)fail('Unidad inválida. Usa unidad, kg, litro o metro habilitado para ensayos.',422);
    if($unit==='metro'&&(!measureExpansionEnabled($business)||!measureSchemaReady($db)))fail('Metro requiere migración 114 y habilitación de ensayo por empresa.',409);
    return $unit;
}
