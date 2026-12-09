import test from 'node:test';
import assert from 'node:assert/strict';
import {terminalVerified,cashSessionVerified,mustVerifyTerminalBeforeMutation} from '../src/terminalSalesGate.js';
const status={feature_ready:true,access_mode:'user',location:{warehouse_id:4}};
const cash={warehouse_id:4,session:{id:1,drawer_id:2,warehouse_id:4,status:'open'}};
test('usuario con sucursal opera sin token de terminal',()=>{
 assert.equal(terminalVerified(status),true);
 assert.equal(cashSessionVerified(cash,status),true);
 assert.equal(terminalVerified({feature_ready:true,terminal:{warehouse_id:4}}),false);
 assert.equal(terminalVerified({...status,location:null}),false);
});
test('sin turno o con turno de otra sucursal no vende',()=>{
 assert.equal(cashSessionVerified({...cash,session:null},status),false);
 assert.equal(cashSessionVerified({...cash,session:{...cash.session,status:'closed'}},status),false);
 assert.equal(cashSessionVerified({...cash,session:{...cash.session,warehouse_id:5}},status),false);
 assert.equal(cashSessionVerified({...cash,session:{...cash.session,drawer_id:null}},status),false);
});
test('mutaciones sensibles conservan verificación',()=>{
 for(const path of ['/sales','/credit/sales','/quotes/4/convert','/credit/accounts/2/payments','/returns/1/confirm-refund'])assert.equal(mustVerifyTerminalBeforeMutation(path,'POST'),true);
 assert.equal(mustVerifyTerminalBeforeMutation('/sales','GET'),false);
});
