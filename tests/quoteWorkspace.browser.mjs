import {test} from 'node:test';
import assert from 'node:assert/strict';
import {mkdirSync} from 'node:fs';
import {createServer} from 'vite';
import {chromium} from 'playwright';
test('cotizaciones: pestañas, aceptación manual, impresión, motivos e historial',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});
 await server.listen();let browser;mkdirSync('test-results/quote-workspace',{recursive:true});
 try{
  browser=await chromium.launch({headless:true});
  for(const viewport of [{width:1280,height:800},{width:834,height:1100},{width:390,height:700}]){
   const page=await browser.newPage({viewport});
   try{
    page.on('dialog',d=>d.accept());
    await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/quote-workspace.html');
    await page.getByRole('button',{name:'Ver',exact:true}).waitFor();
    await page.screenshot({path:'test-results/quote-workspace/list-'+viewport.width+'.png',fullPage:true});
    await page.getByRole('button',{name:'+ Nueva cotización'}).click();
    const combo=page.getByRole('combobox',{name:'Cliente registrado (obligatorio)'});
    await combo.fill('11111111-1');
    await page.getByRole('option',{name:/Cliente QA/}).waitFor();
    await combo.press('ArrowDown');
    await combo.press('Enter');
    assert.match(await combo.inputValue(),/Cliente QA/);
    assert.equal(await page.getByRole('button',{name:'Buscar cliente',exact:true}).count(),0);
    await page.getByLabel('Agregar producto').fill('EQ-QA');
    await page.getByRole('button',{name:/Equipo QA/}).click();
    await page.getByRole('button',{name:'Guardar borrador'}).waitFor();
    await page.screenshot({path:'test-results/quote-workspace/editor-'+viewport.width+'.png',fullPage:true});
    assert.equal(await page.getByRole('button',{name:'Guardar borrador'}).isEnabled(),true);
    assert.equal(await page.evaluate(()=>window.quoteWrites()),0);
    assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth),true);
    await page.getByRole('button',{name:/Volver a cotizaciones/}).click();
    await page.getByRole('button',{name:'Ver',exact:true}).click();
    const nav=page.getByRole('navigation',{name:'Secciones de cotización'});
    await nav.waitFor();
    assert.equal(await page.locator('.quote-print').isVisible(),true);
    await nav.getByRole('button',{name:'Venta y reservas'}).click();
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
    await nav.getByRole('button',{name:'Venta y reservas'}).click();
    await page.getByRole('button',{name:'Preparar venta'}).waitFor();
    await page.getByRole('button',{name:'Preparar venta'}).click();
    await page.getByRole('heading',{name:'Productos y total'}).waitFor();
    if(viewport.width>=1200){
      const left=await page.locator('.quote-sale-conditions').boundingBox(),right=await page.locator('.quote-sale-products').boundingBox();
      assert.ok(right.x>left.x+left.width-1,'Conditions and products use separate desktop columns');
      const initial=await page.locator('.quote-conversion').boundingBox();
      await page.getByRole('button',{name:'Alternar menú'}).click();
      const expanded=await page.locator('.quote-conversion').boundingBox();assert.ok(expanded.width>initial.width,'Retracting menu gives quotes more space');
      await page.getByRole('button',{name:'Alternar menú'}).click();
    }
    await page.screenshot({path:'test-results/quote-workspace/venta-'+viewport.width+'.png',fullPage:true});
    await page.getByRole('button',{name:'← Volver a cotización'}).click();
    await nav.getByRole('button',{name:'Anticipos',exact:true}).click();
    assert.equal(await page.getByRole('button',{name:'Preparar venta'}).count(),0);
    await page.getByRole('button',{name:'Gestionar anticipos'}).click();
    const amount=page.getByLabel('Monto en pesos (CLP)');
    await amount.fill('380000');
    assert.match(await page.locator('.quote-advance-amount').textContent(),/380\.000/);
    const confirm=page.getByRole('button',{name:'Confirmar movimiento'});
    assert.equal(await confirm.isDisabled(),true);
    await page.getByLabel('Número de operación (obligatorio)').fill('QA-1234');
    assert.equal(await confirm.isDisabled(),true);
    await page.getByLabel('Motivo (obligatorio)').fill('QA anticipo');
    assert.equal(await confirm.isEnabled(),true);
    await page.screenshot({path:'test-results/quote-workspace/anticipos-'+viewport.width+'.png',fullPage:true});
    await page.getByRole('button',{name:'Historial',exact:true}).click();
    await page.getByText('Sin movimientos.',{exact:true}).waitFor();
    await page.getByRole('button',{name:'Registrar movimiento'}).click();
    assert.equal(await amount.inputValue(),'380.000');
    assert.equal(await page.evaluate(()=>window.quoteWrites()),2);
    assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth),true);
   }finally{await page.close();}
  }
 }finally{await browser?.close();await server.close();}
});

