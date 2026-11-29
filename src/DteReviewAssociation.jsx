import React,{useRef,useState} from 'react';
import {newId} from './api.js';
export default function DteReviewAssociation({request,kind,id}){
 const [data,setData]=useState(null),[evidence,setEvidence]=useState(''),[correlation,setCorrelation]=useState(''),[confirmed,setConfirmed]=useState(false),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const running=useRef(false),pending=useRef(null);const path='/dte/reviews/'+kind+'/'+id+'/association';
 async function load(){setData(await request(path));}
 async function run(fn){if(running.current)return;running.current=true;setBusy(true);setError('');try{await fn();}catch(e){setError(e.message||'No se pudo completar la operación.');}finally{running.current=false;setBusy(false);}}
 async function approve(){if(!data?.enabled||!data.independent_approval||!confirmed||!evidence.trim()||correlation!==data.preview?.idempotency_key)return;
 const op=pending.current||{request_id:newId(),preview_hash:data.preview.preview_hash,provider_request_id:correlation,evidence:evidence.trim(),confirmed_correlation:true};pending.current=op;
 try{const r=await request(path,{method:'POST',body:op});if(!r.ok||!r.association_id)throw Error('Asociación no confirmada. Consulta el expediente.');pending.current=null;await load();}catch(e){if(e.status>=400&&e.status<500&&![408,429].includes(e.status))pending.current=null;throw e;}}
 const p=data?.preview;const locked=busy||!!pending.current;
 return <section className="formstack"><h4>Asociación administrativa sin token</h4>
 <p>Requiere respuesta explícita de OpenFactura que vincule el identificador de solicitud con el folio, XML cotejado y aprobación independiente. Coincidir en importes no basta.</p>
 {error&&<p role="alert" className="warning-box">{error}</p>}
 <button type="button" className="ghost" disabled={busy} onClick={()=>run(load)}>Consultar requisitos y asociación</button>
 {data?.ready===false&&<p>Instala SQL 075.</p>}
 {data?.reason&&<p>{data.reason}</p>}
 {data?.record&&<div className="receipt-item"><strong>Folio {data.record.folio} · Asociación administrativa #{data.record.id}</strong><p>Usuario #{data.record.actor_id} · {data.record.created_at}. Continúa con conciliación del documento. No se verificó un token.</p></div>}
 {p&&<form className="formstack" onSubmit={e=>{e.preventDefault();run(approve);}}>
 <p>Folio: {p.folio} · Ticket: {p.ticket}</p><p>Identificador de solicitud para consultar a soporte: <code>{p.idempotency_key}</code></p>
 <label>Identificador confirmado por soporte<input required value={correlation} disabled={locked} maxLength={36} onChange={e=>setCorrelation(e.target.value)}/></label>
 <label>Respaldo de correlación del proveedor<textarea required value={evidence} disabled={locked} maxLength={8000} onChange={e=>setEvidence(e.target.value)}/></label>
 <label><input type="checkbox" checked={confirmed} disabled={locked} onChange={e=>setConfirmed(e.target.checked)}/> Verifiqué la respuesta del proveedor que vincula expresamente esta solicitud y este folio.</label>
 {!data.independent_approval&&<p>La aprobación requiere otro administrador, distinto de quien registró el reporte o realizó el cotejo.</p>}
 <button type="submit" className="primary" disabled={busy||!data.enabled||!data.independent_approval||!confirmed||!evidence.trim()||correlation!==p.idempotency_key}>Aprobar asociación</button>
 </form>}
 {data?.ready&&!data.enabled&&<p className="warning-box">Activación comercial bloqueada hasta validar el procedimiento con el proveedor. No se modifica el intento.</p>}
 </section>;
}
