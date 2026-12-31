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
   assert.equal(await automatic.locator('tbody tr').count(),4);
   const accepted=automatic.locator('tbody tr').filter({hasText:'#41'});
   await accepted.getByText('Aceptada',{exact:true}).waitFor();
   await accepted.getByText('Vencida',{exact:true}).waitFor();
   await automatic.getByLabel('Estado de cotización').selectOption('rejected');
   await automatic.getByText('Motivo: Precio fuera de presupuesto').waitFor();
   assert.equal(await automatic.locator('tbody tr').count(),1);
   await automatic.getByLabel('Estado de cotización').selectOption('all');
   await automatic.getByText('#41',{exact:true}).waitFor();
   await page.getByText('Sin gestiones para este filtro.',{exact:false}).waitFor();
   await automatic.getByRole('button',{name:'Siguiente cotizaciones'}).click();
   await automatic.getByText('#44',{exact:true}).waitFor();
   await automatic.getByRole('button',{name:'Anterior cotizaciones'}).click();
   await automatic.getByText('#41',{exact:true}).waitFor();
   await automatic.getByLabel('Estado de cotización').selectOption('soon');
   await automatic.getByText('#42',{exact:true}).waitFor();
   assert.equal(await automatic.locator('tbody tr').count(),1);
   await page.locator('.quote-followup-history').getByLabel('Estado').selectOption('overdue');
   await page.getByText('Sin gestiones para este filtro.',{exact:false}).waitFor();
   assert.equal(await automatic.getByLabel('Estado de cotización').inputValue(),'soon');
   await automatic.getByLabel('Estado de cotización').selectOption('expired');
   await automatic.getByText('#41',{exact:true}).waitFor();
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth),true);
   await page.screenshot({path:'test-results/quote-workspace/agenda-'+width+'.png',fullPage:true});
   await automatic.getByRole('button',{name:'Ver cotización'}).click();
   await page.getByRole('heading',{name:'Cotización #41',exact:true,level:2}).waitFor();
   await page.getByRole('button',{name:'← Volver a agenda comercial',exact:true}).click();
   await page.getByRole('heading',{name:'Agenda comercial',exact:true}).waitFor();
   assert.equal(await page.evaluate(()=>window.quoteWrites()),0);
   await automatic.getByLabel('Estado de cotización').selectOption('rejected');
   await automatic.getByRole('button',{name:'Registrar gestión'}).click();
   await page.getByText('Cliente: Cliente QA · Cotización #45',{exact:true}).waitFor();
   await page.getByLabel('Acción a realizar').fill('Llamar por propuesta alternativa');
   await page.getByRole('button',{name:'Guardar gestión'}).click();
   await automatic.getByText('Llamar por propuesta alternativa',{exact:true}).waitFor();
   assert.equal(await page.evaluate(()=>window.quoteWrites()),1);
  }finally{await page.close();}
 }}finally{await browser?.close();await server.close();}
});

