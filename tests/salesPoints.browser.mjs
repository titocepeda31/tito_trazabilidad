import {test} from 'node:test';
import assert from 'node:assert/strict';
import {createServer} from 'vite';
import {chromium} from 'playwright';

test('RT001: commercial points in cash, legacy pilot link, role and blind close regression',async()=>{
 const server=await createServer({define:{'import.meta.env.VITE_API_BASE_URL':JSON.stringify('http://127.0.0.1:9876/qa-api')},server:{host:'127.0.0.1',port:0},logLevel:'error'});
 await server.listen();let browser;
 try{
  browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_EXECUTABLE?{executablePath:process.env.CHROMIUM_EXECUTABLE}:{})});
  for(const role of ['admin','cashier']){
   const page=await browser.newPage({viewport:{width:1440,height:960}});page.setDefaultTimeout(15000);const writes=[],reads=[];
   page.on('dialog',d=>d.accept());
   const user={id:1,business_id:1,role,email:'qa@example.invalid',business_name:'Empresa ficticia'};
   const point={id:1,branch_id:1,branch_name:'Sucursal QA',code:'QA',name:'Mostrador QA',is_active:1,terminal_count:1,sale_count:2};
   const terminal={id:3,label:'Caja QA',kind:'permanent',dispatch_name:'Bodega QA',sales_point_id:1,is_active:1};
   const session={id:7,drawer_id:3,warehouse_id:1,warehouse_name:'Sucursal QA',drawer_name:'Caja QA',drawer_code:'CQA',cashier_id:1,cashier_email:user.email,status:'open',opening_clp:10000,opened_at:'2026-12-20 10:00:00'};
   await page.addInitScript(user=>{sessionStorage.setItem('tito_token','qa-session');sessionStorage.setItem('tito_user',JSON.stringify(user));},user);
   await page.route('**/qa-api/**',async route=>{
    const req=route.request(),path=new URL(req.url()).pathname.replace('/qa-api','');
    const headers={'access-control-allow-origin':'*','access-control-allow-headers':'*','access-control-allow-methods':'GET,POST,OPTIONS'};
    if(req.method()==='OPTIONS'){await route.fulfill({status:204,headers});return;}
    let body={};
    if(req.method()==='GET')reads.push(path);
    if(path==='/me')body={user};
    if(path==='/sales-points')body={points:[point],branches:[{id:1,code:'QA',name:'Sucursal QA',is_active:1}],terminals:[terminal]};
    if(path==='/account/terminal-status')body={feature_ready:true,access_mode:'user',location:{warehouse_id:1}};
    if(path==='/cash/current')body={warehouse_id:1,session,drawers:[]};
    if(path==='/cash/history')body={sessions:[session]};
    if(path==='/cash/sessions/7')body={session:{...session,...(role==='admin'?{current_expected_clp:12345}:{})}};
    if(path==='/cash/drawers')body={drawers:[],terminal_drawer_ready:true,fixed_fund_ready:true,fund_history_ready:true};
    if(path==='/pilot/setup')body={company:'Empresa ficticia',counts:{}};
    if(req.method()==='POST'){writes.push({path,body:req.postDataJSON()});body={ok:true,id:1};}
    await route.fulfill({json:body,headers});
   });
   await page.goto('http://127.0.0.1:'+server.httpServer.address().port);
   const menu=page.getByRole('navigation',{name:'Menú principal',exact:true});
   const cash=menu.getByRole('button',{name:'Gestión de cajas',exact:true});
   await cash.click();
   const nav=page.getByRole('navigation',{name:'Secciones de gestión de cajas'});
   const points=nav.getByRole('button',{name:'Puntos comerciales',exact:true});
   assert.equal(await menu.getByRole('button',{name:'Puntos de venta',exact:true}).count(),0);
   if(role==='admin'){
    await points.click();await page.getByRole('heading',{name:'Puntos de venta',exact:true}).waitFor();
    await page.getByRole('row').filter({hasText:'Mostrador QA'}).getByRole('button',{name:'Editar',exact:true}).click();
    assert.equal(await page.getByRole('combobox').first().isDisabled(),true);
    assert.equal(await page.getByLabel('Código',{exact:true}).getAttribute('readonly'),'');
    await page.getByLabel('Nombre',{exact:true}).fill('Mostrador actualizado');
    await page.getByRole('button',{name:'Guardar punto'}).click();
    await page.getByRole('status').filter({hasText:'Punto de venta guardado'}).waitFor();
    await page.getByRole('button',{name:'Vincular cajas',exact:true}).click();
    await page.getByLabel('Punto de Caja QA').selectOption('');
    await page.getByRole('status').filter({hasText:'Vínculo actualizado'}).waitFor();
    assert.deepEqual(writes,[{path:'/sales-points/1/update',body:{branch_id:1,code:'QA',name:'Mostrador actualizado',is_active:true}},{path:'/sales-points/terminals/3',body:{sales_point_id:null}}]);
    await nav.getByRole('button',{name:'Cajas y gavetas'}).click();
    await page.getByRole('heading',{name:'Cajas por bodega'}).waitFor();
    await menu.getByRole('button',{name:'Puesta en marcha',exact:true}).click();
    await page.getByRole('button',{name:'Puntos de venta →',exact:true}).click();
    await page.getByRole('heading',{name:'Puntos de venta',exact:true}).waitFor();
    assert.equal(await points.getAttribute('aria-current'),'page');
   }else{
    assert.equal(await points.count(),0);
    assert.equal(await nav.getByRole('button',{name:'Cajas y gavetas'}).count(),0);
   }
   await nav.getByRole('button',{name:'Historial',exact:true}).click();
   await page.getByRole('heading',{name:'Turnos cerrados recientes'}).waitFor();
   await nav.getByRole('button',{name:'Turnos activos',exact:true}).click();
   await page.getByRole('button',{name:'Cerrar y cuadrar caja',exact:true}).click();
   await page.getByRole('heading',{name:'Arqueo y cierre definitivo'}).waitFor();
   if(role==='cashier'){
    assert.ok(!reads.includes('/sales-points'));
    assert.equal(await page.getByText('Efectivo esperado',{exact:true}).count(),0);
    assert.equal(writes.length,0);
   }
   assert.equal(writes.some(w=>w.path.startsWith('/cash/')),false);
   await page.close();
  }
 }finally{await browser?.close();await server.close();}
});
