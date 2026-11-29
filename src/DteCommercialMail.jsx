import React,{useRef,useState} from 'react';
import {newId} from './api.js';
const labels={reserved:'Envío reservado · no reenviar',submitted:'Entregado al servidor de correo (recepción no comprobada)',uncertain:'Resultado incierto · consultar antes de reenviar'};
export default function DteCommercialMail({request,result}){
 const [data,setData]=useState(null),[preview,setPreview]=useState(null),[confirmed,setConfirmed]=useState(false),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const work=useRef(false),pending=useRef(null);
 const path='/dte/commercial-mail/'+result.document_type+'/'+result.folio;
 async function load(){setData(await request(path));}
 async function run(fn){if(work.current)return;work.current=true;setBusy(true);setError('');try{await fn();}catch(e){setError(e.message||'No se pudo completar la operación.');}finally{work.current=false;setBusy(false);}}
 async function prepare(){setPreview(null);setConfirmed(false);const p=await request(path+'/preview',{method:'POST',body:{}});if(p.environment!=='production'||String(p.document_type)!==String(result.document_type)||String(p.folio)!==String(result.folio)||p.issuer_rut!==result.issuer_rut||!p.preview_hash)throw Error('Documento no coincide.');setPreview(p);}
 async function send(){if(!data?.enabled||!preview||!confirmed||data.record||pending.current)return;if(!window.confirm('¿Enviar PDF y XML al correo '+preview.recipient+'?'))return;pending.current={request_id:newId(),preview_hash:preview.preview_hash,confirmed_recipient:true};try{const r=await request(path+'/send',{method:'POST',body:pending.current});if(!r.ok||!r.mail_id)throw Error('Envío no confirmado. Consulta el historial.');pending.current=null;setPreview(null);await load();}catch(e){await load().catch(()=>{});throw e;}}
 return <section className="formstack"><h4>Correo al cliente</h4><p>Solo documentos conciliados de esta empresa con cliente identificado y correo de facturación comprobado. No se aceptan destinatarios libres.</p>
 {error&&<p role="alert" className="warning-box">{error}</p>}
 <button type="button" className="ghost" disabled={busy} onClick={()=>run(load)}>Consultar disponibilidad e historial</button>
 {data?.ready===false&&<p>Instala SQL 071.</p>}
 {data?.record?<div className="receipt-item"><strong>{labels[data.record.status]||data.record.status}</strong><p>{data.record.recipient} · {data.record.created_at}</p><p>Identificador: {data.record.message_id}</p></div>:data?.ready&&<>
 <p>Destinatario: <strong>{data.recipient}</strong></p>
 {!data.sender_configured?<p>Falta configurar remitente privado de la empresa.</p>:<button type="button" className="ghost" disabled={busy||!!pending.current} onClick={()=>run(prepare)}>Preparar PDF y XML</button>}
 {preview&&<div className="receipt-item formstack"><p>De: {preview.sender}</p><p>Para: {preview.recipient}</p><p>Adjuntos: PDF y XML del DTE {preview.document_type} folio {preview.folio}.</p><label><input type="checkbox" checked={confirmed} disabled={busy||!!pending.current} onChange={e=>setConfirmed(e.target.checked)}/> Confirmo que este correo pertenece al destinatario del documento.</label><button type="button" className="primary" disabled={busy||!confirmed||!data.enabled||!!pending.current} onClick={()=>run(send)}>Enviar documento</button></div>}</>}
 {data&&!data.enabled&&<p className="helper">Envío comercial bloqueado en esta versión. No se enviará ningún correo real.</p>}
 </section>;
}
