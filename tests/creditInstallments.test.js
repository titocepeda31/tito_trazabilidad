import test from 'node:test';
import assert from 'node:assert/strict';
import {monthlyDate,makeInstallments,installmentPayload} from '../src/creditInstallments.js';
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
