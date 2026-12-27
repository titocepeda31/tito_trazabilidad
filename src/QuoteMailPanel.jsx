import React,{useEffect,useRef,useState} from 'react';
import {newId} from './api.js';
import {quoteDateInChile} from './quoteDates.js';
const names={queued:'Correo aceptado por el servidor',failed:'Envío fallido',reserved:'Resultado pendiente de conciliación',stale:'Revisión reemplazada durante el envío'};
export default function QuoteMailPanel(props){
 return <QuoteMailForm key={props.quote.id+':'+props.quote.revision} {...props}/>;
}
function QuoteMailForm({quote,request,notify,onDone}){
 const [info,setInfo]=useState(null),[error,setError]=useState(''),[busy,setBusy]=useState(false);
 const [recipient,setRecipient]=useState('');
 const validRecipient=/^[A-Za-z0-9._+-]+@[A-Za-z0-9.-]+\.[A-Za-z0-9.-]+$/.test(recipient.trim())&&recipient.trim().length<=254;
 const pending=useRef(null),lock=useRef(false);
 const expired=['draft','sent','accepted'].includes(quote.status)&&Boolean(quote.valid_until)&&quote.valid_until<quoteDateInChile();
 useEffect(()=>{let active=true;setInfo(null);setRecipient('');setError('');pending.current=null;request('/quotes/'+quote.id+'/mail').then(x=>{if(active){setInfo(x);setRecipient(x.recipient||'')}}).catch(e=>{if(active)setError(e.message)});return()=>{active=false}},[quote.id,quote.revision]);
 async function send(){
   if(lock.current||expired||!info?.can_send||!validRecipient)return;
   if(!pending.current&&!window.confirm('¿Enviar esta revisión al correo '+recipient.trim()+' con enlace personal de respuesta?'))return;
   lock.current=true;setBusy(true);setError('');
   const body=pending.current||(pending.current={request_id:newId(),revision:Number(quote.revision),recipient:recipient.trim()});
   try{const result=await request('/quotes/'+quote.id+'/mail',{method:'POST',body});pending.current=null;notify(names[result.status]||'Resultado registrado');await onDone();setInfo(await request('/quotes/'+quote.id+'/mail'))}
   catch(e){
     // Validation is definitive and precedes reservation; uncertain results keep the identical request.
     if(e.status===422)pending.current=null;
     setError(e.message);try{setInfo(await request('/quotes/'+quote.id+'/mail'))}catch{}
   }
   finally{lock.current=false;setBusy(false)}
 }
 return <section className="panel pad formstack quote-mail-form"><h3>Enviar desde el sistema</h3>
 {error&&<p role="alert" className="warning-box">{error}</p>}
 {!info?<p className="helper">Consultando disponibilidad del correo…</p>:<>
 <div className="quote-mail-controls"><label>Correo del destinatario<input type="email" maxLength={254} disabled={busy||Boolean(pending.current)} value={recipient} onChange={e=>setRecipient(e.target.value)} placeholder="correo@ejemplo.cl"/></label>
 {expired?<p className="warning-box" role="status">Envío bloqueado: cotización vencida. Renueva la vigencia para enviar una nueva revisión.</p>:!info.ready?<p className="helper">Requiere instalación de SQL 106.</p>:!info.configured?<p className="helper">El correo directo todavía no está configurado para esta empresa.</p>:!validRecipient?<p className="helper">Ingresa un correo válido para este envío.</p>:!info.eligible?<p className="helper">Disponible para cotizaciones vigentes en pesos, en borrador o enviadas.</p>:null}
 <button type="button" className="primary" disabled={busy||expired||!info.can_send||!validRecipient} onClick={send}>{busy?'Enviando…':'Enviar cotización por correo'}</button></div>
 <p className="helper">Incluye el detalle y un enlace personal para aceptar o rechazar. Puedes cambiar el correo solo para este envío, sin modificar la ficha del cliente. El envío no equivale a aceptación ni garantiza la entrega en la bandeja del cliente.</p>
 {info.history?.length>0&&<><h4>Historial de correo</h4>{info.history.map(h=><p key={h.id}>{names[h.status]||h.status} · rev. {h.quote_revision} · {h.recipient} · {h.created_at}{h.decision?' · '+(h.decision==='accepted'?'Aceptada por cliente':'Rechazada por cliente'):''}</p>)}</>}
 </>}
 </section>
}
