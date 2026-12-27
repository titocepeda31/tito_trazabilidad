import {test} from 'node:test';
import assert from 'node:assert/strict';
import {mkdirSync,writeFileSync} from 'node:fs';
import {createServer} from 'vite';
import {chromium} from 'playwright';
const plugin={name:'qa-identity-components',enforce:'pre',transform(code,id){if(id.endsWith('/src/main.jsx?qa-identity'))return code.replace(/if \(import.meta.env.DEV\) installOneSignalDevVerification\(\);/,'').replace(/if \(typeof navigator[^]*?\n}\n\nconst menu/,'const menu').replace(/^createRoot\(document.getElementById\('root'\)\).*$/m,'export {App,UsersPanel};');}};
const dir='test-results/user-identity';mkdirSync(dir,{recursive:true});
const sizes=[{width:1920,height:1080},{width:1366,height:768},{width:390,height:844}];
test('actual application header: roles, restored sessions, pending names and collapsed menu',async()=>{
 const server=await createServer({plugins:[plugin],define:{'import.meta.env.VITE_API_BASE_URL':JSON.stringify('/qa-api')},server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;const report=[];
 try{browser=await chromium.launch({headless:true});
 for(const viewport of sizes)for(const kind of ['admin','cashier','custom','pending']){
  const user={id:11,business_id:1,business_name:'Empresa ficticia QA',email:'never-in-header@example.invalid',role:kind==='admin'?'admin':'cashier',full_name:kind==='pending'?null:'María José Muñoz de la Fuente',...(kind==='custom'?{custom_role:{id:1,name:'Encargada de bodega'},permissions:['inventory.view']}: {})};
  const page=await browser.newPage({viewport});page.setDefaultTimeout(10000);const errors=[];let expired=false,offline=false;page.on('pageerror',e=>errors.push(e.message));
  await page.addInitScript(u=>{sessionStorage.setItem('tito_token','qa-session');const cached={...u};delete cached.full_name;sessionStorage.setItem('tito_user',JSON.stringify(cached));},user);
  await page.route('**/*',async route=>{
   const url=new URL(route.request().url());if(url.hostname!=='127.0.0.1')return route.abort();
   if(expired&&url.pathname==='/qa-api/me')return route.fulfill({status:401,json:{error:'Sesión expirada QA'}});
   if(offline&&url.pathname==='/qa-api/products')return route.fulfill({status:503,json:{error:'Conexión temporal QA'}});
   if(url.pathname==='/qa-api/credit/alerts'){const unit={count:0,account_count:0,amount_clp:0,unknown_uf_count:0};return route.fulfill({json:{summary:{overdue:{...unit,count:1,account_count:1,amount_clp:1000},today:unit,upcoming:unit,undated:unit},rows:[],today:'2026-12-27',through:'2027-01-03',page:1,pages:1,total:0}});}
   if(url.pathname==='/qa-api/sales/discount-requests')return route.fulfill({json:{requests:[{id:51,status:'pending',created_at:'2026-12-27 10:00',cashier_email:'cashier@example.invalid',summary:{total_clp:1000}}]}});
   if(url.pathname.startsWith('/qa-api/'))return route.fulfill({json:url.pathname==='/qa-api/me'?{user}:{products:[],sales:[],requests:[],alerts:[],accounts:[],ready:true,users:[],warehouses:[],enabled:false,session:null}});
   return route.continue();
  });
  await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/user-identity.html');
  const identity=page.getByRole('group',{name:'Usuario conectado'});
  await identity.getByText(user.full_name||'Nombre pendiente',{exact:true}).waitFor();
  assert.equal((await page.evaluate(()=>JSON.parse(sessionStorage.getItem('tito_user')))).full_name,user.full_name);
  assert.ok((await identity.textContent()).includes(kind==='admin'?'Administrador':kind==='custom'?'Encargada de bodega':'Vendedor / cajero'));
  assert.equal((await page.locator('header').textContent()).includes(user.email),false);
  const header=page.locator('header.session-topbar'),heading=header.locator('.session-heading');
  const trigger=identity.locator('.session-menu-trigger'),panel=identity.locator('.session-menu-panel');
  const creditAlert=header.getByRole('button',{name:/Alertas de cobranza: 1 vencidas/});
  const discountAlert=header.locator('.approval-top-action');
  if(kind!=='custom'){
   assert.equal(await heading.locator('.topbar-kicker').textContent(),user.business_name);
   assert.equal(await heading.locator('strong').textContent(),'Inicio');
  }
  assert.equal(await trigger.getAttribute('aria-expanded'),'false');
  assert.equal(await panel.isVisible(),false);
  assert.equal(await identity.getByRole('button').count(),1);
  if(kind==='admin')await trigger.locator('.session-alert-badge').getByText('2',{exact:true}).waitFor();
  else assert.equal(await trigger.locator('.session-alert-badge').count(),0);

  for(const collapsed of [false,true]){
   if(collapsed&&viewport.width>760&&kind!=='custom')await page.getByRole('button',{name:'Contraer menú',exact:true}).click();
   await identity.waitFor({state:'visible'});
   const box=await identity.boundingBox();assert.ok(box.x>=0&&box.x+box.width<=viewport.width+1);
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false,kind+' horizontal overflow');
   await page.screenshot({path:`${dir}/${kind}-${viewport.width}-${collapsed?'collapsed':'expanded'}-closed.png`,fullPage:true});
   await trigger.click();await panel.waitFor();
   assert.equal(await trigger.getAttribute('aria-expanded'),'true');
   await panel.getByText(kind==='admin'?'Administrador':kind==='custom'?'Encargada de bodega':'Vendedor / cajero',{exact:true}).waitFor();
   if(kind!=='custom')await header.getByText('Conectado',{exact:true}).waitFor();
   if(kind==='admin'){await creditAlert.waitFor();await discountAlert.waitFor();}
   else{assert.equal(await creditAlert.count(),0);assert.equal(await discountAlert.count(),0);}
   const dropdown=await panel.boundingBox();assert.ok(dropdown.x>=0&&dropdown.x+dropdown.width<=viewport.width+1);
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false,kind+' dropdown overflow');
   assert.deepEqual(errors,[]);
   report.push({viewport,kind,collapsed,identity:await identity.textContent(),box,dropdown});
   await page.screenshot({path:`${dir}/${kind}-${viewport.width}-${collapsed?'collapsed':'expanded'}-open.png`,fullPage:true});
   await page.keyboard.press('Escape');assert.equal(await trigger.getAttribute('aria-expanded'),'false');
   assert.equal(await trigger.evaluate(el=>document.activeElement===el),true);
   await trigger.click();await page.locator('header').click({position:{x:4,y:4}});assert.equal(await panel.isVisible(),false);
  }
  if(kind==='admin'){
   await trigger.click();await creditAlert.click();
   await heading.getByText('Clientes',{exact:true}).waitFor();
   assert.equal(await panel.isVisible(),false);
   const creditTab=page.getByRole('navigation',{name:'Gestión de clientes'}).getByRole('button',{name:'Documentos por cobrar'});
   assert.equal(await creditTab.getAttribute('aria-current'),'page');
   await trigger.click();await discountAlert.click();
   await heading.getByText('Autorizaciones',{exact:true}).waitFor();
   assert.equal(await panel.isVisible(),false);
   assert.equal(await page.getByRole('navigation',{name:'Secciones de autorizaciones'}).getByRole('button',{name:'Descuentos'}).getAttribute('aria-current'),'page');
   await trigger.click();offline=true;await panel.getByRole('button',{name:/Actualizar/}).click();
   await panel.getByText('Conexión por comprobar',{exact:true}).waitFor();
   offline=false;await panel.getByRole('button',{name:/Actualizar/}).click();
   await panel.getByText('Conectado',{exact:true}).waitFor();
   assert.deepEqual(errors,[]);
   expired=true;await panel.getByRole('button',{name:/Actualizar/}).click();
   await page.waitForFunction(()=>sessionStorage.getItem('tito_token')===null);
   assert.equal(await page.getByRole('group',{name:'Usuario conectado'}).count(),0);
  }else if(kind==='custom'){
   await trigger.click();await panel.getByRole('button',{name:'Cerrar sesión',exact:true}).click();
   await page.waitForFunction(()=>sessionStorage.getItem('tito_token')===null);
  }
  await page.close();
 }
 }finally{writeFileSync(dir+'/report.json',JSON.stringify(report,null,2));await browser?.close();await server.close();}
});
test('administrator creates/edits names only; pending migration disables only name inputs',async()=>{
 const server=await createServer({plugins:[plugin],server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 try{browser=await chromium.launch({headless:true});
 for(const viewport of sizes){
  const page=await browser.newPage({viewport});page.setDefaultTimeout(10000);const errors=[];page.on('pageerror',e=>errors.push(e.message));page.on('dialog',d=>d.accept());
  await page.route('**/*',r=>new URL(r.request().url()).hostname==='127.0.0.1'?r.continue():r.abort());
  const base='http://127.0.0.1:'+server.httpServer.address().port+'/tests/user-identity.html?view=users';
  await page.goto(base);await page.getByRole('button',{name:'Gestionar admin@example.invalid',exact:true}).click();
  await page.getByLabel('Nombre completo',{exact:true}).fill('Alejandro QA');await page.getByRole('button',{name:'Guardar nombre',exact:true}).click();
  await page.waitForFunction(()=>window.qaIdentity().refreshes===1);
  const edit=await page.evaluate(()=>window.qaIdentity().calls.filter(x=>x.method==='POST'));
  assert.deepEqual(edit,[{path:'/users/11/update',method:'POST',body:{full_name:'Alejandro QA'}}]);
  await page.screenshot({path:`${dir}/edit-${viewport.width}.png`,fullPage:true});
  await page.getByRole('button',{name:/Volver a usuarios/}).click();
  await page.getByRole('button',{name:/Nuevo usuario/}).click();
  await page.getByLabel('Nombre completo',{exact:true}).fill('Ángela Pérez');
  await page.getByLabel('Correo',{exact:true}).fill('new@example.invalid');
  await page.locator('input[name=password]').fill('QA-only-password-2026');await page.locator('input[name=confirm]').fill('QA-only-password-2026');
  await page.screenshot({path:`${dir}/create-${viewport.width}.png`,fullPage:true});
  await page.getByRole('button',{name:'Crear usuario',exact:true}).click();
  await page.waitForFunction(()=>window.qaIdentity().calls.some(x=>x.path==='/users'&&x.method==='POST'));
  const created=await page.evaluate(()=>window.qaIdentity().calls.find(x=>x.path==='/users'&&x.method==='POST'));
  assert.equal(created.body.full_name,'Ángela Pérez');assert.equal(created.body.role,'cashier');assert.equal(created.body.can_sell_credit,true);assert.equal(created.body.can_return_without_approval,true);
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
  await page.goto(base+'&ready=0');await page.getByRole('button',{name:/Nuevo usuario/}).click();
  assert.equal(await page.getByRole('textbox',{name:/^Nombre completo/}).isDisabled(),true);
  assert.equal(await page.getByLabel('Correo',{exact:true}).isEnabled(),true);assert.deepEqual(errors,[]);
  await page.close();
 }
 }finally{await browser?.close();await server.close();}
});
