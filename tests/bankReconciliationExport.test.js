import assert from 'node:assert/strict';
import {buildBankReconciliationExport} from '../src/bankReconciliationExport.js';
const data={enabled:true,card_enabled:true,business_id:3,month:'2026-12',include_previous:true,source_from_day:'2026-11-01',consulted_at:'2026-12-05T10:00:00-03:00',
 sources:[{kind:'sale',id:1,date:'2026-11-30',method:'tarjeta',direction:'in',amount_clp:100000,match_id:'card:1'},{kind:'sale',id:2,date:'2026-12-01',method:'tarjeta',direction:'in',amount_clp:200000,match_id:'card:1'},{kind:'credit_payment',id:3,date:'2026-11-29',method:'transferencia',direction:'in',amount_clp:40000,match_id:null}],
 entries:[{id:1,booked_on:'2026-12-02',direction:'in',amount_clp:290000,match_id:'card:1'},{id:2,booked_on:'2026-12-03',direction:'out',amount_clp:5000,match_id:null}],
 matches:[],card_settlements:[{id:1,bank_entry_id:1,period_month:'2026-12',booked_on:'2026-12-02',gross_clp:300000,fee_clp:10000,net_clp:290000,active_slot:1,lines:[{source_kind:'sale',source_id:1,source_on:'2026-11-30',amount_clp:100000,active_slot:1},{source_kind:'sale',source_id:2,source_on:'2026-12-01',amount_clp:200000,active_slot:1}]}]};
const r=buildBankReconciliationExport(data);
assert.equal(r.income.total,290000);assert.equal(r.income.linked,290000);assert.equal(r.out.pending,5000);assert.equal(r.fees,10000);assert.equal(r.pendingCount,1);assert.equal(r.sourceSummary[0].incoming,40000);assert.equal(r.sheets.lines.length,2);
assert.throws(()=>buildBankReconciliationExport({...data,entries:[{...data.entries[0],match_id:null},data.entries[1]]}));
assert.throws(()=>buildBankReconciliationExport({...data,card_enabled:false}));
assert.throws(()=>buildBankReconciliationExport({...data,card_settlements:[...data.card_settlements,...data.card_settlements]}));
assert.match(r.filename,/-con-anterior\.xlsx$/);
console.log('OK: exportación de conciliación');
