import test from 'node:test';
import assert from 'node:assert/strict';
import {eanCheck,resolveScannedProduct} from '../src/barcodeScan.js';
test('EAN-8 y EAN-13: validar dígito sin eliminar ceros',()=>{
 assert.deepEqual(eanCheck('01234565'),{type:'EAN-8',valid:true});
 assert.deepEqual(eanCheck('4006381333931'),{type:'EAN-13',valid:true});
 assert.deepEqual(eanCheck('0123456789012'),{type:'EAN-13',valid:true});
 assert.equal(eanCheck('01234566').valid,false);
 assert.equal(eanCheck('TT-001'),null);
});
test('escaneo exacto mantiene ceros iniciales y admite SKU',()=>{
 const p=[{id:1,barcode:'01234565',sku:'TT-01'},{id:2,barcode:'1234565',sku:'TT-02'}];
 assert.equal(resolveScannedProduct(p,'01234565').product.id,1);
 assert.equal(resolveScannedProduct(p,'1234565').product.id,2);
 assert.equal(resolveScannedProduct(p,' TT-01 ').product.id,1);
 assert.equal(resolveScannedProduct(p,'12345').status,'missing');
 assert.equal(resolveScannedProduct(p,' ').status,'empty');
});
test('no seleccionar por orden cuando colisionan SKU y barcode',()=>{
 const p=[{id:1,barcode:'01234565',sku:'01234565'},{id:2,barcode:'98765432',sku:'01234565'}];
 assert.equal(resolveScannedProduct(p,'01234565').status,'ambiguous');
 assert.equal(resolveScannedProduct(p.slice(0,1),'01234565').status,'found');
});
