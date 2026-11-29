import React,{useEffect,useRef,useState} from 'react';
const labels={provider_error:'No se pudo consultar OpenFactura',invalid_response:'Respuesta no reconocida',conflict:'Conflicto de identidad: requiere revisión',manual_review:'Hay candidatos, pero no se puede atribuir automáticamente un documento al intento',no_match:'Sin coincidencias en esta página',token_match:'Coincidencia de token',confirmed_match:'Coincide con el folio confirmado',recovered:'Folio recuperado por coincidencia de token'};
export default function DteCommercialRecovery({request,attempt,onRecovered,kind='sale'}){
 const [history,setHistory]=useState(null),[result,setResult]=useState(null),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const running=useRef(false);const path=(kind==='guide'?'/dte/guide-attempts/':kind==='nd'?'/dte/nd-attempts/':kind==='nc'?'/dte/nc-attempts/':'/dte/commercial-attempts/')+attempt.id+'/queries';
 async function load(){setHistory(await request(path));}
 async function run(fn){if(running.current)return;running.current=true;setBusy(true);setError('');try{await fn();}catch(e){setError(e.message||'No se pudo consultar el intento.');}finally{running.current=false;setBusy(false);}}
 useEffect(()=>{run(load);},[attempt.id,kind]);
 async function search(page){
  const r=await request(path,{method:'POST',body:{page}});
  if(!r.ok||r.environment!=='production'||!r.result)throw Error('Consulta no confirmada.');
  setResult(r.result);await load();
  if(r.result.status==='recovered')await onRecovered();
 }
 const last=result||history?.queries?.[0]?.result;
 return <section className="formstack">
 <h4>Recuperar resultado de emisión</h4>
 <p>Busca documentos existentes en OpenFactura. No genera otro DTE ni desbloquea un intento sin evidencia.</p>
 {error&&<p role="alert" className="warning-box">{error}</p>}
 {history?.enabled===false?<p>Instala SQL {kind==='guide'?'070':kind==='nd'?'068':kind==='nc'?'066':'063'} para registrar consultas.</p>:<button type="button" className="ghost" disabled={busy} onClick={()=>run(()=>search(1))}>Buscar documento en OpenFactura</button>}
 {busy&&<p role="status">Consultando documentos emitidos…</p>}
 {last&&<div className="receipt-item formstack"><strong>{labels[last.status]||last.status}</strong>
 <p>Página {last.page}{last.last_page!==null?' de '+last.last_page:''}{last.http_status?' · HTTP '+last.http_status:''}</p>
 {last.candidates?.map(c=><p key={c.folio}>Folio {c.folio} · {c.token_matches?'Token coincide':'Coincidencia de datos solamente'}</p>)}
 <div className="inline-actions"><button type="button" className="ghost" disabled={busy||last.page<=1} onClick={()=>run(()=>search(last.page-1))}>Anterior</button><button type="button" className="ghost" disabled={busy||!last.last_page||last.page>=last.last_page} onClick={()=>run(()=>search(last.page+1))}>Siguiente</button></div>
 {['manual_review','no_match','conflict','invalid_response','provider_error'].includes(last.status)&&<p className="warning-box">El resultado no demuestra que el documento no fue emitido. Si falta el token o hay conflicto, solicita confirmación al proveedor antes de cualquier corrección.</p>}
 </div>}
 {history?.queries?.length>0&&<details><summary>Historial de consultas ({history.queries.length})</summary>{history.queries.map(q=><p key={q.id}>{q.created_at} · {labels[q.result_status]||q.result_status} · pág. {q.result.page}</p>)}</details>}
 </section>;
}
