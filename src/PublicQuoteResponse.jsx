import React,{useEffect,useRef,useState} from 'react';
import {api,pesos,qtyFormat} from './api.js';
export default function PublicQuoteResponse({token}){
 const [data,setData]=useState(null),[error,setError]=useState(''),[busy,setBusy]=useState(false),[reason,setReason]=useState('');
 const lock=useRef(false);
 useEffect(()=>{document.title='Responder cotización';const abort=new AbortController();api('/public/quote/preview',{method:'POST',body:{token},signal:abort.signal}).then(setData).catch(e=>{if(e.name!=='AbortError')setError(e.message)});return()=>abort.abort()},[token]);
 async function respond(decision){if(lock.current||!data?.quote)return;if(decision==='rejected'&&!reason.trim())return;
 if(!window.confirm(decision==='accepted'?'¿Confirmas que aceptas esta cotización?':'¿Confirmas que rechazas esta cotización?'))return;
 lock.current=true;setBusy(true);setError('');
 try{setData(await api('/public/quote/respond',{method:'POST',body:{token,decision,reason:decision==='rejected'?reason.trim():null}}))}catch(e){setError(e.message)}finally{lock.current=false;setBusy(false)}
 }
 const q=data?.quote;
 return <main style={{maxWidth:760,margin:'24px auto',padding:'12px'}}><section className="panel pad formstack"><h1>{q?'Cotización #'+q.quote_id:'Respuesta de cotización'}</h1>
 {error&&<p role="alert" className="warning-box">{error}</p>}
 {data?.decision?<><h2>{data.decision==='accepted'?'Cotización aceptada':'Cotización rechazada'}</h2><p>Tu respuesta quedó registrada. Puedes cerrar esta página.</p></>:q?<><h2>{q.company}</h2><p>Cliente: {q.customer} · Vigente hasta {q.valid_until}</p>
 <div className="table-wrap"><table><thead><tr><th>Producto</th><th>Cantidad</th><th>Precio</th><th>Subtotal</th></tr></thead><tbody>{q.items.map((i,n)=><tr key={n}><td>{i.name}</td><td>{qtyFormat(i.quantity)} {i.unit}</td><td>{pesos(i.unit_price_clp)}</td><td>{pesos(i.subtotal_clp)}</td></tr>)}</tbody></table></div>
 <p>Neto estimado: {pesos(q.net_estimated_clp)} · IVA estimado: {pesos(q.vat_estimated_clp)}</p><h2>Total: {pesos(q.total_clp)}</h2><p className="helper">Desglose referencial IVA 19% incluido; verificar afectación por producto.</p>{q.notes&&<p style={{whiteSpace:'pre-wrap'}}>Observaciones: {q.notes}</p>}{q.conditions&&<p style={{whiteSpace:'pre-wrap'}}>Condiciones: {q.conditions}</p>}
 <p className="helper">Esta respuesta confirma tu decisión comercial. No constituye una factura ni una boleta.</p>
 <button type="button" className="primary" disabled={busy} onClick={()=>respond('accepted')}>Aceptar cotización</button>
 <label>Motivo de rechazo<textarea value={reason} onChange={e=>setReason(e.target.value)} rows={3} maxLength={500} disabled={busy}/></label>
 <button type="button" className="ghost" disabled={busy||!reason.trim()} onClick={()=>respond('rejected')}>Rechazar cotización</button></>:!error?<p>Cargando cotización…</p>:<p>Solicita un nuevo enlace a la empresa.</p>}
 </section></main>
}
