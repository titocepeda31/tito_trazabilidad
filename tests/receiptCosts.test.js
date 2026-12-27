import test from 'node:test';
import assert from 'node:assert/strict';
import {receiptCostPreview} from '../src/receiptCosts.js';
const line=(id,quantity,unit,tax)=>({line_key:'p'+id,product_id:id,quantity,unit_cost_clp:unit,tax_treatment:tax});
test('manual: rounding, taxable, exempt and nonrecoverable cost',()=>{
 const a=line(1,2,100,'vat_recoverable'),b=line(2,1.5,3,'vat_nonrecoverable'),c=line(3,1,11,'exempt');
 const p=receiptCostPreview([c,b,a]);
 assert.equal(p.complete,true);assert.deepEqual([p.base_clp,p.vat_clp,p.gross_clp,p.effective_cost_clp],[216,39,255,217]);
 assert.equal(p.rows.get('p2').gross_clp,6);
});
test('round document IVA only once in stable order',()=>{
 const p=receiptCostPreview([line(2,1,3,'vat_recoverable'),line(1,1,3,'vat_recoverable')]);
 assert.equal(p.vat_clp,1);assert.equal(p.rows.get('p1').vat_clp,1);assert.equal(p.rows.get('p2').vat_clp,0);
});
test('unknown recoverability and invalid incomplete data',()=>{
 assert.equal(receiptCostPreview([line(1,1,100,'vat_unknown')]).effective_cost_clp,null);
 assert.equal(receiptCostPreview([line(1,1,'','exempt')]).complete,false);
 assert.equal(receiptCostPreview([line(1,1,100,'')]).complete,false);
 assert.equal(receiptCostPreview([line(1,1e9,1e9,'exempt')]).complete,false);
});
test('XML exact net/exempt values, unknown recovery, never infer IVA',()=>{
 const a=line(2,2,90,''),b=line(1,1,20,'');
 const xml={net:180,exempt:20,vat:34,total:234,items:[{amount:180,is_exempt:false},{amount:20,is_exempt:true}]};
 const p=receiptCostPreview([a,b],xml);
 assert.equal(p.complete,true);assert.equal(p.rows.get('p2').vat_clp,34);assert.equal(p.rows.get('p1').vat_clp,0);assert.equal(p.effective_cost_clp,null);
 assert.equal(receiptCostPreview([a,b],{...xml,vat:35}).complete,false);
});

test('fractional quantities use integer thousandths at a half peso',()=>assert.equal(receiptCostPreview([line(1,1.005,100,'exempt')]).base_clp,101));

test('margin only with current confirmed CLP sale and known acquisition treatment',()=>{
 const p={price_clp:1190,commercial_price:{price_unit:'CLP',reference_clp:1190,final_amount:'1190',source_basis:'net',source_amount:'1000',tax_treatment:'vat19'}};
 const l={...line(1,2,100,'vat_nonrecoverable'),product:p};
 const result=receiptCostPreview([l]).rows.get('p1');
 assert.equal(result.sale_net_clp,2000);assert.equal(result.reference_margin_clp,1762);assert.equal(result.reference_margin_percent,88.1);
 assert.equal(receiptCostPreview([{...l,tax_treatment:'vat_unknown'}]).rows.get('p1').reference_margin_clp,null);
 assert.equal(receiptCostPreview([{...l,product:{...p,price_clp:1200}}]).rows.get('p1').reference_margin_clp,null);
});
