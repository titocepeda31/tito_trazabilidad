import React,{useEffect,useRef,useState} from 'react';
import {pesos} from './api.js';
const labels={pending:'Pendiente',approved:'Autorizada',rejected:'Rechazada',expired:'Vencida',completed:'Venta registrada',cancelled:'Cancelada'};
export default function CreditApprovalsPanel({request,notify}){
 const [data,setData]=useState(null),[error,setError]=useState(''),[expanded,setExpanded]=useState(null),[reason,setReason]=useState(''),[busy,setBusy]=useState(false);
 const ref=useRef(request),working=useRef(false),version=useRef(0);ref.current=request;
 async function load(){const n=++version.current;try{const r=await ref.current('/credit/approvals');if(n===version.current){setData(r);setError('');}}catch(e){if(n===version.current)setError(e.message);}}
 useEffect(()=>{void load();const t=setInterval(load,15000);return()=>{clearInterval(t);version.current++;};},[]);
 async function decide(a,decision){
   if(working.current)return;if(decision==='rejected'&&!reason.trim()){setError('Indica el motivo del rechazo.');return;}
   if(!window.confirm(decision==='approved'?'¿Autorizar exactamente esta operación? La autorización no registra una venta ni cobra dinero.':'¿Rechazar la solicitud de crédito?'))return;
   working.current=true;setBusy(true);setError('');
   try{await request('/credit/approvals/'+a.id+'/decision',{method:'POST',body:{decision,reason:reason.trim()||null}});notify(decision==='approved'?'Crédito autorizado. El vendedor debe confirmar la venta.':'Solicitud rechazada.','success');setReason('');await load();}
   catch(e){setError(e.message);await load();}finally{working.current=false;setBusy(false);}
 }
 return <section className="panel pad formstack credit-approvals-panel"><div className="panel-heading"><div><h3>Autorizaciones de crédito</h3><p>Revisa el cliente, pie y calendario antes de autorizar. Las aprobaciones duran 15 minutos y no generan cobros.</p></div><button className="ghost" type="button" onClick={load} disabled={busy}>Actualizar</button></div>
 {error&&<p role="alert" className="role-error">{error}</p>}
 {!data?<p className="helper">Consultando solicitudes…</p>:!data.available?<p className="helper">Autorizaciones de crédito aún no disponibles.</p>:<>
 <p className="helper">Hasta 100 solicitudes, pendientes primero.</p>
 <div className="table-wrap"><table><thead><tr><th>Vendedor</th><th>Cliente</th><th>Total</th><th>Pie</th><th>Saldo</th><th>Estado</th><th>Acción</th></tr></thead><tbody>{data.approvals.map(a=><React.Fragment key={a.id}><tr><td>{a.cashier_email}</td><td>{a.snapshot.client_name}</td><td>{pesos(a.snapshot.total_clp)}</td><td>{pesos(a.snapshot.initial_payment_clp)}</td><td>{pesos(a.snapshot.financed_clp)}</td><td><span className={'remote-status remote-status-'+a.status}>{labels[a.status]||a.status}</span></td><td><button type="button" className="ghost mini" disabled={busy} onClick={()=>{setExpanded(expanded===a.id?null:a.id);setReason('');}}>{expanded===a.id?'Cerrar':'Revisar'}</button></td></tr>
 {expanded===a.id&&<tr><td colSpan={7}><div className="formstack"><p><strong>{a.snapshot.client_name}</strong> · {a.snapshot.client_rut||'Sin RUT'} · Bodega #{a.snapshot.warehouse_id}</p><p>Observación: {a.snapshot.notes||'—'}</p>
 <div className="table-wrap"><table><thead><tr><th>Producto</th><th>Cantidad</th><th>Precio unitario</th><th>Subtotal</th></tr></thead><tbody>{a.snapshot.items.map(i=><tr key={i.product_id}><td>{i.name}{i.serial_numbers?.length>0&&<small className="sub">Series: {i.serial_numbers.join(', ')}</small>}{i.discount_reason&&<small className="sub">{i.discount_reason}</small>}</td><td>{i.quantity}</td><td>{pesos(i.unit_price_clp)}</td><td>{pesos(i.subtotal_clp)}</td></tr>)}</tbody></table></div>
 {a.snapshot.plan&&<>{a.snapshot.plan.initial_payments?.length?<><p>Medios del pie inicial:</p><div className="table-wrap"><table><thead><tr><th>Medio</th><th>Importe</th><th>Referencia</th></tr></thead><tbody>{a.snapshot.plan.initial_payments.map((p,i)=><tr key={i}><td>{p.method}</td><td>{pesos(p.amount_clp)}</td><td>{p.reference||'—'}</td></tr>)}</tbody></table></div></>:<p>Medio del pie: {a.snapshot.plan.initial_payment_method} · Referencia: {a.snapshot.plan.initial_payment_reference||'—'}</p>}<div className="table-wrap"><table><thead><tr><th>Cuota</th><th>Vence</th><th>Monto</th></tr></thead><tbody>{a.snapshot.plan.installments.map((r,i)=><tr key={i}><td>{i+1}</td><td>{r.due_on}</td><td>{pesos(r.amount_clp)}</td></tr>)}</tbody></table></div></>}
 {a.decided_by_email&&<p>Resuelto por {a.decided_by_email} · {a.decision_reason||'Sin observación'}</p>}{a.sale_id&&<p>Venta #{a.sale_id}</p>}
 {a.status==='pending'&&<><label>Motivo (obligatorio si rechazas)<input maxLength={250} disabled={busy} value={reason} onChange={e=>setReason(e.target.value)}/></label><div className="inline-actions"><button type="button" className="primary" disabled={busy} onClick={()=>decide(a,'approved')}>Autorizar crédito</button><button type="button" className="ghost" disabled={busy||!reason.trim()} onClick={()=>decide(a,'rejected')}>Rechazar</button></div></>}</div></td></tr>}</React.Fragment>)}</tbody></table></div>{!data.approvals.length&&<p className="empty">No hay solicitudes de crédito.</p>}</>}
 </section>;
}
