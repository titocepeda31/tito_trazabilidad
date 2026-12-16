import React,{useEffect,useRef,useState} from 'react';
import {pesos} from './api.js';
const labels={overdue:'Vencidas',today:'Vencen hoy',upcoming:'Próximos 7 días',undated:'Sin fecha'};
const money=s=>s.amount_clp===null?'Sin valor completo':pesos(s.amount_clp);
export default function CreditAlertsPanel({request,onInspect,disabled=false,revision=0}){
 const [status,setStatus]=useState('all'),[page,setPage]=useState(1),[result,setResult]=useState(null),[error,setError]=useState(''),[loading,setLoading]=useState(false),[refresh,setRefresh]=useState(0);
 const ref=useRef(request);ref.current=request;
 useEffect(()=>{let active=true,pending=false;
 async function load(){
   if(pending||document.visibilityState==='hidden')return;pending=true;setLoading(true);
   try{const r=await ref.current('/credit/alerts?status='+status+'&page='+page+'&per_page=20');if(!active)return;if(!r.summary||!Array.isArray(r.rows))throw Error('Respuesta incompleta.');setResult(r);setError('');}
   catch(e){if(active)setError(e.message||'No se pudieron consultar las alertas.');}
   finally{pending=false;if(active)setLoading(false);}
 }
 setResult(null);void load();const t=setInterval(load,60000);const visible=()=>{if(document.visibilityState==='visible')void load();};document.addEventListener('visibilitychange',visible);
 return()=>{active=false;clearInterval(t);document.removeEventListener('visibilitychange',visible);};
 },[status,page,refresh,revision]);
 const choose=k=>{setStatus(k);setPage(1);};
 return <section className="panel pad formstack"><div className="panel-heading"><div><h3>Alertas de cobranza</h3><p>Incluye toda la cartera, no solo las últimas 200 cuentas. Cada fila representa una cuota o una cuenta sin calendario.</p></div><button type="button" className="ghost mini" disabled={loading} onClick={()=>setRefresh(v=>v+1)}>{loading?'Consultando…':'Actualizar alertas'}</button></div>
 {error&&<p className="warning-box" role="alert">{error}{result?' · Datos de la última consulta.':''}</p>}
 {!result?<p className="helper">{loading?'Consultando vencimientos…':'Alertas no disponibles.'}</p>:<>
 <div className="stats-grid">{Object.entries(labels).map(([k,label])=>{const s=result.summary[k];return <button key={k} type="button" className="stat-card" aria-pressed={status===k} onClick={()=>choose(status===k?'all':k)}><span>{label}</span><strong>{money(s)}</strong><small>{s.count} vencimientos · {s.account_count} cuentas{s.unknown_uf_count?' · '+s.unknown_uf_count+' sin tasa UF':''}</small></button>;})}</div>
 <div className="toolbar"><label>Mostrar<select value={status} onChange={e=>choose(e.target.value)}><option value="all">Todas las alertas</option>{Object.entries(labels).map(([k,v])=><option key={k} value={k}>{v}</option>)}</select></label><small>Al {result.today} · hasta {result.through}</small></div>
 <div className="table-wrap"><table><thead><tr><th>Cliente</th><th>Venta / cuota</th><th>Fecha</th><th>Estado</th><th>Saldo exigible</th><th>Acción</th></tr></thead><tbody>{result.rows.map(r=><tr key={r.key}><td>{r.client_name}</td><td>#{r.sale_id}{r.number!==null&&<small className="sub">Cuota {r.number}</small>}</td><td>{r.due_on||'Sin fecha'}</td><td><span className={'pill '+(r.status==='overdue'||r.status==='today'?'amber':'')}>{labels[r.status]}</span></td><td>{r.amount_clp===null?'Sin tasa UF':pesos(r.amount_clp)}{r.amount_uf!==null&&<small className="sub">{r.amount_uf} UF</small>}</td><td><button type="button" className="ghost mini" disabled={disabled} onClick={()=>onInspect(r.account_id)}>Gestionar cuenta</button></td></tr>)}</tbody></table>{!result.rows.length&&<p className="helper">No hay alertas para este filtro.</p>}</div>
 <div className="inline-actions"><button type="button" className="ghost mini" disabled={loading||result.page<=1} onClick={()=>setPage(result.page-1)}>Anterior</button><span>Página {result.page} de {result.pages} · {result.total} registros</span><button type="button" className="ghost mini" disabled={loading||result.page>=result.pages} onClick={()=>setPage(result.page+1)}>Siguiente</button></div><p className="helper">Los saldos cambian con los abonos y ajustes registrados. No se envían mensajes a clientes ni se efectúan cobros automáticamente. Las cuentas sin fecha requieren revisión.</p></>}
 </section>;
}
