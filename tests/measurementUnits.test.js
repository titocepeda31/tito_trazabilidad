import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {normalizeMeasurement,measurementFraction,measurementUnits,legacyMeasurementUnits} from '../src/measurementUnits.js';
const vectors=JSON.parse(readFileSync(new URL('./fixtures/measurement-units.json',import.meta.url)));
test('Canonical units and aliases share PHP fixtures; no implicit conversion of grams or packages',()=>{
 for(const [raw,unit]of Object.entries(vectors.accepted))assert.equal(normalizeMeasurement(raw),unit);
 for(const raw of vectors.rejected)assert.equal(normalizeMeasurement(raw),null);
 for(const [unit,fraction]of Object.entries(vectors.fraction))assert.equal(measurementFraction(unit),fraction);
 for(const unit of measurementUnits)assert.equal(unit.document,vectors.document[unit.code]);
 assert.throws(()=>measurementFraction('caja'));assert.deepEqual(legacyMeasurementUnits.map(x=>x.code),['unidad','kg','litro']);
});
