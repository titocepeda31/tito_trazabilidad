import {test} from 'node:test';
import assert from 'node:assert/strict';
import {build} from 'esbuild';
import {readFileSync,mkdirSync} from 'node:fs';
import {chromium} from 'playwright';

test('movement container: responsive, empty and populated with both sidebar states',async()=>{
 const bundle=await build({stdin:{contents:`
 import React from 'react';import {createRoot} from 'react-dom/client';
 import Shell from './tests/desktop-shell.jsx';import Summary from './src/FinancialSummary.jsx';
 const period={scope:'today',window_start_local:'2026-12-26T00:00:00-03:00',window_end_local:'2026-12-27T00:00:00-03:00'};
 const request=async path=>path.includes('financial-summary')?{summary:{...period,net_sales_clp:5000,net_collections_declared_clp:5000}}:{...period,page:1,page_size:50,has_next:false,totals:{count:window.empty?0:1,sales_clp:window.empty?0:5000,cash_clp:window.empty?0:5000},movements:window.empty?[]:[{kind:'sale',source_id:1,client_name:'Cliente ficticio QA',reference:'QA-123456789',amount_clp:5000,sales_delta_clp:5000,cash_delta_clp:5000,display_method:'efectivo',operator:'Operador QA'}]};
 createRoot(document.getElementById('root')).render(<Shell><Summary request={request} variant="compact" view="breakdown"/></Shell>);
 `,resolveDir:process.cwd(),loader:'jsx'},bundle:true,write:false,format:'iife',define:{'import.meta.env':'{}'},loader:{'.css':'empty'}});
 const css=['src/styles.css','src/roles.css','src/financial-movements.css'].map(p=>readFileSync(p,'utf8').replace(/^@import[^\n]*\n/gm,'')).join('\n');
 const browser=await chromium.launch({headless:true});mkdirSync('test-results/financial-movements',{recursive:true});
 try{for(const width of [1920,1366,390])for(const collapsed of [false,true])for(const empty of [false,true]){
  const page=await browser.newPage({viewport:{width,height:width===390?844:width===1366?768:1080}});page.setDefaultTimeout(10000);
  const errors=[];page.on('pageerror',e=>errors.push(e.message));await page.route('**/*',r=>r.abort());
  await page.setContent('<div id="root"></div>');await page.evaluate(empty=>window.empty=empty,empty);
  await page.addStyleTag({content:css});await page.addScriptTag({content:bundle.outputFiles[0].text});
  await page.getByText(empty?'No hay movimientos para estos filtros.':'Cliente ficticio QA',{exact:true}).waitFor();
  if(collapsed)await page.locator('.sidebar-toggle').evaluate(button=>button.click());
  const metrics=await page.locator('.finance-movement-panel').evaluate(e=>{
   const r=e.getBoundingClientRect(),s=getComputedStyle(e);
   return {border:s.borderTopStyle,radius:parseFloat(s.borderRadius),padding:parseFloat(s.paddingLeft),overflow:document.documentElement.scrollWidth>innerWidth,contained:[...e.children].every(c=>{const b=c.getBoundingClientRect();return b.left>=r.left&&b.right<=r.right+1;})};
  });
  assert.deepEqual(errors,[]);assert.equal(metrics.border,'solid');assert.ok(metrics.radius>=10&&metrics.padding>=14);assert.equal(metrics.overflow,false);assert.equal(metrics.contained,true);
  await page.locator('.finance-movement-panel').screenshot({path:`test-results/financial-movements/${width}-${collapsed?'collapsed':'expanded'}-${empty?'empty':'rows'}.png`});
  await page.close();
 }}finally{await browser.close();}
});
