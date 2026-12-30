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
 assert.equal(r.root.findByProps({value:'credito'}).props.disabled,true);assert.match(JSON.stringify(r.toJSON()),/El crédito requiere permiso y autorización individual/);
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
 const source=readFileSync('src/main.jsx','utf8');const start=source.indexOf('  async function request(path, options = {}) {');const end=source.indexOf('\n  async function ',start+1);assert.ok(start>0&&end>start);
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

test('quote mixed payments reuse POS distribution and keep company pilot restrictions',async()=>{
 let r;const writes=[];const request=async(path,options)=>{
  if(path==='/sales/mixed-payment-preview'){return {preview_only:true,sale_enabled:false,cash_transfer_review_enabled:false,mixed_draft_allowed:true,plan:{total_clp:1000,received_clp:1000,financed_clp:0,cash_clp:400,noncash_clp:600,lines:options.body.payments}};}
  if(path==='/quotes/41/convert'){writes.push(options.body);return {ok:true,sale_id:123};}return baseRequest(path);
 };
 await act(async()=>{r=create(React.createElement(Conversion,{data,request,notify:()=>{},locations,initialLocation:901,staffMode:true,onDone:()=>{}}));});
 await act(async()=>r.root.findByProps({value:'efectivo'}).props.onChange({target:{value:'mixto'}}));
 assert.equal(r.root.findAllByProps({value:'mixto'}).filter(n=>n.type==='option').length,1);
 assert.equal(r.root.findAllByType('input').some(n=>n.props.max===999&&n.props.type==='number'),false,'mixed downpayment not offered');
 const change=async(label,value)=>act(async()=>r.root.findByProps({'aria-label':label}).props.onChange({target:{value}}));
 await change('Monto 1','400');await change('Monto 2','600');
 await click(r,'Validar distribución (sin cobrar)');assert.equal(writes.length,0);
 await click(r,'Revisar borrador de venta mixta');assert.equal(writes.length,0);assert.ok(button(r,'Descargar borrador PDF'));assert.equal(button(r,'Confirmar venta'),undefined);await click(r,'Continuar al cobro');assert.ok(button(r,'Confirmar venta').props.disabled);await change('Referencia de cobro 2','QA123-MIX');await click(r,'Confirmar venta');
 assert.equal(writes.length,1);assert.equal(writes[0].payment_method,'mixto');assert.equal(writes[0].financed_clp,0);assert.equal(writes[0].payments[1].reference,'QA123-MIX');
 await act(async()=>r.unmount());
});
test('credit with one-medium pie reuses individual approval before quote conversion',async()=>{
 let r,status='pending',sales=0;const writes=[];
 const request=async(path,options)=>{
  if(path==='/credit/installment-settings')return {available:true,approval_available:true,approval_required:true};
  if(path.startsWith('/credit/approvals/mine/')){if(!writes.length)throw Object.assign(Error('Missing'),{status:404});return {approval:{id:1,status,snapshot:{client_name:'QA',total_clp:1000,initial_payment_clp:400,financed_clp:600}}};}
  if(path==='/quotes/41/convert'){writes.push(options.body);if(options.body.approval_action==='request')return {approval:{id:1,status:'pending'}};sales++;return {ok:true,sale_id:124};}return baseRequest(path);
 };
 await act(async()=>{r=create(React.createElement(Conversion,{data,request,notify:()=>{},locations,initialLocation:901,staffMode:true,onDone:()=>{}}));});
 await act(async()=>r.root.findByProps({value:'efectivo'}).props.onChange({target:{value:'credito'}}));
 assert.match(JSON.stringify(r.toJSON()),/Crédito interno · pie inicial y cuotas/);
 const change=async(predicate,value)=>act(async()=>r.root.findAllByType('input').find(predicate).props.onChange({target:{value}}));
 await change(n=>n.props.type==='number'&&n.props.max===999,'400');
 await act(async()=>r.root.findAllByType('select').find(n=>n.props.value==='transferencia').props.onChange({target:{value:'efectivo'}}));
 await change(n=>n.props.type==='number'&&n.props.max==='36','1');
 await change(n=>n.props.type==='date','2099-01-01');await click(r,'Generar calendario mensual');
 await click(r,'Revisar borrador de venta');await click(r,'Solicitar autorización');
 assert.equal(sales,0);assert.equal(writes.length,1);assert.equal(writes[0].approval_action,'request');assert.equal(writes[0].initial_payment_method,'efectivo');assert.ok(writes[0].credit_request_id);
 status='approved';await click(r,'Consultar / reenviar misma solicitud');await click(r,'Confirmar venta autorizada');
 assert.equal(sales,1);assert.equal(writes.length,2);assert.equal(writes[1].credit_request_id,writes[0].credit_request_id);assert.equal(writes[1].approval_action,undefined);assert.equal(writes[1].installments[0].amount_clp,600);
 await act(async()=>r.unmount());
});
test('pending quote credit can resume by its scoped saved request after leaving the form',async()=>{
 const saved={warehouse_id:901,payment_method:'credito',credit_request_id:'QA123-SAVED',due_date:'2099-01-01',initial_payment_clp:400,initial_payment_method:'efectivo',installments:[{due_on:'2099-01-01',amount_clp:600}],serial_items:[]};
 const storage=new Map([['tito_quote_credit:1:17:41',JSON.stringify(saved)]]);const original=global.sessionStorage;
 global.sessionStorage={getItem:k=>storage.get(k)||null,setItem:(k,v)=>storage.set(k,v),removeItem:k=>storage.delete(k)};
 const sent=[];let r;
 try{
 const request=async(path,options)=>{if(path==='/credit/approvals/mine/QA123-SAVED')return {approval:{id:1,status:'approved'}};if(path==='/quotes/41/convert'){sent.push(options.body);return {ok:true,sale_id:125,already_recorded:true};}return baseRequest(path);};
 await act(async()=>{r=create(React.createElement(Conversion,{data,request,notify:()=>{},locations,initialLocation:901,staffMode:true,operationScope:'1:17',onDone:()=>{}}));});
 await click(r,'Confirmar venta autorizada');assert.deepEqual(sent,[saved]);assert.equal(storage.has('tito_quote_credit:1:17:41'),false);
 }finally{if(r)await act(async()=>r.unmount());global.sessionStorage=original;}
});
test('failed authorized credit confirmation shows the blocking error and status lookup',async()=>{
 const saved={warehouse_id:901,payment_method:'credito',credit_request_id:'QA123-BLOCKED',due_date:'2099-01-01',initial_payment_clp:400,initial_payment_method:'efectivo',installments:[{due_on:'2099-01-01',amount_clp:600}],serial_items:[]};
 const storage=new Map([['tito_quote_credit:1:17:41',JSON.stringify(saved)]]),original=global.sessionStorage;
 global.sessionStorage={getItem:k=>storage.get(k)||null,setItem:(k,v)=>storage.set(k,v),removeItem:k=>storage.delete(k)};
 let r,lookups=0,completed=0;const posts=[];
 try{
 const request=async(path,options)=>{if(path==='/credit/approvals/mine/QA123-BLOCKED')return {approval:{id:1,status:'approved'}};if(path==='/quotes/41/convert'){posts.push(options.body);throw Object.assign(Error('Cambió la revisión de la cotización. Solicita una nueva autorización.'),{status:409});}return baseRequest(path);};
 await act(async()=>{r=create(React.createElement(Conversion,{data,request,notify:()=>{},locations,initialLocation:901,staffMode:true,operationScope:'1:17',onDone:()=>{completed++;},onCheck:()=>{lookups++;}}));});
 await click(r,'Confirmar venta autorizada');assert.match(JSON.stringify(r.toJSON()),/Cambió la revisión de la cotización/);assert.deepEqual(posts,[saved]);assert.equal(completed,0);
 await click(r,'Consultar estado de cotización');assert.equal(lookups,1);assert.equal(posts.length,1);
 }finally{if(r)await act(async()=>r.unmount());global.sessionStorage=original;}
});
test('cash/card preview uses its independent authorization result and submits the card instrument',async()=>{
 let r;const sent=[];const request=async(path,options)=>{if(path==='/sales/mixed-payment-preview')return {preview_only:true,sale_enabled:false,cash_transfer_review_enabled:false,mixed_review_enabled:false,mixed_draft_allowed:true,plan:{total_clp:1000,received_clp:1000,financed_clp:0,cash_clp:400,noncash_clp:600,lines:options.body.payments}};if(path==='/quotes/41/convert'){sent.push(options.body);return {ok:true,sale_id:126};}return baseRequest(path);};
 await act(async()=>{r=create(React.createElement(Conversion,{data,request,notify:()=>{},locations,initialLocation:901,staffMode:true,onDone:()=>{}}));});
 await act(async()=>r.root.findByProps({value:'efectivo'}).props.onChange({target:{value:'mixto'}}));
 const change=async(label,value)=>act(async()=>r.root.findByProps({'aria-label':label}).props.onChange({target:{value}}));
 await change('Medio 2','debito');await change('Monto 1','400');await change('Monto 2','600');
 await click(r,'Validar distribución (sin cobrar)');assert.equal(sent.length,0);await click(r,'Revisar borrador de venta mixta');await click(r,'Continuar al cobro');assert.ok(button(r,'Confirmar venta').props.disabled);await change('Referencia de cobro 2','QA-CARD-REF');await click(r,'Confirmar venta');
 assert.equal(sent[0].payments[1].method,'debito');assert.equal(sent[0].financed_clp,0);await act(async()=>r.unmount());
});

