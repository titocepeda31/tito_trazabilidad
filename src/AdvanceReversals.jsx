import React,{useEffect,useRef,useState} from 'react';
import {newId} from './api.js';

const qty=n=>(Number(n)/1000).toFixed(3);
const root='/dte/advance-reversals';
const clp=n=>new Intl.NumberFormat('es-CL',{style:'currency',currency:'CLP'}).format(n);
export default function AdvanceReversals({request,initialSale}){
 const [settings,setSettings]=useState(null),[sale,setSale]=useState(String(initialSale||'')),[context,setContext]=useState(null),[history,setHistory]=useState([]),[reason,setReason]=useState(''),[values,setValues]=useState({}),[units,setUnits]=useState({}),[preview,setPreview]=useState(null),[saved,setSaved]=useState(null),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const lock=useRef(false),pending=useRef(null);
 async function run(fn){if(lock.current)return;lock.current=true;setBusy(true);setError('');try{await fn();}catch(e){setError(e.message);}finally{lock.current=false;setBusy(false);}}
 useEffect(()=>{run(async()=>setSettings(await request(root+'/settings')));},[]);
 function edit(fn){fn();setPreview(null);setSaved(null);}
 async function open(){
  setContext(null);setHistory([]);setValues({});setUnits({});setReason('');setPreview(null);setSaved(null);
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
  setSaved(null);setPreview({...d,input});
 }
 async function save(){
  const op=pending.current||{...preview.input,preview_hash:preview.preview_hash,confirmed:true};
  pending.current=op;
  try{
   const d=await request(root+'/'+context.sale_id+'/plans',{method:'POST',body:op});
   if(!d.id||d.execution_enabled!==false)throw Error('Guardado no confirmado.');
   pending.current=null;setSaved(d);setPreview(null);
   const h=await request(root+'/'+context.sale_id);setHistory(h.history);
  }catch(e){if(e.status>=400&&e.status<500&&![408,429].includes(e.status))pending.current=null;throw e;}
 }
 const [receipt,setReceipt]=useState(null);
 async function execute(){
  if(!saved?.proposal_hash||!window.confirm('Prueba con cambios de stock. Confirma que recibiste los artículos devueltos en estado apto para reventa. Las cantidades sin entregar solo liberarán la reserva. El reembolso quedará pendiente.'))return;
  const d=await request(root+'/'+snapshot.sale_id+'/plans/'+saved.id+'/execute',{method:'POST',body:{confirmed_resellable:true,proposal_hash:saved.proposal_hash}});
  setReceipt(d.result);
  await open();
 }
 const disabled=busy||!!pending.current;
 const snapshot=saved?.snapshot||preview?.snapshot;
 return <section className="panel pad formstack">
  <h3>Reversión de ventas anticipadas · desarrollo</h3>
  <p className="warning-box">Guardar una propuesta no modifica stock. La ejecución de prueba requiere confirmación por separado. No paga reembolsos ni emite notas de crédito.</p>
  {receipt&&<p role="status">Venta #{receipt.sale_id} · Reembolso #{receipt.return_id} registrado por {clp(receipt.amount_clp)}. Consulta su estado en devoluciones. Revisa garantía, comisión y nota de crédito.</p>}
  {error&&<p role="alert" className="warning-box">{error}</p>}
  {settings?.enabled===false&&<p>Función de desarrollo no habilitada.</p>}
  {settings?.enabled&&<>
   {!settings.journal_ready&&<p>SQL 103 pendiente: puedes calcular una propuesta, pero todavía no guardarla.</p>}
   <form className="inline-actions" onSubmit={e=>{e.preventDefault();run(open);}}><label>Venta #<input required pattern="[0-9]+" inputMode="numeric" value={sale} disabled={disabled} onChange={e=>{setSale(e.target.value);setContext(null);setPreview(null);setSaved(null);}}/></label><button className="primary" disabled={disabled}>Consultar</button></form>
   {context&&<form className="formstack" onSubmit={e=>{e.preventDefault();run(calculate);}}>
    <h4>Venta #{context.sale_id} · {context.client_name}</h4>
    {Object.values(context.balances).map(b=><div className="formstack" key={b.sale_item_id}>
     <strong>{b.name}</strong><p>Vendido: {qty(b.sold)} · Entregado: {qty(b.delivered)} · Pendiente: {qty(b.sold-b.delivered-b.cancelled)}</p>
     {b.sold-b.delivered-b.cancelled>0&&<label>Cancelar cantidad pendiente<input type="number" min="0" max={qty(b.sold-b.delivered-b.cancelled)} step={b.sale_unit==='unidad'?'1':'0.001'} disabled={disabled} value={values['c'+b.sale_item_id]||''} onChange={e=>edit(()=>setValues(v=>({...v,['c'+b.sale_item_id]:e.target.value})))}/></label>}
     {Object.values(b.dispatches).map(d=>{const key=b.sale_item_id+':'+d.dispatch_id;return <div key={key}><p>Entrega #{d.dispatch_id} · {qty(d.quantity-d.returned)} disponibles para devolver</p>{d.serial_control?Object.values(d.units).filter(u=>!d.returned_units[u.unit_id]).map(u=><label key={u.unit_id} style={{display:'block'}}><input type="checkbox" disabled={disabled} checked={(units[key]||[]).includes(u.unit_id)} onChange={e=>edit(()=>setUnits(v=>({...v,[key]:e.target.checked?[...(v[key]||[]),u.unit_id]:(v[key]||[]).filter(id=>id!==u.unit_id)})))}/>{u.serial_number}</label>):<label>Cantidad a devolver<input type="number" min="0" max={qty(d.quantity-d.returned)} step={b.sale_unit==='unidad'?'1':'0.001'} value={values[key]||''} disabled={disabled} onChange={e=>edit(()=>setValues(v=>({...v,[key]:e.target.value})))}/></label>}</div>;})}
    </div>)}
    <label>Motivo<textarea required maxLength={250} value={reason} disabled={disabled} onChange={e=>edit(()=>setReason(e.target.value))}/></label><button className="primary" disabled={disabled}>Calcular propuesta</button>
   </form>}
   {snapshot&&<div className="formstack"><h4>{saved?'Propuesta guardada #'+saved.id:'Vista previa'} · Venta #{snapshot.sale_id}</h4><p>{snapshot.reason}</p><div className="table-wrap"><table><thead><tr><th>Producto</th><th>Cancelar pendiente</th><th>Devolver físicamente</th><th>Series</th><th>Pendiente después</th></tr></thead><tbody>{snapshot.lines.map(l=><tr key={l.sale_item_id+':'+l.dispatch_id}><td>{l.name}</td><td>{qty(l.commitment_release)}</td><td>{qty(l.physical_return_required)}</td><td>{l.units.map(u=>u.serial_number).join(', ')||'—'}</td><td>{qty(l.pending_after)}</td></tr>)}</tbody></table></div>{!saved&&preview?.financial_estimate&&<div className="formstack"><h4>Estimación comercial bruta</h4>{preview.financial_estimate.available?<><p>Anulación pendiente: {clp(preview.financial_estimate.estimated_cancellation_clp)} · Devolución física: {clp(preview.financial_estimate.estimated_return_clp)}</p><strong>Total estimado: {clp(preview.financial_estimate.estimated_gross_clp)}</strong><small>Estimación sobre importes originales, no saldo pagado ni reembolso autorizado.</small></>:<p className="warning-box">{preview.financial_estimate.reason}</p>}</div>}<p>Requiere revisión de caja y tributación; las devoluciones físicas también requieren revisar garantías.</p>{saved?.proposal_hash&&settings.commercial_qa&&<button className="primary" disabled={disabled} onClick={()=>run(execute)}>Aplicar propuesta de prueba</button>}{!saved&&settings.journal_ready&&<button className="primary" disabled={busy} onClick={()=>run(save)}>{pending.current?'Reintentar mismo guardado':'Guardar propuesta interna'}</button>}</div>}
   {context&&history.length>0&&<div className="formstack"><h4>Últimas propuestas guardadas</h4>{history.map(h=><div key={h.id} className="inline-actions"><span>#{h.id} · {h.reason} · {h.created_at}</span><button className="ghost" disabled={disabled} onClick={()=>run(async()=>{const d=await request(root+'/'+context.sale_id+'/plans/'+h.id);setPreview(null);setSaved(d);})}>Consultar</button></div>)}</div>}
  </>}
 </section>;
}
