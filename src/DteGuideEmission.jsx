import React,{useEffect,useRef,useState} from 'react';
import {newId,pesos} from './api.js';
import DteCommercialRecovery from './DteCommercialRecovery.jsx';
const labels={reserved:'Reservado',provider_confirmed:'Folio confirmado · pendiente conciliación',uncertain:'Resultado incierto',rejected_review:'Rechazo por revisar'};
export default function DteGuideEmission({request,dispatchId,draft,onAttemptChange}){
 const p=draft.snapshot;
 const [form,setForm]=useState(()=>({arrival_on:p.transport.departure_on,departure_time:'',trailer_plate:'',confirmed_no_trailer:false,confirmed_single_trip:false,confirmed_no_external_guide:false,confirmed_not_departed:false,lines:p.source.lines.map(l=>({sale_item_id:l.sale_item_id,unit:'',description:''}))}));
 const [data,setData]=useState(null),[preview,setPreview]=useState(null),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const work=useRef(false),pending=useRef(null);
 const path='/dte/dispatch-guides/'+dispatchId+'/'+draft.id;
 async function load(){const r=await request(path+'/emission');setData(r);}
 async function run(fn){if(work.current)return;work.current=true;setBusy(true);setError('');try{await fn();}catch(e){setError(e.message||'No se pudo completar la solicitud.');}finally{work.current=false;setBusy(false);}}
 useEffect(()=>{run(load);},[dispatchId,draft.id]);
 function change(k,v){setPreview(null);setForm(f=>({...f,[k]:v}));}
 function line(i,k,v){setPreview(null);setForm(f=>({...f,lines:f.lines.map((l,j)=>i===j?{...l,[k]:v}:l)}));}
 async function prepare(){setPreview(null);const r=await request(path+'/provider-preview',{method:'POST',body:form});if(r.environment!=='local_preview'||r.transmission_enabled!==false||r.transport_authorized!==false||r.draft_sha256!==draft.snapshot_sha256||r.payload?.dte?.Encabezado?.IdDoc?.TipoDTE!==52)throw Error('Solicitud no reconocida.');setPreview(r);}
 async function emit(){if(!data?.enabled||!data.ready||!preview||data.attempt)return;if(!pending.current){if(!window.confirm('¿Emitir guía oficial para esta única entrega?'))return;pending.current={request_id:newId(),payload_sha256:preview.payload_sha256,logistics:preview.logistics,confirmed:true};}try{const r=await request(path+'/emit',{method:'POST',body:pending.current});if(!r.ok||!r.attempt)throw Error('Resultado no confirmado. No reemitir.');pending.current=null;setPreview(null);await load();await onAttemptChange?.();}catch(e){await load().catch(()=>{});throw e;}}
 async function reconcile(){if(data?.attempt?.status!=='provider_confirmed')return;const r=await request('/dte/guide-attempts/'+data.attempt.id+'/reconcile',{method:'POST',body:{}});if(!r.ok||!r.reconciliation_id)throw Error('Conciliación no confirmada. No reemitir.');await load();await onAttemptChange?.();}
 const locked=busy||!!pending.current;
 return <section className="formstack"><h4>Preparación electrónica · DTE 52</h4>
 {error&&<p className="warning-box" role="alert">{error}</p>}
 {data?.ready===false&&<p>Instala SQL 069 para registrar intentos.</p>}
 {data?.attempt?<div className="receipt-item"><strong>{data.attempt.reconciliation?'Guía emitida · XML conciliado':labels[data.attempt.status]||data.attempt.status}</strong><p>Intento #{data.attempt.id}{data.attempt.folio?' · Folio '+data.attempt.folio:''}. No reemitir ni iniciar traslado a partir de esta pantalla.</p>{data.attempt.reconciliation?<p>XML conciliado. Aceptación SII y autorización de salida no comprobadas.</p>:data.attempt.status==='provider_confirmed'?<button type="button" className="primary" disabled={busy} onClick={()=>run(reconcile)}>Conciliar XML y vincular guía</button>:<DteCommercialRecovery request={request} attempt={data.attempt} kind="guide" onRecovered={load}/>}</div>:<>
 <p>Solo entrega por venta, un receptor, un vehículo y salida/llegada el mismo día. Requiere factura pendiente con revisión tributaria conciliada.</p>
 <form className="formstack" onSubmit={e=>{e.preventDefault();run(prepare);}}>
 <label>Fecha prevista de llegada<input type="date" required value={form.arrival_on} disabled={locked} onChange={e=>change('arrival_on',e.target.value)}/></label>
 <label>Hora prevista de salida (opcional)<input type="time" value={form.departure_time} disabled={locked} onChange={e=>change('departure_time',e.target.value)}/></label>
 <label>Patente del carro, si corresponde<input maxLength={10} value={form.trailer_plate} disabled={locked||form.confirmed_no_trailer} onChange={e=>change('trailer_plate',e.target.value)}/></label>
 <label><input type="checkbox" checked={form.confirmed_no_trailer} disabled={locked||!!form.trailer_plate} onChange={e=>change('confirmed_no_trailer',e.target.checked)}/> No utiliza carro/remolque.</label>
 {p.source.lines.map((l,i)=><div className="receipt-item formstack" key={l.sale_item_id}><strong>{l.product_name} · {l.quantity}</strong><label>Unidad de medida<input required maxLength={4} placeholder="Ej. UN, KG" disabled={locked} value={form.lines[i].unit} onChange={e=>line(i,'unit',e.target.value)}/></label><label>Descripción precisa de carga<textarea required maxLength={1000} disabled={locked} value={form.lines[i].description} onChange={e=>line(i,'description',e.target.value)}/></label></div>)}
 {Object.entries({confirmed_single_trip:'Confirmo un único viaje, un vehículo y un receptor.',confirmed_not_departed:'El traslado aún no ha comenzado.',confirmed_no_external_guide:'No existe otra guía emitida para esta entrega.'}).map(([k,label])=><label key={k}><input type="checkbox" checked={form[k]} disabled={locked} onChange={e=>change(k,e.target.checked)}/>{label}</label>)}
 <button className="ghost" disabled={locked||!data||!form.confirmed_single_trip||!form.confirmed_no_external_guide||!form.confirmed_not_departed}>Preparar solicitud OpenFactura</button></form>
 {preview&&<div className="receipt-item"><strong>Solicitud local · sin emisión</strong><p>Total tributario: {pesos(preview.payload.dte.Encabezado.Totales.MntTotal)}</p><p>No autoriza traslado.</p><button type="button" className="primary" disabled={locked||!data?.ready||!data?.enabled} onClick={()=>run(emit)}>Emitir guía oficial</button></div>}
 </>}
 <button type="button" className="ghost" disabled={busy} onClick={()=>run(load)}>Consultar estado</button>
 <p className="helper">Emisión y autorización de transporte deshabilitadas. Contrato específico y referencias pendientes de validación.</p></section>;
}
