import React from 'react';
import {createRoot} from 'react-dom/client';
import AdvanceReversals from '../src/AdvanceReversals.jsx';
import '../src/styles.css';
const mode=new URLSearchParams(location.search).get('mode');
const root='/dte/advance-reversals';
const base=root+'/41';
const hash='a'.repeat(64);
let executed=false,saved=false,confirmed=false,note=false;
const calls=[];
window.reversalCalls=calls;
window.reconcileNote=()=>{note=true;};
const result={kind:'advance_commercial_v1',return_id:31,amount_clp:1190,commission_estimate:{available:true,estimated_clp:48}};
const snapshot={sale_id:41,reason:'Devolución QA',lines:[{sale_item_id:1,dispatch_id:22,name:'Equipo QA',commitment_release:0,physical_return_required:1000,units:[{serial_number:'QA-SERIE-1'}],pending_after:0}]};
const record=()=>({id:12,proposal_sha256:hash,snapshot,execution:executed?{id:24,result,already_recorded:true}:null,execution_enabled:false});
const status=()=>({return_id:31,amount_clp:1190,method:mode==='cash'?'efectivo':'transferencia',refund_status:confirmed?'confirmed':'pending',note:note?{id:13,folio:100}:null,refund_reference:confirmed&&mode!=='cash'?'QA-REF-1':null});
async function request(path,opts){
  calls.push({path,body:opts?.body?structuredClone(opts.body):null});
  if(path===root+'/settings')return {enabled:true,journal_ready:true,qa_execution_enabled:mode!=='disabled',execution_enabled:false};
  if(path===base)return {context:{sale_id:41,client_name:'Cliente QA',warehouse_id:7,balances:{1:{sale_item_id:1,name:'Equipo QA',sale_unit:'unidad',sold:1000,delivered:1000,cancelled:0,dispatches:{22:{dispatch_id:22,quantity:1000,returned:executed?1000:0,serial_control:true,units:{9:{unit_id:9,serial_number:'QA-SERIE-1'}},returned_units:executed?{9:true}:{}}}}}},history:saved?[{id:12,reason:'Devolución QA',created_at:'2026-12-27'}]:[]};
  if(path===base+'/preview')return {snapshot,preview_hash:hash,execution_enabled:false,financial_estimate:{available:true,estimated_cancellation_clp:0,estimated_return_clp:1190,estimated_gross_clp:1190}};
  if(path===base+'/plans'){saved=true;return record();}
  if(path===base+'/plans/12')return record();
  if(path===base+'/plans/12/execute-qa'){
    if(executed)return {id:24,result,already_recorded:true};
    executed=true;
    if(mode==='retry')throw new Error('Resultado no confirmado');
    return {id:24,result,already_recorded:false};
  }
  if(path===base+'/returns/31')return status();
  if(path===base+'/returns/31/refund-qa'){
    if(!note)throw Error('Falta NC');
    if(confirmed)return {...status(),already_recorded:true};
    confirmed=true;
    if(mode==='retry')throw new Error('Resultado no confirmado');
    return status();
  }
  throw Error('Ruta inesperada '+path);
}
createRoot(document.getElementById('root')).render(<AdvanceReversals request={request} initialSale={41}/>);
