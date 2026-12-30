import React,{useEffect,useRef,useState} from 'react';
import {pesos} from './api.js';
import {emptyMixedPayment,mixedMethods,mixedPaymentDraft} from './mixedPayments.js';
import {makeInstallments,monthlyDate} from './creditInstallments.js';
import {quoteDateInChile} from './quoteDates.js';
export default function MixedPaymentPreview({total,request,canCredit,disabled=false,cartKey,onReview,onInvalidate,canOperational=false}){
 const [rows,setRows]=useState(()=>[emptyMixedPayment(),emptyMixedPayment('transferencia')]);
 const [financed,setFinanced]=useState('0'),[checked,setChecked]=useState(null),[error,setError]=useState(''),[busy,setBusy]=useState(false);
 const [count,setCount]=useState('3'),[first,setFirst]=useState('');
 const sequence=useRef(0);
 const draft=mixedPaymentDraft(rows,total,canCredit?financed:'0',{previewOnly:true});
 const calendar=draft?.financed_clp>0?makeInstallments(draft.financed_clp,0,count,first):[];
 const calendarValid=!draft?.financed_clp||(calendar.length>0&&first>=quoteDateInChile()&&Boolean(monthlyDate(first,0)));
 const key=JSON.stringify([cartKey,total,rows,canCredit?financed:'0',count,first]);
 useEffect(()=>{sequence.current++;setChecked(null);setError('');setBusy(false);onInvalidate?.();return()=>{sequence.current++;};},[key]);
 const sum=rows.reduce((s,r)=>s+(Number(r.amount)||0),0),debt=canCredit?Number(financed)||0:0;
 const difference=total-sum-debt;
 const hasTotal=Number.isSafeInteger(total)&&total>0;
 const differenceLabel=!hasTotal?'Pendiente de cálculo':difference<0?'Exceso de pago':'Pendiente por pagar';
 const edit=(i,k,v)=>setRows(prev=>prev.map((r,j)=>j===i?{...r,[k]:v}:r));
 async function validate(){
   if(!draft||!calendarValid||busy)return;const id=++sequence.current;setBusy(true);setError('');setChecked(null);
   try{const data=await request('/sales/mixed-payment-preview',{method:'POST',body:{total_clp:draft.total_clp,financed_clp:draft.financed_clp,payments:draft.payments,...(draft.financed_clp>0?{installments:calendar}:{})}});if(id!==sequence.current)return;if(data.preview_only!==true||data.sale_enabled!==false||!data.plan)throw Error('Respuesta de revisión inválida.');setChecked({...data.plan,calendar:data.calendar,pilot:data.mixed_draft_allowed===true||data.mixed_review_enabled===true||data.cash_transfer_review_enabled===true,key});}
   catch(e){if(id===sequence.current)setError(e.message);}finally{if(id===sequence.current)setBusy(false);}
 }
 return <>
 <div className={'mixed-payment-summary '+(hasTotal&&difference===0?'mixed-payment-balanced':hasTotal&&difference<0?'mixed-payment-overpaid':'')} role="status" aria-live="polite">
  <div><span>Pagos propuestos</span><strong>{pesos(sum)}</strong></div>
  <div><span>Crédito directo</span><strong>{pesos(debt)}</strong></div>
  <div className="mixed-payment-difference"><span>{differenceLabel}</span><strong>{hasTotal?pesos(Math.abs(difference)):'—'}</strong></div>
  {hasTotal&&difference===0&&<small>Los montos coinciden con el total a cobrar.</small>}
 </div>
 <section className="panel pad formstack"><h3>Pagos mixtos · revisión</h3><p className="warning-box">La distribución no registra ventas ni dinero. Solo el piloto autorizado de efectivo + transferencia o tarjeta, sin saldo financiado, permite revisar el borrador sin referencias. Las referencias se completan al cobrar. No emite DTE.</p>
 <div className="table-wrap"><table><thead><tr><th>Medio</th><th>Monto CLP</th><th>Referencia</th><th></th></tr></thead><tbody>{rows.map((r,i)=><tr key={i}><td><select aria-label={'Medio '+(i+1)} value={r.method} disabled={disabled||busy} onChange={e=>edit(i,'method',e.target.value)}>{Object.entries(mixedMethods).map(([k,v])=><option value={k} key={k}>{v}</option>)}</select></td><td><input aria-label={'Monto '+(i+1)} type="number" min="1" step="1" value={r.amount} disabled={disabled||busy} onChange={e=>edit(i,'amount',e.target.value)}/></td><td><input aria-label={'Referencia opcional '+(i+1)} placeholder="Al cobrar" maxLength={120} value={r.reference} disabled={disabled||busy} onChange={e=>edit(i,'reference',e.target.value)}/></td><td><button type="button" className="ghost mini" disabled={disabled||busy||rows.length<=1} onClick={()=>setRows(old=>old.filter((_,j)=>j!==i))}>Quitar</button></td></tr>)}</tbody></table></div>
 <button type="button" className="ghost" disabled={disabled||busy||rows.length>=12} onClick={()=>setRows(old=>[...old,emptyMixedPayment('transferencia')])}>+ Añadir medio</button>
 {canCredit&&<label>Saldo a financiar (crédito directo, no tarjeta)<input type="number" min="0" step="1" max={Math.max(0,total-1)} disabled={disabled||busy} value={financed} onChange={e=>setFinanced(e.target.value)}/></label>}
 {canCredit&&debt>0&&<><div className="field-row"><label>Número de cuotas<input type="number" min="1" max="36" step="1" disabled={disabled||busy} value={count} onChange={e=>setCount(e.target.value)}/></label><label>Primer vencimiento<input type="date" min={quoteDateInChile()} disabled={disabled||busy} value={first} onChange={e=>setFirst(e.target.value)}/></label></div>{calendar.length>0&&<div className="table-wrap"><table><thead><tr><th>Cuota</th><th>Vence</th><th>Monto</th></tr></thead><tbody>{calendar.map((r,i)=><tr key={i}><td>{i+1}</td><td>{r.due_on}</td><td>{pesos(r.amount_clp)}</td></tr>)}</tbody></table></div>}<p className="helper">Calendario propuesto; al habilitar cobros, el vendedor deberá solicitar autorización individual del administrador.</p></>}
 {!draft&&<p className="helper">Completa montos positivos. La suma debe coincidir exactamente con el total; usa el flujo habitual si pagas con un solo medio sin deuda.</p>}
 <button type="button" className="primary wide" disabled={disabled||busy||!draft||!calendarValid} onClick={validate}>{busy?'Validando…':'Validar distribución (sin cobrar)'}</button>
 {error&&<p role="alert" className="warning-box">{error}</p>}{checked&&<div role="status"><strong>Distribución válida para revisión</strong><p>Efectivo: {pesos(checked.cash_clp)} · Otros medios: {pesos(checked.noncash_clp)} · Deuda propuesta: {pesos(checked.financed_clp)}</p><p className="helper">La API validó la distribución sobre el total de referencia; no confirmó precios, stock, cupo, autorización ni pagos reales. Ninguna venta fue registrada.</p>{checked.pilot&&checked.key===key&&canOperational?<button type="button" className="primary wide" disabled={disabled||busy} onClick={()=>onReview?.(checked.lines)}>Revisar borrador de venta mixta</button>:<p className="helper">Borrador operativo no disponible: requiere empresa habilitada, efectivo + transferencia o tarjeta, operación en pesos sin descuentos, series ni reservas.</p>}</div>}
 </section></>;
}
