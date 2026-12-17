import test from 'node:test';
import assert from 'node:assert/strict';
import {saleReviewKeyOf,saleReviewMatches,saleDraftRows,saleDraftAmountsValid} from '../src/saleDraft.js';
test('review invalidates on customer, payment, document, quantities and serial changes',()=>{
  const base={customer:1,payment:'efectivo',document:'39',items:[{quantity:1,serials:['A']}],warehouse:2,session:3};
  const key=saleReviewKeyOf(base);
  assert.equal(saleReviewMatches(key,base),true);
  for(const delta of [{customer:2},{payment:'credito'},{document:'33'},{warehouse:3},{session:4},{items:[{quantity:2,serials:['A','B']}]},{items:[{quantity:1,serials:['B']}]}])assert.equal(saleReviewMatches(key,{...base,...delta}),false);
  assert.equal(saleReviewMatches(null,base),false);
});
test('draft rows preserve agreed final prices and reviewed commercial totals',()=>{
 const cart=[{product:{id:1,name:'Equipo',sale_unit:'unidad'},quantity:'2',unitPrice:119000,serials:['A','B']}];
 const rows=saleDraftRows(cart);
 assert.equal(rows[0].subtotal_clp,238000);
 assert.equal(saleDraftAmountsValid(rows,238000),true);
 assert.equal(saleDraftAmountsValid(rows,238001),false);
 const commercial=saleDraftRows(cart,{lines:[{product_id:1,unit_price_clp:120000,subtotal_clp:240000}]});
 assert.equal(saleDraftAmountsValid(commercial,240000),true);
 assert.equal(saleDraftAmountsValid(saleDraftRows(cart,{}),0),false);
});
test('invalid quantity or missing rows blocks review',()=>{
 assert.equal(saleDraftAmountsValid([],0),false);
 assert.equal(saleDraftAmountsValid([{quantity:0,unit_price_clp:0,subtotal_clp:0}],0),false);
});
