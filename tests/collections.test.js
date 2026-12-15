import test from 'node:test';
import assert from 'node:assert/strict';
import {collectionState,collectionSummary,filterCollections} from '../src/collections.js';
const today='2026-12-15', base={status:'active',original_total_clp:100000,adjusted_clp:0,net_total_clp:100000,paid_clp:0,balance_clp:100000,refund_due_clp:0,refunded_clp:0,client_name:'Cliente A',created_at:'2026-12-10 12:00:00'};
test('distingue pendientes, parciales, vencidas y cierre por ajustes',()=>{
 assert.equal(collectionState(base,today),'pending');
 assert.equal(collectionState({...base,paid_clp:50000,balance_clp:50000},today),'partial');
 assert.equal(collectionState({...base,due_date:today},today),'pending');
 assert.equal(collectionState({...base,due_date:'2026-12-14'},today),'overdue');
 assert.equal(collectionState({...base,paid_clp:100000,balance_clp:0},today),'paid');
 assert.equal(collectionState({...base,balance_clp:0,net_total_clp:0,adjusted_clp:100000},today),'adjusted');
 assert.equal(collectionState({...base,status:'voided',balance_clp:0,paid_clp:100000},today),'voided');
});
test('no suma vencidos dos veces ni cuenta anuladas como cobradas',()=>{
 const rows=[base,{...base,due_date:'2026-12-14',paid_clp:20000,balance_clp:80000},{...base,balance_clp:0,paid_clp:110000,refund_due_clp:10000},{...base,status:'voided',balance_clp:0,paid_clp:100000,refund_due_clp:100000}];
 assert.deepEqual(collectionSummary(rows,today),{open:2,overdue:1,paid:1,paidAmount:100000,outstanding:180000,overdueAmount:80000,refund:110000,missingUF:0,missingOverdueUF:0});
});
test('UF sin tasa sigue abierta y los filtros priorizan vencidas',()=>{
 const uf={...base,id:2,sale_id:12,credit_mode:'UF_INDEXED',uf_balance:{remaining_micros:1000},balance_clp:null,due_date:'2026-12-14'};
 assert.equal(collectionState(uf,today),'overdue');
 assert.equal(collectionSummary([uf],today).missingUF,1);
 assert.equal(collectionSummary([uf],today).missingOverdueUF,1);
 const rows=[{...base,id:1,sale_id:11},uf];
 assert.equal(filterCollections(rows,{},today)[0].id,2);
 assert.equal(filterCollections(rows,{query:'#12',currency:'UF_INDEXED'},today).length,1);
 assert.equal(filterCollections(rows,{state:'paid'},today).length,0);
});
