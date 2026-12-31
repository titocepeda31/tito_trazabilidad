import {test} from 'node:test';
import assert from 'node:assert/strict';
import {buildCashReport} from '../src/cashSessionReport.js';
test('closed report preserves original count, effective recount and administrator audit',()=>{
 const session={id:8,status:'closed',closing_expected_clp:100000,closing_counted_clp:98000,closing_difference_clp:-2000,original_closing_counted_clp:95000,original_closing_difference_clp:-5000,rectification_id:2,closing_reason:'Original'};
 const latest={id:2,actor_email:'admin@example.invalid',reason:'QA recuento',created_at:'2026-12-30 12:00:00'};
 const r=buildCashReport({session,rectifications:[latest]});
 assert.equal(r.expected,100000);assert.equal(r.counted,98000);assert.equal(r.difference,-2000);assert.equal(r.rectification.originalCounted,95000);assert.equal(r.rectification.originalDifference,-5000);assert.equal(r.rectification.latest,latest);
 assert.equal(buildCashReport({session:{...session,rectification_id:0}}).rectification,null);
});
