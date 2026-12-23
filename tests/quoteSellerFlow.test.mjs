// Browser-free component tests; no DOM, Chromium, network or screenshots.
import {test,after} from 'node:test';
import assert from 'node:assert/strict';
import {createRequire} from 'node:module';
import {resolve} from 'node:path';
import {unlinkSync,readFileSync} from 'node:fs';
import {terminalVerified,cashSessionVerified,mustVerifyTerminalBeforeMutation} from '../src/terminalSalesGate.js';
import {build} from 'esbuild';
const root=process.env.QUOTE_UI_TEST_ROOT||process.cwd();
const output=resolve(root,'.quote-seller-test.cjs');
await build({stdin:{contents:"export {default as Conversion} from './src/QuoteConversionPanel.jsx'; export {default as Quotes} from './src/QuotesPanel.jsx';",resolveDir:process.cwd(),loader:'jsx'},define:{'import.meta.env':'{}'},bundle:true,platform:'node',format:'cjs',outfile:output,external:['react','react-dom','react-dom/*'],loader:{'.css':'empty'}});
const require=createRequire(output),React=require('react'),{create,act}=require('react-test-renderer'),{Conversion,Quotes}=require(output);
after(()=>unlinkSync(output));
global.window={confirm:()=>true};global.sessionStorage={getItem:()=>null};
const quote={id:41,client_id:101,customer_name:'Cliente QA',total_clp:1000,status:'accepted',revision:2,created_at:'2026-12-01',valid_until:'2099-12-31',created_by_email:'author@example.invalid'};
const data={quote,items:[{id:1,product_id:901,product_name_snapshot:'Producto QA',sale_unit:'unidad',quantity:1,unit_price_clp:1000,list_price_clp:1000,subtotal_clp:1000,serial_control:0}],events:[],advances:{received_clp:0,refunded_clp:0,applied_clp:0,available_clp:0}};
const locations=[{id:901,name:'Local QA'}];
const label=n=>n.children.map(c=>typeof c==='string'?c:label(c)).join('');
const button=(r,text)=>r.root.findAllByType('button').find(n=>label(n)===text);
const click=async(r,text)=>{const b=button(r,text);assert.ok(b,'Missing button '+text);assert.ok(!b.props.disabled);await act(async()=>{await b.props.onClick();});};
const baseRequest=async path=>path==='/sales/bank-transfer-settings'?{reference_ready:true}:{};
test('closed cash: explicit choices, cancel preserves selections; resume does not auto-submit or duplicate',async()=>{
 let open=false,cashVisits=0,sales=0,done=0;const writes=[];
 const request=async(path,options)=>{if(path.endsWith('/convert')){writes.push(options.body);if(!open)throw Object.assign(new Error('Caja cerrada'),{status:409,code:'QUOTE_CASH_CLOSED'});sales++;return {ok:true,sale_id:99};}return baseRequest(path);};
 let r;const render=active=>React.createElement('div',{hidden:!active},React.createElement(Conversion,{data,request,notify:()=>{},locations,initialLocation:901,staffMode:true,onOpenCash:()=>{cashVisits++;},onDone:()=>{done++;}}));
 await act(async()=>{r=create(render(true));});
 await click(r,'Revisar borrador de venta');await click(r,'Confirmar venta');
 assert.match(JSON.stringify(r.toJSON()),/No tienes una caja abierta/);assert.equal(cashVisits,0);assert.equal(sales,0);
 await click(r,'Cancelar');assert.equal(r.root.findByProps({value:'efectivo'}).props.value,'efectivo');assert.equal(cashVisits,0);
 await click(r,'Confirmar venta');await click(r,'Ir a abrir caja');assert.equal(cashVisits,1);
 await act(async()=>{r.update(render(false));});open=true;await act(async()=>{r.update(render(true));});
 assert.equal(sales,0);await click(r,'Confirmar venta');assert.equal(sales,1);assert.equal(done,1);assert.deepEqual(writes[0],writes.at(-1));
 await act(async()=>r.unmount());
});
test('seller shares existing history/detail/conversion without administrative actions or credit',async()=>{
 const reads=[];const request=async path=>{reads.push(path);if(path.startsWith('/quotes?')||path==='/quotes')return {quotes:[quote],next_before:40};if(path==='/quotes/41')return data;if(path==='/account/sales-location')return {warehouse_id:901,locations};return baseRequest(path);};
 let r;await act(async()=>{r=create(React.createElement(Quotes,{products:[],request,notify:()=>{},staffMode:true}));await new Promise(r=>setTimeout(r,220));});
 assert.ok(button(r,'Cargar más cotizaciones'));assert.equal(button(r,'Agenda comercial'),undefined);
 await click(r,'Ver');assert.equal(button(r,'Envío y aceptación'),undefined);assert.equal(button(r,'Anticipos'),undefined);await click(r,'Venta y reservas');assert.equal(button(r,'Reservar para entrega posterior'),undefined);await click(r,'Preparar venta');
 assert.equal(r.root.findByProps({value:'credito'}).props.disabled,true);assert.match(JSON.stringify(r.toJSON()),/Crédito y aplicación de anticipos requieren administrador/);
 await act(async()=>r.unmount());
});
test('search and status filters reach server history beyond the first page',async()=>{
 const reads=[];const request=async path=>{reads.push(path);return path.startsWith('/quotes')?{quotes:[],next_before:null}:{locations};};let r;
 await act(async()=>{r=create(React.createElement(Quotes,{products:[],request,notify:()=>{},staffMode:true}));});
 await act(async()=>{r.root.findByProps({'aria-label':'Buscar cotizaciones'}).props.onChange({target:{value:'Cliente antiguo'}});await new Promise(r=>setTimeout(r,230));});
 await act(async()=>{r.root.findByType('select').props.onChange({target:{value:'accepted'}});await new Promise(r=>setTimeout(r,230));});
 assert.ok(reads.some(p=>p.includes('q=Cliente+antiguo')&&p.includes('status=accepted')));await act(async()=>r.unmount());
});

