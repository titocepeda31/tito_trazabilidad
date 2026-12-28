import React,{useEffect,useRef,useState} from 'react';
import {pesos,qtyFormat,newId} from './api.js';
import {quoteTotalLabel} from './quoteCurrency.js';
import MixedPaymentPreview from './MixedPaymentPreview.jsx';
import {paymentCollectionFor,completePaymentReferences,mixedMethods} from './mixedPayments.js';
import CreditApprovalWait from './CreditApprovalWait.jsx';
import SaleDraftReview from './SaleDraftReview.jsx';
import CreditInstallmentForm,{emptyCreditPlan} from './CreditInstallmentForm.jsx';
import {installmentPayload,commercialCreditDueDate} from './creditInstallments.js';
import {saleReviewKeyOf,saleReviewMatches,saleDraftAmountsValid} from './saleDraft.js';

const payments=[['efectivo','Efectivo'],['transferencia','Transferencia'],['tarjeta','Tarjeta'],['otro','Otro']];
function SeriesPicker({item,warehouse,request,value,onChange,disabled}){
  const required=Number(item.quantity);
  const [query,setQuery]=useState(''),[rows,setRows]=useState([]),[loading,setLoading]=useState(false),[error,setError]=useState(''),[more,setMore]=useState(false);
  const generation=useRef(0);
  async function load(){
    const n=++generation.current;setLoading(true);setError('');
    try{
      const r=await request('/sales/serial-available?product_id='+Number(item.product_id)+'&warehouse_id='+warehouse+'&q='+encodeURIComponent(query.trim()));
      if(n!==generation.current)return;setRows(r.units||[]);setMore(Boolean(r.more));
    }catch(e){if(n===generation.current){setRows([]);setMore(false);setError(e.message);}}
    finally{if(n===generation.current)setLoading(false);}
  }
  useEffect(()=>{void load();return()=>{generation.current++;};},[]);
  function toggle(number){
    if(disabled)return;
    if(value.includes(number))onChange(value.filter(n=>n!==number));
    else if(value.length<required)onChange([...value,number]);
  }
  const options=[...new Set([...value,...rows.map(r=>r.serial_number)])];
  return <section className="panel pad formstack">
    <div className="panel-heading"><div><h3>{item.product_name_snapshot}</h3><p>{qtyFormat(required)} unidades cotizadas · {pesos(item.unit_price_clp)} c/u</p></div><span className={'pill '+(value.length===required?'green':'amber')}>{value.length} / {required} series</span></div>
    {required>500||!Number.isInteger(required)?<p className="warning-box">Esta cantidad no se puede despachar por series en una sola operación (máximo 500 unidades enteras por línea).</p>:<>
      <label>Buscar número de serie<input type="search" maxLength={120} value={query} disabled={disabled} onChange={e=>setQuery(e.target.value)} onKeyDown={e=>{if(e.key==='Enter'){e.preventDefault();void load();}}}/></label>
      <button type="button" className="ghost" disabled={disabled||loading} onClick={load}>{loading?'Consultando…':'Buscar / actualizar series'}</button>
      {error&&<p className="warning-box" role="alert">{error}</p>}
      {more&&<p className="helper">Hay más de 500 coincidencias. Acota la búsqueda; las selecciones se mantienen.</p>}
      {value.length>0&&<p className="helper">Seleccionadas: {value.join(', ')}</p>}
      <div style={{maxHeight:260,overflowY:'auto'}}>{options.map(number=><label key={number} style={{display:'flex',alignItems:'center',gap:10,padding:'6px 0'}}><input type="checkbox" checked={value.includes(number)} disabled={disabled||(!value.includes(number)&&value.length>=required)} onChange={()=>toggle(number)}/><span>{number}</span></label>)}</div>
      {!loading&&!error&&!options.length&&<p className="helper">No hay series en stock que coincidan.</p>}
      <p className="helper">La lista muestra unidades físicas en stock. Al confirmar se verifica además la disponibilidad libre de reservas y la ubicación real.</p>
    </>}
  </section>;
}
export default function QuoteConversionPanel({data,request,notify,locations,initialLocation,onBack,onDone,onCheck,mode='sale',staffMode=false,onOpenCash,operationScope=''}){
  const [cashBlocked,setCashBlocked]=useState(false);
  const creditStorage=operationScope?'tito_quote_credit:'+operationScope+':'+data.quote.id:null;
  const [creditWait,setCreditWait]=useState(()=>{try{return creditStorage?JSON.parse(sessionStorage.getItem(creditStorage)||'null'):null;}catch{return null;}});
  const creditRequest=useRef(creditWait?.credit_request_id||null);
  useEffect(()=>{if(creditStorage){if(creditWait)sessionStorage.setItem(creditStorage,JSON.stringify(creditWait));else sessionStorage.removeItem(creditStorage);}},[creditWait,creditStorage]);
  const [mixedReview,setMixedReview]=useState(null),[creditPermission,setCreditPermission]=useState(!staffMode);
  async function approvalRequest(path,options){try{return await request(path,options);}catch(e){if(e.code==='QUOTE_CASH_CLOSED')setCashBlocked(true);throw e;}}

  const isReserve=mode==='reserve',isDispatch=mode==='dispatch';
  const commercial=Boolean(data.quote.commercial);
  const [settlement,setSettlement]=useState(null),[reviewing,setReviewing]=useState(false);
  async function reviewSettlement(){setReviewing(true);setSettlement(null);setError('');try{const r=await request('/quotes/'+data.quote.id+'/settlement-preview');setSettlement(r);}catch(e){setError(e.message);}finally{setReviewing(false);}}
  const [warehouse,setWarehouse]=useState(Number(isDispatch?data.reservation?.warehouse_id:initialLocation)||0),[payment,setPayment]=useState('efectivo'),[series,setSeries]=useState({});
  const [busy,setBusy]=useState(false),[error,setError]=useState(''),[uncertain,setUncertain]=useState(false),[confirmedSale,setConfirmedSale]=useState(null);
  const [bankRef,setBankRef]=useState(''),[bankRefSettings,setBankRefSettings]=useState(null);
  useEffect(()=>{let alive=true;request('/sales/bank-transfer-settings').then(r=>{if(alive)setBankRefSettings(r);}).catch(()=>{if(alive)setBankRefSettings(null);});return()=>{alive=false;};},[]);
  const bankRefValid=payment!=='transferencia'||(!bankRef.trim()?!bankRefSettings?.reference_required:/^[A-Za-z0-9._:-]{1,120}$/.test(bankRef.trim()));
  const saving=useRef(false),reserveRequest=useRef(null),retryBody=useRef(null);
  const [reviewKey,setReviewKey]=useState(null);
  const [note,setNote]=useState('');
  const [legacyDueDate,setDueDate]=useState(''),[legacyInitialAmount,setInitialAmount]=useState('0'),[legacyInitialMethod,setInitialMethod]=useState('transferencia'),[legacyInitialRef,setInitialRef]=useState('');
  const [planAvailable,setPlanAvailable]=useState(false),[usePlan,setUsePlan]=useState(false),[creditPlan,setCreditPlan]=useState(emptyCreditPlan);
  useEffect(()=>{let active=true;request('/credit/installment-settings').then(r=>{if(active){setPlanAvailable(r.available===true);setCreditPermission(!staffMode||r.approval_available===true);}}).catch(()=>{if(active)setPlanAvailable(false);});return()=>{active=false;};},[]);
  const today=new Date().toLocaleDateString('sv-SE',{timeZone:'America/Santiago'});
  const [expiresOn,setExpiresOn]=useState(data.quote.valid_until||today);
  const pending=Object.fromEntries((data.reservation?.items||[]).map(i=>[Number(i.product_id),Number(i.remaining_quantity)]));
  const delivered=Object.fromEntries((data.reservation?.items||[]).map(i=>[Number(i.product_id),Number(i.dispatched_quantity)]));
  const [quantities,setQuantities]=useState(()=>Object.fromEntries((data.reservation?.items||[]).map(i=>[Number(i.product_id),String(i.remaining_quantity)])));
  const dispatchRequest=useRef(null);
  const pricedItems=settlement?data.items.map(i=>{const l=settlement.settlement.lines.find(x=>Number(x.product_id)===Number(i.product_id));return l?{...i,unit_price_clp:l.unit_price_clp,subtotal_clp:l.subtotal_clp}:i;}):data.items;
  const activeItems=isDispatch?data.items.filter(i=>Number(quantities[i.product_id]||0)>0).map(i=>({...i,quantity:Number(quantities[i.product_id])})):pricedItems;
  const serialLines=activeItems.filter(i=>Number(i.serial_control)===1);
  const validDispatch=!isDispatch||(activeItems.length>0&&data.items.every(i=>{const n=Number(quantities[i.product_id]||0);return Number.isFinite(n)&&n>=0&&n<=Number(pending[i.product_id]||0)&&Math.abs(n*1000-Math.round(n*1000))<=0.00001&&(i.sale_unit!=='unidad'||Number.isInteger(n));}));
  function dispatchSubtotal(i){
    const before=Number(delivered[i.product_id]||0),qty=Number(quantities[i.product_id]||0),price=Number(i.unit_price_clp);
    const after=Math.round((before+qty)*1000)/1000;
    return (Math.abs(after-Number(i.quantity))<0.00001?Number(i.subtotal_clp):Math.round(after*price))-Math.round(before*price);
  }
  const dispatchTotal=isDispatch?data.items.reduce((sum,i)=>sum+dispatchSubtotal(i),0):Number(settlement?.settlement?.total_clp??data.quote.total_clp);
  function changeQty(pid,v){setQuantities(old=>({...old,[pid]:v}));setSeries(old=>({...old,[pid]:[]}));setError('');}
  const advanceReview=settlement?.settlement?.uf_advance_review??null;
  const advanceAvailable=Number(commercial?settlement?.settlement?.advance_available_clp??0:data.advances?.available_clp||0);
  const advanceApply=Math.min(Math.max(0,dispatchTotal),advanceAvailable);
  const creditAllowed=creditPermission&&!advanceReview&&!isReserve&&(!commercial||(!isDispatch&&Boolean(settlement)))&&activeItems.length>0&&dispatchTotal>0;
  const isCredit=payment==='credito',isMixed=payment==='mixto';
  const mixedEligible=!commercial&&!isReserve&&!isDispatch&&!data.advances?.available_clp&&activeItems.every(i=>Number(i.serial_control)!==1&&Number(i.unit_price_clp)===Number(i.list_price_clp));
  const mixedKey=JSON.stringify([data.quote.id,data.quote.revision,warehouse,dispatchTotal,reviewing]);
  const planned=isCredit&&usePlan;
  const planPayload=planned?installmentPayload(creditPlan,dispatchTotal,today,advanceApply):null;
  const dueDate=planned?(planPayload?.installments[0]?.due_on||''):legacyDueDate;
  const initialAmount=planned?creditPlan.pie:legacyInitialAmount,initialMethod=planned?creditPlan.method:legacyInitialMethod,initialRef=planned?creditPlan.reference:legacyInitialRef;
  const creditValid=!isCredit||(creditAllowed&&(!planned||(planAvailable&&Boolean(planPayload)))&&dueDate>=today&&Number.isSafeInteger(Number(initialAmount))&&Number(initialAmount)>=0&&(Number(initialAmount)===0||initialMethod!=='transferencia'||/^[A-Za-z0-9._:-]{1,120}$/.test(initialRef.trim()))&&Number(initialAmount)+advanceApply<=dispatchTotal&&(advanceApply>0||Number(initialAmount)<dispatchTotal));
  const eligible=data.items.length>0&&data.items.every(i=>{const n=Number(i.quantity),controlled=Number(i.serial_control)===1;return Number.isFinite(n)&&n>0&&n<=1000000000&&Math.abs(n*1000-Math.round(n*1000))<=0.00001&&(i.sale_unit!=='unidad'||Number.isInteger(n))&&(!controlled||(i.sale_unit==='unidad'&&n<=500));});
  const complete=isMixed&&(!mixedEligible||mixedReview?.key!==mixedKey)?false:advanceReview?false:commercial&&!settlement?false:isReserve?eligible&&Boolean(expiresOn&&expiresOn>=today):validDispatch&&creditValid&&(!advanceApply||isCredit)&&serialLines.every(i=>Number.isInteger(Number(i.quantity))&&Number(i.quantity)<=500&&Number(i.quantity)>0&&(series[i.product_id]||[]).length===Number(i.quantity));
  function changeWarehouse(v){
    if(Object.values(series).some(a=>a.length)&&!window.confirm('Cambiar de bodega eliminará las series seleccionadas. ¿Continuar?'))return;
    setWarehouse(Number(v));setSeries({});setError('');
  }
  const reviewRows=activeItems.map(i=>({id:i.product_id,name:i.product_name_snapshot,quantity:Number(i.quantity),unit:i.sale_unit,unit_price_clp:Number(i.unit_price_clp),subtotal_clp:Number(isDispatch?dispatchSubtotal(data.items.find(original=>Number(original.product_id)===Number(i.product_id))):i.subtotal_clp),tax_treatment:i.tax_treatment,serials:series[i.product_id]||[]}));
  const snapshot=[data.quote.id,data.quote.revision,mode,warehouse,payment,bankRef.trim(),reviewRows,dueDate,initialAmount,initialMethod,initialRef,advanceApply,dispatchTotal,settlement?.expected,planned,creditPlan,planAvailable,mixedReview?.lines];
  const snapshotKey=saleReviewKeyOf(snapshot),draftOpen=saleReviewMatches(reviewKey,snapshot);
  useEffect(()=>{if(reviewKey!==null&&reviewKey!==snapshotKey)setReviewKey(null);},[reviewKey,snapshotKey]);
  useEffect(()=>{if(isMixed&&mixedReview?.key===mixedKey)setReviewKey(snapshotKey);},[mixedReview,snapshotKey,isMixed,mixedKey]);
  const canReview=!isReserve&&complete&&Boolean(warehouse&&data.quote.client_id)&&saleDraftAmountsValid(reviewRows,dispatchTotal);
  const paymentCollection=isReserve?null:paymentCollectionFor(payment,mixedReview?.lines,dispatchTotal,bankRefSettings,bankRef);
  async function submit(approvedBody=null,references){
    if(approvedBody&&!approvedBody.credit_request_id)approvedBody=null;
    if(!approvedBody&&!isReserve&&!uncertain&&(!draftOpen||!canReview))return;
    if(saving.current||reviewing||confirmedSale||(!approvedBody&&(!complete||!warehouse||!data.quote.client_id)))return;
    const collected=!approvedBody&&!uncertain&&paymentCollection?completePaymentReferences(paymentCollection,references):null;
    if(!approvedBody&&!uncertain&&paymentCollection&&!collected){setError('Completa las referencias del cobro antes de confirmar.');return;}
    if(!approvedBody&&uncertain&&!retryBody.current){setError('Consulta el estado de la cotización antes de continuar.');return;}
    const finalBankRef=payment==='transferencia'&&collected?collected[0].reference:bankRef.trim().toUpperCase();
    if(!approvedBody&&!uncertain&&!window.confirm(isReserve?'¿Reservar todas las unidades de la cotización #'+data.quote.id+'? No se cobrará ni descontará stock físico.':'¿Confirmar '+(isDispatch?'este despacho':'la venta completa')+' de la cotización #'+data.quote.id+' por '+pesos(dispatchTotal)+'? '+(isCredit?'Se registrará una cuenta por cobrar, con abono recibido de '+pesos(initialAmount)+'.':'Verifica cantidades y, si corresponde, las series de los equipos que entregarás.')))return;
    saving.current=true;setBusy(true);setError('');
    try{
      let body;
      if(approvedBody)body=approvedBody;
      else if(uncertain)body=retryBody.current;
      else if(isReserve){reserveRequest.current??=newId();body={request_id:reserveRequest.current,revision:Number(data.quote.revision),warehouse_id:warehouse,note:note.trim(),expires_on:expiresOn};}
      else {
        if(isDispatch)dispatchRequest.current??=newId();
        body={warehouse_id:warehouse,payment_method:payment,...(payment==='transferencia'&&bankRefSettings?.reference_ready&&finalBankRef?{bank_reference:finalBankRef}:{}),...(commercial?{commercial_expected:settlement.expected}:{}),...(isCredit?{due_date:dueDate,advance_apply_clp:advanceApply,initial_payment_clp:Number(initialAmount),...(planned?{installments:planPayload.installments}:{}),...(Number(initialAmount)>0?{initial_payment_method:initialMethod,initial_payment_reference:initialRef.trim()||null}:{})}:{}),...(isDispatch?{reservation_id:Number(data.reservation.id),request_id:dispatchRequest.current,revision:Number(data.quote.revision),dispatch_items:activeItems.map(i=>({product_id:Number(i.product_id),quantity:Number(i.quantity)}))}:{}),serial_items:serialLines.map(i=>({product_id:Number(i.product_id),serial_numbers:series[i.product_id]||[]}))};
      }
      if(!approvedBody&&!uncertain&&isMixed)body={...body,payments:collected,financed_clp:0};
      if(!approvedBody&&!uncertain&&staffMode&&isCredit){creditRequest.current??=newId();body={...body,credit_request_id:creditRequest.current};setCreditWait(body);return;}
      retryBody.current=body;
      const result=await request('/quotes/'+data.quote.id+(isReserve?'/reserve':'/convert'),{method:'POST',body});
      const id=isReserve?result.reservation_id:result.sale_id;
      if(!result.ok||!id)throw new Error('Respuesta no confirmada.');
      setConfirmedSale(Number(id));setUncertain(false);setCreditWait(null);
      notify((isReserve?'Reserva #':'Venta #')+id+(result.already_recorded?' ya registrada.':' registrada desde cotización.'),'success');
      await onDone();
    }catch(e){
      if(e.code==='QUOTE_CASH_CLOSED'){setCashBlocked(true);setUncertain(false);return;}
      const unknown=!(e.status>=400&&e.status<500&&![408,429].includes(e.status));
      if(!unknown){retryBody.current=null;reserveRequest.current=null;dispatchRequest.current=null;if(commercial)setSettlement(null);}
      setUncertain(unknown);setError(unknown?'Resultado incierto. Reintenta con la misma selección o consulta la cotización antes de continuar.':e.message);
    }finally{saving.current=false;setBusy(false);}
  }
  const locked=busy||reviewing||uncertain||Boolean(confirmedSale);
  return <div className="quotes-page quote-module quote-conversion">
    <div className="section-intro"><div><button type="button" className="text-button" disabled={busy||uncertain||Boolean(confirmedSale)} onClick={onBack}>← Volver a cotización</button><p className="eyebrow">VENTAS / COTIZACIONES</p><h2>{isReserve?'Preparar reserva':isDispatch?'Despachar reserva #'+data.reservation.id:'Preparar venta'} · Cotización #{data.quote.id}</h2><p className="muted">{data.quote.customer_name}{data.quote.customer_rut?' · '+data.quote.customer_rut:''}</p></div></div>
      {cashBlocked&&<section role="alert" className="warning-box formstack" aria-labelledby="quote-cash-closed"><h3 id="quote-cash-closed">No tienes una caja abierta</h3><p>Abre tu turno en la sucursal asignada para convertir esta cotización. La cotización y los datos seleccionados se conservan.</p><div className="inline-actions"><button type="button" className="ghost" onClick={()=>setCashBlocked(false)}>Cancelar</button><button type="button" className="primary" onClick={()=>{setCashBlocked(false);onOpenCash?.();}}>Ir a abrir caja</button></div></section>}
    {creditWait&&error&&<section className="warning-box formstack" role="alert"><p>{error}</p><button type="button" className="ghost" disabled={busy} onClick={onCheck}>Consultar estado de cotización</button></section>}
    {creditWait?<CreditApprovalWait body={creditWait} requestId={creditWait.credit_request_id} submitPath={'/quotes/'+data.quote.id+'/convert'} request={approvalRequest} busy={busy} onFinish={submit} onClear={()=>{setCreditWait(null);creditRequest.current=null;setReviewKey(null);}}/>:<>
    <section className="panel pad formstack quote-sale-conditions">
      <h3>{isReserve?'Condiciones de reserva':'Condiciones de venta'}</h3>
      {commercial&&<div className="formstack"><p>Importe acordado: <strong>{quoteTotalLabel(data.quote)}</strong></p><p className="helper">{data.quote.commercial.operation_unit==='UF'?'Se convierte la UF pactada al valor registrado de hoy, redondeando el precio unitario a pesos.':'El importe acordado en pesos no cambia.'} No se modifica la cotización original.</p><button type="button" className="ghost" disabled={locked} onClick={reviewSettlement}>{reviewing?'Calculando…':settlement?'Actualizar liquidación':'Revisar importe de venta'}</button>{settlement&&<div className="success-summary"><strong>{advanceReview?'Valor total referencial a UF de hoy:':'Total a cobrar:'} {pesos(settlement.settlement.total_clp)}</strong><p>Fecha: {settlement.settlement.settlement_date}{settlement.settlement.clp_per_uf?' · UF aplicada: $'+Number(settlement.settlement.clp_per_uf).toLocaleString('es-CL',{minimumFractionDigits:2,maximumFractionDigits:2}):' · Precio CLP fijo'}</p><p>Referencia al cotizar: {pesos(settlement.settlement.quoted_total_clp)}</p></div>}</div>}
      {advanceReview&&<section className="panel pad formstack"><h3>Conciliación de anticipos UF · vista previa</h3><p>Precio acordado: {advanceReview.total_uf} UF · Abonado: {advanceReview.paid_uf} UF</p>{advanceReview.receipts.map(r=><div key={r.movement_id}><strong>Anticipo #{r.movement_id}: {pesos(r.amount_clp)}</strong><small className="sub">{r.movement_date} · {r.amount_uf} UF · Tasa {Number(r.clp_per_uf).toLocaleString('es-CL',{minimumFractionDigits:2,maximumFractionDigits:2})} CLP</small></div>)}<div className="receipt-total"><span>Saldo pendiente: {advanceReview.remaining_uf} UF</span><strong>{pesos(advanceReview.remaining_clp)}</strong></div><p>Pagado históricamente: {pesos(advanceReview.paid_clp)} · Total efectivo si liquida hoy: {pesos(advanceReview.effective_total_clp)}</p><p>Diferencia frente a valor total a UF de hoy: {pesos(advanceReview.difference_clp)}</p><p className="warning-box">Solo revisión. No se registra venta, cobro ni documento tributario. La confirmación permanece bloqueada hasta integrar conciliación y política de deuda.</p></section>}
      <div className="quote-form-fields"><label>Bodega / sucursal de venta<select value={warehouse||''} disabled={locked||isDispatch} onChange={e=>changeWarehouse(e.target.value)}><option value="">Selecciona bodega</option>{isDispatch?<option value={warehouse}>{data.reservation.warehouse_name||'Bodega #'+warehouse}</option>:locations.map(w=><option key={w.id} value={w.id}>{w.name}</option>)}</select></label>
      {isReserve?<><label>Reservar hasta (inclusive)<input type="date" required min={today} value={expiresOn} disabled={locked} onChange={e=>setExpiresOn(e.target.value)}/></label><p className="helper">El saldo no entregado queda libre desde el día siguiente, según hora de Chile.</p><label>Observación (opcional)<input value={note} maxLength={250} disabled={locked} onChange={e=>setNote(e.target.value)}/></label></>:<><label>Condición de pago<select value={payment} disabled={locked} onChange={e=>{setPayment(e.target.value);setBankRef('');if(e.target.value==='credito'&&planAvailable)setUsePlan(true);}}>{payments.map(([v,l])=><option value={v} key={v}>{l} · contado</option>)}<option value="mixto">Pago mixto · efectivo + transferencia o tarjeta</option><option value="credito" disabled={!creditAllowed}>Crédito interno / plazo comercial</option></select></label>{payment==='transferencia'&&bankRefSettings?.reference_ready&&<label>Referencia bancaria (si ya se recibió)<input value={bankRef} maxLength={120} disabled={locked} onChange={e=>setBankRef(e.target.value)} placeholder="Identificador del comprobante"/>{!bankRefValid&&bankRef.trim()&&<small>Ingresa una referencia válida, sin espacios, o complétala al cobrar.</small>}</label>}{!creditAllowed&&<p className="helper">{staffMode?'El crédito requiere permiso y autorización individual del administrador. Los anticipos requieren administrador.':commercial?'Revisa los importes antes de seleccionar pago a plazo.':'Pago a plazo requiere una entrega con importe positivo.'}</p>}{advanceApply>0&&<p className="warning-box">Anticipo disponible {pesos(advanceAvailable)}. Se aplicará {pesos(advanceApply)} a esta entrega. Selecciona Crédito interno / plazo comercial para aplicar el anticipo, aunque el saldo quede en cero.</p>}{isCredit&&<><label>Modalidad de crédito<select value={usePlan?'cuotas':'simple'} disabled={locked} onChange={e=>setUsePlan(e.target.value==='cuotas')}><option value="cuotas" disabled={!planAvailable||advanceApply>=dispatchTotal}>Crédito interno · pie inicial y cuotas</option><option value="simple">Crédito comercial a plazo · pagar después</option></select></label>{staffMode&&<p className="helper">Cada venta a crédito requiere autorización individual; la caja y el pie se registran a nombre del operador.</p>}{!planned&&<div className="inline-actions"><button type="button" className="ghost mini" disabled={locked} onClick={()=>setDueDate(commercialCreditDueDate(today,30))}>30 días</button><button type="button" className="ghost mini" disabled={locked} onClick={()=>setDueDate(commercialCreditDueDate(today,60))}>60 días</button></div>}{planned?<CreditInstallmentForm form={creditPlan} onChange={setCreditPlan} total={dispatchTotal} advance={advanceApply} today={today} disabled={locked}/>:<><label>Fecha de compromiso de pago<input type="date" required min={today} value={dueDate} disabled={locked} onChange={e=>setDueDate(e.target.value)}/></label><label>Pie / abono recibido en un solo medio (CLP)<input type="number" min="0" max={Math.max(0,dispatchTotal-advanceApply-(advanceApply?0:1))} step="1" value={initialAmount} disabled={locked} onChange={e=>setInitialAmount(e.target.value)}/></label>{Number(initialAmount)>0&&<><label>Medio del abono<select value={initialMethod} disabled={locked} onChange={e=>setInitialMethod(e.target.value)}>{payments.map(([v,l])=><option key={v} value={v}>{l}</option>)}</select></label><label>{initialMethod==='transferencia'?'Número de operación (obligatorio)':'Referencia del abono'}<input value={initialRef} maxLength={120} disabled={locked} onChange={e=>setInitialRef(e.target.value)}/></label></>}</>}<div className="receipt-total"><span>Saldo por cobrar</span><strong>{pesos(dispatchTotal-advanceApply-Number(initialAmount||0))}</strong></div><p className="helper">{commercial||planned?'Saldo fijo en CLP; se comprueba el cupo del cliente. ':''}Solo registra el dinero recibido en esta entrega; no es un anticipo anterior ni una factura tributaria. La cuenta queda disponible en Clientes → Historial → Cuentas por cobrar.</p></>}</>}
      </div>{isMixed&&<MixedPaymentPreview total={dispatchTotal} request={request} canCredit={false} disabled={locked} cartKey={mixedKey} canOperational={mixedEligible} onInvalidate={()=>setMixedReview(null)} onReview={lines=>setMixedReview({key:mixedKey,lines})}/>}</section><section className="panel pad formstack quote-sale-products"><h3>Productos y total</h3><div className="table-wrap"><table><thead><tr><th>Producto</th><th>Cantidad cotizada</th>{isDispatch&&<><th>Entregado</th><th>Pendiente</th><th>Entregar ahora</th></>}<th>{commercial?(advanceReview?'Referencia CLP hoy':'Precio venta CLP'):'Precio pactado'}</th><th>Subtotal {isDispatch?'entrega':''}</th></tr></thead><tbody>{pricedItems.map(i=><tr key={i.id}><td>{i.product_name_snapshot}{Number(i.serial_control)===1&&<small className="sub">Requiere series</small>}</td><td>{qtyFormat(i.quantity)} {i.sale_unit}</td>{isDispatch&&<><td>{qtyFormat(delivered[i.product_id]||0)}</td><td>{qtyFormat(pending[i.product_id]||0)}</td><td><input aria-label={'Cantidad a entregar de '+i.product_name_snapshot} type="number" min="0" max={pending[i.product_id]||0} step={i.sale_unit==='unidad'?'1':'0.001'} disabled={locked||!pending[i.product_id]} value={quantities[i.product_id]??'0'} onChange={e=>changeQty(i.product_id,e.target.value)}/></td></>}<td>{commercial&&!settlement?'Pendiente':pesos(i.unit_price_clp)}</td><td>{commercial&&!settlement?'Pendiente':pesos(isDispatch?dispatchSubtotal(i):i.subtotal_clp)}</td></tr>)}</tbody></table></div>
      <div className="receipt-total"><span>{isDispatch?'Total de esta entrega':commercial?(advanceReview?'Valor referencial total (CLP)':'Total a cobrar (CLP)'):'Total acordado'}</span><strong>{commercial&&!settlement?'Revisar importes':pesos(dispatchTotal)}</strong></div><p className="helper">{isDispatch?'Puedes entregar una parte o todo el saldo. Solo se registra la venta de esta entrega, a precio pactado; el resto continúa reservado.':isReserve?'Precios y cantidades fijos. Se compromete stock libre sin cobro ni salida física.':commercial?'El importe acordado se conserva en su unidad. La venta requiere caja habilitada.':'Precios y cantidades fijos; la venta completa requiere caja habilitada.'}</p>
    </section>
    {!isReserve&&warehouse>0&&serialLines.map(i=><SeriesPicker key={warehouse+'-'+i.product_id} item={i} warehouse={warehouse} request={request} value={series[i.product_id]||[]} onChange={v=>setSeries(old=>({...old,[i.product_id]:v}))} disabled={locked}/>)}
    <section className="panel pad formstack quote-sale-confirmation">

      {error&&<p role="alert" className="warning-box">{error}</p>}
      {confirmedSale?<><strong>{isReserve?'Reserva':'Venta'} #{confirmedSale} registrada.</strong><button type="button" className="primary" disabled={busy} onClick={onCheck}>Consultar cotización</button></>:<>
      {!complete&&!advanceReview&&<p className="helper">{isReserve?'Revisa las cantidades: unidades enteras, hasta tres decimales para peso/volumen y máximo 500 equipos por línea serializada.':'Revisa las cantidades a entregar y selecciona exactamente las series requeridas.'}</p>}
      {isReserve||uncertain?<button type="button" className="primary wide" disabled={busy||reviewing||!complete||!warehouse||!data.quote.client_id} onClick={submit}>{busy?'Confirmando…':uncertain?'Reintentar la misma operación':'Confirmar reserva'}</button>:draftOpen&&canReview?<SaleDraftReview key={snapshotKey} paymentCollection={paymentCollection} customer={{name:data.quote.customer_name,rut:data.quote.customer_rut}} warehouse={locations.find(w=>Number(w.id)===Number(warehouse))?.name} payment={payment} documentLabel="Registro interno / emisión posterior" rows={reviewRows} total={dispatchTotal} source={'Cotización #'+data.quote.id+(isDispatch?' · despacho parcial o total':'')+(isMixed?' · '+mixedReview?.lines.map(l=>(mixedMethods[l.method]||l.method)+' '+pesos(l.amount_clp)+(l.reference?' · '+l.reference:'')).join(' + '):'')} creditLabel={isCredit?'Vencimiento '+dueDate+' · Anticipo '+pesos(advanceApply)+' · Abono '+pesos(Number(initialAmount))+' · Saldo '+pesos(dispatchTotal-advanceApply-Number(initialAmount))+(planned&&planPayload?' · '+planPayload.installments.map((r,i)=>'Cuota '+(i+1)+': '+r.due_on+' '+pesos(r.amount_clp)).join(' | '):''):null} onBack={()=>setReviewKey(null)} onConfirm={references=>submit(null,references)} confirmLabel={staffMode&&isCredit?'Solicitar autorización':'Confirmar venta'} disabled={busy||reviewing}/>:<button type="button" className="primary wide" disabled={busy||reviewing||!canReview} onClick={()=>setReviewKey(snapshotKey)}>Revisar borrador de venta</button>}
      {(uncertain||error)&&<button type="button" className="ghost" disabled={busy} onClick={onCheck}>Consultar estado de cotización</button>}
      <p className="helper">{isReserve?'La reserva conserva los precios acordados hasta despacho, cancelación o vencimiento. No genera venta, cobro ni DTE.':isCredit?'Registra venta, cuenta por cobrar, abono recibido (si corresponde) e inventario en una sola transacción. No emite DTE.':'La confirmación registra venta y caja, series y movimientos en una sola transacción. No emite DTE.'}</p></>}
    </section></>}
  </div>;
}