test('agenda comercial: menú real administrativo, acceso móvil y retorno al detalle',async()=>{
 mkdirSync('test-results/quote-workspace',{recursive:true});
 const plugin={name:'qa-identity-components',enforce:'pre',transform(code,id){if(id.endsWith('/src/main.jsx?qa-identity'))return code.replace(/if \(import.meta.env.DEV\) installOneSignalDevVerification\(\);/,'').replace(/if \(typeof navigator[^]*?\n}\n\nconst menu/,'const menu').replace(/^createRoot\(document.getElementById\('root'\)\).*$/m,'export {App,UsersPanel};');}};
 const server=await createServer({plugins:[plugin],define:{'import.meta.env.VITE_API_BASE_URL':JSON.stringify('/qa-api')},server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 try{browser=await chromium.launch({headless:true});
 for(const width of [1440,390])for(const role of ['admin','cashier','custom']){
  const user={id:11,business_id:1,business_name:'Empresa QA',email:'qa@example.invalid',full_name:'Usuario QA',role:role==='admin'?'admin':'cashier',...(role==='custom'?{custom_role:{id:1,name:'Encargado'},permissions:['inventory.view']}: {})};
  const page=await browser.newPage({viewport:{width,height:900}});page.setDefaultTimeout(10000);
  const quote={id:41,client_id:1,customer_name:'Cliente QA',customer_rut:'11111111-1',total_clp:380000,status:'sent',revision:1,created_at:'2026-12-20 12:00:00',valid_until:'2000-01-01'};
  const errors=[];let agendaReads=0,quoteWrites=0,alertReads=0,mineReads=0;page.on('pageerror',e=>errors.push(e.message));
  try{
   await page.addInitScript(u=>{sessionStorage.setItem('tito_token','qa-session');sessionStorage.setItem('tito_user',JSON.stringify(u));},user);
   await page.route('**/*',async route=>{
    const url=new URL(route.request().url());if(url.hostname!=='127.0.0.1')return route.abort();
    if(!url.pathname.startsWith('/qa-api/'))return route.continue();
    const path=url.pathname.slice('/qa-api'.length);
    if(path.startsWith('/quotes')&&route.request().method()!=='GET')quoteWrites++;
    if(path==='/me')return route.fulfill({json:{user}});
    if(path==='/quotes/agenda-alerts'){alertReads++;return route.fulfill({json:{today:'2026-12-24',today_count:2,overdue_count:1}});}
    if(path==='/quotes/agenda'){agendaReads++;return route.fulfill({json:{rows:[{...quote,reason:'expired'}],more:false,today:'2026-12-24'}});}
    if(path==='/quotes/followups'){if(url.searchParams.get('mine')==='1'&&url.searchParams.get('filter')==='attention')mineReads++;return route.fulfill({json:{rows:[],assignees:[],actor_id:11,today:'2026-12-24',more:false}});}
    if(path==='/quotes/41')return route.fulfill({json:{quote,items:[],events:[],advances:{received_clp:0,refunded_clp:0,applied_clp:0,available_clp:0,movements:[]},dispatches:[]}});
    if(path==='/quotes')return route.fulfill({json:{quotes:[quote]}});
    if(path==='/account/sales-location')return route.fulfill({json:{warehouse_id:1,locations:[{id:1,name:'Bodega QA'}]}});
    if(path==='/currency/settings')return route.fulfill({json:{quote_commercial_enabled:false,settings:{default_unit:'CLP'}}});
    return route.fulfill({json:{products:[],sales:[],requests:[],alerts:[],accounts:[],ready:true,users:[],warehouses:[],enabled:false,session:null}});
   });
   await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/user-identity.html');
   await page.getByRole('group',{name:'Usuario conectado'}).waitFor();
   if(role==='custom'){assert.equal(await page.getByRole('button',{name:'Agenda comercial',exact:true}).count(),0);assert.equal(agendaReads,0);assert.equal(alertReads,0);continue;}
   if(width===390)await page.locator('.bottom-nav').getByRole('button',{name:/Más/}).click();
   const navigation=width===390?page.locator('.more-page'):page.getByRole('navigation',{name:'Menú principal'});
   const entry=navigation.getByRole('button',{name:/Agenda comercial/});
   if(role!=='admin'){assert.equal(await entry.count(),0);assert.equal(agendaReads,0);assert.equal(alertReads,0);continue;}
   await page.locator('.session-alert-badge').waitFor();
   await page.locator('.session-menu-trigger').click();
   await Promise.all([page.waitForResponse(r=>r.url().includes('/quotes/followups?')&&r.url().includes('mine=1')&&r.url().includes('filter=attention')),page.getByRole('button',{name:'Alertas de agenda comercial: 2 para hoy, 1 atrasadas'}).click()]);
   await page.getByRole('heading',{name:'Agenda comercial',exact:true}).waitFor();
   assert.equal(await page.locator('.quote-followup-history').getByLabel('Responsable').inputValue(),'mine');
   assert.equal(await page.locator('.quote-followup-history').getByLabel('Estado').inputValue(),'attention');
   await page.waitForFunction(()=>document.querySelector('.quote-followup-history select')!==null);
   assert.ok(alertReads>=1);assert.ok(mineReads>=1);
   await page.locator('.quote-agenda-reminders').getByRole('button',{name:'Ver cotización'}).click();
   await page.getByRole('heading',{name:'Cotización #41',exact:true,level:2}).waitFor();
   await page.getByRole('button',{name:'← Volver a agenda comercial',exact:true}).click();
   await page.getByRole('heading',{name:'Agenda comercial',exact:true}).waitFor();
   await page.getByRole('button',{name:'← Volver a cotizaciones',exact:true}).click();
   await page.getByRole('heading',{name:'Cotizaciones',exact:true,level:2}).waitFor();
   await page.locator('.quote-module').getByRole('button',{name:'Agenda comercial',exact:true}).click();
   await page.getByRole('heading',{name:'Agenda comercial',exact:true}).waitFor();
   assert.ok(agendaReads>=2);assert.equal(quoteWrites,0);assert.deepEqual(errors,[]);
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
   await page.screenshot({path:'test-results/quote-workspace/agenda-menu-'+width+'.png',fullPage:true});
  }finally{await page.close();}
 }
 }finally{await browser?.close();await server.close();}
});

test('agenda manual: nueva tarea sin cotización, reprogramar y cerrar en escritorio y móvil',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 try{browser=await chromium.launch({headless:true});for(const width of [1440,390]){
  const page=await browser.newPage({viewport:{width,height:900}});
  try{
   await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/quote-workspace.html');
   await page.getByRole('button',{name:'Agenda comercial',exact:true}).click();
   await page.getByRole('button',{name:'+ Nueva gestión',exact:true}).click();
   await page.getByRole('combobox',{name:'Cliente registrado (obligatorio)'}).fill('Cliente QA');
   await page.getByRole('option',{name:/Cliente QA/}).click();
   await page.getByLabel('Tipo',{exact:true}).selectOption('task');
   await page.getByLabel('Fecha de próxima acción').fill('2026-12-24');
   await page.getByLabel('Hora (opcional, Chile)').fill('10:30');
   await page.getByLabel('Acción a realizar').fill('Llamar a cliente QA');
   await page.screenshot({path:'test-results/quote-workspace/manual-form-'+width+'.png',fullPage:true});
   await page.getByRole('button',{name:'Guardar gestión'}).click();
   await page.getByText('Llamar a cliente QA',{exact:true}).waitFor();
   await page.getByRole('button',{name:'Editar / reprogramar'}).click();
   await page.getByLabel('Acción a realizar').fill('Reprogramar llamada QA');
   await page.getByRole('button',{name:'Guardar cambios'}).click();
   await page.getByText('Reprogramar llamada QA',{exact:true}).waitFor();
   await page.getByRole('button',{name:'Cerrar acción'}).click();
   await page.getByLabel('Resultado o motivo').fill('Cliente contactado');
   await page.getByRole('button',{name:'Confirmar cierre'}).click();
   await page.getByText(/Resultado: Cliente contactado/).waitFor();
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth),true);
   await page.screenshot({path:'test-results/quote-workspace/manual-closed-'+width+'.png',fullPage:true});
   assert.equal(await page.evaluate(()=>window.quoteWrites()),3);
  }finally{await page.close();}
 }}finally{await browser?.close();await server.close();}
});


