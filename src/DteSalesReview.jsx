import React,{useEffect,useRef,useState} from 'react';
import {pesos} from './api.js';
const defaults={sale_id:'',from:'',to:''};
const states={attempt_history:'Historial de emisión · revisar antes de actuar',card_external:'Voucher o documento externo registrado · no duplicar',card_review:'Comprobante de tarjeta por revisar',draft:'Borrador existente',no_draft:'Sin borrador local'};
const methods={efectivo:'Efectivo',transferencia:'Transferencia',tarjeta:'Tarjeta',otro:'Otro / revisar composición',mixto:'Mixto'};
export default function DteSalesReview({request,onOpen}){
 const [form,setForm]=useState({...defaults}),[applied,setApplied]=useState({...defaults}),[data,setData]=useState(null),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const seq=useRef(0);
 async function load(filters,page=1){
  const id=++seq.current;setApplied({...filters});setData(null);setBusy(true);setError('');
  try{const q=new URLSearchParams({page:String(page)});Object.entries(filters).forEach(([k,v])=>{if(v!=='')q.set(k,v);});
   const r=await request('/dte/sales-review?'+q.toString());
   if(typeof r?.available!=='boolean'||!Array.isArray(r.rows)||Number(r.page)!==page)throw Error('Consulta no reconocida. Revisa que el backend esté actualizado.');
   if(seq.current===id)setData(r);
  }catch(e){if(seq.current===id)setError(e.message||'No se pudo consultar la revisión tributaria.');}
  finally{if(seq.current===id)setBusy(false);}
 }
 useEffect(()=>{void load({...defaults});return()=>{seq.current++;};},[]);
 const set=(k,v)=>setForm(f=>({...f,[k]:v}));
 return <section className="panel pad formstack">
  <div><h3>Ventas por revisar</h3><p>Ventas vigentes sin original comercial asociado en Tito. No significa que no exista un DTE externo ni que corresponda emitir otro. Incluye ventas antiguas y medios con comprobante externo.</p></div>
  <form className="formstack" onSubmit={e=>{e.preventDefault();void load(form);}}>
   <div className="inline-actions" style={{flexWrap:'wrap',alignItems:'end'}}>
    <label>Venta #<input inputMode="numeric" pattern="[1-9][0-9]{0,9}" value={form.sale_id} onChange={e=>set('sale_id',e.target.value)} disabled={busy}/></label>
    <label>Desde<input type="date" min="2000-01-01" max="2099-12-31" value={form.from} onChange={e=>set('from',e.target.value)} disabled={busy}/></label>
    <label>Hasta<input type="date" min="2000-01-01" max="2099-12-31" value={form.to} onChange={e=>set('to',e.target.value)} disabled={busy}/></label>
   </div>
   <div className="inline-actions"><button className="primary" disabled={busy}>Buscar</button><button type="button" className="ghost" disabled={busy} onClick={()=>{setForm({...defaults});void load({...defaults});}}>Limpiar</button></div>
  </form>
  {busy&&<p role="status">Consultando ventas…</p>}
  {error&&<div role="alert" className="warning-box">{error} <button type="button" className="ghost" onClick={()=>load(applied)}>Reintentar</button></div>}
  {data?.available===false&&<p className="warning-box">No se puede determinar qué ventas requieren revisión: faltan tablas del registro tributario. Revisa las migraciones instaladas; no vuelvas a emitir documentos.</p>}
  {data?.available&&<>
   <div className="table-wrap"><table><thead><tr><th>Venta / fecha Chile</th><th>Cliente</th><th>Total comercial</th><th>Forma de pago</th><th>Situación local</th><th>Acción</th></tr></thead>
    <tbody>{data.rows.map(r=><tr key={r.sale_id}><td><strong>#{r.sale_id}</strong><small className="sub">{r.sale_on}</small></td><td>{r.customer||'Sin cliente registrado'}<small className="sub">{r.rut||'Sin RUT'}</small></td><td>{pesos(r.total_clp)}</td><td>{r.has_credit?'Crédito':methods[r.payment_method]||r.payment_method}</td><td>{states[r.review_state]||'Requiere revisión'}</td><td><button type="button" className="ghost mini" onClick={()=>onOpen(r.sale_id)}>Revisar venta</button></td></tr>)}</tbody>
   </table></div>
   {!data.rows.length&&<p>No se encontraron ventas sin original local para estos filtros. Esto no acredita cumplimiento ni aceptación del SII.</p>}
   <div className="inline-actions"><button type="button" className="ghost" disabled={busy||data.page<=1} onClick={()=>load(applied,Number(data.page)-1)}>Anterior</button><span>Página {data.page} · {data.rows.length} ventas</span><button type="button" className="ghost" disabled={busy||!data.more} onClick={()=>load(applied,Number(data.page)+1)}>Siguiente</button></div>
  </>}
  <p className="helper">Vista de solo lectura. No se factura ni se modifican ventas, pagos o inventario. Un original registrado deja de aparecer en esta lista, incluso si su aceptación SII todavía está pendiente.</p>
 </section>;
}
