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


test('return requester has no commercial effects; trusted approver reviews and executes once',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 try{
  browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_EXECUTABLE?{executablePath:process.env.CHROMIUM_EXECUTABLE}:{})});
  const url='http://127.0.0.1:'+server.httpServer.address().port+'/tests/development-return.html';
  const requester=await browser.newPage();requester.on('dialog',d=>d.accept());
  await requester.goto(url+'?role=requester');await requester.getByLabel('Cantidad a devolver').fill('1');await requester.getByLabel('Motivo y observaciones').fill('QA request received product');await requester.locator('input[type=checkbox]').first().check();await requester.getByRole('button',{name:'Registrar devolución',exact:true}).click();
  await requester.getByRole('heading',{name:'Solicitudes y aprobaciones'}).waitFor();
  const calls=await requester.evaluate(()=>window.calls);
  assert.equal(calls.filter(c=>c.path==='/sales/15/return-requests'&&c.method==='POST').length,1);
  assert.equal(calls.filter(c=>c.path==='/sales/15/returns'&&c.method==='POST').length,0);
  assert.equal(calls.filter(c=>c.path.endsWith('/auto')||c.path.includes('confirm-refund')).length,0);
  assert.equal(await requester.getByRole('button',{name:'Aprobar',exact:true}).count(),0);await requester.close();
  const approver=await browser.newPage();approver.on('dialog',d=>d.type()==='prompt'?d.accept('QA reviewed physical products'):d.accept());
  await approver.goto(url+'?role=approver');await approver.getByRole('button',{name:'Solicitudes y aprobaciones',exact:true}).click();
  const approve=approver.getByRole('button',{name:'Aprobar',exact:true});await approve.waitFor();assert.equal(await approve.isDisabled(),true);
  await approver.getByRole('button',{name:'Revisar productos y saldo'}).click();await approve.click();
  await approver.getByRole('button',{name:'Ejecutar operación aprobada'}).click();
  await approver.waitForFunction(()=>window.calls.some(c=>c.path.endsWith('/auto')));
  const executed=await approver.evaluate(()=>window.calls);
  assert.equal(executed.filter(c=>c.path==='/returns/requests/4/decision').length,1);
  assert.equal(executed.filter(c=>c.path==='/sales/15/returns'&&c.method==='POST').length,1);
  assert.equal(executed.filter(c=>c.path.endsWith('/auto')).length,1);
  assert.ok(!executed.some(c=>c.path.includes('confirm-refund')));await approver.close();
 }finally{await browser?.close();await server.close();}
});
