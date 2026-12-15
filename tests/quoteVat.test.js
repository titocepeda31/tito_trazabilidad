import test from 'node:test';
import assert from 'node:assert/strict';
import {quoteVatBreakdown,quoteVatNote,netUnitFromGross,grossUnitFromNet} from '../src/quoteVat.js';
test('IVA incluido: conserva el total, no lo incrementa',()=>{assert.deepEqual(quoteVatBreakdown(119000),{net:100000,vat:19000,total:119000,estimated:true,unaffected:0});});
test('redondeo CLP y cero',()=>{for(const total of [0,1,99,120,999,1000000000000]){const b=quoteVatBreakdown(total);assert.equal(b.net+b.vat,total);assert.ok(b.vat>=0);}});
test('respeta exentos y no afectos si se conoce el tratamiento',()=>{const b=quoteVatBreakdown(169000,[{tax_treatment:'vat19',subtotal_clp:119000},{tax_treatment:'exempt',subtotal_clp:30000},{tax_treatment:'non_taxable',subtotal_clp:20000}]);assert.deepEqual(b,{net:150000,vat:19000,total:169000,estimated:false,unaffected:50000});});
test('histórico sin datos o líneas inconsistentes se etiqueta como estimación',()=>{assert.equal(quoteVatBreakdown(119,[{subtotal_clp:119}]).estimated,true);assert.equal(quoteVatBreakdown(119,[{tax_treatment:'exempt',subtotal_clp:100}]).estimated,true);assert.match(quoteVatNote(quoteVatBreakdown(119)),/referencial/);});
test('rechaza importes inválidos',()=>{for(const x of [null,'',undefined,NaN,-1,1.2])assert.equal(quoteVatBreakdown(x),null);});

test('precio neto editable: convierte una vez y respeta exentos',()=>{
  assert.equal(grossUnitFromNet(100000,'vat19'),119000);
  assert.equal(netUnitFromGross(119000,'vat19'),100000);
  assert.equal(grossUnitFromNet(100000,'exempt'),100000);
  assert.equal(netUnitFromGross(100000,'non_taxable'),100000);
  for(let n=0;n<1000;n++)assert.equal(netUnitFromGross(grossUnitFromNet(n,'vat19'),'vat19'),n);
  assert.equal(grossUnitFromNet('','vat19'),null);
  assert.equal(grossUnitFromNet(-1,'vat19'),null);
});
test('tratamiento parcial no grava los exentos conocidos',()=>{
 const b=quoteVatBreakdown(149000,[{subtotal_clp:119000},{subtotal_clp:30000,tax_treatment:'exempt'}]);
 assert.deepEqual(b,{net:130000,vat:19000,total:149000,estimated:true,unaffected:30000});
});
