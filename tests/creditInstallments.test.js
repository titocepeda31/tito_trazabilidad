import test from 'node:test';
import assert from 'node:assert/strict';
import {monthlyDate,makeInstallments,installmentPayload,commercialCreditDueDate} from '../src/creditInstallments.js';
import {collectionSummary} from '../src/collections.js';
test('meses cortos, redondeo y saldo exacto',()=>{
 assert.equal(monthlyDate('2027-01-31',1),'2027-02-28');
 assert.equal(monthlyDate('2027-01-31',2),'2027-03-31');
 assert.equal(monthlyDate('2028-01-31',1),'2028-02-29');
 assert.equal(monthlyDate('2027-02-30',0),'');
 const rows=makeInstallments(1000001,400000,3,'2027-01-31');
 assert.deepEqual(rows.map(r=>r.amount_clp),[200001,200000,200000]);
 const form={pie:'400000',method:'transferencia',reference:'ABC',rows};
 assert.ok(installmentPayload(form,1000001,'2026-12-15'));
 assert.equal(installmentPayload(form,1000000,'2026-12-15'),null);
 assert.equal(installmentPayload({...form,reference:''},1000001,'2026-12-15'),null);
 assert.equal(installmentPayload({...form,rows:rows.slice().reverse()},1000001,'2026-12-15'),null);
});
test('saldo vencido no incluye cuotas futuras',()=>{
 const a={status:'active',balance_clp:600000,paid_clp:400000,due_date:'2026-12-14',installment_plan:{overdue_clp:200000}};
 const s=collectionSummary([a],'2026-12-15');assert.equal(s.outstanding,600000);assert.equal(s.overdueAmount,200000);
});

test('anticipo previo y nuevo abono financian solamente el saldo de la entrega',()=>{
 const rows=makeInstallments(800000,200000,3,'2027-01-15');
 const form={pie:'200000',method:'transferencia',reference:'NUEVO',rows};
 assert.ok(installmentPayload(form,1000000,'2026-12-15',200000));
 assert.equal(installmentPayload(form,1000000,'2026-12-15',0),null);
 const advanceOnly={pie:'0',method:'transferencia',reference:'',rows};
 const payload=installmentPayload(advanceOnly,1000000,'2026-12-15',400000);
 assert.equal(payload.initial_payment_clp,0);assert.equal(payload.initial_payment_method,null);
 assert.equal(payload.installments.reduce((s,r)=>s+r.amount_clp,0),600000);
 assert.equal(installmentPayload(advanceOnly,1000000,'2026-12-15',1000000),null);
});

test('vencimientos comerciales en días corridos, sin calendario de cuotas',()=>{
 assert.equal(commercialCreditDueDate('2026-12-22',30),'2027-01-21');
 assert.equal(commercialCreditDueDate('2026-12-22',60),'2027-02-20');
 assert.equal(commercialCreditDueDate('2028-01-31',30),'2028-03-01');
 assert.equal(commercialCreditDueDate('2026-09-01',30),'2026-10-01');
 assert.equal(commercialCreditDueDate('2027-02-30',30),'');
 assert.equal(commercialCreditDueDate('2026-12-22',31),'');
});
