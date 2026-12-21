import {test} from 'node:test';
import assert from 'node:assert/strict';
import {createServer} from 'vite';
import {chromium} from 'playwright';
test('cotizaciones: pestañas, aceptación manual, impresión, motivos e historial',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});
 await server.listen();let browser;
 try{
  browser=await chromium.launch({headless:true});
  for(const viewport of [{width:1280,height:800},{width:390,height:700}]){
   const page=await browser.newPage({viewport});
   try{
    page.on('dialog',d=>d.accept());
    await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/quote-workspace.html');
    await page.getByRole('button',{name:'Ver',exact:true}).click();
    const nav=page.getByRole('navigation',{name:'Secciones de cotización'});
    await nav.waitFor();
    assert.equal(await page.locator('.quote-print').isVisible(),true);
    await nav.getByRole('button',{name:'Anticipos y venta'}).click();
    assert.equal(await page.getByRole('button',{name:'Preparar venta'}).count(),0);
    assert.equal(await page.evaluate(()=>window.quoteWrites()),0);
    await nav.getByRole('button',{name:'Envío y aceptación'}).click();
    assert.equal(await page.locator('.quote-print').isVisible(),false);
    await page.emulateMedia({media:'print'});
    assert.equal(await page.locator('.quote-print-view').evaluate(el=>getComputedStyle(el).display),'block');
    await page.emulateMedia({media:'screen'});
    await page.getByRole('button',{name:'Registrar envío al cliente'}).click();
    await page.getByRole('button',{name:'Registrar aceptación del cliente'}).waitFor();
    const rejection=page.getByRole('button',{name:'Registrar rechazo del cliente'});
    assert.equal(await rejection.isDisabled(),true);
    await page.getByLabel(/Observación \/ motivo/).fill('Motivo de QA');
    assert.equal(await rejection.isEnabled(),true);
    await page.getByLabel(/Observación \/ motivo/).fill('');
    await page.getByRole('button',{name:'Registrar aceptación del cliente'}).click();
    await page.waitForFunction(()=>window.quoteWrites()===2);
    await nav.getByRole('button',{name:'Historial',exact:true}).click();
    await page.getByText('Aceptación registrada',{exact:true}).waitFor();
    await nav.getByRole('button',{name:'Anticipos y venta'}).click();
    await page.getByRole('button',{name:'Preparar venta'}).waitFor();
    await page.getByRole('button',{name:/Anticipos ·/}).click();
    const amount=page.getByLabel('Monto en pesos (CLP)');
    await amount.fill('380000');
    assert.match(await page.locator('.quote-advance-amount').textContent(),/380\.000/);
    const confirm=page.getByRole('button',{name:'Confirmar movimiento'});
    assert.equal(await confirm.isDisabled(),true);
    await page.getByLabel('Número de operación (obligatorio)').fill('QA-1234');
    assert.equal(await confirm.isDisabled(),true);
    await page.getByLabel('Motivo (obligatorio)').fill('QA anticipo');
    assert.equal(await confirm.isEnabled(),true);
    await page.getByRole('button',{name:'Historial',exact:true}).click();
    await page.getByText('Sin movimientos.',{exact:true}).waitFor();
    await page.getByRole('button',{name:'Registrar movimiento'}).click();
    assert.equal(await amount.inputValue(),'380000');
    assert.equal(await page.evaluate(()=>window.quoteWrites()),2);
   }finally{await page.close();}
  }
 }finally{await browser?.close();await server.close();}
});
