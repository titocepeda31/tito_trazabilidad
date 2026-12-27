import React,{useEffect,useRef,useState} from 'react';
import {newId} from './api.js';

const qty=n=>(Number(n)/1000).toFixed(3);
const root='/dte/advance-reversals';
const clp=n=>new Intl.NumberFormat('es-CL',{style:'currency',currency:'CLP'}).format(n);
export default function AdvanceReversals({request,initialSale}){
 const [settings,setSettings]=useState(null),[sale,setSale]=useState(String(initialSale||'')),[context,setContext]=useState(null),[history,setHistory]=useState([]),[reason,setReason]=useState(''),[values,setValues]=useState({}),[units,setUnits]=useState({}),[preview,setPreview]=useState(null),[saved,setSaved]=useState(null),[busy,setBusy]=useState(false),[error,setError]=useState(''),[executed,setExecuted]=useState(null),[confirmed,setConfirmed]=useState(false),[refund,setRefund]=useState(null),[reference,setReference]=useState(''),[refundConfirmed,setRefundConfirmed]=useState(false);
 const lock=useRef(false),pending=useRef(null);
 async function run(fn){if(lock.current)return;lock.current=true;setBusy(true);setError('');try{await fn();}catch(e){setError(e.message);}finally{lock.current=false;setBusy(false);}}
 useEffect(()=>{run(async()=>setSettings(await request(root+'/settings')));},[]);
 function edit(fn){setRefund(null);setRefundConfirmed(false);setReference('');fn();setPreview(null);setSaved(null);setConfirmed(false);setExecuted(null);}
 async function open(){
  setRefund(null);setRefundConfirmed(false);setReference('');setExecuted(null);setConfirmed(false);setContext(null);setHistory([]);setValues({});setUnits({});setReason('');setPreview(null);setSaved(null);
  const d=await request(root+'/'+sale.trim());setContext(d.context);setHistory(d.history);
 }
 function buildInput(){
  const lines=[];
  for(const b of Object.values(context.balances)){
   const cancel=values['c'+b.sale_item_id];
   if(Number(cancel)>0)lines.push({sale_item_id:b.sale_item_id,cancel_quantity:cancel});
   for(const d of Object.values(b.dispatches)){
    const key=b.sale_item_id+':'+d.dispatch_id,selected=units[key]||[];
    const n=d.serial_control?String(selected.length):values[key];
    if(Number(n)>0)lines.push({sale_item_id:b.sale_item_id,dispatch_id:d.dispatch_id,return_quantity:n,unit_ids:selected});
   }
  }
  if(!lines.length)throw Error('Selecciona una cantidad o serie.');
  return {request_id:newId(),reason:reason.trim(),lines};
 }
 async function calculate(){
  const input=buildInput(),d=await request(root+'/'+context.sale_id+'/preview',{method:'POST',body:input});
  if(d.execution_enabled!==false)throw Error('Respuesta de desarrollo no reconocida.');
  setSaved(null);setExecuted(null);setRefund(null);setRefundConfirmed(false);setReference('');setPreview({...d,input});
 }
 async function save(){
  const op=pending.current||{...preview.input,preview_hash:preview.preview_hash,confirmed:true};
  pending.current=op;
  try{
   const d=await request(root+'/'+context.sale_id+'/plans',{method:'POST',body:op});
   if(!d.id||d.execution_enabled!==false)throw Error('Guardado no confirmado.');
   pending.current=null;setConfirmed(false);setExecuted(null);setRefund(null);setRefundConfirmed(false);setReference('');setSaved(d);setPreview(null);
   const h=await request(root+'/'+context.sale_id);setHistory(h.history);
  }catch(e){if(e.status>=400&&e.status<500&&![408,429].includes(e.status))pending.current=null;throw e;}
 }
 async function executeQa(){
  const d=await request(root+'/'+context.sale_id+'/plans/'+saved.id+'/execute-qa',{method:'POST',body:{warehouse_id:context.warehouse_id,proposal_sha256:saved.proposal_sha256,confirmed_qa_only:true}});
  if(!d.id||d.result?.kind!=='advance_commercial_v1')throw Error('Ejecución no confirmada; consulta la misma propuesta y reintenta.');
  setExecuted(d);setRefund(null);setReference('');setRefundConfirmed(false);setConfirmed(false);setValues({});setUnits({});setReason('');
  const h=await request(root+'/'+context.sale_id);setContext(h.context);setHistory(h.history);
 }
 async function loadRefund(id=executed?.result?.return_id){
  if(!id)return;const d=await request(root+'/'+context.sale_id+'/returns/'+id);setRefund(d);setReference(d.refund_reference||'');setRefundConfirmed(false);
 }
 async function confirmRefund(){
  const d=await request(root+'/'+context.sale_id+'/returns/'+refund.return_id+'/refund-qa',{method:'POST',body:{method:refund.method,reference:refund.method==='transferencia'?reference.trim():'',confirmed_qa_only:true}});
  if(d.refund_status!=='confirmed')throw Error('Reembolso no confirmado. Consulta el mismo registro.');
  setRefund(d);setRefundConfirmed(false);
 }
 const disabled=busy||!!pending.current;
 const snapshot=saved?.snapshot||preview?.snapshot;
 return <section className="panel pad formstack">
  <h3>Reversión de ventas anticipadas · desarrollo</h3>
  <p className="warning-box">{settings?.qa_execution_enabled?'QA exclusivo: la ejecución libera compromisos y repone mercadería devuelta apta para venta. No ejecuta pagos externos ni emite documentos; el reembolso de ensayo se confirma por separado tras conciliar la NC. Comisión informativa y garantías históricas.':'Solo propuestas internas. No anulan ventas, restituyen stock, devuelven dinero, cancelan garantías ni emiten notas de crédito.'}</p>
  {error&&<p role="alert" className="warning-box">{error}</p>}
  {settings?.enabled===false&&<p>Función de desarrollo no habilitada.</p>}
  {settings?.enabled&&<>
   {!settings.journal_ready&&<p>SQL 103 pendiente: puedes calcular una propuesta, pero todavía no guardarla.</p>}
   <form className="inline-actions" onSubmit={e=>{e.preventDefault();run(open);}}><label>Venta #<input required pattern="[0-9]+" inputMode="numeric" value={sale} disabled={disabled} onChange={e=>{setSale(e.target.value);setContext(null);setPreview(null);setSaved(null);setExecuted(null);setRefund(null);setRefundConfirmed(false);setReference('');setConfirmed(false);}}/></label><button className="primary" disabled={disabled}>Consultar</button></form>
   {context&&<form className="formstack" onSubmit={e=>{e.preventDefault();run(calculate);}}>
    <h4>Venta #{context.sale_id} · {context.client_name}</h4>
    {Object.values(context.balances).map(b=><div className="formstack" key={b.sale_item_id}>
     <strong>{b.name}</strong><p>Vendido: {qty(b.sold)} · Entregado: {qty(b.delivered)} · Pendiente: {qty(b.sold-b.delivered-b.cancelled)}</p>
     {b.sold-b.delivered-b.cancelled>0&&<label>Cancelar cantidad pendiente<input type="number" min="0" max={qty(b.sold-b.delivered-b.cancelled)} step={b.sale_unit==='unidad'?'1':'0.001'} disabled={disabled} value={values['c'+b.sale_item_id]||''} onChange={e=>edit(()=>setValues(v=>({...v,['c'+b.sale_item_id]:e.target.value})))}/></label>}
     {Object.values(b.dispatches).map(d=>{const key=b.sale_item_id+':'+d.dispatch_id;return <div key={key}><p>Entrega #{d.dispatch_id} · {qty(d.quantity-d.returned)} disponibles para devolver</p>{d.serial_control?Object.values(d.units).filter(u=>!d.returned_units[u.unit_id]).map(u=><label key={u.unit_id} style={{display:'block'}}><input type="checkbox" disabled={disabled} checked={(units[key]||[]).includes(u.unit_id)} onChange={e=>edit(()=>setUnits(v=>({...v,[key]:e.target.checked?[...(v[key]||[]),u.unit_id]:(v[key]||[]).filter(id=>id!==u.unit_id)})))}/>{u.serial_number}</label>):<label>Cantidad a devolver<input type="number" min="0" max={qty(d.quantity-d.returned)} step={b.sale_unit==='unidad'?'1':'0.001'} value={values[key]||''} disabled={disabled} onChange={e=>edit(()=>setValues(v=>({...v,[key]:e.target.value})))}/></label>}</div>;})}
    </div>)}
    <label>Motivo<textarea required maxLength={250} value={reason} disabled={disabled} onChange={e=>edit(()=>setReason(e.target.value))}/></label><button className="primary" disabled={disabled}>Calcular propuesta</button>
   </form>}
   {snapshot&&<div className="formstack"><h4>{saved?'Propuesta guardada #'+saved.id:'Vista previa'} · Venta #{snapshot.sale_id}</h4><p>{snapshot.reason}</p><div className="table-wrap"><table><thead><tr><th>Producto</th><th>Cancelar pendiente</th><th>Devolver físicamente</th><th>Series</th><th>Pendiente después</th></tr></thead><tbody>{snapshot.lines.map(l=><tr key={l.sale_item_id+':'+l.dispatch_id}><td>{l.name}</td><td>{qty(l.commitment_release)}</td><td>{qty(l.physical_return_required)}</td><td>{l.units.map(u=>u.serial_number).join(', ')||'—'}</td><td>{qty(l.pending_after)}</td></tr>)}</tbody></table></div>{!saved&&preview?.financial_estimate&&<div className="formstack"><h4>Estimación comercial bruta</h4>{preview.financial_estimate.available?<><p>Anulación pendiente: {clp(preview.financial_estimate.estimated_cancellation_clp)} · Devolución física: {clp(preview.financial_estimate.estimated_return_clp)}</p><strong>Total estimado: {clp(preview.financial_estimate.estimated_gross_clp)}</strong><small>Estimación sobre importes originales, no saldo pagado ni reembolso autorizado.</small></>:<p className="warning-box">{preview.financial_estimate.reason}</p>}</div>}<p>Requiere revisión de caja y tributación; las devoluciones físicas también requieren revisar garantías.</p>{!saved&&settings.journal_ready&&<button className="primary" disabled={busy} onClick={()=>run(save)}>{pending.current?'Reintentar mismo guardado':'Guardar propuesta interna'}</button>}</div>}
   {saved&&settings?.qa_execution_enabled&&!executed&&<div className="formstack"><label><input type="checkbox" checked={confirmed} onChange={e=>setConfirmed(e.target.checked)} disabled={busy}/> Confirmo que es una prueba y que toda mercadería devuelta está físicamente recibida y apta para venta.</label><button className="primary" disabled={busy||!confirmed} onClick={()=>run(executeQa)}>Ejecutar reversión de prueba</button></div>}
   {executed&&<div className="formstack"><p role="status">Reversión QA #{executed.id} {executed.already_recorded?'ya registrada':'registrada'} · devolución #{executed.result.return_id} · {clp(executed.result.amount_clp)} pendiente de revisión. Sin pago externo ni emisión fiscal automática.</p>{executed.result.commission_estimate?.available&&<p>Comisión estimada a revertir: {clp(executed.result.commission_estimate.estimated_clp)} · no contabilizada; regla y período por confirmar.</p>}{settings?.qa_execution_enabled&&<button className="ghost" disabled={busy} onClick={()=>run(()=>loadRefund())}>Consultar NC y reembolso QA</button>}</div>}
   {refund&&<div className="formstack"><h4>Reembolso QA #{refund.return_id} · {clp(refund.amount_clp)}</h4><p>Medio original: {refund.method} · {refund.refund_status==='confirmed'?'Confirmado':'Pendiente'}</p>{refund.note?<p>NC de prueba conciliada · Folio {refund.note.folio}</p>:<p className="warning-box">Emite y recupera el XML de la NC de ensayo en Devoluciones → Nota de crédito. Luego actualiza esta consulta.</p>}{refund.refund_status==='pending'&&refund.note&&<>{refund.method==='transferencia'&&<label>Referencia del comprobante QA<input maxLength={120} value={reference} disabled={busy} onChange={e=>{setReference(e.target.value);setRefundConfirmed(false);}}/></label>}<label><input type="checkbox" checked={refundConfirmed} disabled={busy} onChange={e=>setRefundConfirmed(e.target.checked)}/> Confirmo registro simulado del reembolso, sin transferir dinero real.</label><button className="primary" disabled={busy||!refundConfirmed||(refund.method==='transferencia'&&!reference.trim())} onClick={()=>run(confirmRefund)}>Registrar reembolso de prueba</button></>}</div>}
   {context&&history.length>0&&<div className="formstack"><h4>Últimas propuestas guardadas</h4>{history.map(h=><div key={h.id} className="inline-actions"><span>#{h.id} · {h.reason} · {h.created_at}</span><button className="ghost" disabled={disabled} onClick={()=>run(async()=>{const d=await request(root+'/'+context.sale_id+'/plans/'+h.id);setPreview(null);setConfirmed(false);setExecuted(d.execution||null);setRefund(null);setRefundConfirmed(false);setReference('');setSaved(d);})}>Consultar</button></div>)}</div>}
  </>}
 </section>;
}