test('cotización vencida: alerta, motivo, reapertura y bloqueo con anticipos',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;mkdirSync('test-results/quote-workspace',{recursive:true});
 try{
  browser=await chromium.launch({headless:true});
  for(const viewport of [{width:1280,height:800},{width:390,height:700}]){
   for(const scenario of ['expired-draft','expired-accepted','expired-blocked']){
    const page=await browser.newPage({viewport});
    try{
     page.on('dialog',d=>d.accept());
     await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/quote-workspace.html?scenario='+scenario);
     await page.locator('.quote-list-table').getByText('Vencida',{exact:true}).waitFor();
     await page.getByRole('button',{name:'Ver',exact:true}).click();
     await page.getByRole('heading',{name:'Cotización vencida',exact:true}).waitFor();
     assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth),true);
     await page.screenshot({path:'test-results/quote-workspace/'+scenario+'-'+viewport.width+'.png',fullPage:true});
     await page.getByRole('button',{name:'Envío y aceptación',exact:true}).click();
     await page.getByText('Envío bloqueado: cotización vencida.',{exact:false}).waitFor();
     assert.equal(await page.getByRole('button',{name:'Enviar cotización por correo'}).isDisabled(),true);
     assert.equal(await page.getByRole('button',{name:'Registrar envío al cliente'}).count(),0);
     if(scenario==='expired-blocked'){
      assert.equal(await page.getByRole('button',{name:'Reabrir para editar'}).count(),0);
      assert.equal(await page.evaluate(()=>window.quoteWrites()),0);
      continue;
     }
     if(scenario==='expired-accepted'){
      const reopen=page.getByRole('button',{name:'Reabrir para editar'});
      assert.equal(await reopen.isDisabled(),true);
      await page.getByLabel('Motivo de reapertura (obligatorio)').fill('Renovación solicitada');
      await reopen.click();
      await page.getByRole('button',{name:'Renovar vigencia'}).waitFor();
      assert.equal(await page.evaluate(()=>window.quoteWrites()),1);
     }
     await page.getByRole('button',{name:'Renovar vigencia'}).click();
     const date=await page.getByLabel('Válida hasta').inputValue();
     assert.notEqual(date,'2000-01-01');
     assert.match(date,/^\d{4}-\d{2}-\d{2}$/);
    }finally{await page.close();}
   }
  }
 }finally{await browser?.close();await server.close();}
});

test('cotizaciones: formularios de vendedor, seguimiento y correo en escritorio y móvil',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 try{browser=await chromium.launch({headless:true});for(const width of [1440,834,390])for(const layout of ['staff','followups','mail']){
  const page=await browser.newPage({viewport:{width,height:1000}});
  try{await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/quote-workspace.html?layout='+layout);
   await page.getByRole('heading',{name:layout==='staff'?'Nueva cotización · precio de lista':layout==='followups'?'Registrar gestión':'Enviar desde el sistema',exact:true}).waitFor();
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth),true);
   if(width>=1200&&layout==='followups'){const a=await page.locator('.quote-followup-form').boundingBox(),b=await page.locator('.quote-followup-history').boundingBox();assert.ok(b.x>a.x+a.width-1);}
   if(width>=1200&&layout==='staff'){const labels=page.locator('.quote-staff-form>label');const a=await labels.nth(0).boundingBox(),b=await labels.nth(1).boundingBox();assert.ok(b.x>a.x);}
   await page.screenshot({path:'test-results/quote-workspace/'+layout+'-'+width+'.png',fullPage:true});
  }finally{await page.close();}
 }}finally{if(browser)await browser.close();await server.close();}
});

test('agenda automática: cotizaciones y gestiones manuales independientes, filtros, páginas y detalle',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 try{browser=await chromium.launch({headless:true});for(const width of [1440,390]){
  const page=await browser.newPage({viewport:{width,height:900}});
  try{
   await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/quote-workspace.html');
   await page.getByRole('button',{name:'Agenda comercial',exact:true}).click();
   const automatic=page.locator('.quote-agenda-reminders');
   await automatic.getByText('#41',{exact:true}).waitFor();
   assert.equal(await automatic.locator('tbody tr').count(),3);
   await page.getByText('Sin gestiones manuales para este filtro.',{exact:false}).waitFor();
   await automatic.getByRole('button',{name:'Siguiente cotizaciones'}).click();
   await automatic.getByText('#44',{exact:true}).waitFor();
   await automatic.getByRole('button',{name:'Anterior cotizaciones'}).click();
   await automatic.getByText('#41',{exact:true}).waitFor();
   await automatic.getByLabel('Estado de cotización').selectOption('soon');
   await automatic.getByText('#42',{exact:true}).waitFor();
   assert.equal(await automatic.locator('tbody tr').count(),1);
   await page.locator('.quote-followup-history').getByLabel('Estado').selectOption('overdue');
   await page.getByText('Sin gestiones manuales para este filtro.',{exact:false}).waitFor();
   assert.equal(await automatic.getByLabel('Estado de cotización').inputValue(),'soon');
   await automatic.getByLabel('Estado de cotización').selectOption('expired');
   await automatic.getByText('#41',{exact:true}).waitFor();
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth),true);
   await page.screenshot({path:'test-results/quote-workspace/agenda-'+width+'.png',fullPage:true});
   await automatic.getByRole('button',{name:'Ver cotización'}).click();
   await page.getByRole('heading',{name:'Cotización #41',exact:true,level:2}).waitFor();
   assert.equal(await page.evaluate(()=>window.quoteWrites()),0);
  }finally{await page.close();}
 }}finally{await browser?.close();await server.close();}
});
