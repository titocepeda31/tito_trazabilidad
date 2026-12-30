import React,{useEffect,useRef,useState} from 'react';

function Metric({label,value,detail,icon,warning}){
 return <div className="stat-card"><div className="stat-head"><span>{label}</span><span aria-hidden="true" className={'stat-icon '+(warning?'warn':'')}>{icon}</span></div><strong>{value}</strong><small>{detail}</small></div>;
}
export default function CashierHome({request,onCash,onNewSale,onReturns}){
 const [data,setData]=useState(null),[loading,setLoading]=useState(true),[error,setError]=useState('');
 const generation=useRef(0);
 async function load(){
  const seq=++generation.current;setData(null);setLoading(true);setError('');
  try{
   const result=await request('/reports/cashier-home');
   if(seq!==generation.current)return;
   if(!result||!Number.isSafeInteger(result.sales_today)||result.sales_today<0||![null,'open','closed'].includes(result.cash_state)||!(result.pending_returns===null||(Number.isSafeInteger(result.pending_returns)&&result.pending_returns>=0)))throw Error('Respuesta de resumen inválida.');
   setData(result);
  }catch(e){if(seq===generation.current)setError(e.message||'No se pudo consultar el resumen.');}
  finally{if(seq===generation.current)setLoading(false);}
 }
 useEffect(()=>{void load();return()=>{generation.current++;};},[]);
 const open=data?.cash_state==='open',closed=data?.cash_state==='closed';
 return <div className="cashier-home" style={{display:"grid",gap:16,minWidth:0}}>
  <div className="section-intro"><div><p className="eyebrow">OPERACIÓN DE VENTAS</p><h2>Mi jornada</h2><p className="muted">Resumen personal de caja, ventas y devoluciones.</p></div><button type="button" className="ghost" onClick={load} disabled={loading}>Actualizar resumen</button></div>
  {loading&&<p role="status">Consultando tu jornada…</p>}
  {error&&<p className="warning-box" role="alert">No se pudo cargar tu resumen: {error}</p>}
  <div className="stats-grid">
   <Metric label="Mi caja" value={open?'Abierta':closed?'Cerrada':'—'} detail={open?(data.drawer_name||'Turno abierto'):closed?'Sin turno abierto':'Estado no disponible'} icon="▣" warning={closed}/>
   <Metric label="Mis ventas hoy" value={data?.sales_today??'—'} detail="Ventas registradas vigentes · día de Chile" icon="▤"/>
   <Metric label="Mis devoluciones" value={data?.pending_returns??'—'} detail={data&&data.pending_returns===null?'Solicitudes no disponibles':'Solicitudes propias pendientes'} icon="↩"/>
  </div>
  <section className="panel pad formstack"><h3>Acciones de mi jornada</h3><div className="inline-actions"><button type="button" className="primary" onClick={onNewSale}>+ Nueva venta</button><button type="button" className="ghost" onClick={onCash}>Gestionar caja</button><button type="button" className="ghost" onClick={onReturns}>Ir a devoluciones</button></div></section>
 </div>;
}
