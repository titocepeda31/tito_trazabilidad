import React,{useEffect,useState} from 'react';
import {pesos} from './api.js';
import './client-commercial-summary.css';
const profiles={buyer:'Cliente comprador',quote_only:'Solo registra cotizaciones',no_activity:'Sin actividad registrada'};
const statusNames={draft:'Borrador',sent:'Enviada',accepted:'Aceptada',rejected:'Rechazada',expired:'Vencida',reserved:'Reservada',reservation_expired:'Reserva vencida',partial_closed:'Cerrada parcialmente',converted:'Convertida'};
const date=v=>v?String(v).slice(0,10):'Sin compras';
export default function ClientCommercialSummary({clientId,request,onNavigate}){
 const [data,setData]=useState(null),[error,setError]=useState(''),[busy,setBusy]=useState(true),[refresh,setRefresh]=useState(0);
 useEffect(()=>{let active=true;setBusy(true);setError('');setData(null);
  request('/clients/commercial/'+clientId+'/summary').then(r=>{if(active)setData(r.summary);}).catch(e=>{if(active)setError(e.message);}).finally(()=>{if(active)setBusy(false);});
  return()=>{active=false;};
 },[clientId,refresh,request]);
 return <section className="panel pad client-summary" aria-label="Resumen comercial"><div className="section-intro"><div><h3>Perfil comercial</h3><p className="muted">Histórico de operaciones vinculadas a este cliente.</p></div><button type="button" className="ghost mini" disabled={busy} onClick={()=>setRefresh(n=>n+1)}>Actualizar resumen</button></div>
 {busy&&<p role="status">Cargando resumen…</p>}
 {error&&<p className="warning-box" role="alert">Resumen no disponible: {error}. Puedes seguir consultando el historial.</p>}
 {data&&<><p><strong>{profiles[data.profile]||'Sin clasificar'}</strong></p><div className="client-summary-grid">
 <div><small>Cotizaciones registradas</small><strong>{data.quotes_total}</strong><button type="button" className="text-button" onClick={()=>onNavigate('quotes')}>Ver cotizaciones</button></div>
 <div><small>Ventas registradas no anuladas</small><strong>{data.sales_completed}</strong><button type="button" className="text-button" onClick={()=>onNavigate('sales')}>Ver ventas</button></div>
 <div><small>Total histórico de ventas (CLP)</small><strong>{pesos(data.sales_gross_clp)}</strong><small>Antes de devoluciones y ajustes; no equivale a dinero cobrado.</small></div>
 <div><small>Última venta no anulada</small><strong>{date(data.last_sale_at)}</strong><small>{data.sales_voided} ventas anuladas</small></div>
 <div><small>Conversión de cotizaciones</small><strong>{data.conversion_pct===null?'—':Number(data.conversion_pct).toLocaleString('es-CL')+'%'}</strong><small>{data.quotes_with_sale} con venta no anulada / {data.non_draft_quotes} fuera de borrador.</small></div>
 </div>
 <h4>Documentos asociados a ventas no anuladas</h4>{data.documents===null?<p className="helper">Registro de originales no disponible en esta instalación. No se pueden calcular los tipos de documento.</p>:<div className="client-summary-grid">
 <div><small>Facturas registradas</small><strong>{data.documents.invoices}</strong></div><div><small>Boletas registradas</small><strong>{data.documents.receipts}</strong></div><div><small>Ventas sin original registrado</small><strong>{data.documents.without_original}</strong></div><div><small>Originales declarados externamente</small><strong>{data.documents.external_declared}</strong></div></div>}
 <p className="helper">Solo originales comerciales registrados; no incluye borradores, DTE de prueba ni notas de crédito. Registro no equivale a aceptación por el SII.</p>
 <h4>Estados de cotizaciones</h4><div className="table-wrap"><table><thead><tr><th>Estado</th><th>Cantidad</th></tr></thead><tbody>{Object.entries(data.quote_states||{}).map(([k,v])=><tr key={k}><td>{statusNames[k]||k}</td><td>{v}</td></tr>)}</tbody></table>{!Object.keys(data.quote_states||{}).length&&<p className="helper">Sin cotizaciones registradas.</p>}</div>
 <button type="button" className="ghost" onClick={()=>onNavigate('receivables')}>Consultar cuentas por cobrar</button>
 </>}</section>;
}
