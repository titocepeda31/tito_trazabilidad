import React,{useRef,useState} from 'react';
import {pesos} from './api.js';

export default function CreditUFSimulator({account,request}){
 const cfg=account.uf_simulation;
 const [rows,setRows]=useState([]),[result,setResult]=useState(null),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const sequence=useRef(0);
 function change(i,key,value){setRows(old=>old.map((r,j)=>i===j?{...r,[key]:value}:r));setResult(null);setError('');}
 const valid=rows.every((r,i)=>r.date>=cfg.origin_date&&r.date<=cfg.as_of&&(!i||r.date>=rows[i-1].date)&&Number.isSafeInteger(Number(r.amount))&&Number(r.amount)>0);
 async function run(){
   if(!valid||busy)return;const n=++sequence.current;setBusy(true);setError('');setResult(null);
   try{const r=await request('/credit/accounts/'+account.id+'/uf-simulation',{method:'POST',body:{payments:rows.map(x=>({date:x.date,amount_clp:Number(x.amount)}))}});if(n===sequence.current)setResult(r.simulation);}
   catch(e){if(n===sequence.current)setError(e.message);}finally{if(n===sequence.current)setBusy(false);}
 }
 const uf=v=>Number(v).toLocaleString('es-CL',{maximumFractionDigits:6})+' UF';
 return <details className="panel pad"><summary><strong>Simular deuda reajustable en UF (solo prueba)</strong></summary><div className="formstack">
 <p className="warning-box">Esta cuenta real continúa en pesos. La simulación parte del precio original UF y NO importa los abonos reales, no registra dinero ni cambia el saldo. Agrega pagos hipotéticos desde la fecha de venta.</p>
 <p>Capital de ejemplo: <strong>{uf(cfg.original_uf)}</strong> · Fecha inicial: {cfg.origin_date}</p>
 {rows.map((r,i)=><div className="panel pad formstack" key={r.key}><label>Fecha del abono {i+1}<input type="date" min={i?rows[i-1].date:cfg.origin_date} max={cfg.as_of} value={r.date} disabled={busy} onChange={e=>change(i,'date',e.target.value)}/></label><label>Pesos recibidos (simulados)<input type="number" step="1" min="1" value={r.amount} disabled={busy} onChange={e=>change(i,'amount',e.target.value)}/></label><button type="button" className="ghost mini" disabled={busy} onClick={()=>{setRows(old=>old.filter((_,j)=>j!==i));setResult(null);}}>Quitar</button></div>)}
 <button type="button" className="ghost" disabled={busy||rows.length>=100} onClick={()=>{setRows(old=>[...old,{key:++sequence.current,date:cfg.as_of,amount:''}]);setResult(null);}}>+ Agregar abono simulado</button>
 <button type="button" className="primary" disabled={busy||!valid} onClick={run}>{busy?'Calculando…':'Calcular saldo UF'}</button>
 {error&&<p role="alert" className="warning-box">{error}</p>}
 {result&&<><div className="table-wrap"><table><thead><tr><th>Fecha</th><th>UF del día (CLP)</th><th>Pago CLP</th><th>UF abonadas</th><th>Saldo UF</th></tr></thead><tbody>{result.payments.map((p,i)=><tr key={i}><td>{p.date}</td><td>{Number(p.clp_per_uf).toLocaleString('es-CL',{minimumFractionDigits:2,maximumFractionDigits:2})}</td><td>{pesos(p.amount_clp)}</td><td>{uf(p.paid_uf)}</td><td>{uf(p.remaining_uf)}</td></tr>)}</tbody></table></div><p>Abonado en este ejemplo: {pesos(result.received_clp)} · {uf(result.paid_uf)}</p><div className="receipt-total"><span>Saldo simulado: {uf(result.remaining_uf)}</span><strong>{pesos(result.remaining_clp_today)}</strong></div><p>UF de revisión {result.as_of}: {Number(result.clp_per_uf).toLocaleString('es-CL',{minimumFractionDigits:2,maximumFractionDigits:2})} CLP</p><p>Total proyectado si liquida hoy: {pesos(result.projected_total_clp)} · Diferencia frente a valor inicial: {pesos(result.difference_from_origin_clp)}</p><p className="helper">La diferencia es informativa; no representa un abono ni un movimiento de caja. La activación de deuda indexada sigue pendiente.</p></>}
 </div></details>;
}