test('correo: destinatario vigente, campo vacío, edición y reintentos seguros',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();
 let browser;
 try{
  browser=await chromium.launch({headless:true});
  for(const mode of ['blank','validation','uncertain']){
   const page=await browser.newPage({viewport:{width:mode==='blank'?390:1280,height:800}});
   try{
    page.on('dialog',d=>d.accept());
    await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/quote-workspace.html?layout=mail&mailMode='+mode);
    const email=page.getByLabel('Correo del destinatario');
    const send=page.getByRole('button',{name:'Enviar cotización por correo'});
    await email.waitFor();
    assert.equal(await email.inputValue(),mode==='blank'?'':'vigente@example.invalid');
    if(mode==='blank')assert.equal(await send.isDisabled(),true);
    await email.fill('invalid');
    assert.equal(await send.isDisabled(),true);
    await email.fill('alternativo@example.invalid');
    assert.equal(await send.isEnabled(),true);
    await send.click();
    if(mode==='validation'){
     await page.getByRole('alert').waitFor();
     await email.fill('corregido@example.invalid');
     await send.click();
    }else if(mode==='uncertain'){
     await page.getByRole('alert').waitFor();
     assert.equal(await email.isDisabled(),true);
     await send.click();
    }
    await page.getByRole('heading',{name:'Historial de correo'}).waitFor();
    const bodies=await page.evaluate(()=>window.mailRequests());
    assert.equal(bodies[0].recipient,'alternativo@example.invalid');
    if(mode==='validation'){assert.equal(bodies[1].recipient,'corregido@example.invalid');assert.notEqual(bodies[0].request_id,bodies[1].request_id);}
    if(mode==='uncertain')assert.deepEqual(bodies[0],bodies[1]);
    assert.equal(await send.isDisabled(),true);
    assert.match(await page.locator('.quote-mail-form').innerText(),mode==='validation'?/corregido@example.invalid/:/alternativo@example.invalid/);
   }finally{await page.close();}
  }
 }finally{await browser?.close();await server.close();}
});


