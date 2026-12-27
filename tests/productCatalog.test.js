import {test} from 'node:test';import assert from 'node:assert/strict';
import {loadProductCatalog,catalogPrice,historicalPrice,changedPrice,catalogDate,commercialBreakdown,catalogBreakdown,acquisitionMargin,formatCommercial,formatCost} from '../src/productCatalog.js';
test('catalog includes zero stock, pages beyond1000, deduplicates and sorts without warehouse filters',async()=>{const calls=[];const r=await loadProductCatalog(async p=>{calls.push(p);return p.includes('after_id=0&')?{products:[{id:1,name:'Z',stock_qty:0}],next_after_id:1}:{products:[{id:1,name:'Z',stock_qty:0},{id:2,name:'A',stock_qty:12}],next_after_id:null};});assert.deepEqual(calls,['/products?after_id=0&include_costs=1','/products?after_id=1&include_costs=1']);assert.deepEqual(r.map(p=>p.id),[2,1]);assert.equal(r[1].stock_qty,0);});
test('catalog refuses broken cursors instead of repeating requests forever',async()=>{await assert.rejects(loadProductCatalog(async()=>({products:[],next_after_id:0})),/paginación/);});
test('prices preserve commercial UF/CLP and do not reinterpret tax/net values',()=>{assert.equal(catalogPrice({price_clp:2800}),'$2.800');assert.equal(catalogPrice({price_clp:39000,commercial_price:{price_unit:'UF',final_amount:'1.19',source_amount:'1',source_basis:'net'}}),'1,19 UF');assert.equal(historicalPrice({price_clp:3500}),'$3.500');assert.equal(historicalPrice(null),'Sin registro');assert.equal(changedPrice({before:{price_clp:2800},after:{price_clp:3500}}),true);assert.equal(changedPrice({before:{name:'A',price_clp:3500},after:{name:'B',price_clp:3500}}),false);assert.ok(catalogDate('2026-12-26 03:00:00').includes('26'));});

test('net, final and margin respect confirmed basis, tax, missing costs and currency',()=>{
 const c={price_unit:'CLP',source_amount:'3500.000000',source_basis:'gross',tax_treatment:'vat19',final_amount:'3500.000000'};
 const p={price_clp:3500,commercial_price:c,latest_acquisition:{unit_effective_clp:2000}};
 assert.deepEqual(catalogBreakdown(p),{unit:'CLP',net:2941,final:3500,vat:559});
 assert.equal(formatCommercial(3500),'$3.500');
 assert.equal(Math.round(acquisitionMargin(p)),32);
 assert.equal(acquisitionMargin({...p,latest_acquisition:{unit_effective_clp:4000}})<0,true);
 assert.equal(acquisitionMargin({...p,latest_acquisition:{unit_effective_clp:0}}),100);
 assert.equal(acquisitionMargin({...p,latest_acquisition:{unit_effective_clp:null}}),null);
 assert.equal(acquisitionMargin({...p,commercial_price:null}),null);
 assert.equal(acquisitionMargin({...p,price_clp:3600}),null);
 assert.equal(catalogBreakdown({price_clp:2800}).net,null);
 const draft={...c,source_amount:'2941',source_basis:'net'};
 assert.deepEqual(commercialBreakdown(draft),{unit:'CLP',net:2941,final:3500,vat:559});
 assert.deepEqual(commercialBreakdown({...draft,tax_treatment:'exempt'}),{unit:'CLP',net:2941,final:2941,vat:0});
 assert.deepEqual(commercialBreakdown({...draft,tax_treatment:'non_taxable'}),{unit:'CLP',net:2941,final:2941,vat:0});
 assert.equal(commercialBreakdown({...draft,tax_treatment:''}),null);
 assert.equal(commercialBreakdown({...c,source_amount:'3'}).net,null);
 const uf=commercialBreakdown({...draft,price_unit:'UF',source_amount:'1.2345'});
 assert.deepEqual(uf,{unit:'UF',net:1.2345,final:1.469055,vat:.234555});
 assert.equal(acquisitionMargin(p,uf),null);
 assert.equal(formatCost(null),'—');
});
