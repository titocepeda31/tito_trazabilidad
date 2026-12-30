import React,{useState} from 'react';
import RoleQuoteForm from '../src/RoleQuoteForm.jsx';
import QuoteFollowupsPanel from '../src/QuoteFollowupsPanel.jsx';
import QuoteMailPanel from '../src/QuoteMailPanel.jsx';
import {createRoot} from 'react-dom/client';
import QuotesPanel from '../src/QuotesPanel.jsx';
import '../src/styles.css';
import '../src/roles.css';
let quote={id:41,client_id:1,customer_name:'Cliente QA',customer_rut:'11111111-1',customer_email:'qa@example.invalid',total_clp:380000,status:'draft',revision:1,created_at:'2026-12-20 12:00:00',valid_until:'2099-12-31'};
const scenario=new URLSearchParams(window.location.search).get('scenario');
if(scenario?.startsWith('expired-')){quote={...quote,status:scenario==='expired-draft'?'draft':'accepted',valid_until:'2000-01-01'};}
if(['edit-sent','edit-accepted','edit-rejected','edit-conflict'].includes(scenario)){quote={...quote,status:scenario==='edit-conflict'?'accepted':scenario.slice(5)};}
let events=[{id:1,event_type:'created',created_at:'2026-12-20 12:00:00',actor_email:'qa@example.invalid'}];
const advances={received_clp:scenario==='expired-blocked'?100:0,refunded_clp:0,applied_clp:0,available_clp:0,movements:[]};
const items=[{id:1,product_id:1,product_name_snapshot:'Equipo QA',sale_unit:'unidad',quantity:'1.000',unit_price_clp:380000,list_price_clp:380000,subtotal_clp:380000,tax_treatment:'vat19',serial_control:0}];
let writes=0;
const statusRequests=[];
const mailMode=new URLSearchParams(window.location.search).get('mailMode');
const mailRequests=[];
let mailHistory=[];
let mailReads=0;
let releaseMail=null;
let manualRows=[];
async function request(path,options){
 if(path==='/products')return {products:[{id:1,name:'Equipo QA',price_clp:380000,sale_unit:'unidad'}]};
 if(path.startsWith('/quotes/agenda?')){
  const f=new URLSearchParams(path.split('?')[1]);
  const reminders=[{...quote,id:41,status:'accepted',valid_until:'2026-12-23',reason:'expired',validity_status:'expired',response_at:'2026-12-22'},{...quote,id:42,status:'sent',valid_until:'2026-12-27',reason:'soon',validity_status:'soon'},{...quote,id:43,status:'sent',valid_until:'2026-12-31',reason:'awaiting',validity_status:'valid'},{...quote,id:45,status:'rejected',valid_until:'2026-12-31',reason:'rejected',validity_status:'valid',response_at:'2026-12-23',rejection_reason:'Precio fuera de presupuesto'}].map(r=>{const f=manualRows.find(m=>m.quote_id===r.id&&m.status==='pending');return {...r,can_register:1,next_action_id:f?.id,next_action_note:f?.note,next_action_on:f?.due_on,next_action_responsible:f?.assigned_email};});
  const selected=reminders.filter(r=>f.get('filter')==='all'||r.validity_status===f.get('filter')||r.status===f.get('filter'));
  const page=Number(f.get('page'));
  return {rows:page===1?selected:[{...quote,id:44,status:'sent',reason:'awaiting',validity_status:'valid'}],counts:{total:5,sent:3,accepted:1,rejected:1,expired:1,soon:1},more:page===1&&f.get('filter')==='all',today:'2026-12-24'};
 }
 if(path==='/quotes/followups/quotes?client_id=1')return {rows:[{id:41,valid_until:'2026-12-31'}]};
 if(path==='/quotes/followups'&&options?.method==='POST'){writes++;manualRows.push({...options.body,id:1,customer_name:'Cliente QA',status:options.body.kind==='task'?'pending':'recorded',assigned_email:'qa@example.invalid',created_at:'2026-12-24 12:00:00',revision:0});return {ok:true};}
 if(path==='/quotes/followups/1/edit'){writes++;manualRows=manualRows.map(r=>({...r,...options.body,revision:1}));return {ok:true};}
 if(path==='/quotes/followups/1/close'){writes++;manualRows=manualRows.map(r=>({...r,status:options.body.status,close_note:options.body.note}));return {ok:true};}
 if(path.startsWith('/quotes/followups?'))return {rows:manualRows.filter(r=>new URLSearchParams(path.split('?')[1]).get('filter')===r.status),manual_ready:true,counts:{today:manualRows.filter(r=>r.status==='pending').length,overdue:0},assignees:[{id:1,email:'qa@example.invalid'}],actor_id:1,today:'2026-12-24',more:false};
 if(path==='/quotes'||path.startsWith('/quotes?'))return {quotes:[quote]};
 if(path.startsWith('/quotes/clients?q=')){const q=decodeURIComponent(path.split('=')[1]).toLowerCase();return {clients:[{id:1,name:'Cliente QA',rut:'11111111-1'},{id:2,name:'Otro cliente',rut:'22222222-2'}].filter(c=>(c.name+' '+c.rut).toLowerCase().includes(q))};}
 if(path==='/quotes/41/mail'&&mailMode){
  if(options?.method==='POST'){
   mailRequests.push(options.body);
   if(mailMode==='validation'&&mailRequests.length===1)throw Object.assign(Error('Confirma el destinatario de la cotización.'),{status:422});
   if(mailMode==='uncertain'&&mailRequests.length===1)throw Object.assign(Error('Conexión interrumpida'),{status:0});
   if(mailMode==='integrated-delayed')await new Promise(resolve=>{releaseMail=resolve});
   if(mailMode.startsWith('integrated')){
    quote={...quote,status:'sent',revision:quote.revision+1};
    events=[...events,{id:events.length+1,event_type:'email_queued',created_at:'2026-12-24'}];
   }
   mailHistory=[{id:1,quote_revision:quote.revision,status:'queued',recipient:options.body.recipient,created_at:'2026-12-24'}];return {status:'queued'};
  }
  mailReads++;
  return {ready:true,configured:true,eligible:true,recipient:mailMode==='blank'?null:'vigente@example.invalid',history:mailHistory,can_send:mailHistory.length===0};
 }
 if(path==='/quotes/41/mail')return {ready:true,configured:Boolean(scenario),eligible:!scenario,recipient:'qa@example.invalid',history:[],can_send:false};
 if(path==='/sales/bank-transfer-settings')return {reference_ready:true,reference_required:true};
 if(path==='/credit/installment-settings')return {available:false};
 if(path==='/currency/settings')return {quote_commercial_enabled:false,settings:{default_unit:'CLP'}};
 if(path==='/account/sales-location')return {warehouse_id:1,locations:[{id:1,name:'Bodega QA'}]};
 if(path==='/quotes/41')return {quote,items,events,advances,dispatches:[]};
 if(path==='/quotes/41/status'){
   statusRequests.push(options.body);if(scenario==='edit-conflict')throw Object.assign(Error('Revisión desactualizada'),{status:409});
   writes++;quote={...quote,status:options.body.status,revision:quote.revision+1};events=[...events,{id:events.length+1,event_type:quote.status,created_at:'2026-12-21 12:00:00'}];return {ok:true};
 }
 throw Error('Solicitud inesperada: '+path);
}
window.quoteWrites=()=>writes;
window.quoteStatusRequests=()=>statusRequests;
window.mailRequests=()=>mailRequests;
window.mailReads=()=>mailReads;
window.releaseMail=()=>releaseMail?.();
const layout=new URLSearchParams(window.location.search).get('layout');
const workspace=layout==='staff'?<RoleQuoteForm request={request} onSaved={()=>{}}/>:layout==='followups'?<QuoteFollowupsPanel quote={{...quote,status:'accepted'}} request={request} notify={()=>{}} onBack={()=>{}}/>:layout==='mail'?<div className="quote-module"><QuoteMailPanel quote={quote} request={request} notify={()=>{}} onDone={()=>{}}/></div>:<QuotesPanel products={[{id:1,name:'Equipo QA',sku:'EQ-QA',sale_unit:'unidad',price_clp:380000,stock_qty:10}]} request={request} notify={()=>{}} onSale={()=>{}} businessName="Empresa QA" staffMode={layout==='staff-detail'}/>;
function Workspace(){const [collapsed,setCollapsed]=useState(false);return <div className={collapsed?'app-shell sidebar-collapsed':'app-shell'}><aside className="sidebar"><button type="button" onClick={()=>setCollapsed(v=>!v)} aria-label="Alternar menú">Menú</button></aside><div className="content-shell"><main className="main-content">{workspace}</main></div></div>;}
createRoot(document.getElementById('root')).render(<Workspace/>);

