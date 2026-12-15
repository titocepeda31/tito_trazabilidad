import test from 'node:test';
import assert from 'node:assert/strict';
import {quotePresentationModel} from '../src/quotePresentation.js';
const data={quote:{id:10,revision:2,created_by_email:'vendedor@example.invalid',total_clp:119000},items:[{id:1,product_id:1,quantity:2,list_price_clp:65000,unit_price_clp:59500,subtotal_clp:119000}]};
test('sin configuración no inventa banco ni logo y conserva descuento',()=>{
 const m=quotePresentationModel(data,'Negocio demo');
 assert.equal(m.name,'Negocio demo');assert.equal(m.bank,null);assert.equal(m.logo,null);assert.equal(m.rows[0].subtotal_clp,119000);assert.match(m.rows[0].discountLabel,/11[.\s]?000/);
});
test('identidad y cuenta se obtienen del detalle de la empresa',()=>{
 const m=quotePresentationModel({...data,presentation:{company:{name:'Empresa A',legal_name:'Empresa A SpA'},bank:{holder:'Demo',bank:'Banco demo',account_type:'Corriente',account_number:'000123'}}},'Otro nombre');
 assert.equal(m.name,'Empresa A');assert.equal(m.bank.account_number,'000123');assert.ok(m.bankLines.includes('Número de cuenta: 000123'));assert.equal(m.seller,'vendedor@example.invalid');
});
