import React,{useEffect,useRef,useState} from 'react';
import {pesos} from './api.js';
const types={33:'Factura electrónica',34:'Factura exenta',39:'Boleta electrónica',41:'Boleta exenta',61:'Nota de crédito',56:'Nota de débito',52:'Guía de despacho'};
const groups=[['all','Todos'],['invoice','Facturas'],['receipt','Boletas'],['credit','Notas de crédito'],['debit','Notas de débito'],['guide','Guías de despacho']];
const states={pending:'Sin emisión',declared:'Declarado externo',issued:'Emitido · XML conciliado',discarded:'Descartado',reserved:'Reservado',provider_confirmed:'Folio confirmado · por cotejar',uncertain:'Resultado incierto',rejected_review:'Rechazo por revisar'};
const sii={not_checked:'Sin consultar',accepted:'Aceptado (informado)',accepted_with_observations:'Con observaciones (informado)',rejected:'Rechazado (informado)',other:'Otro (informado)'};
const defaults={kind:'all',state:'all',folio:'',sale_id:'',rut:'',from:'',to:''};
export default function DteRegistry({request,onOpen,onLookup,initialSale=''}){
 const [form,setForm]=useState({...defaults,sale_id:String(initialSale||'')}),[applied,setApplied]=useState({...defaults,sale_id:String(initialSale||'')}),[data,setData]=useState(null),[page,setPage]=useState(1),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const version=useRef(0);
 async function load(f,p=1){
  const seq=++version.current;setBusy(true);setError('');setData(null);setApplied(f);setPage(p);
  try{const query=new URLSearchParams({page:String(p)});Object.entries(f).forEach(([k,v])=>{if(v!=='')query.set(k,v);});const result=await request('/dte/registry?'+query.toString());if(seq===version.current)setData(result);}
  catch(e){if(seq===version.current)setError(e.message||'No se pudo consultar el registro.');}
  finally{if(seq===version.current)setBusy(false);}
 }
 useEffect(()=>{load({...defaults,sale_id:String(initialSale||'')});return()=>{version.current++;};},[initialSale]);
 const change=(key,value)=>setForm(old=>({...old,[key]:value}));
 const choose=(kind,state='all')=>{const next={...form,kind,state};setForm(next);load(next);};
 return <section className="panel pad formstack">
 <div><h3>Registro tributario comercial</h3><p>Consulta central de documentos registrados y propuestas. No incluye pruebas de desarrollo.</p></div>
 <div className="inline-actions">{groups.map(([id,label])=><button key={id} type="button" className={applied.kind===id&&applied.state!=='pending'?'primary':'ghost'} disabled={busy} onClick={()=>choose(id)}>{label}</button>)}<button type="button" className={applied.state==='pending'?'primary':'ghost'} disabled={busy} onClick={()=>choose('all','pending')}>Pendientes de emisión</button></div>
 <form className="formstack" onSubmit={e=>{e.preventDefault();load({...form});}}>
 <div className="inline-actions" style={{flexWrap:'wrap',alignItems:'end'}}>
 <label>Folio<input inputMode="numeric" pattern="[1-9][0-9]{0,9}" value={form.folio} onChange={e=>change('folio',e.target.value)} disabled={busy}/></label>
 <label>Venta #<input inputMode="numeric" pattern="[1-9][0-9]{0,9}" value={form.sale_id} onChange={e=>change('sale_id',e.target.value)} disabled={busy}/></label>
 <label>RUT receptor<input value={form.rut} maxLength={16} onChange={e=>change('rut',e.target.value)} disabled={busy}/></label>
 <label>Desde<input type="date" value={form.from} onChange={e=>change('from',e.target.value)} disabled={busy}/></label>
 <label>Hasta<input type="date" value={form.to} onChange={e=>change('to',e.target.value)} disabled={busy}/></label>
 <label>Emisión<select value={form.state} onChange={e=>change('state',e.target.value)} disabled={busy}><option value="all">Todos</option><option value="pending">Sin emisión</option><option value="declared">Declarado externo</option><option value="issued">Emitido · XML conciliado</option><option value="discarded">Descartado</option><option value="reserved">Reservado</option><option value="provider_confirmed">Folio confirmado</option><option value="uncertain">Resultado incierto</option><option value="rejected_review">Rechazo por revisar</option></select></label>
 </div><div className="inline-actions"><button className="primary" disabled={busy}>Buscar</button><button type="button" className="ghost" disabled={busy} onClick={()=>{setForm({...defaults});load({...defaults});}}>Limpiar filtros</button></div>
 </form>
 {busy&&<p role="status">Consultando documentos…</p>}
 {error&&<p role="alert" className="warning-box">{error}</p>}
 {data?.missing?.length>0&&<p className="warning-box">Registro parcial: faltan tablas de migraciones tributarias. Solicita revisión al administrador.</p>}
 {data&&<><div className="table-wrap"><table><thead><tr><th>Documento</th><th>Folio</th><th>Fecha</th><th>Venta / RUT receptor</th><th>Monto CLP</th><th>Emisión</th><th>Estado SII</th><th>Acción</th></tr></thead><tbody>{data.rows.map(r=><tr key={r.origin+'-'+r.id}><td>{types[r.document_type]||r.document_type}<br/><small>Registro #{r.id}{r.reference_folio?' · Ref. folio '+r.reference_folio:''}</small></td><td>{r.folio??'—'}</td><td>{r.record_on}</td><td>#{r.sale_id}<br/><small>{r.recipient_rut||'Sin RUT'} · {r.sale_status==='completed'?'Vigente':'No vigente'}</small></td><td>{pesos(r.total_clp)}{r.origin==='sale_draft'||r.origin==='guide_draft'?<small> comercial</small>:null}</td><td>{states[r.emission_status]||r.emission_status}</td><td>{sii[r.sii_status]||'Sin consultar'}</td><td><button type="button" className="ghost" onClick={()=>onOpen(r)}>{r.origin==='sale_draft'?'Ver borrador':r.origin==='guide_draft'?'Ver despacho':r.origin==='original'?'Ver documento':'Ver original y notas'}</button>{r.folio&&<button type="button" className="ghost" onClick={()=>onLookup(r)}>Consultar proveedor</button>}</td></tr>)}</tbody></table></div>
 {!data.rows.length&&<p>No hay registros para estos filtros.</p>}
 <div className="inline-actions"><button type="button" className="ghost" disabled={busy||page<=1} onClick={()=>load(applied,page-1)}>Anterior</button><span>Página {page}</span><button type="button" className="ghost" disabled={busy||!data.more} onClick={()=>load(applied,page+1)}>Siguiente</button></div></>}
 <p className="helper">La fecha corresponde a emisión declarada o creación del borrador. Los estados SII informados son registros manuales, no consultas en vivo. La búsqueda de esta tabla consulta el registro local. Para actualizar el estado desde OpenFactura usa Consultar proveedor.</p>
 </section>;
}
