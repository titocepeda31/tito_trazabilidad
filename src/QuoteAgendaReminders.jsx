import React,{useEffect,useRef,useState} from 'react';
import './quote-agenda.css';

const filters={all:'Todas',expired:'Vencidas',soon:'Próximas a vencer',awaiting:'Pendientes de respuesta'};
const reasons={expired:'Vencida',soon:'Próxima a vencer',awaiting:'Sin respuesta'};
const formatAmount=new Intl.NumberFormat('es-CL',{style:'currency',currency:'CLP',maximumFractionDigits:0});

export default function QuoteAgendaReminders({request,onQuote,disabled}){
 const [filter,setFilter]=useState('all'),[page,setPage]=useState(1),[rows,setRows]=useState([]),[more,setMore]=useState(false),[loading,setLoading]=useState(true),[error,setError]=useState('');
 const generation=useRef(0);
 async function load(f=filter,p=page){
  const seq=++generation.current;
  setLoading(true);setError('');setRows([]);setMore(false);setPage(p);setFilter(f);
  try{
   const data=await request('/quotes/agenda?'+new URLSearchParams({filter:f,page:String(p)}));
   if(seq!==generation.current)return;
   if(!Array.isArray(data.rows))throw new Error('Respuesta de agenda inválida.');
   setRows(data.rows);setMore(Boolean(data.more));
  }catch(e){if(seq===generation.current)setError(e.message||'Error de consulta.');}
  finally{if(seq===generation.current)setLoading(false);}
 }
 useEffect(()=>{void load();return()=>{generation.current++;};},[]);
 return <section className="panel pad formstack quote-agenda-reminders" aria-labelledby="quote-agenda-title">
  <div className="panel-heading"><div><h3 id="quote-agenda-title">Seguimiento automático</h3><p className="helper">Vencimientos dentro de 3 días y cotizaciones enviadas sin respuesta. No se crean tareas ni se envían mensajes automáticamente.</p></div><button type="button" className="ghost mini" onClick={()=>load()} disabled={disabled||loading}>Actualizar cotizaciones</button></div>
  <label className="quote-agenda-filter">Estado de cotización<select value={filter} disabled={disabled} onChange={e=>load(e.target.value,1)}>{Object.entries(filters).map(([key,label])=><option key={key} value={key}>{label}</option>)}</select></label>
  {loading&&<p role="status">Cargando cotizaciones…</p>}
  {error&&<p className="warning-box" role="alert">No se pudieron cargar las cotizaciones: {error}</p>}
  {!loading&&!error&&!rows.length&&<p>No hay cotizaciones que requieran atención para este filtro.</p>}
  {!!rows.length&&<div className="table-wrap"><table className="quote-agenda-table"><thead><tr><th>N.º / Cliente</th><th>Vigencia</th><th>Motivo</th><th>Total CLP</th><th>Acción</th></tr></thead><tbody>
   {rows.map(r=><tr key={r.id}><td data-label="Cotización"><strong>#{r.id}</strong> · {r.customer_name}</td><td data-label="Vigencia">{r.valid_until}</td><td data-label="Motivo"><span className={'quote-agenda-state '+r.reason}>{reasons[r.reason]}</span><small className="sub">{r.status==='accepted'?'Aceptada · revisar vigencia':'Enviada · sin aceptación'}</small></td><td data-label="Total CLP">{formatAmount.format(Number(r.total_clp))}</td><td data-label="Acción"><button type="button" className="ghost mini" disabled={disabled} onClick={()=>onQuote(r.id)}>Ver cotización</button></td></tr>)}
  </tbody></table></div>}
  <div className="inline-actions"><button type="button" className="ghost mini" disabled={disabled||loading||page<=1} onClick={()=>load(filter,page-1)}>Anterior cotizaciones</button><span>Página {page}</span><button type="button" className="ghost mini" disabled={disabled||loading||!more} onClick={()=>load(filter,page+1)}>Siguiente cotizaciones</button></div>
 </section>;
}
