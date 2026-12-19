import test from 'node:test';
import assert from 'node:assert/strict';
import {findReceiptSuppliers,historySupplierKey,historySupplierOptions,filterReceiptDates,filterReceiptHistory,receiptDateRangeValid} from '../src/receiptHistoryFilters.js';

const rows=[
 {id:3,supplier_id:1,supplier_name:'Equipamiento Ágata',supplier_tax_id:'76.123.456-K',warehouse_id:2,warehouse_name:'Sur',received_at:'2026-12-03',document_type:'factura',document_number:'900001'},
 {id:2,supplier_id:2,supplier_name:'Otro',supplier_tax_id:'12.345.678-9',warehouse_id:1,warehouse_name:'Norte',received_at:'2026-11-30',document_type:'guia',document_number:'10'},
 {id:1,supplier_id:null,supplier_name:'Proveedor legado',warehouse_id:null,received_at:'2026-12-01',document_type:'sin_documento'}
];
test('autocompleta por nombre con tildes y RUT con o sin formato',()=>{
 const options=historySupplierOptions(rows);
 assert.equal(findReceiptSuppliers(options,'agata')[0].id,'id:1');
 assert.equal(findReceiptSuppliers(options,'76123456k')[0].id,'id:1');
 assert.deepEqual(findReceiptSuppliers(options,'inexistente'),[]);
 assert.equal(findReceiptSuppliers(options,'',1).length,1);
});
test('filtros combinables, fechas inclusivas y sin cambiar el orden',()=>{
 assert.deepEqual(filterReceiptHistory(rows,{from:'2026-12-01',to:'2026-12-03',supplier:'id:1',warehouse:'2',document:'900001'}).map(r=>r.id),[3]);
 assert.deepEqual(filterReceiptHistory(rows,{from:'2026-12-01'}).map(r=>r.id),[3,1]);
 assert.deepEqual(filterReceiptHistory(rows,{warehouse:'legacy',supplier:historySupplierKey(rows[2])}).map(r=>r.id),[1]);
 assert.deepEqual(filterReceiptHistory(rows,{document:'#3'}).map(r=>r.id),[3]);
 assert.equal(filterReceiptHistory(rows,{}).length,3);
 assert.equal(rows.length,3);
});
test('rango invertido y datos sin fecha no producen coincidencias falsas',()=>{
 assert.equal(receiptDateRangeValid('2026-12-04','2026-12-01'),false);
 assert.deepEqual(filterReceiptDates(rows,'2026-12-04','2026-12-01'),[]);
 assert.deepEqual(filterReceiptDates([{received_at:null}], '2026-12-01',''),[]);
 assert.equal(filterReceiptDates([{received_at:null}], '', '').length,1);
});
