import {test} from 'node:test';
import assert from 'node:assert/strict';
import {createServer} from 'vite';
import {chromium} from 'playwright';

test('RT001: admin manages commercial points inside cash; cashier has no access',async()=>{
 const server=await createServer({define:{'import.meta.env.VITE_API_BASE_URL':JSON.stringify('http://127.0.0.1:9876/qa-api')},server:{host:'127.0.0.1',port:0},logLevel:'error'});
 await server.listen();let browser;
 try{
  browser=await chromium.launch({headless:true});
  for(const role of ['admin','cashier']){
   const page=await browser.newPage();page.setDefaultTimeout(10000);const writes=[];
   const point={id:1,branch_id:1,branch_name:'Sucursal QA',code:'QA',name:'Mostrador QA',is_active:1,terminal_count:1,sale_count:2};
   await page.addInitScript(user=>{sessionStorage.setItem('tito_token','qa-session');sessionStorage.setItem('tito_user',JSON.stringify(user));},{id:1,business_id:1,role,email:'qa@example.invalid',business_name:'Empresa ficticia'});
   await page.route('**/qa-api/**',async route=>{
    const req=route.request(),path=new URL(req.url()).pathname.replace('/qa-api','');
    let body={};
    if(path==='/sales-points')body={points:[point],branches:[{id:1,code:'QA',name:'Sucursal QA',is_active:1}],terminals:[]};
    if(req.method()==='POST'){writes.push({path,body:req.postDataJSON()});body={ok:true,id:1};}
    await route.fulfill({json:body,headers:{'access-control-allow-origin':'*','access-control-allow-headers':'*'}});
   });
   await page.goto('http://127.0.0.1:'+server.httpServer.address().port);
   await page.getByRole('button',{name:/Gestión de cajas/}).first().click();
   const points=page.getByRole('button',{name:'Puntos comerciales',exact:true});
   if(role==='admin'){
    await points.click();await page.getByRole('heading',{name:'Puntos de venta',exact:true}).waitFor();
    assert.equal(await page.locator('aside').getByRole('button',{name:'Puntos de venta',exact:true}).count(),0);
    await page.getByRole('button',{name:'Editar',exact:true}).click();
    assert.equal(await page.getByRole('combobox').first().isDisabled(),true);
    assert.equal(await page.getByLabel('Código',{exact:true}).getAttribute('readonly'),'');
    await page.getByLabel('Nombre',{exact:true}).fill('Mostrador actualizado');
    await page.getByRole('button',{name:'Guardar punto'}).click();
    await page.getByRole('status').filter({hasText:'Punto de venta guardado'}).waitFor();
    assert.deepEqual(writes,[{path:'/sales-points/1/update',body:{branch_id:1,code:'QA',name:'Mostrador actualizado',is_active:true}}]);
   }else assert.equal(await points.count(),0);
   await page.close();
  }
 }finally{await browser?.close();await server.close();}
});
