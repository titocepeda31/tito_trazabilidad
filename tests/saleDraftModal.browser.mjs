import {test} from 'node:test';
import assert from 'node:assert/strict';
import {createServer} from 'vite';
import {chromium} from 'playwright';

test('POS modal: desktop and mobile, cancel without recording, confirm exactly once',async()=>{
  const server=await createServer({server:{host:'127.0.0.1',port:0},logLevel:'error'});
  await server.listen();
  let browser;
  try{
    browser=await chromium.launch({headless:true});
    const url='http://127.0.0.1:'+server.httpServer.address().port+'/tests/sale-draft-modal.html';
    for(const viewport of [{width:1280,height:800},{width:390,height:700}]){
      const page=await browser.newPage({viewport});
      try{
        await page.goto(url);
        const opener=page.getByRole('button',{name:'Revisar borrador de venta'});
        const dialog=page.getByRole('dialog',{name:'Confirmar venta'});
        const counter=page.getByTestId('confirmed');
        await opener.click();
        await dialog.waitFor({state:'visible'});
        assert.equal(await counter.textContent(),'0');
        assert.equal(await dialog.evaluate(el=>el.matches(':modal')),true);
        assert.equal(await dialog.getByText(/Documento previsto:\s*Factura de prueba/).count(),1);
        assert.equal(await dialog.getByRole('row').count(),21);
        const bounds=await dialog.boundingBox();
        assert.ok(bounds.x>=0&&bounds.y>=0&&bounds.x+bounds.width<=viewport.width+1&&bounds.y+bounds.height<=viewport.height+1);
        for(let i=0;i<8;i++){
          await page.keyboard.press('Tab');
          assert.equal(await dialog.evaluate(el=>el.contains(document.activeElement)||document.activeElement===document.body),true);
        }
        await page.keyboard.press('Escape');
        await dialog.waitFor({state:'hidden'});
        assert.equal(await counter.textContent(),'0');
        assert.equal(await opener.evaluate(el=>document.activeElement===el),true);
        await opener.click();
        await dialog.getByRole('button',{name:'Volver a editar'}).click();
        await dialog.waitFor({state:'hidden'});
        assert.equal(await counter.textContent(),'0');
        assert.equal(await page.getByRole('textbox',{name:'Carrito original'}).inputValue(),'20');
        await opener.click();
        await dialog.getByRole('button',{name:'Cerrar borrador'}).click();
        await dialog.waitFor({state:'hidden'});
        assert.equal(await counter.textContent(),'0');
        await opener.click();
        await dialog.getByRole('button',{name:'Confirmar venta',exact:true}).click();
        await dialog.waitFor({state:'hidden'});
        assert.equal(await counter.textContent(),'1');
      }finally{await page.close();}
    }
  }finally{await browser?.close();await server.close();}
});
