import {test} from 'node:test';
import assert from 'node:assert/strict';
import {createServer} from 'vite';
import {chromium} from 'playwright';

test('RT003: confirmación de reversión, NC, reembolso y recuperación segura en QA',async()=>{
 const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});
 await server.listen();
 let browser;
 try{
  browser=await chromium.launch({headless:true,...(process.env.QA_CHROMIUM?{executablePath:process.env.QA_CHROMIUM}:{})});
  for(const mode of ['disabled','cash','transfer','retry']){
   const page=await browser.newPage({viewport:{width:mode==='retry'?390:1366,height:850}});
   try{
    await page.goto('http://127.0.0.1:'+server.httpServer.address().port+'/tests/advance-reversal.html?mode='+mode);
    await page.getByRole('button',{name:'Consultar',exact:true}).click();
    await page.getByLabel('QA-SERIE-1',{exact:true}).check();
    await page.getByLabel('Motivo').fill('Devolución QA');
    await page.getByRole('button',{name:'Calcular propuesta'}).click();
    await page.getByRole('button',{name:'Guardar propuesta interna'}).click();
    await page.getByText(/Propuesta guardada #12/).waitFor();
    const execute=page.getByRole('button',{name:'Ejecutar reversión de prueba'});
    if(mode==='disabled'){
     assert.equal(await execute.count(),0);
     assert.equal((await page.evaluate(()=>window.reversalCalls)).filter(c=>c.path.endsWith('execute-qa')).length,0);
     continue;
    }
    assert.equal(await execute.isDisabled(),true);
    await page.getByLabel(/Confirmo que es una prueba/).check();
    await execute.click();
    if(mode==='retry'){
     await page.getByRole('alert').filter({hasText:'Resultado no confirmado'}).waitFor();
     await execute.click();
    }
    await page.getByRole('status').filter({hasText:'Reversión QA #24'}).waitFor();
    const query=page.getByRole('button',{name:'Consultar NC y reembolso QA'});
    await query.click();
    await page.getByText(/Emite y recupera el XML/).waitFor();
    const refund=page.getByRole('button',{name:'Registrar reembolso de prueba'});
    assert.equal(await refund.count(),0);
    await page.evaluate(()=>window.reconcileNote());
    await query.click();
    await page.getByText(/NC de prueba conciliada/).waitFor();
    assert.equal(await refund.isDisabled(),true);
    if(mode!=='cash'){
     await page.getByLabel(/Confirmo registro simulado/).check();
     assert.equal(await refund.isDisabled(),true);
     await page.getByLabel('Referencia del comprobante QA').fill('QA-REF-1');
     assert.equal(await refund.isDisabled(),true);
    }
    await page.getByLabel(/Confirmo registro simulado/).check();
    await refund.click();
    if(mode==='retry'){
     await page.getByRole('alert').filter({hasText:'Resultado no confirmado'}).waitFor();
     await query.click();
    }
    await page.getByText(/Medio original: .* · Confirmado/).waitFor();
    assert.equal(await refund.count(),0);
    // Reopening the saved execution must not start a new physical return.
    await page.getByRole('button',{name:'Consultar',exact:true}).last().click();
    await page.getByRole('status').filter({hasText:'ya registrada'}).waitFor();
    await query.click();
    await page.getByText(/Medio original: .* · Confirmado/).waitFor();
    const calls=await page.evaluate(()=>window.reversalCalls);
    assert.equal(calls.filter(c=>c.path.endsWith('/plans')).length,1);
    const exec=calls.filter(c=>c.path.endsWith('execute-qa'));
    assert.equal(exec.length,mode==='retry'?2:1);
    assert.deepEqual(exec[0].body,{warehouse_id:7,proposal_sha256:'a'.repeat(64),confirmed_qa_only:true});
    if(mode==='retry')assert.deepEqual(exec[0],exec[1]);
    const writes=calls.filter(c=>c.path.endsWith('refund-qa'));
    assert.equal(writes.length,1);
    assert.deepEqual(writes[0].body,{method:mode==='cash'?'efectivo':'transferencia',reference:mode==='cash'?'':'QA-REF-1',confirmed_qa_only:true});
    assert.deepEqual(calls.find(c=>c.path.endsWith('/preview')).body.lines,[{sale_item_id:1,dispatch_id:22,return_quantity:'1',unit_ids:[9]}]);
   }finally{await page.close();}
  }
 }finally{await browser?.close();await server.close();}
});
