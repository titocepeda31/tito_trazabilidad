import {test} from 'node:test';
import assert from 'node:assert/strict';
import {createServer} from 'vite';
import {chromium} from 'playwright';
test('NC sandbox: exclusive type 61, cancel, confirm once and block invalid originals',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 try{
 browser=await chromium.launch({headless:true});
 const url='http://127.0.0.1:'+server.httpServer.address().port+'/tests/sandbox-credit-note.html';
 const page=await browser.newPage();
 await page.goto(url+'?mode=registry');
 const access=page.getByRole('button',{name:'Generar nota de crédito de prueba'});
 await access.waitFor();assert.equal(await access.count(),1);
 await access.click();
 await page.getByText('Documentos de prueba · Venta #15').waitFor();
 await page.getByRole('button',{name:'Preparar documento de prueba'}).waitFor();
 assert.ok(await page.evaluate(()=>window.calls.some(c=>c.path==='/sales/15/dte-test')));
 await page.getByRole('button',{name:'Cerrar detalle'}).click();
 assert.equal(await page.getByRole('button',{name:'Preparar documento de prueba'}).count(),0);
 await page.goto(url);
 const prepare=page.getByRole('button',{name:'Preparar documento de prueba'});
 await prepare.waitFor();
 assert.equal(await page.locator('select').count(),0);
 assert.equal(await page.getByRole('cell',{name:'1',exact:true}).count(),1);
 await page.getByRole('button',{name:'Acreditar todo (simulación)'}).click();
 assert.equal(await page.locator('input[type=number]').inputValue(),'1');
 await prepare.click();
 await page.getByRole('heading',{name:'Borrador · Nota de crédito de prueba'}).waitFor();
 assert.equal(await page.locator('.receipt-item').filter({has:page.getByRole('heading',{name:'Borrador · Nota de crédito de prueba'})}).locator('tbody tr td:nth-child(2)').innerText(),'1');
 await page.getByRole('button',{name:'Cancelar borrador'}).click();
 assert.equal(await page.evaluate(()=>window.calls.filter(c=>c.path.endsWith('/emit')).length),0);
 await prepare.click();
 page.once('dialog',d=>d.accept());
 await page.getByRole('button',{name:'Confirmar emisión de prueba'}).click();
 await page.getByText('Nota de crédito de prueba · Folio de prueba 124').waitFor();
 assert.equal(await prepare.count(),0);
 const calls=await page.evaluate(()=>window.calls);
 assert.ok(calls.filter(c=>c.path.endsWith('/preview')).every(c=>c.body.document_type===61));
 const emits=calls.filter(c=>c.path.endsWith('/emit'));
 assert.equal(emits.length,1);assert.equal(emits[0].body.document_type,61);assert.equal(emits[0].body.confirmed_test_only,true);
 for(const mode of ['missing','uncertain','missingxml','duplicate','disabled','readonly']){
 await page.goto(url+'?mode='+mode);
 await page.waitForFunction(()=>window.calls?.some(c=>c.path==='/sales/15/dte-test'));
 await page.getByRole('button',{name:mode==='readonly'?'Ver PDF': 'Actualizar pruebas',exact:true}).first().waitFor();
 if(mode!=='readonly')await page.waitForFunction(()=>!document.querySelector('button:disabled'));
 assert.equal(await prepare.count(),0,mode);
 assert.equal(await page.evaluate(()=>window.calls.filter(c=>c.path.endsWith('/emit')).length),0);
 }
 await page.close();
 }finally{await browser?.close();await server.close();}
});