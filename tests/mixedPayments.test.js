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