test('PR148: correo compartido entre detalle y envío, diseño adaptativo y permisos',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});
 await server.listen();let browser;mkdirSync('test-results/quote-workspace',{recursive:true});
 const url='http://127.0.0.1:'+server.httpServer.address().port+'/tests/quote-workspace.html';
 try{
  browser=await chromium.launch({headless:true});
  for(const width of [1440,834,390]){
   const page=await browser.newPage({viewport:{width,height:900}});
   try{
    page.on('dialog',d=>d.accept());
    await page.goto(url+'?mailMode=integrated'+(width===834?'-delayed':''));
    await page.getByRole('button',{name:'Ver',exact:true}).click();
    const nav=page.getByRole('navigation',{name:'Secciones de cotización'});
    const documentTab=nav.getByRole('button',{name:'Detalle',exact:true});
    const workflowTab=nav.getByRole('button',{name:'Envío y aceptación'});
    const email=page.getByLabel('Correo del destinatario');
    await email.waitFor();
    assert.equal(await email.inputValue(),'vigente@example.invalid');
    assert.equal(await page.locator('.quote-mail-form').count(),1);
    assert.equal(await page.locator('.quote-print').isVisible(),true);
    await email.fill('alternativo@example.invalid');
    await page.screenshot({path:'test-results/quote-workspace/148-detalle-'+width+'.png',fullPage:true});
    await workflowTab.click();
    assert.equal(await email.inputValue(),'alternativo@example.invalid');
    assert.equal(await page.locator('.quote-mail-form').count(),1);
    assert.equal(await page.locator('.quote-print').isVisible(),false);
    const sharing=page.locator('.quote-workflow-actions>section').first();
    const manual=page.locator('.quote-workflow-actions>section').last();
    const [a,b]=await Promise.all([sharing.boundingBox(),manual.boundingBox()]);
    if(width>=1000)assert.ok(b.x>=a.x+a.width-1,'acciones en columnas');
    else assert.ok(b.y>=a.y+a.height-1,'acciones apiladas');
    await page.screenshot({path:'test-results/quote-workspace/148-envio-'+width+'.png',fullPage:true});
    assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth),true);
    await page.emulateMedia({media:'print'});
    assert.equal(await page.locator('.quote-direct-mail').isVisible(),false);
    assert.equal(await page.locator('.quote-print-view').evaluate(el=>getComputedStyle(el).display),'block');
    await page.emulateMedia({media:'screen'});
    await nav.getByRole('button',{name:'Historial',exact:true}).click();
    assert.equal(await page.locator('.quote-direct-mail').isVisible(),false);
    await documentTab.click();
    assert.equal(await email.inputValue(),'alternativo@example.invalid');
    assert.equal(await page.evaluate(()=>window.mailReads()),1);
    assert.equal(await page.evaluate(()=>window.mailRequests().length),0);
    if(width===1440)await workflowTab.click();
    await page.getByRole('button',{name:'Enviar cotización por correo'}).click();
    if(width===834){
     await page.waitForFunction(()=>window.mailRequests().length===1);
     await workflowTab.click();
     await page.evaluate(()=>window.releaseMail());
    }
    await page.getByRole('heading',{name:'Historial de correo'}).waitFor();
    await page.locator('.quote-detail-kpis').getByText('Enviada',{exact:true}).waitFor();
    const expectedTab=width===390?documentTab:workflowTab;
    assert.equal(await expectedTab.getAttribute('aria-current'),'page');
    assert.equal(await page.locator('.quote-mail-form').count(),1);
    assert.equal(await page.getByRole('button',{name:'Enviar cotización por correo'}).isDisabled(),true);
    const bodies=await page.evaluate(()=>window.mailRequests());
    assert.equal(bodies.length,1);assert.equal(bodies[0].recipient,'alternativo@example.invalid');
    assert.equal(await page.evaluate(()=>window.quoteWrites()),0,'no registros manuales');
   }finally{await page.close();}
  }
  const staff=await browser.newPage({viewport:{width:1280,height:800}});
  try{
   await staff.goto(url+'?layout=staff-detail&mailMode=integrated');
   await staff.getByRole('button',{name:'Ver',exact:true}).click();
   await staff.getByRole('navigation',{name:'Secciones de cotización'}).waitFor();
   assert.equal(await staff.locator('.quote-mail-form').count(),0);
   assert.equal(await staff.getByRole('button',{name:'Envío y aceptación'}).count(),0);
   assert.equal(await staff.evaluate(()=>window.mailReads()),0);
  }finally{await staff.close();}
 }finally{await browser?.close();await server.close();}
});


