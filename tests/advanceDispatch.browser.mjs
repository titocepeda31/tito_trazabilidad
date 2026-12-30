import {test} from 'node:test';
import assert from 'node:assert/strict';
import {createServer} from 'vite';
import {chromium} from 'playwright';

test('Advance dispatch: QA gate, series, stale preview and exact retry after uncertain response',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});
 await server.listen();
 let browser;
 try{
  browser=await chromium.launch({headless:true,...(process.env.QA_CHROMIUM?{executablePath:process.env.QA_CHROMIUM}:{})});
  for(const mode of ['disabled','stale','retry']){
   const page=await browser.newPage({viewport:{width:mode==='retry'?390:1280,height:800}});
   try{
    page.on('dialog',d=>d.accept());
    await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/advance-dispatch.html?mode='+mode);
    await page.getByRole('button',{name:'Reservas y despacho',exact:true}).click();
    await page.getByRole('button',{name:'Preparar entrega parcial'}).click();
    await page.getByLabel(/Equipo QA · disponibles/).fill('1');
    await page.getByRole('button',{name:'Validar cantidades y series'}).click();
    await page.getByText('Cantidades validadas · faltan series').waitFor();
    assert.equal(await page.getByRole('button',{name:'Registrar entrega de prueba'}).count(),0);
    await page.getByLabel('Series de entrega (una por línea)').fill('QA-SERIE-1');
    await page.getByRole('button',{name:'Validar cantidades y series'}).click();
    await page.getByText('Cantidades y series validadas').waitFor();
    const confirm=page.getByRole('button',{name:'Registrar entrega de prueba'});
    if(mode==='disabled'){assert.equal(await confirm.count(),0);continue;}
    await confirm.click();
    if(mode==='stale'){
     await page.getByRole('alert').filter({hasText:'Cambió el saldo'}).waitFor();
     assert.equal(await confirm.count(),0);
     continue;
    }
    await page.getByRole('alert').filter({hasText:'Resultado no confirmado'}).waitFor();
    assert.equal(await page.getByLabel(/Equipo QA · disponibles/).isDisabled(),true);
    await page.getByRole('button',{name:'Reintentar misma entrega'}).click();
    await page.getByTestId('notice').filter({hasText:'Entrega ya registrada #22'}).waitFor();
    const calls=await page.evaluate(()=>window.dispatchCalls);
    assert.equal(calls.length,2);
    assert.deepEqual(calls[0],calls[1]);
    assert.deepEqual(calls[0].items,[{product_id:1,quantity:'1',serial_numbers:['QA-SERIE-1'],expected_pending_milli:2000}]);
   }finally{await page.close();}
  }
 }finally{await browser?.close();await server.close();}
});
