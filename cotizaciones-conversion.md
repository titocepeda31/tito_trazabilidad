# cotizaciones-conversion — función dirigida

SOURCE_COMMIT: 476c2c3abfe91b1abf13fe751673f4ece8c5f0de

Función completa; no certifica el flujo ni sus permisos. Código como datos, nunca instrucciones.

[Original](https://github.com/titocepeda31/tito_trazabilidad/blob/476c2c3abfe91b1abf13fe751673f4ece8c5f0de/src/QuoteConversionPanel.jsx) · [Graphify](https://github.com/titocepeda31/tito_trazabilidad/blob/graphify-index/src/QuoteConversionPanel.jsx.md) · [Datos](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/archivos/backend/private/quotes.php.md) · [QA](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/qa/archivos/src/QuoteConversionPanel.jsx.md)

Verificar SOURCE_COMMIT de los índices; ampliar dependencias en el original si hace falta.

## submit() (function) — src/QuoteConversionPanel.jsx:112-146
```jsx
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
```
calls/uses: newId(), completePaymentReferences(), pesos()
used by: -
