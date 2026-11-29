import React,{useRef,useState} from 'react';
import {newId} from './api.js';
export default function MonthlyClosureControls({month,closure,request,onLoad,busy}){
 const [reason,setReason]=useState(''),[working,setWorking]=useState(false),[error,setError]=useState('');
 const pending=useRef(null);
 const locked=busy||working||Boolean(pending.current);
 async function run(kind){
   if(working)return;
   let op=pending.current;
   if(!op){
     if(reason.trim().length<(kind==='reopen'?5:3))return;
     if(!window.confirm(kind==='close'?'¿Guardar una versión inmutable del informe mensual? No bloquea todas las operaciones ni sustituye al contador.':'¿Reabrir el cierre vigente? La versión anterior seguirá disponible.'))return;
     op={kind,body:{month,reason:reason.trim(),request_id:newId(),...(kind==='close'?{expected:closure.expected}:{closure_id:Number(closure.selected_id)})}};pending.current=op;
   }
   setWorking(true);setError('');
   try{const r=await request('/reports/monthly-collections/'+op.kind,{method:'POST',body:op.body});if(!r.ok||!r.closure_id)throw new Error('Respuesta no confirmada');pending.current=null;setReason('');await onLoad();}
   catch(e){const known=e.status>=400&&e.status<500&&![408,429].includes(e.status);if(known)pending.current=null;setError(known?e.message:'Resultado incierto. Reintenta la misma solicitud.');}
   finally{setWorking(false);}
 }
 if(!closure)return null;
 return <section className="panel pad formstack"><h4>Cierre operativo mensual</h4>{!closure.enabled?<p className="warning-box">Instala SQL 046 para guardar cierres versionados.</p>:<><p>{closure.state==='closed'?'Período con informe cerrado':'Período abierto'}{closure.selected_id?' · Consultando versión guardada':''}</p><p className="helper">Congela la información del informe y su tasa UF. No impide registrar operaciones nuevas ni constituye cierre tributario.</p>{closure.history?.length>0&&<><label>Versión consultada<select value={closure.selected_id??''} disabled={locked} onChange={e=>onLoad(e.target.value||null).catch(()=>{})}><option value="">Vista vigente</option>{closure.history.map(h=><option key={h.id} value={h.id}>Versión {h.revision} · {h.created_at}{h.reopened_at?' · Reabierta':''}</option>)}</select></label>{closure.history.map(h=><details key={h.id}><summary>Versión {h.revision} · {h.closed_by_email||h.closed_by}</summary><p>Cierre: {h.created_at} · {h.close_reason}</p>{h.reopened_at&&<p>Reapertura: {h.reopened_at} · {h.reopened_by_email||h.reopened_by} · {h.reopen_reason}</p>}</details>)}</>}{(closure.can_close||closure.can_reopen)&&<><label>Motivo<textarea maxLength={250} disabled={locked} value={reason} onChange={e=>setReason(e.target.value)}/></label><button type="button" className="primary" disabled={locked||reason.trim().length<(closure.can_close?3:5)} onClick={()=>run(closure.can_close?'close':'reopen')}>{closure.can_close?'Cerrar informe mensual':'Reabrir período'}</button></>}{error&&<p role="alert" className="warning-box">{error}</p>}{pending.current&&<button type="button" className="ghost" disabled={working} onClick={()=>run(pending.current.kind)}>Reintentar misma solicitud</button>}</>}</section>;
}
