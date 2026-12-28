import {test} from 'node:test';
import assert from 'node:assert/strict';
import {createServer} from 'vite';
import {chromium} from 'playwright';
test('RT011 UI: closed company, preview only, edit invalidation and late responses',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 try{
  browser=await chromium.launch({headless:true});
  for(const viewport of [{width:1280,height:800},{width:390,height:700}]){
   const page=await browser.newPage({viewport});page.setDefaultTimeout(10000);
   await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/mixed-release.html');
   const validate=page.getByRole('button',{name:'Validar distribución (sin cobrar)',exact:true});
   const review=page.getByRole('button',{name:'Revisar borrador de venta mixta',exact:true});
   assert.equal(await validate.isDisabled(),true);
   const fill=async()=>{await page.getByLabel('Monto 1',{exact:true}).fill('1000');await page.getByLabel('Monto 2',{exact:true}).fill('2000');};
   await fill();await validate.click();await page.getByText('Distribución válida para revisión',{exact:true}).waitFor();
   assert.equal(await review.count(),0);assert.equal(await page.getByTestId('reviews').textContent(),'0');
   let calls=JSON.parse(await page.getByTestId('calls').textContent());assert.equal(calls.length,1);assert.equal(calls[0].path,'/sales/mixed-payment-preview');assert.equal(calls[0].body.financed_clp,0);
   await page.getByLabel('Escenario QA').selectOption('enabled');await fill();await validate.click();await review.waitFor();
   await review.click();assert.equal(await page.getByTestId('reviews').textContent(),'1');
   await page.getByLabel('Monto 1',{exact:true}).fill('1100');assert.equal(await review.count(),0);assert.equal(await validate.isDisabled(),true);
   await page.getByLabel('Monto 1',{exact:true}).fill('1000');await validate.click();await review.waitFor();
   await page.getByRole('button',{name:'Cambiar carrito QA'}).click();assert.equal(await review.count(),0);
   await page.getByLabel('Escenario QA').selectOption('delayed');await fill();await validate.click();
   await page.getByRole('button',{name:'Cambiar carrito QA'}).click();
   await page.getByRole('button',{name:'Resolver respuesta QA'}).click();
   await page.waitForTimeout(50);assert.equal(await review.count(),0);assert.equal(await page.getByText('Distribución válida para revisión',{exact:true}).count(),0);
   calls=JSON.parse(await page.getByTestId('calls').textContent());assert.ok(calls.every(c=>c.path==='/sales/mixed-payment-preview'));
   assert.equal(await page.getByTestId('reviews').textContent(),'1');
   await page.close();
  }
 }finally{await browser?.close();await server.close();}
});

test('RT011: download/review before card reference; only final confirmation submits',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 try{
  browser=await chromium.launch({headless:true});
  for(const viewport of [{width:1280,height:800},{width:390,height:700}]){
   const page=await browser.newPage({viewport});page.setDefaultTimeout(10000);
   await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/mixed-release.html');
   await page.getByLabel('Escenario QA').selectOption('collect');await page.getByLabel('Medio 2',{exact:true}).selectOption('tarjeta_credito');
   await page.getByLabel('Monto 1',{exact:true}).fill('1000');await page.getByLabel('Monto 2',{exact:true}).fill('2000');
   await page.getByRole('button',{name:'Validar distribución (sin cobrar)',exact:true}).click();
   await page.getByRole('button',{name:'Revisar borrador de venta mixta',exact:true}).click();
   const dialog=page.getByRole('dialog');assert.equal(await dialog.getByRole('button',{name:'Descargar borrador PDF'}).isEnabled(),true);
   assert.equal(await dialog.getByRole('button',{name:'Confirmar venta',exact:true}).count(),0);assert.equal(await page.getByTestId('submitted').textContent(),'null');
   await dialog.getByRole('button',{name:'Continuar al cobro'}).click();const confirm=dialog.getByRole('button',{name:'Confirmar venta',exact:true});
   assert.equal(await confirm.isDisabled(),true);await dialog.getByLabel('Referencia de cobro 2').fill('QA-CARD-42');
   assert.equal(await page.getByTestId('submitted').textContent(),'null');await confirm.click();
   const lines=JSON.parse(await page.getByTestId('submitted').textContent());assert.equal(lines[1].method,'tarjeta_credito');assert.equal(lines[1].amount_clp,2000);assert.equal(lines[1].reference,'QA-CARD-42');
   await page.close();
  }
 }finally{await browser?.close();await server.close();}
});
