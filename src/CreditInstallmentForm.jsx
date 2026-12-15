import React from 'react';
import {pesos} from './api.js';
import {makeInstallments,installmentPayload} from './creditInstallments.js';
export const emptyCreditPlan=()=>({pie:'',method:'transferencia',reference:'',count:'3',first:'',rows:[]});
export default function CreditInstallmentForm({form,onChange,total,today,disabled}){
 const change=(key,value)=>onChange({...form,[key]:value,...(['count','first'].includes(key)?{rows:[]}:{})});
 const payload=installmentPayload(form,total,today);
 const balance=Math.max(0,total-Number(form.pie||0));
 return <div className="panel pad formstack"><h4>Pie inicial y cuotas</h4><p className="helper">Registra únicamente el dinero recibido. El saldo financiado queda fijo en pesos, sin intereses automáticos.</p>
 <label>Pie recibido (CLP)<input type="number" min="1" max={Math.max(1,total-1)} step="1" value={form.pie} disabled={disabled} onChange={e=>change('pie',e.target.value)}/></label>
 <label>Medio del pie<select value={form.method} disabled={disabled} onChange={e=>change('method',e.target.value)}><option value="efectivo">Efectivo</option><option value="transferencia">Transferencia</option><option value="tarjeta">Tarjeta</option><option value="otro">Otro</option></select></label>
 <label>Referencia {form.method==='transferencia'?'(obligatoria)':'(opcional)'}<input maxLength={120} value={form.reference} disabled={disabled} onChange={e=>change('reference',e.target.value)}/></label>
 <p><strong>Saldo financiado: {pesos(balance)}</strong></p>
 <div className="field-row"><label>Número de cuotas<input type="number" min="1" max="36" step="1" value={form.count} disabled={disabled} onChange={e=>change('count',e.target.value)}/></label><label>Primer vencimiento<input type="date" min={today} value={form.first} disabled={disabled} onChange={e=>change('first',e.target.value)}/></label></div>
 <button type="button" className="ghost" disabled={disabled} onClick={()=>change('rows',makeInstallments(total,form.pie,form.count,form.first))}>Generar calendario mensual</button>
 {form.rows.length>0&&<div className="table-wrap"><table><thead><tr><th>Cuota</th><th>Vencimiento</th><th>Monto</th></tr></thead><tbody>{form.rows.map((r,i)=><tr key={i}><td>{i+1}</td><td><input aria-label={'Fecha cuota '+(i+1)} type="date" min={today} value={r.due_on} disabled={disabled} onChange={e=>change('rows',form.rows.map((v,j)=>j===i?{...v,due_on:e.target.value}:v))}/></td><td><input aria-label={'Monto cuota '+(i+1)} type="number" min="1" step="1" value={r.amount_clp} disabled={disabled} onChange={e=>change('rows',form.rows.map((v,j)=>j===i?{...v,amount_clp:e.target.value}:v))}/></td></tr>)}</tbody></table></div>}
 <p className="helper">Suma de cuotas: {pesos(form.rows.reduce((s,r)=>s+Number(r.amount_clp||0),0))}. {payload?'Calendario válido.':'Completa y revisa fechas y montos para que coincidan con el saldo.'}</p></div>;
}
