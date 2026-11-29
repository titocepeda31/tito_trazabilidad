import React,{useEffect,useRef,useState} from 'react';
import {newId} from './api.js';
const kinds={sale:'Venta',nc:'Nota de crédito',nd:'Nota de débito',guide:'Guía',lab:'Laboratorio',sandbox:'Pruebas anteriores'};
const decisions={escalated:'Escalado al proveedor',provider_issued:'Proveedor informa emisión',provider_no_issue:'Proveedor informa no emisión',lab_release_approved:'Cierre de prueba aprobado'};
export default function DteAttemptReviews({request}){
 const [data,setData]=useState(null),[selected,setSelected]=useState(null),[detail,setDetail]=useState(null),[decision,setDecision]=useState('escalated'),[ticket,setTicket]=useState(''),[evidence,setEvidence]=useState(''),[folio,setFolio]=useState(''),[confirmed,setConfirmed]=useState(false),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const running=useRef(false),pending=useRef(null);
 const path=selected?'/dte/reviews/'+selected.kind+'/'+selected.id:null;
 async function load(){setData(await request('/dte/reviews'));}
 async function run(fn){if(running.current)return;running.current=true;setBusy(true);setError('');try{await fn();}catch(e){setError(e.message||'No se pudo completar la operación.');}finally{running.current=false;setBusy(false);}}
 useEffect(()=>{run(load);},[]);
 async function open(row){setSelected(row);setDetail(null);setDecision('escalated');setTicket('');setEvidence('');setFolio('');setConfirmed(false);pending.current=null;setDetail(await request('/dte/reviews/'+row.kind+'/'+row.id));}
 const last=detail?.history?.[0];
 const approval=detail?.lab_release_eligible&&last?.decision==='provider_no_issue'&&Number(last.actor_id)!==Number(detail.actor_id);
 function choose(v){setDecision(v);setConfirmed(false);setFolio('');setTicket(v==='lab_release_approved'?last.ticket:'');}
 async function save(){if(!confirmed||!ticket.trim()||!evidence.trim())return;
  const body=pending.current||{request_id:newId(),decision,ticket:ticket.trim(),evidence:evidence.trim(),reported_folio:decision==='provider_issued'?Number(folio):null,review_of_id:decision==='lab_release_approved'?Number(last.id):null,confirmed:true};
  pending.current=body;
  try{const r=await request(path,{method:'POST',body});if(!r.ok||!r.review_id)throw Error('Registro no confirmado.');pending.current=null;setConfirmed(false);setDecision('escalated');setTicket('');setEvidence('');setFolio('');setDetail(await request(path));await load();}catch(e){if(e.status>=400&&e.status<500&&![408,429].includes(e.status))pending.current=null;throw e;}
 }
 const locked=busy||!!pending.current;
 return <section className="panel pad formstack"><h3>Revisión administrativa de emisiones</h3><p>Conserva el intento original y registra la respuesta de soporte. Una respuesta manual no acredita por sí sola un DTE emitido ni autoriza reemisión comercial.</p>
 {error&&<p role="alert" className="warning-box">{error}</p>}
 <button type="button" className="ghost" disabled={busy} onClick={()=>run(load)}>Actualizar expedientes</button>
 {data?.ready===false&&<p>Instala SQL 073.</p>}
 {data?.ready&&<><p>Hasta 50 intentos recientes por categoría.</p>{!data.rows.length&&<p>No hay intentos pendientes de revisión.</p>}
 {data.rows.map(a=><div className="receipt-item" key={a.kind+'-'+a.id}><strong>{kinds[a.kind]} #{a.id} · DTE {a.document_type}</strong><p>{a.environment==='development'?'Desarrollo':'Comercial'} · {a.lab_released?'Cierre de prueba aprobado':a.status}{a.folio?' · Folio '+a.folio:''}{a.provider_code?' · '+a.provider_code:''}</p><button type="button" className="ghost" disabled={busy||!!pending.current} onClick={()=>run(()=>open(a))}>Abrir expediente</button></div>)}</>}
 {detail&&<section className="receipt-item formstack"><h4>{kinds[selected.kind]} #{selected.id}</h4><p>Estado técnico: {detail.attempt.status}. Huella de solicitud: {detail.attempt.payload_sha256}</p>
 {detail.history.map(h=><div key={h.id} className="receipt-item"><strong>{decisions[h.decision]}</strong><p>Ticket {h.ticket} · Usuario #{h.actor_id} · {h.created_at}</p><p style={{whiteSpace:'pre-wrap',overflowWrap:'anywhere'}}>{h.evidence}</p>{h.reported_folio&&<p>Folio informado: {h.reported_folio} (sin verificar)</p>}</div>)}
 {detail.lab_released?<p>Expediente de prueba cerrado. El intento original permanece intacto.</p>:['reserved','uncertain','rejected_review'].includes(detail.attempt.status)&&<form className="formstack" onSubmit={e=>{e.preventDefault();run(save);}}>
 <label>Decisión<select value={decision} disabled={locked} onChange={e=>choose(e.target.value)}>{Object.entries(decisions).filter(([k])=>k!=='lab_release_approved'||approval).map(([k,v])=><option key={k} value={k}>{v}</option>)}</select></label>
 <label>Ticket o referencia de soporte<input required maxLength={160} value={ticket} disabled={locked||decision==='lab_release_approved'} onChange={e=>setTicket(e.target.value)}/></label>
 {decision==='provider_issued'&&<label>Folio informado (no verificado)<input required pattern="[1-9][0-9]{0,9}" value={folio} disabled={locked} onChange={e=>setFolio(e.target.value)}/></label>}
 <label>Respuesta del proveedor y respaldo<textarea required maxLength={8000} value={evidence} disabled={locked} onChange={e=>setEvidence(e.target.value)} placeholder="Registra la respuesta y referencia del respaldo. No incluyas claves ni tokens."/></label>
 <label><input type="checkbox" checked={confirmed} disabled={locked} onChange={e=>setConfirmed(e.target.checked)}/> Confirmo que el registro corresponde a este intento y que revisé su respaldo.</label>
 <button type="submit" className="primary" disabled={busy||!confirmed||!ticket.trim()||!evidence.trim()}>{pending.current?'Confirmar misma solicitud':'Registrar revisión'}</button>
 {detail.lab_release_eligible&&<p>El cierre sin emisión de una prueba finalizada exige respuesta del proveedor y aprobación de un segundo administrador.</p>}
 </form>}
 <p className="warning-box">El expediente no libera emisiones comerciales ni sustituye el cotejo de XML, folio y token.</p>
 </section>}
 </section>;
}