// Exercise App's actual preflight function without mounting the unrelated workspace.
test('App quote gate blocks before POST, never redirects or retries, including a late drawer closure',async()=>{
 const source=readFileSync('src/main.jsx','utf8');const start=source.indexOf('  async function request(path, options = {}) {');const end=source.indexOf('  async function refresh(',start);assert.ok(start>0&&end>start);
 const status={feature_ready:true,access_mode:'user',location:{warehouse_id:901}};
 const openCash={warehouse_id:901,session:{status:'open',id:1,drawer_id:1,warehouse_id:901}};
 let cash={session:null},calls=[],redirects=0,lateClose=false;
 class ApiError extends Error{constructor(message,status){super(message);this.status=status;}}
 const api=async(path,options)=>{calls.push([path,options]);if(path==='/account/terminal-status')return status;if(path==='/cash/current')return cash;if(lateClose){cash={session:null};throw new ApiError('Abre tu turno de caja',409);}return {ok:true};};
 const deps={api,token:'QA-only',setTerminalStatus:()=>{},setCashStatus:()=>{},terminalVerified,cashSessionVerified,mustVerifyTerminalBeforeMutation,ApiError,goCash:()=>{redirects++;},endSession:()=>{}};
 const request=new Function(...Object.keys(deps),source.slice(start,end)+';return request;')(...Object.values(deps));
 await assert.rejects(request('/quotes/41/convert',{method:'POST',body:{}}),e=>e.code==='QUOTE_CASH_CLOSED');assert.equal(redirects,0);assert.equal(calls.filter(([p])=>p==='/quotes/41/convert').length,0);
 cash=openCash;calls=[];await request('/quotes/41/convert',{method:'POST',body:{}});assert.equal(calls.filter(([p])=>p==='/quotes/41/convert').length,1);
 lateClose=true;calls=[];await assert.rejects(request('/quotes/41/convert',{method:'POST',body:{}}),e=>e.code==='QUOTE_CASH_CLOSED');assert.equal(calls.filter(([p])=>p==='/quotes/41/convert').length,1);assert.equal(redirects,0);
});
