import {test} from 'node:test';
import assert from 'node:assert/strict';
import {mkdirSync,writeFileSync,readFileSync} from 'node:fs';
import {createServer} from 'vite';
import {chromium} from 'playwright';
const sizes=[{width:1920,height:1080},{width:1366,height:768},{width:390,height:844}];
const modules=['service','dte','returns','creditNote','cash','drawers','inventory','receipts','pos','sales','clients','cheques','transfers','roles','users'];
// Expose existing components only in Vite's fixture request. Production source/build is untouched.
const qaComponents={name:'qa-existing-components',enforce:'pre',transform(code,id){if(id.endsWith('/src/main.jsx?qa-components'))return code.replace(/if \(import.meta.env.DEV\) installOneSignalDevVerification\(\);/,'').replace(/if \(typeof navigator[^]*?\n}\n\nconst menu/,'const menu').replace(/^createRoot\(document.getElementById\('root'\)\).*$/m,'export {Inventory,SalesPanel,SellPanel,UsersPanel};');}};
test('auditoría módulos operativos: componentes reales, tres resoluciones y menú',async()=>{
 const server=await createServer({plugins:[qaComponents],server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 const dir='test-results/operations-workspace';mkdirSync(dir,{recursive:true});const report=[];
 try{browser=await chromium.launch({headless:true});
 for(const viewport of sizes)for(const collapsed of [false,true])for(const module of modules){
  const page=await browser.newPage({viewport});const errors=[];page.on('pageerror',e=>errors.push(e.message));
  await page.route('**/*',route=>new URL(route.request().url()).hostname==='127.0.0.1'?route.continue():route.abort());
  try{
   await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/operations-workspace.html?module='+module+'&collapsed='+(collapsed?'1':'0'));
   await page.locator('.main-content h2,.main-content h3').first().waitFor();await page.waitForTimeout(400);
   const snapshot=async(screen)=>{
    const state=await page.evaluate(()=>window.qaState());
    assert.deepEqual(errors,[],module);assert.deepEqual(state.unexpected,[],module);assert.deepEqual(state.notices,[],module);
    const metrics=await page.evaluate(()=>({overflow:document.documentElement.scrollWidth>innerWidth,mainWidth:document.querySelector('main').clientWidth,forms:[...document.querySelectorAll('main form')].map(e=>({width:Math.round(e.getBoundingClientRect().width),columns:getComputedStyle(e).gridTemplateColumns})),oversizedControls:[...document.querySelectorAll('main input[type=checkbox]')].filter(e=>e.getBoundingClientRect().width>30).length}));
    report.push({module,screen,viewport,collapsed,...metrics});
    if(process.env.QA_ENFORCE_LAYOUT==='1')assert.equal(metrics.overflow,false,module+' '+screen+' no desborda');
    await page.screenshot({path:`${dir}/${module}-${screen}-${viewport.width}-${collapsed?'collapsed':'expanded'}.png`,fullPage:true});
   };
   await snapshot('initial');
   if(module==='service'){
    await page.getByRole('button',{name:'Ver',exact:true}).click();await page.getByRole('heading',{name:'Registrar avance'}).waitFor();await snapshot('detail');
    await page.getByRole('combobox',{name:/^Estado/}).selectOption('closed');await page.getByLabel('Resultado del cierre').selectOption('repaired');await snapshot('repair');
   }
   if(module==='dte'){
    await page.getByText('Administración y configuración tributaria',{exact:true}).click();await page.getByRole('button',{name:'Configuración tributaria',exact:true}).click();await page.getByLabel(/Giro/).waitFor();await snapshot('config');
   }
   if(module==='inventory'){await page.getByRole('button',{name:/Nuevo producto/}).click();await page.getByRole('dialog').waitFor();await snapshot('new');}
   if(module==='cash'){await page.getByRole('button',{name:/Cerrar turno/}).first().click();await page.getByRole('heading',{name:/Cerrar/}).waitFor();await snapshot('close');}
   if(module==='receipts'){await page.getByRole('button',{name:'Historial',exact:true}).click();await snapshot('history');}
   if(module==='clients'){await page.getByRole('button',{name:/Nuevo cliente/}).click();await page.getByRole('heading',{name:'Nuevo cliente',exact:true}).waitFor();await snapshot('new');}
   if(module==='roles'){await page.getByRole('button',{name:'+ Nuevo rol',exact:true}).click();await page.getByRole('heading',{name:'Nuevo rol',exact:true}).waitFor();await snapshot('new');}
   assert.equal((await page.evaluate(()=>window.qaState().calls)).filter(c=>c.method!=='GET').length,0,module+' sin escrituras');
  }finally{await page.close();}
 }
 }finally{writeFileSync(dir+'/layout-report.json',JSON.stringify(report,null,2));await browser?.close();await server.close();}
});
