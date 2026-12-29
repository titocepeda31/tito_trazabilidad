import React,{useEffect,useRef,useState} from 'react';
import {newId} from './api.js';

const ratio=v=>v.denominator===1?`$${v.numerator}`:`$${v.numerator} / ${v.denominator} (exacto)`;
export default function PackOpeningPanel({request,notify,warehouses,stocks,businessId,onChange}){
  const key='tito_pack_opening_'+businessId;
  const [links,setLinks]=useState([]),[history,setHistory]=useState([]),[sources,setSources]=useState([]);
  const [box,setBox]=useState(''),[unit,setUnit]=useState(''),[factor,setFactor]=useState('6');
  const [link,setLink]=useState(''),[warehouse,setWarehouse]=useState(''),[source,setSource]=useState(''),[boxes,setBoxes]=useState('1');
  const [preview,setPreview]=useState(null),[confirmed,setConfirmed]=useState(false),[busy,setBusy]=useState(false),[error,setError]=useState('');
  const [pending,setPending]=useState(()=>{try{return JSON.parse(sessionStorage.getItem(key)||'null');}catch{return null;}});
  const sending=useRef(false),version=useRef(0);
  const current=links.find(l=>String(l.id)===link);
  const products=stocks.filter(p=>p.sale_unit==='unidad'&&Number(p.is_active)===1&&!Number(p.serial_control));
  const locked=busy||Boolean(pending);
  async function load(){const r=await request('/pack-openings');setLinks(r.links||[]);setHistory(r.history||[]);}
  useEffect(()=>{load().catch(e=>setError(e.message));},[]);
  useEffect(()=>{
    const n=++version.current;setSources([]);setSource('');setPreview(null);setConfirmed(false);
    if(!current||!warehouse)return;
    request(`/pack-openings/sources?product_id=${current.box_product_id}&warehouse_id=${warehouse}`).then(r=>{if(version.current===n)setSources(r.sources||[]);}).catch(e=>{if(version.current===n)setError(e.message);});
    return ()=>{version.current++;};
  },[link,warehouse]);
  function invalidate(){setPreview(null);setConfirmed(false);setError('');}
  async function create(e){e.preventDefault();if(locked||sending.current)return;setBusy(true);setError('');sending.current=true;
    try{await request('/pack-links',{method:'POST',body:{box_product_id:Number(box),unit_product_id:Number(unit),units_per_box:Number(factor)}});await load();notify('Relación de caja registrada.');}
    catch(e){setError(e.message);}finally{setBusy(false);sending.current=false;}
  }
  async function review(e){e.preventDefault();if(locked||sending.current)return;setBusy(true);setError('');sending.current=true;setPreview(null);setConfirmed(false);
    try{const body={link_id:Number(link),warehouse_id:Number(warehouse),receipt_line_id:Number(source),boxes:Number(boxes)};const r=await request('/pack-openings/preview',{method:'POST',body});setPreview({...r,body});}
    catch(e){setError(e.message);}finally{setBusy(false);sending.current=false;}
  }
  async function send(body){if(sending.current)return;sending.current=true;setBusy(true);setError('');
    try{sessionStorage.setItem(key,JSON.stringify(body));setPending(body);const r=await request('/pack-openings',{method:'POST',body});sessionStorage.removeItem(key);setPending(null);invalidate();notify(r.already_recorded?'La apertura ya estaba registrada.':'Caja abierta: inventario actualizado.');await load();onChange?.();}
    catch(e){setError(e.message);/* Keep exact UUID/payload even for uncertain responses. */}
    finally{sending.current=false;setBusy(false);}
  }
  return <section className="panel pad warehouse-section">
    <h3>Abrir caja</h3>
    <p>Convierte cajas cerradas en unidades sueltas dentro de la misma bodega. Ambos productos conservan sus precios de venta.</p>
    {error&&<p role="alert" className="receipt-alert">{error}</p>}
    {pending&&<div className="receipt-alert"><strong>Apertura pendiente de confirmar</strong><p>Operación {pending.request_id}. Reintenta con el mismo identificador para consultar o completar la apertura sin duplicarla.</p><button type="button" disabled={busy} onClick={()=>send(pending)}>Reintentar apertura</button><button type="button" disabled={busy} onClick={()=>{if(window.confirm('Revisa el historial y el inventario antes de descartar. ¿Confirmas que resolviste esta operación pendiente?')){sessionStorage.removeItem(key);setPending(null);invalidate();}}}>Descartar tras verificar</button></div>}
    <details><summary>Vincular producto caja con producto unidad</summary><p>Usa dos productos existentes que representen el mismo contenido. La relación queda fija: no admite cadenas, cajas fraccionadas ni productos con números de serie.</p>
      <form className="formstack" onSubmit={create}><div className="receipt-fields">
        <label>Producto caja<select required disabled={locked} value={box} onChange={e=>setBox(e.target.value)}><option value="">Seleccionar</option>{products.map(p=><option key={p.product_id} value={p.product_id}>{p.name} · {p.sku||p.product_id}</option>)}</select></label>
        <label>Producto unidad<select required disabled={locked} value={unit} onChange={e=>setUnit(e.target.value)}><option value="">Seleccionar</option>{products.filter(p=>String(p.product_id)!==box).map(p=><option key={p.product_id} value={p.product_id}>{p.name} · {p.sku||p.product_id}</option>)}</select></label>
        <label>Unidades por caja<input type="number" min="2" max="1000000" step="1" required disabled={locked} value={factor} onChange={e=>setFactor(e.target.value)}/></label>
      </div><button type="submit" disabled={locked}>Guardar relación</button></form>
    </details>
    <form className="formstack" onSubmit={review}><div className="receipt-fields">
      <label>Caja a abrir<select required disabled={locked} value={link} onChange={e=>{invalidate();setLink(e.target.value);}}><option value="">Seleccionar</option>{links.map(l=><option key={l.id} value={l.id}>{l.box_name} → {l.units_per_box} × {l.unit_name}</option>)}</select></label>
      <label>Bodega<select required disabled={locked} value={warehouse} onChange={e=>{invalidate();setWarehouse(e.target.value);}}><option value="">Seleccionar</option>{warehouses.filter(w=>Number(w.is_active)===1).map(w=><option key={w.id} value={w.id}>{w.name}</option>)}</select></label>
      <label>Recepción de origen<select required disabled={locked} value={source} onChange={e=>{invalidate();setSource(e.target.value);}}><option value="">Seleccionar</option>{sources.map(s=><option key={s.id} value={s.id}>Recepción #{s.receipt_id} · {s.document_number||s.received_at} · {Number(s.quantity)-Number(s.opened)} cajas pendientes de apertura</option>)}</select></label>
      <label>Cajas enteras a abrir<input required disabled={locked} type="number" min="1" max="1000000000" step="1" value={boxes} onChange={e=>{invalidate();setBoxes(e.target.value);}}/></label>
    </div>
      <p className="helper">Elige la recepción de las cajas físicas que abrirás. Solo aparecen recepciones de esta bodega con costo efectivo documentado. El saldo pendiente de apertura no descuenta ventas ni traslados y debe corresponder al contenido físico disponible.</p>
      <button className="primary" type="submit" disabled={locked}>Revisar apertura</button>
    </form>
    {preview&&!pending&&<div className="receipt-alert"><h4>Revisar antes de abrir</h4><p>{preview.preview.boxes} caja(s) → {preview.preview.units} unidades en {preview.preview.warehouse_name}.</p>
      <div className="table-wrap"><table><thead><tr><th>Producto</th><th>Antes en bodega</th><th>Después</th></tr></thead><tbody>{preview.preview.changes.map(c=><tr key={c.product_id}><td>{c.name}</td><td>{c.location_before}</td><td>{c.location_after}</td></tr>)}</tbody></table></div>
      <p>Costo total conservado: {ratio(preview.preview.cost.total_clp)}. Costo por unidad: {ratio(preview.preview.cost.unit_clp)}.</p>
      <label className="role-check"><input type="checkbox" disabled={busy} checked={confirmed} onChange={e=>setConfirmed(e.target.checked)}/>Confirmo que estas cajas pertenecen a la recepción seleccionada y que cada caja contiene {preview.preview.units_per_box} unidades del producto indicado.</label>
      <button className="primary" type="button" disabled={busy||!confirmed} onClick={()=>send({...preview.body,request_id:newId(),preview_hash:preview.preview_hash,confirm_receipt_origin:true})}>Confirmar apertura interna</button>
    </div>}
    <h4>Últimas 100 aperturas</h4><div className="table-wrap"><table><thead><tr><th>Registro</th><th>Fecha y responsable</th><th>Conversión</th><th>Costo conservado</th></tr></thead><tbody>{history.map(h=><tr key={h.id}><td>#{h.id}<br/><small>{h.request_id}</small></td><td>{h.created_at}<br/>{h.opening.actor_email}</td><td>{h.opening.boxes} × {h.opening.changes[0].name} → {h.opening.units} × {h.opening.changes[1].name}<br/>{h.opening.warehouse_name}</td><td>{ratio(h.opening.cost.total_clp)}</td></tr>)}</tbody></table></div>
  </section>;
}
