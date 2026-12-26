import {test} from 'node:test';
import assert from 'node:assert/strict';
import {mkdirSync} from 'node:fs';
import {createServer} from 'vite';
import {chromium} from 'playwright';
test('cobranza: referencia contextual, duplicado, reintento y medios no bancarios',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 mkdirSync('test-results/receivable-reference',{recursive:true});
 try{browser=await chromium.launch({headless:true});
 for(const width of [1440,390]){
  const page=await browser.newPage({viewport:{width,height:900}});await page.route('**/*',r=>new URL(r.request().url()).hostname==='127.0.0.1'?r.continue():r.abort());
  page.on('dialog',d=>d.accept());
  try{
   await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/receivable-reference.html');
   const form=page.locator('.receivable-payment'),amount=form.getByLabel('Monto CLP'),method=form.getByLabel('Medio de pago'),submit=form.getByRole('button',{name:'Confirmar abono'});
   const ref=form.getByRole('textbox');
   await amount.fill('100');
   assert.equal(await ref.getAttribute('required'),'');
   assert.equal(await submit.isDisabled(),true);
   await ref.fill('mal dato');assert.equal(await submit.isDisabled(),true);
   await ref.fill('   ');assert.equal(await submit.isDisabled(),true);
   assert.equal((await page.evaluate(()=>window.qaReceiptCalls())).length,0);
   for(const m of ['efectivo','tarjeta','otro']){
    await method.selectOption(m);await ref.fill('');assert.equal(await ref.getAttribute('required'),null);assert.equal(await submit.isEnabled(),true);
   }
   await method.selectOption('transferencia');assert.equal(await submit.isDisabled(),true);
   await ref.fill('DUPLICADA');await submit.click();
   await page.getByRole('alert').filter({hasText:'Referencia ya utilizada'}).waitFor();
   await submit.waitFor();assert.equal((await page.evaluate(()=>window.qaReceiptCalls())).length,1);
   assert.equal(await page.getByText('Sin abonos registrados.').isVisible(),true);
   await ref.fill('INCIERTA');await submit.click();
   const retry=page.getByRole('button',{name:'Reintentar el mismo abono'});await retry.waitFor();assert.equal(await ref.isDisabled(),true);
   await retry.click();await page.getByText('Abono #25 registrado.').waitFor();
   const calls=await page.evaluate(()=>window.qaReceiptCalls());assert.equal(calls.length,3);assert.deepEqual(calls[1],calls[2]);
   await page.locator('.receivable-history').getByText('INCIERTA',{exact:true}).waitFor();
   await amount.fill('100');await method.selectOption('otro');await submit.click();
   await page.getByText('Abono #26 registrado.').waitFor();assert.equal((await page.evaluate(()=>window.qaReceiptCalls())).at(-1).reference,null);
   await method.selectOption('transferencia');
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
   await page.screenshot({path:'test-results/receivable-reference/'+width+'.png',fullPage:true});
  }finally{await page.close();}
 }
 }finally{await browser?.close();await server.close();}
});
