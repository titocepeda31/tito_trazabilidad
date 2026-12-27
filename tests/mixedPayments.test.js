import test from 'node:test';
import assert from 'node:assert/strict';
import {mixedPaymentDraft} from '../src/mixedPayments.js';
const rows=[{method:'efectivo',amount:'100000',reference:''},{method:'debito',amount:'150000',reference:'DB-1'},{method:'tarjeta_credito',amount:'250000',reference:'TC-1'}];
test('distribuye medios sin sumar crédito directo a caja',()=>{
 const p=mixedPaymentDraft(rows,500000);
 assert.equal(p.cash_clp,100000);assert.equal(p.noncash_clp,400000);assert.equal(p.financed_clp,0);
 const q=mixedPaymentDraft(rows.slice(0,2),500000,'250000');
 assert.equal(q.received_clp,250000);assert.equal(q.financed_clp,250000);
});
test('rechaza diferencia, medio inválido, falta de referencia y montos decimales',()=>{
 assert.equal(mixedPaymentDraft(rows,499999),null);
 assert.equal(mixedPaymentDraft(rows,500001),null);
 assert.equal(mixedPaymentDraft([{...rows[1],reference:''}],150001,'1'),null);
 assert.equal(mixedPaymentDraft([{...rows[0],method:'credito'}],100001,'1'),null);
 assert.equal(mixedPaymentDraft([{...rows[0],amount:'1.5'}],10,'8'),null);
 assert.equal(mixedPaymentDraft([rows[0]],100000),null);
});

test('vista previa permite referencias vacías sin relajar el flujo operativo',()=>{
 const preview={previewOnly:true}, lines=[{method:'efectivo',amount:'180000',reference:''},{method:'debito',amount:'200000',reference:''}];
 const draft=mixedPaymentDraft(lines,380000,'0',preview);
 assert.equal(draft.cash_clp,180000);assert.equal(draft.noncash_clp,200000);assert.equal(draft.payments[1].reference,null);
 assert.equal(mixedPaymentDraft(lines,380000),null);
 for(const method of ['transferencia','tarjeta_credito','otro']){
  const p=mixedPaymentDraft([lines[0],{...lines[1],method,reference:'  '}],380000,'0',preview);
  assert.equal(p.payments[1].reference,null);
 }
 assert.equal(mixedPaymentDraft(lines,380001,'0',preview),null);
 assert.equal(mixedPaymentDraft(lines,379999,'0',preview),null);
 assert.equal(mixedPaymentDraft([lines[0],{...lines[1],reference:'x'.repeat(121)}],380000,'0',preview),null);
 assert.equal(mixedPaymentDraft(lines,400000,'20000',preview).financed_clp,20000);
});
