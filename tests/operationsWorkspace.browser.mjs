import {test} from 'node:test';
import assert from 'node:assert/strict';
import {mkdirSync,writeFileSync,readFileSync} from 'node:fs';
import {createServer} from 'vite';
import {chromium} from 'playwright';
const sizes=[{width:1920,height:1080},{width:1366,height:768},{width:390,height:844}];
const modules=['cashierHome','service','dte','returns','creditNote','cash','cashRectify','cashRectifyCashier','drawers','inventory','receipts','pos','sales','clients','cheques','transfers','roles','users'];
// Expose existing components only in Vite's fixture request. Production source/build is untouched.
const qaComponents={name:'qa-existing-components',enforce:'pre',transform(code,id){if(id.endsWith('/src/main.jsx?qa-components'))return code.replace(/if \(import.meta.env.DEV\) installOneSignalDevVerification\(\);/,'').replace(/if \(typeof navigator[^]*?\n}\n\nconst menu/,'const menu').replace(/^createRoot\(document.getElementById\('root'\)\).*$/m,'export {Inventory,SalesPanel,SellPanel,UsersPanel};');}};
for(const module of modules)test('auditoría visual: '+module,async()=>{
 const server=await createServer({plugins:[qaComponents],server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 const dir='test-results/operations-workspace';mkdirSync(dir,{recursive:true});const report=[];
 try{browser=await chromium.launch({headless:true});
 for(const viewport of sizes)for(const collapsed of [false,true]){
  const page=await browser.newPage({viewport});page.setDefaultTimeout(10000);const errors=[];page.on('pageerror',e=>errors.push(e.message));
  await page.route('**/*',route=>new URL(route.request().url()).hostname==='127.0.0.1'?route.continue():route.abort());
  try{
   await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/operations-workspace.html?module='+module+'&collapsed='+(collapsed?'1':'0'));
   await page.locator('.main-content h2,.main-content h3').first().waitFor();await page.waitForTimeout(400);
   const snapshot=async(screen)=>{
    await page.waitForFunction(()=>typeof window.qaState==='function');const state=await page.evaluate(()=>window.qaState());
    assert.deepEqual(errors,[],module);assert.deepEqual(state.unexpected,[],module);assert.deepEqual(state.notices,[],module);
    const metrics=await page.evaluate(()=>({overflow:document.documentElement.scrollWidth>innerWidth,mainWidth:document.querySelector('main').clientWidth,forms:[...document.querySelectorAll('main form')].map(e=>({width:Math.round(e.getBoundingClientRect().width),columns:getComputedStyle(e).gridTemplateColumns})),oversizedControls:[...document.querySelectorAll('main input[type=checkbox]')].filter(e=>e.getBoundingClientRect().width>30).length}));
    report.push({module,screen,viewport,collapsed,...metrics});
    assert.equal(metrics.overflow,false,module+' '+screen+' no desborda');assert.equal(metrics.oversizedControls,0,module+' controles proporcionados');
    await page.evaluate(()=>scrollTo(0,0));
    await page.screenshot({path:`${dir}/${module}-${screen}-${viewport.width}-${collapsed?'collapsed':'expanded'}.png`,fullPage:true});
   };
   await snapshot('initial');
   if(module==='cashierHome'){
    await page.getByText('Caja QA',{exact:true}).waitFor();
    for(const label of ['Mi caja','Mis ventas hoy','Mis devoluciones','Abierta','12','2'])assert.equal(await page.locator('.cashier-home').getByText(label,{exact:true}).count(),1);
    for(const label of ['Valor de inventario','Productos listados','Stock bajo (≤5)','Efectivo esperado'])assert.equal(await page.locator('.cashier-home').getByText(label,{exact:true}).count(),0);
    await page.getByRole('button',{name:'Actualizar resumen'}).click();
    await page.getByText('Caja QA',{exact:true}).waitFor();
    assert.ok((await page.evaluate(()=>window.qaState().calls)).filter(x=>x.path==='/reports/cashier-home').length>=2);
    await snapshot('refreshed');
   }
   if(module==='service'){
    await page.getByRole('button',{name:'Ver',exact:true}).click();await page.getByRole('heading',{name:'Registrar avance'}).waitFor();await snapshot('detail');
    if(viewport.width>=1000){const a=await page.getByRole('combobox',{name:/^Estado/}).boundingBox(),b=await page.getByRole('combobox',{name:/^Custodia/}).boundingBox();assert.ok(b.x>a.x+a.width-1);}
    await page.getByRole('combobox',{name:/^Estado/}).selectOption('closed');await page.getByLabel('Resultado del cierre').selectOption('repaired');await snapshot('repair');
   }
   if(module==='dte'){
    await page.getByText('Administración y configuración tributaria',{exact:true}).click();await page.getByRole('button',{name:'Configuración tributaria',exact:true}).click();await page.getByLabel(/Giro/).waitFor();await snapshot('config');if(viewport.width>=1000){const a=await page.getByLabel('Giro emisor').boundingBox(),b=await page.getByLabel('Código actividad SII').boundingBox();assert.ok(b.x>a.x+a.width-1);}
   }
   if(module==='inventory'){await page.getByRole('combobox',{name:'Filtrar stock por ubicación'}).selectOption('1');await snapshot('location');await page.getByRole('button',{name:'Gestionar producto',exact:true}).click();await page.getByRole('heading',{name:'Editar producto',exact:true}).waitFor();await snapshot('edit-page');await page.getByRole('button',{name:'← Volver a inventario',exact:true}).click();assert.equal(await page.getByRole('combobox',{name:'Filtrar stock por ubicación'}).evaluate(e=>e.value),'1');}
   if(module==='cash'){await page.getByRole('button',{name:'Cerrar y cuadrar caja',exact:true}).first().click();await page.getByRole('heading',{name:'Arqueo y cierre definitivo',exact:true}).waitFor();await snapshot('close');if(viewport.width>=1000){const a=await page.locator('.cash-count-group').nth(0).boundingBox(),b=await page.locator('.cash-count-group').nth(1).boundingBox();assert.ok(b.x>a.x+a.width-1);}assert.equal(await page.getByText('Efectivo esperado',{exact:true}).count(),0);}
   if(module==='cashRectify'||module==='cashRectifyCashier'){
    if(module==='cashRectify'){
      await page.getByLabel('Bodega',{exact:true}).selectOption('2');
      await page.getByText('No hay turnos en este listado.',{exact:true}).waitFor();
      await page.getByRole('button',{name:'Limpiar filtros'}).click();
      await page.getByLabel('Desde',{exact:true}).fill('2026-12-01');
      await page.getByLabel('Hasta',{exact:true}).fill('2026-12-31');
      await page.getByLabel('Cajero',{exact:true}).selectOption('2');
      await page.getByRole('button',{name:'Ver',exact:true}).waitFor();
      const requests=(await page.evaluate(()=>window.qaState().calls)).map(x=>x.path);
      assert.ok(requests.some(p=>p.includes('from=2026-12-01')&&p.includes('to=2026-12-31')&&p.includes('cashier_id=2')));
      const closureTable=page.locator('.cash-closures-table');
      await closureTable.waitFor({state:'visible'});
      assert.equal(await closureTable.locator('tbody tr').count(),1);
      assert.deepEqual(await closureTable.locator('thead th').allTextContents(),['Caja / turno','Fecha de cierre','Bodega','Cajero','Esperado','Contado','Resultado','Acción']);
      assert.equal(await closureTable.locator('td[data-label="Esperado"]').innerText(),'$100.000');
      assert.equal(await closureTable.locator('td[data-label="Contado"]').innerText(),'$95.000');
      assert.equal(await closureTable.locator('.cash-closure-result').innerText(),'Faltante: $5.000');
      assert.equal(await closureTable.locator('tbody tr').evaluate(e=>getComputedStyle(e).display),viewport.width<=760?'block':'table-row');
      await snapshot('filters');
    }else assert.equal(await page.getByLabel('Bodega',{exact:true}).count(),0);
    await page.getByRole('button',{name:'Ver',exact:true}).click();
    await page.getByRole('heading',{name:'Rendición del turno #3',exact:true}).waitFor();
    if(module==='cashRectify'){
      await page.getByRole('button',{name:'Rectificar cierre',exact:true}).click();
      const dialog=page.getByRole('dialog',{name:'Rectificar cierre de caja'});
      await dialog.waitFor();
      await dialog.getByLabel('Efectivo recontado (CLP)').fill('102000');
      await dialog.getByLabel('Motivo de la rectificación').fill('QA recuento físico');
      await dialog.getByText('Sobrante: $2.000',{exact:true}).waitFor();
      assert.equal(await dialog.getByRole('button',{name:'Registrar rectificación'}).isDisabled(),true);
      await dialog.getByRole('checkbox').check();
      assert.equal(await dialog.getByRole('button',{name:'Registrar rectificación'}).isEnabled(),true);
      await snapshot('rectify');
      await dialog.getByRole('button',{name:'Cerrar ventana'}).click();
    }else{
      assert.equal(await page.getByRole('button',{name:'Rectificar cierre'}).count(),0);
      assert.equal(await page.getByText('Faltante: $5.000',{exact:true}).count(),0);
      await snapshot('blind-close');
    }
   }
   if(module==='receipts'){await page.getByLabel('Buscar producto',{exact:true}).fill('QA-001');await page.locator('.receipt-search-item').first().click();await snapshot('product');await page.getByRole('button',{name:'Historial de recepciones',exact:true}).click();await snapshot('history');}
   if(module==='pos'){await page.getByPlaceholder('Buscar o escanear código…').fill('QA-001');await page.locator('.product-tile').first().click();await snapshot('cart');}
   if(module==='sales'){await page.getByRole('button',{name:'Ver',exact:true}).click();await page.getByRole('dialog',{name:/^Venta #41/}).waitFor();await snapshot('detail');}
   if(module==='clients'){await page.getByRole('button',{name:/Nuevo cliente/}).click();await page.getByRole('heading',{name:'Nuevo cliente',exact:true}).waitFor();await snapshot('new');}
   if(module==='roles'){await page.getByRole('button',{name:'+ Nuevo rol',exact:true}).click();await page.getByRole('heading',{name:'Nuevo rol',exact:true}).waitFor();await snapshot('new');}
   assert.equal((await page.evaluate(()=>window.qaState().calls)).filter(c=>c.method!=='GET').length,0,module+' sin escrituras');
  }catch(e){console.error(module,errors);throw e;}finally{await page.close();}
 }
 }finally{writeFileSync(dir+'/layout-report-'+module+'.json',JSON.stringify(report,null,2));await browser?.close();await server.close();}
});
