import {test} from 'node:test';
import assert from 'node:assert/strict';
import {mkdirSync} from 'node:fs';
import {createServer} from 'vite';
import {chromium} from 'playwright';
const sizes=[{width:1920,height:1080},{width:1366,height:768},{width:390,height:844}];
test('garantías: pantallas reales, formularios y menú en PC y móvil sin escrituras',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 const dir='test-results/warranty-workspace';mkdirSync(dir,{recursive:true});
 try{browser=await chromium.launch({headless:true,...(process.env.QA_CHROMIUM?{executablePath:process.env.QA_CHROMIUM,args:['--no-sandbox']}: {})});
 for(const viewport of sizes)for(const collapsed of [false,true]){
  const page=await browser.newPage({viewport});const errors=[];page.on('pageerror',e=>errors.push(e.message));
  try{
   await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/warranty-workspace.html?collapsed='+(collapsed?'1':'0'));
   await page.getByRole('button',{name:'Ver',exact:true}).waitFor();
   const snapshot=async(name)=>{
    assert.deepEqual(errors,[]);assert.equal(await page.locator('[role=alert]').count(),0);
    assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true,name+' no debe desbordar la página');
    await page.screenshot({path:`${dir}/${viewport.width}-${collapsed?'collapsed':'expanded'}-${name}.png`,fullPage:true});
   };
   await snapshot('coberturas');
   if(viewport.width>760){
    const before=await page.locator('.warranty-workspace').boundingBox();await page.getByRole('button',{name:'Alternar menú'}).click();
    const after=await page.locator('.warranty-workspace').boundingBox();assert.ok(collapsed?after.width<=before.width:after.width>=before.width);await page.getByRole('button',{name:'Alternar menú'}).click();
   }
   await page.getByRole('button',{name:'Ver',exact:true}).click();await page.getByRole('heading',{name:'Registrar evento',exact:true}).waitFor();await snapshot('evento');
   await page.getByRole('button',{name:'Configurar políticas',exact:true}).click();await page.getByRole('heading',{name:'Nueva versión de política'}).waitFor();
   const checkbox=page.getByRole('checkbox',{name:'Se ofrece cobertura'});let box=await checkbox.boundingBox();assert.ok(box.width<=24&&box.height<=24);
   if(viewport.width>=1366){const a=await page.getByRole('combobox',{name:/^Tipo/}).boundingBox(),b=await page.getByLabel(/ID del producto/).boundingBox();assert.ok(b.x>a.x+a.width-1,'Campos en columnas');}
   await snapshot('politicas');
   await checkbox.uncheck();assert.equal(await page.getByLabel('Duración',{exact:true}).count(),0);await checkbox.check();
   await page.getByRole('button',{name:'Garantías de reparación',exact:true}).click();await page.getByRole('heading',{name:'Garantías de reparación entregada'}).waitFor();await snapshot('reparacion');
   await page.getByRole('button',{name:'Equipos retenidos',exact:true}).click();await page.getByRole('button',{name:'Ver',exact:true}).waitFor();await snapshot('retenidos');
   await page.getByRole('button',{name:'Ver',exact:true}).click();await page.getByRole('combobox',{name:/^Acción/}).waitFor();await page.getByRole('combobox',{name:/^Acción/}).selectOption('restock');await snapshot('liberacion');
   assert.equal(await page.getByRole('button',{name:'Registrar evento',exact:true}).isDisabled(),true);
   await page.getByRole('button',{name:'Garantías de sustitutos',exact:true}).click();await page.getByRole('heading',{name:'Garantías de equipos sustitutos'}).waitFor();await snapshot('sustitutos');
   await page.getByRole('button',{name:'Cambios y reemplazos',exact:true}).click();await page.getByRole('heading',{name:'Cambios y reemplazos de equipos'}).waitFor();await snapshot('cambios');
   await page.getByRole('button',{name:'Cambio gratuito desde inventario',exact:true}).click();await page.getByRole('heading',{name:'Cambio gratuito desde inventario',exact:true}).waitFor();await snapshot('cambio-gratuito');
   await page.getByRole('button',{name:'Venta histórica',exact:true}).click();await page.getByLabel('Número de venta').waitFor();await snapshot('historica');
   assert.equal(await page.evaluate(()=>window.qaCalls().filter(c=>c.method!=='GET').length),0);
  }finally{await page.close();}
 }
 }finally{await browser?.close();await server.close();}
});
