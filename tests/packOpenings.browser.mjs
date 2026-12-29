import {test} from 'node:test';
import assert from 'node:assert/strict';
import {build} from 'esbuild';
import {chromium} from 'playwright';
const fixture=`import React from 'react';import {createRoot} from 'react-dom/client';import Panel from './src/PackOpeningPanel.jsx';
const changes=[{product_id:1,name:'Caja QA',location_before:1,location_after:0},{product_id:2,name:'Unidad QA',location_before:0,location_after:6}];
const cost={total_clp:{numerator:4000,denominator:1},unit_clp:{numerator:2000,denominator:3}};
window.qa={writes:[],history:[],fail:true,notices:[]};
async function request(path,o={}){if(path==='/pack-openings'&&!o.method)return {links:[{id:1,box_product_id:1,unit_product_id:2,units_per_box:6,box_name:'Caja QA',unit_name:'Unidad QA'}],history:window.qa.history};
if(path.startsWith('/pack-openings/sources'))return {sources:[{id:7,receipt_id:8,quantity:1,opened:0,document_number:'QA-001'}]};
if(path==='/pack-openings/preview')return {preview:{boxes:1,units:6,units_per_box:6,warehouse_name:'Local',cost,changes},preview_hash:'a'.repeat(64)};
if(path==='/pack-openings'&&o.method==='POST'){window.qa.writes.push(o.body);if(window.qa.fail){window.qa.fail=false;throw Error('Respuesta perdida');}window.qa.history=[{id:1,request_id:o.body.request_id,created_at:'2026-12-29 15:00:00',opening:{boxes:1,units:6,warehouse_name:'Local',actor_email:'admin@example.invalid',cost,changes}}];return {already_recorded:true};}
if(path==='/pack-links')return {link_id:1};throw Error('Unexpected '+path);}
createRoot(document.getElementById('root')).render(<Panel request={request} notify={m=>window.qa.notices.push(m)} warehouses={[{id:901,name:'Local',is_active:1}]} stocks={[{product_id:1,name:'Caja QA',sale_unit:'unidad',is_active:1},{product_id:2,name:'Unidad QA',sale_unit:'unidad',is_active:1}]} businessId={1}/>);`;
test('Opening preview, explicit consent and exact retry survive reload on desktop/mobile',async()=>{
 const bundle=await build({stdin:{contents:fixture,resolveDir:process.cwd(),loader:'jsx'},bundle:true,write:false,format:'iife',define:{'import.meta.env.VITE_API_BASE_URL':'""'},loader:{'.css':'empty'}});
 const browser=await chromium.launch({headless:true});
 try{for(const width of [1366,390]){
   const context=await browser.newContext({viewport:{width,height:900}});const page=await context.newPage();
   await page.route('https://qa.invalid/**',r=>r.fulfill({contentType:'text/html',body:'<div id="root"></div>'}));
   await page.goto('https://qa.invalid/');await page.addScriptTag({content:bundle.outputFiles[0].text});
   await page.getByLabel(/^Caja a abrir/).selectOption('1');await page.getByLabel(/^Bodega/).selectOption('901');
   await page.getByLabel(/^Recepción de origen/).selectOption('7');
   await page.getByRole('button',{name:'Revisar apertura',exact:true}).click();
   const confirm=page.getByRole('button',{name:'Confirmar apertura interna',exact:true});await confirm.waitFor();assert.equal(await confirm.isDisabled(),true);
   assert.equal(await page.evaluate(()=>window.qa.writes.length),0);
   await page.getByRole('checkbox').check();await confirm.click();await page.getByText('Respuesta perdida',{exact:true}).waitFor();
   const first=await page.evaluate(()=>window.qa.writes[0]);assert.equal(first.boxes,1);assert.equal(first.confirm_receipt_origin,true);
   await page.reload();await page.addScriptTag({content:bundle.outputFiles[0].text});await page.evaluate(()=>window.qa.fail=false);
   await page.getByRole('button',{name:'Reintentar apertura',exact:true}).click();await page.getByText(/admin@example.invalid/).waitFor();
   assert.deepEqual(await page.evaluate(()=>window.qa.writes[0]),first);assert.equal(await page.evaluate(()=>sessionStorage.getItem('tito_pack_opening_1')),null);
   await context.close();
 }}finally{await browser.close();}
});
