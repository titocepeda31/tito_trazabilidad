import {test} from 'node:test';
import assert from 'node:assert/strict';
import {emitDevelopmentDocument} from '../src/developmentEmission.js';
const env={environment:'development',production_enabled:false};
for(const type of [33,39])test('sale '+type+' uses only the existing development operation',async()=>{
 const calls=[];const r=await emitDevelopmentDocument(async(path,o)=>{calls.push({path,...o});return {...env,ok:true,status:'provider_confirmed',folio:123};},{saleId:7,documentType:type,requestId:'stable'});
 assert.equal(r.status,'provider_confirmed');assert.equal(r.folio,123);assert.equal(calls.length,1);assert.equal(calls[0].path,'/sales/7/dte-test/auto');assert.deepEqual(calls[0].body,{document_type:type,request_id:'stable',confirmed_test_only:true});
});
for(const outcome of ['timeout','uncertain','wrong-environment'])test(outcome+' does not repeat the commercial operation or provider request',async()=>{
 let calls=0;const result=await emitDevelopmentDocument(async()=>{calls++;if(outcome==='timeout')throw Error('Timeout');return {...env,environment:outcome==='wrong-environment'?'production':'development',ok:true,status:'uncertain'};},{saleId:7,documentType:33,requestId:'stable'});
 assert.equal(calls,1);assert.notEqual(result.status,'provider_confirmed');assert.match(result.message,/registrada|No reenviar/);
});
test('real return uses its recorded ID, validates original and never sends client quantities',async()=>{
 const calls=[];const r=await emitDevelopmentDocument(async(path,o)=>{calls.push({path,body:o?.body});if(path.startsWith('/dte/return-credit/'))return {sale_id:7,source_id:9,source_kind:'customer_return',production_emission_enabled:false,eligible:true,test_original:{id:8,document_type:39,status:'provider_confirmed',folio:123}};if(path.endsWith('/files/xml'))return {...env,kind:'xml',document_type:39,folio:'123'};return {...env,ok:true,status:'provider_confirmed',folio:124};},{saleId:7,documentType:61,returnId:9,requestId:'stable'});
 assert.equal(r.folio,124);assert.equal(calls.length,3);assert.deepEqual(calls[2].body,{document_type:61,return_id:9,request_id:'stable',confirmed_test_only:true});assert.ok(calls.every(c=>!c.path.includes('confirm-refund')));
});
test('foreign return context prevents sending a note',async()=>{
 let calls=0;const r=await emitDevelopmentDocument(async()=>{calls++;return {sale_id:999,source_id:9,source_kind:'customer_return',production_emission_enabled:false};},{saleId:7,documentType:61,returnId:9,requestId:'stable'});assert.equal(calls,1);assert.equal(r.status,'blocked_or_unknown');
});
test('invalid kinds and arbitrary simulated note never send',async()=>{
 let calls=0;for(const documentType of [52,61]){const r=await emitDevelopmentDocument(async()=>{calls++;},{saleId:7,documentType,requestId:'stable'});assert.equal(r.status,'blocked_or_unknown');}assert.equal(calls,0);
});
