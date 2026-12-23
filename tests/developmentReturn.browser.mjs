import {test} from 'node:test';
import assert from 'node:assert/strict';
import {createServer} from 'vite';
import {chromium} from 'playwright';
test('return confirmation triggers one development NC, no second dialog/refund, preserves commercial success on timeout',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 try{
  browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_EXECUTABLE?{executablePath:process.env.CHROMIUM_EXECUTABLE}:{})});
  for(const mode of ['success','timeout']){
   const page=await browser.newPage();let dialogs=0;
   page.on('dialog',async d=>{dialogs++;assert.match(d.message(),/autorizas solicitar automáticamente/);await d.accept();});
   await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/development-return.html?mode='+mode);
   await page.getByLabel('Cantidad a devolver').fill('1');
   await page.getByLabel('Motivo y observaciones').fill('Devolución QA producto apto');
   await page.locator('input[type=checkbox]').first().check();
   await page.getByRole('button',{name:'Registrar devolución',exact:true}).dblclick();
   await page.getByRole('heading',{name:/Nota de crédito.*#9/}).waitFor();
   if(mode==='timeout')await page.getByText(/Timeout simulado/).waitFor();else await page.getByText(/Nota de crédito de prueba confirmada/).waitFor();
   const calls=await page.evaluate(()=>window.calls);
   assert.equal(dialogs,1);
   assert.equal(calls.filter(c=>c.path==='/sales/15/returns'&&c.method==='POST').length,1);
   assert.equal(calls.filter(c=>c.path.endsWith('/auto')).length,1);
   assert.ok(!calls.some(c=>/confirm-refund|\/preview$|\/emit$/.test(c.path)));
   assert.ok((await page.evaluate(()=>window.notices)).some(n=>n[1]==='success'&&n[0].includes('registrada')));
   await page.reload();await page.getByLabel('Cantidad a devolver').waitFor();
   assert.equal(await page.evaluate(()=>window.calls.filter(c=>c.path.endsWith('/auto')).length),0);
   await page.close();
  }
 }finally{await browser?.close();await server.close();}
});
