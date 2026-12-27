import {test} from 'node:test';
import assert from 'node:assert/strict';
import {mkdirSync} from 'node:fs';
import {createServer} from 'vite';
import {chromium} from 'playwright';

const tabs=[
 ['Cuentas por cobrar','receivables'],['Movimientos de crédito','credit_movements'],
 ['Cotizaciones','quotes'],['Ventas','sales'],['Reservas','reservations'],['Seguimiento','followups'],['Productos adquiridos','products'],['Números de serie','series'],
 ['Garantías','warranties'],['Garantías de sustitutos','replacement_coverages'],['Cambios gratuitos','free_exchanges'],['Cambios y reemplazos','replacements'],['Garantías de reparación','repair_warranties'],['Servicio técnico','service'],['Devoluciones','returns'],['Evaluaciones de posventa','assessments']
];
test('historial comercial: 16 rutas visibles, cuenta, paginación y recuperación en PC/móvil',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 mkdirSync('test-results/client-history',{recursive:true});
 try{browser=await chromium.launch({headless:true});
 for(const width of [1440,390]){
  const page=await browser.newPage({viewport:{width,height:900}});
  await page.route('**/*',r=>new URL(r.request().url()).hostname==='127.0.0.1'?r.continue():r.abort());
  try{
   await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/client-history.html');
   let history=page.getByRole('region',{name:'Detalle del historial comercial'}),nav=history.getByRole('navigation',{name:'Historial del cliente'});
   await history.getByRole('button',{name:'Ver cuenta y cuotas'}).waitFor();
   await page.getByRole('region',{name:'Resumen comercial'}).getByText('Situación de crédito actual').waitFor();
   assert.equal(await nav.getByRole('button').count(),16);
   assert.equal(await nav.getByRole('button',{name:'Cuentas por cobrar',exact:true}).getAttribute('aria-current'),'page');
   assert.equal(await page.evaluate(()=>document.querySelector('.client-history-workspace>section').getAttribute('aria-label')),'Detalle del historial comercial');
   const groups=await nav.locator('.client-history-group').evaluateAll(els=>els.map(el=>({x:el.offsetLeft,y:el.offsetTop,w:el.clientWidth,scroll:el.scrollWidth})));
   assert.equal(groups.length,3);assert(groups.every(g=>g.scroll<=g.w+1));
   if(width===1440)assert(new Set(groups.map(g=>g.x)).size===3);else assert(new Set(groups.map(g=>g.y)).size===3);
   await page.screenshot({path:'test-results/client-history/'+width+'.png',fullPage:true});
   await history.getByRole('button',{name:'Siguiente',exact:true}).click();
   await history.getByText('Página 2 · hasta 25 registros').waitFor();
   await history.getByText('No hay registros vinculados en esta página.').waitFor();
   await history.getByRole('button',{name:'Anterior',exact:true}).click();
   await history.getByRole('button',{name:'Ver cuenta y cuotas'}).click();
   await page.getByRole('heading',{name:'Cuenta por cobrar #301'}).waitFor();
   await page.getByRole('heading',{name:'Registrar abono recibido'}).waitFor();
   await page.getByRole('button',{name:'← Volver al historial'}).click();
   await history.getByRole('button',{name:'Ver cuenta y cuotas'}).waitFor();
   for(const [label,key] of tabs){
    const button=nav.getByRole('button',{name:label,exact:true});await button.click();
    await history.getByRole('heading',{name:label,exact:true}).waitFor();
    if(key==='service'){await history.getByRole('alert').filter({hasText:'Fallo temporal QA'}).waitFor();await history.getByRole('button',{name:'Reintentar'}).click();}
    await history.locator('table').waitFor();
    assert.equal(await button.getAttribute('aria-current'),'page');
    assert((await page.evaluate(()=>window.qaHistoryCalls())).includes('/clients/commercial/12/history?tab='+key+'&page=1'));
   }
   await page.getByRole('region',{name:'Resumen comercial'}).getByRole('button',{name:'Ver cotizaciones'}).click();
   await history.getByText('#88',{exact:true}).waitFor();
   assert.equal(await nav.getByRole('button',{name:'Cotizaciones',exact:true}).getAttribute('aria-current'),'page');
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
   await page.getByRole('button',{name:'← Volver a clientes'}).click();
   assert.equal(await page.evaluate(()=>window.qaBack),true);
  }finally{await page.close();}
 }
 }finally{await browser?.close();await server.close();}
});
