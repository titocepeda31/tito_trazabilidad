import React from 'react';
import {createRoot} from 'react-dom/client';
import ReturnsPanel from '../src/ReturnsPanel.jsx';
const mode=new URLSearchParams(location.search).get('mode');
const role=new URLSearchParams(location.search).get('role')||'admin';
let operation=role==='approver'?{id:4,sale_id:15,requested_by:12,operation_kind:'return',status:'pending',payload:{request_id:'12345678-1234-4234-8234-123456789abc',return_kind:'commercial',item_condition:'resellable',resolution:'refund',reason:'QA approved partial',inspection_confirmed:true,items:[{sale_item_id:5,quantity:1}]}}:null;
window.calls=[];window.notices=[];let note=false;
const env={environment:'development',production_enabled:false};
async function request(path,o){
 window.calls.push({path,method:o?.method||'GET',body:o?.body});
 if(path==='/returns/requests')return {ready:true,requests:operation?[{...operation,can_decide:role==='approver'&&operation.status==='pending'}]:[]};
 if(path==='/sales/15/return-requests'){operation={id:4,sale_id:15,requested_by:12,operation_kind:'return',status:'pending',payload:o.body.payload};return {ok:true,request_id:4,status:'pending'};}
 if(path==='/returns/requests/4/decision'){operation={...operation,status:o.body.approved?'approved':'rejected',decided_by:13};return {ok:true};}
 if(path==='/returns')return {returns:[]};
 if(path==='/returns/assessments')return {assessments:[]};
 if(path==='/credit/adjustments')return {adjustments:[]};
 if(path==='/sales/15/returns'){
  if(o?.method==='POST'){if(operation)operation={...operation,status:'completed'};await new Promise(r=>setTimeout(r,100));return {return_id:9,amount_clp:Number(o.body.items[0].quantity)*1190,restocked:true};}
  return {sale_id:15,sale_status:'completed',sale_created_at:new Date().toISOString().slice(0,19).replace('T',' '),items:[{sale_item_id:5,product_id:2,product_name_snapshot:'Producto QA',quantity:2,returned_qty:0,unit_price_clp:1190,sale_unit:'unidad'}],returns:[]};
 }
 if(path==='/dte/return-credit/customer_return/9')return {sale_id:15,source_id:9,source_kind:'customer_return',source:{amount_clp:1190,reason:'QA'},eligible:true,production_emission_enabled:false,test_enabled:true,test_original:{id:1,document_type:33,status:'provider_confirmed',folio:123,xml_sha256:'a'.repeat(64)},test_note:note?{id:2,return_id:9,document_type:61,status:'provider_confirmed',folio:124,matches_return:true}:null};
 if(path==='/sales/15/dte-test/auto'){if(mode==='timeout')throw Error('Timeout simulado');note=true;return {...env,ok:true,status:'provider_confirmed',folio:124};}
 if(path==='/sales/15/dte-test')return {...env,ready:true,enabled:true,lines:[],attempts:[{id:1,document_type:33,status:'provider_confirmed',folio:123,xml_sha256:'a'.repeat(64)},...(note?[{id:2,return_id:9,document_type:61,status:'provider_confirmed',folio:124}]:[])]};
 throw Error('Unexpected '+path);
}
createRoot(document.getElementById('root')).render(<ReturnsPanel isAdmin={role==='admin'} actorId={role==='approver'?13:role==='requester'?12:11} permissions={{can_approve_returns:role==='approver'}} documentScope="1:11" sales={[{id:15,total_clp:2380}]} initialSaleId={15} request={request} notify={(...a)=>window.notices.push(a)} onChange={async()=>{}} onOpenDte={()=>{}}/>);
