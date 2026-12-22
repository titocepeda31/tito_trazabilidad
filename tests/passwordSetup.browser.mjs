import {test} from 'node:test';
import assert from 'node:assert/strict';
import {createServer} from 'vite';
import {chromium} from 'playwright';
test('ACC: generated setup, confirmation, byte limit and self-change with session closure',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();let browser;
 try{
  browser=await chromium.launch({headless:true});
  for(const viewport of [{width:1280,height:800},{width:390,height:700}]){
   const page=await browser.newPage({viewport});page.setDefaultTimeout(10000);
   await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/password-setup.html');
   await page.getByText('¿Olvidaste tu contraseña?',{exact:true}).click();
   assert.equal(await page.getByText(/Contacta al administrador de tu empresa/).isVisible(),true);
   await page.getByRole('button',{name:'Generar contraseña',exact:true}).click();
   const password=page.getByLabel('Nueva contraseña',{exact:true}),confirm=page.getByLabel('Repetir contraseña',{exact:true});
   const generated=await password.inputValue();assert.equal(generated.length,20);assert.equal(await confirm.inputValue(),generated);
   assert.equal(await page.getByTestId('calls').textContent(),'[]');
   await page.getByRole('button',{name:'Mostrar nueva contraseña',exact:true}).click();assert.equal(await password.getAttribute('type'),'text');
   await page.getByLabel('Contraseña actual',{exact:true}).fill('current-fixture');
   await confirm.fill('different-fixture');await page.getByRole('button',{name:'Cambiar contraseña y cerrar sesiones'}).click();
   assert.match(await page.getByTestId('message').textContent(),/confirmación no coincide/);assert.equal(await page.getByTestId('calls').textContent(),'[]');
   await password.fill('á'.repeat(37));await confirm.fill('á'.repeat(37));await page.getByRole('button',{name:'Cambiar contraseña y cerrar sesiones'}).click();
   assert.equal(await page.getByTestId('calls').textContent(),'[]');
   await password.fill('  frase con espacios  ');await confirm.fill('  frase con espacios  ');
   await page.getByRole('button',{name:'Cambiar contraseña y cerrar sesiones'}).click();
   await page.getByTestId('changed').filter({hasText:'true'}).waitFor();
   const calls=JSON.parse(await page.getByTestId('calls').textContent());assert.deepEqual(calls,[{path:'/account/password',method:'POST',body:{current_password:'current-fixture',new_password:'  frase con espacios  '}}]);
   assert.equal(await password.inputValue(),'');assert.equal(await confirm.inputValue(),'');
   await page.close();
  }
 }finally{await browser?.close();await server.close();}
});

test('inventory add product remains functional after password changes',async()=>{
 const server=await createServer({define:{'import.meta.env.VITE_API_BASE_URL':JSON.stringify('http://127.0.0.1:9876/qa-api')},server:{host:'127.0.0.1',port:0},logLevel:'error'});
 await server.listen();let browser;
 try{
  browser=await chromium.launch({headless:true});
  const page=await browser.newPage();page.setDefaultTimeout(10000);
  const errors=[];page.on('pageerror',error=>errors.push(error.message));
  await page.addInitScript(()=>{sessionStorage.setItem('tito_token','qa-session');sessionStorage.setItem('tito_user',JSON.stringify({id:1,business_id:1,role:'admin',email:'qa@example.invalid',business_name:'Empresa ficticia'}));});
  await page.route('**/qa-api/**',route=>route.fulfill({json:{},headers:{'access-control-allow-origin':'*','access-control-allow-headers':'*'}}));
  await page.goto('http://127.0.0.1:'+server.httpServer.address().port);
  await page.locator('aside').getByRole('button',{name:/Inventario$/,exact:false}).click();
  await page.getByRole('heading',{name:'Inventario',exact:true}).waitFor();
  await page.getByRole('button',{name:/Agregar producto/}).click();
  await page.getByRole('dialog',{name:'Nuevo producto'}).waitFor();
  assert.deepEqual(errors,[]);
 }finally{await browser?.close();await server.close();}
});

test('ACC: administrator creates and resets users with confirmed passwords',async()=>{
 const server=await createServer({define:{'import.meta.env.VITE_API_BASE_URL':JSON.stringify('http://127.0.0.1:9876/qa-api')},server:{host:'127.0.0.1',port:0},logLevel:'error'});
 await server.listen();let browser;
 try{
  browser=await chromium.launch({headless:true});
  const page=await browser.newPage();page.setDefaultTimeout(10000);
  const writes=[],users=[{id:2,email:'worker@example.invalid',role:'cashier',is_active:1}];
  await page.addInitScript(()=>{sessionStorage.setItem('tito_token','qa-session');sessionStorage.setItem('tito_user',JSON.stringify({id:1,business_id:1,role:'admin',email:'qa@example.invalid',business_name:'Empresa ficticia'}));});
  await page.route('**/qa-api/**',async route=>{
   const req=route.request(),path=new URL(req.url()).pathname.replace('/qa-api','');
   const headers={'access-control-allow-origin':'*','access-control-allow-headers':'*','access-control-allow-methods':'GET,POST,OPTIONS'};
   if(req.method()==='POST'&&(path==='/users'||path==='/users/2/update'))writes.push({path,body:req.postDataJSON()});
   await route.fulfill({json:path==='/users'?{users}:{},headers});
  });
  await page.goto('http://127.0.0.1:'+server.httpServer.address().port);
  await page.locator('aside').getByRole('button',{name:/Usuarios$/}).click();
  await page.getByRole('button',{name:/Nuevo usuario/}).click();
  await page.getByLabel('Correo',{exact:true}).fill('new@example.invalid');
  await page.getByRole('button',{name:'Generar contraseña',exact:true}).click();
  const password=page.locator('input[name="password"]'),confirm=page.locator('input[name="confirm"]');
  const generated=await password.inputValue();assert.equal(generated.length,20);
  await confirm.fill('different-fixture');
  await page.getByRole('button',{name:'Crear usuario',exact:true}).click();
  await page.getByRole('status').filter({hasText:'Las contraseñas no coinciden.'}).waitFor();
  assert.equal(writes.length,0);
  await confirm.fill(generated);
  await page.getByRole('button',{name:'Crear usuario',exact:true}).click();
  await page.getByRole('button',{name:/Nuevo usuario/}).waitFor();
  assert.deepEqual(writes,[{path:'/users',body:{email:'new@example.invalid',role:'cashier',password:generated}}]);
  await page.getByRole('button',{name:'Cambiar contraseña de worker@example.invalid'}).click();
  await page.getByRole('button',{name:'Generar contraseña',exact:true}).click();
  const reset=await password.inputValue();assert.equal(reset.length,20);
  await confirm.fill('different-fixture');
  await page.getByRole('button',{name:'Actualizar contraseña',exact:true}).click();
  await page.getByRole('status').filter({hasText:'Las contraseñas no coinciden.'}).waitFor();
  assert.equal(writes.length,1);
  await confirm.fill(reset);
  await page.getByRole('button',{name:'Actualizar contraseña',exact:true}).click();
  await page.getByText(/Contraseña actualizada. El usuario deberá iniciar sesión nuevamente/).waitFor();
  assert.deepEqual(writes[1],{path:'/users/2/update',body:{password:reset}});
 }finally{await browser?.close();await server.close();}
});
