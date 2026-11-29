import React,{useRef,useState} from 'react';
import {newId} from './api.js';
export default function DteRetryRequests({request,kind,id}){
 const [data,setData]=useState(null),[history,setHistory]=useState(null),[prepared,setPrepared]=useState(null),[correlation,setCorrelation]=useState(''),[evidence,setEvidence]=useState(''),[confirmed,setConfirmed]=useState(false),[choice,setChoice]=useState(''),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const running=useRef(false),pending=useRef(null);const path='/dte/reviews/'+kind+'/'+id+'/retry';
 async function loadHistory(){setHistory(await request('/dte/reviews/'+kind+'/'+id+'/attempt-history'));}
 async function prepareNext(retry){setPrepared(null);const p=await request('/dte/reviews/'+kind+'/'+id+'/attempt-history/preview/'+retry,{method:'POST',body:{}});if(p.transmission_enabled!==false||p.reservation_created!==false)throw Error('Vista previa no reconocida.');setPrepared(p);}
 async function load(){setData(await request(path));}
 async function run(fn){if(running.current)return;running.current=true;setBusy(true);setError('');try{await fn();}catch(e){setError(e.message||'Operación no confirmada.');}finally{running.current=false;setBusy(false);}}
 async function submit(target,body){
  const op=pending.current||{target,body:{...body,request_id:newId()}};pending.current=op;
  try{const r=await request(op.target,{method:'POST',body:op.body});if(!r.ok||r.transmission_enabled!==false)throw Error('Resultado no confirmado.');pending.current=null;setEvidence('');setConfirmed(false);setCorrelation('');setChoice('');await load();}
  catch(e){if(e.status>=400&&e.status<500&&![408,429].includes(e.status))pending.current=null;throw e;}
 }
 const p=data?.preview;const locked=busy||!!pending.current;
 const eligible=p&&!data.rows.some(r=>String(r.review_id)===String(p.review_id));
 return <section className="formstack"><h4>Solicitud de nuevo intento</h4><p>La aprobación solo permite planificar una nueva preparación. No libera ni transmite documentos.</p>
 {error&&<p role="alert" className="warning-box">{error}</p>}
 <button type="button" className="ghost" disabled={busy} onClick={()=>run(load)}>Consultar solicitudes</button>
 {data?.ready===false&&<p>Instala SQL 076.</p>}
 {data?.reason&&<p>{data.reason}</p>}
 {data?.rows?.map(r=><div className="receipt-item" key={r.id}><strong>Solicitud #{r.id} · {r.decision==='approved_for_preparation'?'Aprobada para preparación':r.decision==='denied'?'Rechazada':'Pendiente'}</strong><p>Ticket {r.ticket} · Usuario #{r.actor_id}</p><p>{r.evidence}</p>{r.decision&&<p>Decisión por usuario #{r.decided_by}: {r.decision_evidence}</p>}{r.decision==='approved_for_preparation'&&<button type="button" className="ghost" disabled={locked} onClick={()=>run(()=>prepareNext(r.id))}>Validar nueva preparación</button>}
 {!r.decision&&Number(r.actor_id)!==Number(data.actor_id)&&<button type="button" className="ghost" disabled={locked} onClick={()=>{setChoice(String(r.id));setEvidence('');setConfirmed(false);}}>Revisar solicitud</button>}</div>)}
 {eligible&&!choice&&<div className="formstack"><p>Identificador del intento: <code>{p.provider_request_id}</code> · Ticket {p.ticket}</p><label>Identificador confirmado por soporte<input value={correlation} disabled={locked} onChange={e=>setCorrelation(e.target.value)} maxLength={36}/></label></div>}
 {(eligible||choice)&&<><label>Respaldo<textarea value={evidence} disabled={locked} onChange={e=>setEvidence(e.target.value)} maxLength={8000}/></label><label><input type="checkbox" checked={confirmed} disabled={locked} onChange={e=>setConfirmed(e.target.checked)}/> Revisé el respaldo explícito de no emisión de esta solicitud.</label>
 {choice?<div className="inline-actions">{['approved_for_preparation','denied'].map(d=><button key={d} type="button" className="ghost" disabled={locked||!confirmed||!evidence.trim()} onClick={()=>run(()=>submit(path+'/'+choice+'/decision',{decision:d,evidence:evidence.trim(),confirmed:true}))}>{d==='denied'?'Rechazar':'Aprobar preparación'}</button>)}</div>:<button type="button" className="primary" disabled={locked||!confirmed||!evidence.trim()||correlation!==p?.provider_request_id} onClick={()=>run(()=>submit(path,{preview_hash:p.preview_hash,provider_request_id:correlation,evidence:evidence.trim(),confirmed_no_issue:true}))}>Registrar solicitud</button>}</>}
 {pending.current&&<button type="button" className="ghost" disabled={busy} onClick={()=>run(()=>submit(pending.current.target,pending.current.body))}>Confirmar misma solicitud</button>}
 {prepared&&<div className="receipt-item"><strong>Vista previa validada · DTE {prepared.document_type}</strong><p>Fecha: {prepared.issue_on} · Total CLP: {prepared.total_clp}</p><p>No se creó reserva ni se transmitió.</p></div>}
 <button type="button" className="ghost" disabled={busy} onClick={()=>run(loadHistory)}>Consultar historial de intentos</button>{history?.ready===false&&<p>Instala SQL 077.</p>}{history?.rows?.map(a=><div className="receipt-item" key={a.id}>Intento #{a.id} · {String(a.active_slot)==='1'?'Activo':'Histórico'} · {a.status}{a.previous_attempt_id?' · Anterior #'+a.previous_attempt_id:''}</div>)}
 <p className="helper">El intento original conserva su estado y bloqueo. No se ha habilitado la reemisión.</p></section>;
}
