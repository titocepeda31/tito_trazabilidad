import React,{useEffect,useRef,useState} from 'react';
import './quote-agenda.css';

const filters={all:'Todas',sent:'Pendientes de respuesta',accepted:'Aceptadas',rejected:'Rechazadas',expired:'Vencidas',soon:'Próximas a vencer'};
const statuses={sent:'Enviada · sin respuesta',accepted:'Aceptada',rejected:'Rechazada'};
const validity={expired:'Vencida',soon:'Próxima a vencer',valid:'Vigente'};
const formatAmount=new Intl.NumberFormat('es-CL',{style:'currency',currency:'CLP',maximumFractionDigits:0});
const validityOf=r=>r.validity_status||(r.reason==='expired'||r.reason==='soon'?r.reason:'valid');
function suggestion(r){
 if(r.next_action_id)return 'Realizar la gestión programada';
 if(r.status==='rejected')return 'Consultar motivo o evaluar una nueva propuesta';
 if(validityOf(r)==='expired')return 'Contactar y revisar vigencia de la propuesta';
 if(r.status==='accepted')return 'Coordinar concreción de la venta';
 return 'Consultar decisión del cliente';
}

export default function QuoteAgendaReminders({request,onQuote,onRegister,canRegister,disabled,refreshKey=0}){
 const [filter,setFilter]=useState('all'),[page,setPage]=useState(1),[rows,setRows]=useState([]),[more,setMore]=useState(false),[counts,setCounts]=useState(null),[loading,setLoading]=useState(true),[error,setError]=useState('');
 const generation=useRef(0);
 async function load(f=filter,p=page){
  const seq=++generation.current;
  setLoading(true);setError('');setRows([]);setMore(false);setPage(p);setFilter(f);
  try{
   const data=await request('/quotes/agenda?'+new URLSearchParams({filter:f,page:String(p)}));
   if(seq!==generation.current)return;
   if(!Array.isArray(data.rows))throw new Error('Respuesta de agenda inválida.');
   setRows(data.rows);setMore(Boolean(data.more));setCounts(data.counts||null);
  }catch(e){if(seq===generation.current)setError(e.message||'Error de consulta.');}
  finally{if(seq===generation.current)setLoading(false);}
 }
 useEffect(()=>{void load();return()=>{generation.current++;};},[refreshKey]);
 return <section className="panel pad formstack quote-agenda-reminders" aria-labelledby="quote-agenda-title">
  <div className="panel-heading"><div><h3 id="quote-agenda-title">Seguimiento automático</h3><p className="helper">Estado comercial y vigencia independientes. Los vencimientos próximos abarcan 3 días. No se crean tareas ni se envían mensajes automáticamente.</p></div><button type="button" className="ghost mini" onClick={()=>load()} disabled={disabled||loading}>Actualizar cotizaciones</button></div>
  {counts&&<div className="quote-agenda-counts">{Object.entries(filters).map(([key,label])=><button type="button" key={key} className="ghost" aria-pressed={filter===key} disabled={disabled||loading} onClick={()=>load(key,1)}><strong>{counts[key==='all'?'total':key]}</strong> {label}</button>)}</div>}
  <label className="quote-agenda-filter">Estado de cotización<select value={filter} disabled={disabled} onChange={e=>load(e.target.value,1)}>{Object.entries(filters).map(([key,label])=><option key={key} value={key}>{label}</option>)}</select></label>
  {loading&&<p role="status">Cargando cotizaciones…</p>}
  {error&&<p className="warning-box" role="alert">No se pudieron cargar las cotizaciones: {error}</p>}
  {!loading&&!error&&!rows.length&&<p>No hay cotizaciones que requieran atención para este filtro.</p>}
  {!!rows.length&&<div className="table-wrap"><table className="quote-agenda-table"><thead><tr><th>N.º / Cliente</th><th>Estado comercial</th><th>Vigencia</th><th>Seguimiento</th><th>Total CLP</th><th>Acción</th></tr></thead><tbody>
   {rows.map(r=><tr key={r.id}>
    <td data-label="Cotización"><strong>#{r.id}</strong> · {r.customer_name}</td>
    <td data-label="Estado comercial"><span className={'quote-agenda-state '+r.status}>{statuses[r.status]||r.status}</span>{r.response_at&&<small className="sub">Respuesta: {String(r.response_at).slice(0,10)}</small>}{r.rejection_reason&&<small className="sub">Motivo: {r.rejection_reason}</small>}</td>
    <td data-label="Vigencia"><span className={'quote-agenda-state '+validityOf(r)}>{validity[validityOf(r)]}</span><small className="sub">Hasta {r.valid_until}</small></td>
    <td data-label="Seguimiento"><small className="sub">Último contacto: {r.last_contact_at?String(r.last_contact_at).slice(0,10):'Sin registro'}</small>{r.last_contact_note&&<small className="sub">{r.last_contact_note}</small>}<small className="sub">Próxima acción: {r.next_action_on?r.next_action_on+(r.next_action_time?' '+String(r.next_action_time).slice(0,5):''):'Sin programar'}</small>{r.next_action_note&&<small className="sub">{r.next_action_note}</small>}<small className="sub">Responsable {r.next_action_id?'de próxima acción':'del último contacto'}: {r.next_action_responsible||r.last_contact_responsible||'Sin asignar'}</small></td>
    <td data-label="Total CLP">{formatAmount.format(Number(r.total_clp))}</td>
    <td data-label="Acción"><small className="sub">{suggestion(r)}</small><div className="quote-agenda-actions"><button type="button" className="ghost mini" disabled={disabled} onClick={()=>onQuote(r.id)}>Ver cotización</button>{canRegister&&Boolean(Number(r.can_register))&&<button type="button" className="ghost mini" disabled={disabled} onClick={()=>onRegister(r)}>Registrar gestión</button>}</div></td>
   </tr>)}
  </tbody></table></div>}
  <div className="inline-actions"><button type="button" className="ghost mini" disabled={disabled||loading||page<=1} onClick={()=>load(filter,page-1)}>Anterior cotizaciones</button><span>Página {page}</span><button type="button" className="ghost mini" disabled={disabled||loading||!more} onClick={()=>load(filter,page+1)}>Siguiente cotizaciones</button></div>
 </section>;
}
