import {test} from 'node:test';import assert from 'node:assert/strict';import {build} from 'esbuild';import {chromium} from 'playwright';
const fixture=`import React from 'react';import {createRoot} from 'react-dom/client';import ProductEditor from './src/ProductEditor.jsx';import {measurementUnits,legacyMeasurementUnits} from './src/measurementUnits.js';
window.unitCalls=[];const request=async(path,options={})=>{window.unitCalls.push({path,...options});if(path==='/currency/settings')return {settings:{},catalog_commercial_enabled:false};if(path==='/products/units')return {units:window.expanded?measurementUnits:legacyMeasurementUnits};if(path==='/products')return {product_id:183};throw Error('Unexpected fixture route');};createRoot(document.getElementById('root')).render(<ProductEditor product={null} request={request} onSaved={async()=>{window.saved=true;}} onBack={()=>{}} onLife={()=>{}} notify={()=>{}}/>);`;
test('Measurement catalogue gates metre creation; desktop/mobile preserve kg/liter and zero initial stock',async()=>{
 const bundle=await build({stdin:{contents:fixture,resolveDir:process.cwd(),loader:'jsx'},bundle:true,write:false,format:'iife',define:{'import.meta.env':'{}'}});
 const browser=await chromium.launch({headless:true});
 try{for(const expanded of [false,true])for(const width of [1366,390]){
  const page=await browser.newPage({viewport:{width,height:900}});await page.setContent('<div id="root"></div>');await page.evaluate(value=>window.expanded=value,expanded);await page.addScriptTag({content:bundle.outputFiles[0].text});
  const select=page.locator('select[name=unit]');await select.waitFor();await page.waitForFunction(()=>window.unitCalls.some(x=>x.path==='/products/units'));
  if(expanded)await page.locator('option[value="metro"]').waitFor({state:'attached'});
  assert.equal(await select.locator('option[value="metro"]').count(),expanded?1:0);assert.equal(await select.locator('option[value="kg"]').count(),1);assert.equal(await select.locator('option[value="litro"]').count(),1);
  await select.selectOption(expanded?'metro':'kg');await page.getByLabel('Nombre',{exact:true}).fill('Synthetic measure product');await page.getByLabel('SKU',{exact:true}).fill('QA183');await page.getByLabel('Precio de lista (CLP)').fill('1000');
  await page.getByRole('button',{name:'Crear producto',exact:true}).click();await page.waitForFunction(()=>window.saved===true);
  const calls=await page.evaluate(()=>window.unitCalls.filter(x=>x.path==='/products'));assert.equal(calls.length,1);assert.equal(calls[0].body.sale_unit,expanded?'metro':'kg');assert.equal(calls[0].body.stock_qty,0);
  await page.close();
 }}finally{await browser.close();}
});
