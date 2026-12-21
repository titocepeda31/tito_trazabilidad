import {test} from 'node:test';
import assert from 'node:assert/strict';
import {mkdirSync} from 'node:fs';
import {createServer} from 'vite';
import {chromium} from 'playwright';
test('SMTP UI: guardar, probar, activar y proteger credencial',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});await server.listen();
 let browser;mkdirSync('test-results/company-mail',{recursive:true});
 try{
  browser=await chromium.launch({headless:true});
  for(const viewport of [{width:1280,height:800},{width:390,height:729}]){
   const page=await browser.newPage({viewport});
   try{
    page.on('dialog',d=>d.accept());
    await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/company-mail.html');
    await page.getByLabel('Servidor SMTP').waitFor();
    assert.equal(await page.getByRole('button',{name:'Enviar correo de prueba'}).isDisabled(),true);
    await page.getByLabel('Usuario SMTP').fill('qa@example.invalid');
    await page.getByLabel('Contraseña SMTP').fill('qa-synthetic-password');
    await page.getByLabel('Correo remitente').fill('qa@example.invalid');
    await page.getByLabel('Nombre del remitente').fill('Empresa QA');
    await page.getByRole('button',{name:'Guardar configuración'}).click();
    await page.getByPlaceholder('Guardada · deja en blanco para conservarla').waitFor();
    assert.equal(await page.getByLabel('Contraseña SMTP').inputValue(),'');
    assert.equal(await page.getByRole('button',{name:'Activar envío SMTP'}).isDisabled(),true);
    await page.getByRole('button',{name:'Enviar correo de prueba'}).click();
    await page.getByText('Servidor SMTP aceptó la prueba. Confirma recepción.').waitFor();
    await page.getByRole('button',{name:'Activar envío SMTP'}).click();
    await page.getByText('SMTP habilitado',{exact:true}).waitFor();
    assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth),true);
    await page.screenshot({path:'test-results/company-mail/settings-'+viewport.width+'.png',fullPage:true});
    await page.getByRole('button',{name:'Desactivar envío SMTP'}).click();
    await page.getByText('SMTP deshabilitado',{exact:true}).waitFor();
   }finally{await page.close();}
  }
 }finally{await browser?.close();await server.close();}
});
