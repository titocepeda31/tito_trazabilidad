<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
$v=json_decode(file_get_contents(__DIR__.'/../../tests/fixtures/measurement-units.json'),true,8,JSON_THROW_ON_ERROR);$checks=0;
function unitCheck(bool $value,string $message):void {global $checks;if(!$value)throw new RuntimeException($message);$checks++;}
foreach($v['accepted'] as $raw=>$expected)unitCheck(measureNormalize($raw)===$expected,'Canonical unit alias');
foreach($v['rejected'] as $raw)unitCheck(measureNormalize($raw)===null,'Reject measures/presentations without conversion');
foreach($v['document'] as $unit=>$document)unitCheck(measureDocument($unit)===$document,'Document unit');
foreach($v['fraction'] as $unit=>$fraction)unitCheck(measureFraction($unit)===$fraction,'Fraction policy');
foreach(['kg','litro','metro'] as $unit){unitCheck(decimalQuantity('1.250',false,measureFraction($unit))==='1.250','Existing kg/liter precision');unitCheck(decimalQuantity('2.5',false,measureFraction($unit))==='2.500','Metric precision');}
unitCheck(decimalQuantity(2,false,measureFraction('unidad'))==='2.000','Whole units retained');
foreach([['1.25',false,false],['0.0001',false,true],[-1,false,true],[INF,false,true],[true,false,true]] as $args){try{decimalQuantity(...$args);throw new LogicException('Invalid quantity accepted');}catch(HttpError){$checks++;}}
foreach([null,'caja','m2'] as $unit){try{measureFraction($unit);throw new LogicException('Unknown unit became fractional');}catch(HttpError){$checks++;}}
unitCheck(!measureExpansionEnabled(999999),'Expansion disabled by default');
echo "Measurement units: $checks checks passed; no DB connection.\n";
