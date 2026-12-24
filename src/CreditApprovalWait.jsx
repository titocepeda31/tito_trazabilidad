import React,{useEffect,useRef,useState} from 'react';
import {pesos} from './api.js';
const labels={pending:'Esperando autorización',approved:'Crédito autorizado',rejected:'Solicitud rechazada',expired:'Autorización vencida',completed:'Venta ya registrada',cancelled:'Solicitud cancelada'};
export default function CreditApprovalWait({body,request,busy,onFinish,onClear,submitPath='/credit/sales',requestId=body.request_id}){
 const [approval,setApproval]=useState(null),[error,setError]=useState(''),[working,setWorking]=useState(false),[missing,setMissing]=useState(false);
 const busyRef=useRef(busy);busyRef.current=busy;
 const ref=useRef(request),inFlight=useRef(false),mounted=useRef(false);ref.current=request;
 const path='/credit/approvals/mine/'+encodeURIComponent(requestId);
 async function check(create=false){
   if(inFlight.current||busyRef.current)return;inFlight.current=true;setWorking(true);setError('');
   try{
     let r;
     try{r=await ref.current(path);}catch(e){if(e.status!==404)throw e;if(!create){if(mounted.current)setMissing(true);return;}r=await ref.current(submitPath,{method:'POST',body:{...body,approval_action:'request'}});}
     if(!mounted.current)return;
     if(r.sale_id){setApproval({status:'completed',sale_id:r.sale_id});setMissing(false);return;}
     setApproval(r.approval);setMissing(false);
   }catch(e){if(mounted.current)setError(e.message);}finally{inFlight.current=false;if(mounted.current)setWorking(false);}
 }
 useEffect(()=>{mounted.current=true;void check(true);const timer=setInterval(()=>check(false),12000);return()=>{mounted.current=false;clearInterval(timer);};},[requestId,submitPath]);
 async function cancel(){
   if(inFlight.current||busy||!window.confirm('¿Cancelar esta solicitud sin registrar una venta?'))return;
   inFlight.current=true;setWorking(true);setError('');
   try{await ref.current(path+'/cancel',{method:'POST',body:{}});onClear();}
   catch(e){if(e.status===404&&missing)onClear();else if(mounted.current)setError(e.message);}
   finally{inFlight.current=false;if(mounted.current)setWorking(false);}
 }
 const status=approval?.status;
 return <section className="warning-box formstack"><strong>{labels[status]||'Solicitud de crédito'}</strong>
 {approval?.snapshot&&<p>Cliente: {approval.snapshot.client_name} · Total {pesos(approval.snapshot.total_clp)} · Pie {pesos(approval.snapshot.initial_payment_clp)} · Saldo {pesos(approval.snapshot.financed_clp)}</p>}
 {status==='pending'&&<p>El administrador debe revisar la operación en Autorizaciones. No se ha registrado una venta ni un cobro.</p>}
 {status==='approved'&&<p>{approval?.snapshot?.initial_payment_clp>0?'Confirma únicamente si recibiste el pie acordado.':'Crédito simple: no se registra dinero recibido al confirmar.'} La aprobación vence a los 15 minutos y no garantiza stock ni cupo si cambiaron.</p>}
 {approval?.decision_reason&&<p>Motivo: {approval.decision_reason}</p>}
 {error&&<p role="alert">{error}</p>}
 <div className="inline-actions">
 {['approved','completed'].includes(status)&&<button type="button" className="primary" disabled={busy||working} onClick={()=>onFinish(body)}>{busy?'Verificando…':status==='completed'?'Recuperar venta registrada':'Confirmar venta autorizada'}</button>}
 <button type="button" className="ghost" disabled={busy||working} onClick={()=>check(true)}>{working?'Consultando…':'Consultar / reenviar misma solicitud'}</button>
 {['rejected','expired','cancelled'].includes(status)?<button type="button" className="ghost" disabled={busy||working} onClick={onClear}>Volver a editar</button>:status!=='completed'&&<button type="button" className="ghost" disabled={busy||working} onClick={cancel}>Cancelar solicitud</button>}
 </div></section>;
}
