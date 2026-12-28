import {test} from 'node:test';
import assert from 'node:assert/strict';
import {saleHistoryDocument as doc,saleHistoryPayment as pay,saleHistoryState as state} from '../src/saleHistory.js';
test('documents distinguish official, development, draft and absent references',()=>{assert.equal(doc({}),'Sin documento asociado');assert.equal(doc({sale_document:{document_type:39,folio:'10',state:'original'}}),'Boleta #10');assert.equal(doc({sale_document:{document_type:33,folio:'11',state:'test'}}),'Factura #11 · prueba');assert.match(doc({sale_document:{document_type:34,state:'draft'}}),/borrador/);});
test('credit, mixed payments and operation state stay independent from tax references',()=>{assert.equal(pay({credit:{},payment_mode:'credit'}),'Crédito interno');assert.equal(pay({credit:{},payment_mode:'mixed'}),'Mixto + crédito interno');assert.equal(state({status:'completed',commercial_status:'returned_partial',credit:{balance_clp:10}}),'Devuelta parcialmente · Por cobrar');assert.equal(state({status:'completed',commercial_status:'returned_total',credit:{balance_clp:0}}),'Devuelta totalmente · Pagada');assert.equal(state({status:'voided',credit:{balance_clp:0}}),'Anulada');assert.match(state({status:'completed',credit:{balance_clp:null}}),/sin valorizar/);});

import {saleHistoryMethod,saleHistoryCollectionKind,saleHistoryScopeQuery} from '../src/saleHistory.js';
test('sale scope is independent of actual receipt attribution',()=>{
 assert.deepEqual(saleHistoryScopeQuery({warehouse:'2',cashier:'1',shift:'8',method:'efectivo'}),{warehouse_id:'2',sold_by:'1',cash_session_id:'8',method:'efectivo'});
 assert.deepEqual(saleHistoryScopeQuery(),{});
 assert.equal(saleHistoryMethod('efectivo'),'Efectivo');
 assert.equal(saleHistoryMethod('cheque'),'Cheque');
 assert.equal(saleHistoryCollectionKind('bank_application'),'Aplicación bancaria');
 assert.equal(saleHistoryCollectionKind('advance_application'),'Aplicación de anticipo');
 assert.equal(saleHistoryCollectionKind('payment'),'Abono / pie');
});