test('edición directa de cotización: borrador, aceptación, cancelación y bloqueos',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 try{
  browser=await chromium.launch({headless:true});
  for(const viewport of [{width:1280,height:800},{width:390,height:700}]){
   for(const scenario of ['expired-draft','expired-accepted','expired-blocked','edit-sent','edit-accepted','edit-rejected','edit-conflict']){
    const page=await browser.newPage({viewport});
    try{
     await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/quote-workspace.html?scenario='+scenario);
     const table=page.locator('.quote-list-table');
     await table.getByRole('button',{name:'Editar cotización',exact:true}).waitFor();
     await table.getByRole('button',{name:'Editar cotización',exact:true}).click();
     if(scenario==='expired-blocked'){
      await page.getByRole('heading',{name:'Cotización vencida',exact:true}).waitFor();
      assert.equal(await page.getByRole('dialog').count(),0);
      assert.equal(await page.getByRole('button',{name:'Editar cotización',exact:true}).count(),0);
      assert.equal(await page.evaluate(()=>window.quoteWrites()),0);
      continue;
     }
     if(scenario!=='expired-draft'){
      const modal=page.getByRole('dialog');
      await modal.waitFor();
      assert.match(await modal.textContent(),/deberá enviarse nuevamente al cliente para su aprobación/);
      const submit=modal.getByRole('button',{name:'Reabrir y editar'});
      assert.equal(await submit.isDisabled(),true);
      await modal.getByLabel('Motivo de reapertura (obligatorio)').fill('  a  ');
      assert.equal(await submit.isDisabled(),true);
      await modal.getByRole('button',{name:'Cancelar'}).click();
      assert.equal(await modal.count(),0);
      assert.equal(await page.evaluate(()=>window.quoteWrites()),0);
      await page.getByRole('button',{name:'Editar cotización',exact:true}).click();
      await modal.getByLabel('Motivo de reapertura (obligatorio)').fill('Corrección solicitada por cliente');
      assert.equal(await submit.isEnabled(),true);
      await submit.click();
      if(scenario==='edit-conflict'){
       await page.getByRole('heading',{name:'Cotización #41',level:2,exact:true}).waitFor();
       await modal.waitFor({state:'detached'});
       assert.equal(await page.evaluate(()=>window.quoteWrites()),0);
       assert.equal(await page.getByRole('heading',{name:'Editar borrador #41'}).count(),0);
       continue;
      }
      assert.deepEqual(await page.evaluate(()=>window.quoteStatusRequests().map(({status,note,revision})=>({status,note,revision}))),[{status:'draft',note:'Corrección solicitada por cliente',revision:1}]);
     }
     await page.getByRole('heading',{name:'Editar borrador #41'}).waitFor();
     assert.equal(await page.getByLabel('Cantidad (unidad)').inputValue(),'1');
     assert.equal(await page.evaluate(()=>window.quoteWrites()),scenario==='expired-draft'?0:1);
     assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth),true);
    }finally{await page.close();}
   }
  }
  const staff=await browser.newPage();
  try{
   await staff.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/quote-workspace.html?layout=staff-detail');
   await staff.getByRole('button',{name:'Ver',exact:true}).waitFor();
   assert.equal(await staff.getByRole('button',{name:'Editar cotización',exact:true}).count(),0);
   await staff.getByRole('button',{name:'Ver',exact:true}).click();
   await staff.getByRole('heading',{name:'Cotización #41',level:2,exact:true}).waitFor();
   assert.equal(await staff.getByRole('button',{name:'Editar cotización',exact:true}).count(),0);
   assert.equal(await staff.evaluate(()=>window.quoteWrites()),0);
  }finally{await staff.close();}
 }finally{await browser?.close();await server.close();}
});
