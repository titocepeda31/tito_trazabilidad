import test from 'node:test';
import assert from 'node:assert/strict';
import {summaryPath,requireFinancialScope,movementPath,validateMovementWindow,movementDate} from '../src/financialMovements.js';
test('initial and explicit financial periods never request an implicit all-time',()=>{
  for(const p of ['today','week','month','all_time'])assert.equal(summaryPath(p),'/reports/financial-summary?period='+p);
  assert.throws(()=>summaryPath('yesterday'));
  assert.throws(()=>requireFinancialScope({scope:'all_time'},'today'));
  assert.throws(()=>requireFinancialScope({},'today'));
  const s={scope:'today'};assert.equal(requireFinancialScope(s,'today'),s);
});
test('movement request preserves search, type, method, period and pagination',()=>{
 const url=new URL(movementPath({period:'today',q:'  Ana & Hijos  ',kind:'credit_payment',method:'transferencia',page:2}),'https://example.invalid');
 assert.deepEqual(Object.fromEntries(url.searchParams),{period:'today',q:'Ana & Hijos',kind:'credit_payment',method:'transferencia',page:'2'});
});
test('never display detail from a stale scope or a different Chilean calendar window',()=>{
 const summary={scope:'today',window_start_local:'2026-12-26T00:00:00-03:00',window_end_local:'2026-12-27T00:00:00-03:00'};
 const response={...summary,movements:[],totals:{count:0}};
 assert.equal(validateMovementWindow(response,summary),response);
 assert.throws(()=>validateMovementWindow({...response,scope:'all_time'},summary));
 assert.throws(()=>validateMovementWindow({...response,window_start_local:'2026-12-25T00:00:00-03:00'},summary));
 assert.throws(()=>validateMovementWindow({...response,movements:null},summary));
});
test('calendar bank receipt never acquires a fictitious time',()=>{
 assert.equal(movementDate({calendar_date:'2026-12-26',event_epoch:null}),'26-12-2026');
 assert.equal(movementDate({event_epoch:null}),'—');
 assert.match(movementDate({event_epoch:Date.parse('2026-12-26T03:01:00Z')/1000}),/26/);
});
