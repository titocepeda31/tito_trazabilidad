import React,{useEffect,useRef,useState} from 'react';
import {newId,pesos} from './api.js';
import DteCommercialRecovery from './DteCommercialRecovery.jsx';
const labels={reserved:'Reservado · no reemitir',provider_confirmed:'Folio confirmado · pendiente conciliación',uncertain:'Resultado incierto · no reemitir',rejected_review:'Rechazo por revisar'};
export default function DteNdEmission({request,originalId,draft,onAttemptChange}){
 const [data,setData]=useState(null),[preview,setPreview]=useState(null),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const running=useRef(false),pending=useRef(null);
 const path='/dte/originals/'+originalId+'/debit-notes/'+draft.id;
 async function load(){const r=await request(path+'/emission');setData(r);if(r.attempt)await onAttemptChange?.();}
 async function run(fn){if(running.current)return;running.current=true;setBusy(true);setError('');try{await fn();}catch(e){setError(e.message||'No se pudo completar la solicitud.');}finally{running.current=false;setBusy(false);}}
 useEffect(()=>{run(load);},[originalId,draft.id]);
 async function prepare(){setPreview(null);const r=await request(path+'/provider-preview',{method:'POST',body:{}});if(r.environment!=='local_preview'||r.transmission_enabled!==false||r.draft_sha256!==draft.snapshot_sha256||r.payload?.dte?.Encabezado?.IdDoc?.TipoDTE!==56)throw Error('Solicitud ND no reconocida.');setPreview(r);}
 async function emit(){
  if(!data?.enabled||!preview||data.attempt)return;
  if(!pending.current){if(!window.confirm('¿Emitir nota de débito oficial por '+pesos(preview.payload.dte.Encabezado.Totales.MntTotal)+'? No se creará un cobro ni deuda.'))return;pending.current={request_id:newId(),payload_sha256:preview.payload_sha256,confirmed:true};}
  try{const r=await request(path+'/emit',{method:'POST',body:pending.current});if(!r.ok||!r.attempt)throw Error('Resultado no confirmado. Consulta el intento; no emitas nuevamente.');pending.current=null;setPreview(null);await load();}catch(e){await load().catch(()=>{});throw e;}
 }
 async function reconcile(){if(data?.attempt?.status!=='provider_confirmed')return;const r=await request('/dte/nd-attempts/'+data.attempt.id+'/reconcile',{method:'POST',body:{}});if(!r.ok||!r.reconciliation_id)throw Error('Conciliación no confirmada. No reemitir.');await load();}
 const ref=preview?.payload?.dte?.Referencia?.[0];
 return <section className="formstack"><h4>Emisión OpenFactura · DTE 56</h4>
 {error&&<p role="alert" className="warning-box">{error}</p>}
 {data?.ready===false&&<p>Instala SQL 067 para registrar intentos.</p>}
 {data?.attempt?<div className="receipt-item"><strong>{data.attempt.reconciliation?'ND emitida · XML conciliado':labels[data.attempt.status]||data.attempt.status}</strong><p>Intento #{data.attempt.id}{data.attempt.folio?' · Folio '+data.attempt.folio:''}{data.attempt.provider_code?' · '+data.attempt.provider_code:''}</p><p>No se puede descartar ni registrar otro folio para esta propuesta. </p>{data.attempt.reconciliation?<p>XML conciliado; aceptación SII no comprobada.</p>:data.attempt.status==='provider_confirmed'?<button type="button" className="primary" disabled={busy} onClick={()=>run(reconcile)}>Conciliar XML y vincular nota</button>:<DteCommercialRecovery request={request} attempt={data.attempt} kind="nd" onRecovered={load}/>}</div>:<><button type="button" className="ghost" disabled={busy||!data||!!pending.current} onClick={()=>run(prepare)}>Preparar solicitud OpenFactura</button>
 {preview&&<div className="receipt-item"><strong>Solicitud preparada · sin emisión</strong><p>Referencia tipo {ref?.TpoDocRef} · Folio {ref?.FolioRef} · Código {ref?.CodRef}</p><p>Total {pesos(preview.payload.dte.Encabezado.Totales.MntTotal)}</p><button type="button" className="primary" disabled={busy||!data?.ready||!data?.enabled||!!pending.current} onClick={()=>run(emit)}>Emitir nota de débito oficial</button></div>}</>}
 <button type="button" className="ghost" disabled={busy} onClick={()=>run(load)}>Consultar estado</button>
 {!data?.enabled&&<p className="helper">Envío oficial deshabilitado en esta versión.</p>}
 </section>;
}
