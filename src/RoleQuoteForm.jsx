import React,{useEffect,useState,useRef} from 'react';
import {pesos,newId} from './api';
import QuoteVatSummary from './QuoteVatSummary.jsx';
import QuoteClientPicker from './QuoteClientPicker.jsx';
import {defaultQuoteDate,quoteDateInChile} from './quoteDates.js';
export default function RoleQuoteForm({request,onSaved}){
 const [products,setProducts]=useState([]),[lines,setLines]=useState([{id:'',qty:'1'}]),[error,setError]=useState(''),[busy,setBusy]=useState(false),[ready,setReady]=useState(false);
 const rid=useRef(null);const [customer,setCustomer]=useState(null);
 useEffect(()=>{let alive=true;request('/products').then(d=>{if(alive){setProducts(d.products||[]);setReady(true);}}).catch(e=>{if(alive)setError(e.message);});return()=>{alive=false;};},[]);
 function update(i,key,value){setLines(old=>old.map((r,j)=>j===i?{...r,[key]:value}:r));rid.current=null;}
 const total=lines.reduce((t,l)=>t+Math.round(Number(products.find(p=>String(p.id)===l.id)?.price_clp||0)*Number(l.qty||0)),0);
 async function save(e){e.preventDefault();if(busy)return;setError('');
 const f=new FormData(e.currentTarget),items=lines.map(l=>({product_id:Number(l.id),quantity:Number(l.qty)}));
 if(items.some(i=>!i.product_id||!Number.isFinite(i.quantity)||i.quantity<=0)||new Set(items.map(i=>i.product_id)).size!==items.length){setError('Selecciona productos distintos y cantidades positivas.');return;}
 if(!customer?.id||!f.get('valid_until')||String(f.get('valid_until'))<quoteDateInChile()){setError('Ingresa el cliente y la fecha de validez.');return;}
 setBusy(true);try{rid.current??=newId();const saved=await request('/quotes',{method:'POST',body:{request_id:rid.current,client_id:Number(customer.id),customer_contact:String(f.get('customer_contact')||''),valid_until:f.get('valid_until'),notes:String(f.get('notes')||''),items}});onSaved(saved);}
 catch(e){setError(e.message);}finally{setBusy(false);}}
 return <form className="formstack panel pad role-form quote-module quote-staff-form" onSubmit={save} onChange={()=>{rid.current=null;}} noValidate>
 <h3>Nueva cotización · precio de lista</h3>{error&&<p className="role-error" role="alert">{error}</p>}
 <QuoteClientPicker request={request} value={customer} onChange={c=>{setCustomer(c);rid.current=null;}} disabled={busy}/><label>Contacto<input name="customer_contact" maxLength={120} disabled={busy}/></label><label>Válida hasta<input type="date" name="valid_until" required min={quoteDateInChile()} defaultValue={defaultQuoteDate()} disabled={busy}/><small className="helper">Vigencia sugerida: 7 días.</small></label><label>Observaciones<input name="notes" maxLength={500} disabled={busy}/></label>
 {lines.map((l,i)=><div className="role-quote-line" key={i}><label>Producto<select value={l.id} onChange={e=>update(i,'id',e.target.value)} disabled={busy||!ready}><option value="">Seleccionar</option>{products.map(p=><option value={p.id} key={p.id}>{p.name} · {pesos(p.price_clp)}</option>)}</select></label><label>Cantidad<input type="number" min="0.001" step="0.001" value={l.qty} onChange={e=>update(i,'qty',e.target.value)} disabled={busy}/></label><button type="button" className="ghost mini" disabled={busy||lines.length===1} onClick={()=>{setLines(s=>s.filter((_,j)=>i!==j));rid.current=null;}}>Quitar</button></div>)}
 <button type="button" className="ghost" disabled={busy||lines.length>=50} onClick={()=>{setLines(s=>[...s,{id:'',qty:'1'}]);rid.current=null;}}>+ Agregar producto</button><QuoteVatSummary total={total}/><p className="helper">La API calcula el precio vigente y valida las cantidades. No se permiten descuentos al crear. Una cotización aceptada puede convertirse desde el historial, con los permisos y la caja correspondientes.</p><button className="primary" disabled={busy||!ready}>{busy?'Guardando…':'Guardar cotización'}</button></form>;
}

/** RT-005: creación independiente de caja, sin acceso administrativo. */
export function SellerQuotePanel({request}){
  const [saved,setSaved]=useState(null);
  return <div className="formstack"><div className="section-intro"><div><h2>Cotizaciones</h2><p className="muted">Crea cotizaciones a precio de lista sin generar ventas ni movimientos de inventario.</p></div></div>{saved?<section className="panel pad formstack" role="status"><h3>Cotización #{saved.quote_id} guardada</h3><QuoteVatSummary total={saved.total_clp}/><p>Registrada como borrador. La gestión y aprobación se realizan desde el módulo administrativo.</p><button type="button" className="primary" onClick={()=>setSaved(null)}>+ Nueva cotización</button></section>:<RoleQuoteForm request={request} onSaved={setSaved}/>}</div>;
}