test('direct transfer draft before collection; ambiguous retry preserves exact reference',async()=>{
 let r;const writes=[];
 const request=async(path,options)=>{
  if(path==='/sales/bank-transfer-settings')return {reference_ready:true,reference_required:true};
  if(path==='/quotes/41/convert'){writes.push(options.body);if(writes.length===1)throw Error('Interrupción de red');return {ok:true,sale_id:127};}
  return baseRequest(path);
 };
 await act(async()=>{r=create(React.createElement(Conversion,{data,request,notify:()=>{},locations,initialLocation:901,staffMode:true,onDone:()=>{}}));});
 await act(async()=>r.root.findByProps({value:'efectivo'}).props.onChange({target:{value:'transferencia'}}));
 await click(r,'Revisar borrador de venta');assert.equal(writes.length,0);assert.ok(button(r,'Descargar borrador PDF'));
 await click(r,'Continuar al cobro');assert.ok(button(r,'Confirmar venta').props.disabled);
 await act(async()=>r.root.findByProps({'aria-label':'Referencia de cobro 1'}).props.onChange({target:{value:'qa-tx-1'}}));
 await click(r,'Confirmar venta');assert.equal(writes.length,1);assert.equal(writes[0].bank_reference,'QA-TX-1');
 await click(r,'Reintentar la misma operación');assert.deepEqual(writes[1],writes[0]);
 await act(async()=>r.unmount());
});
