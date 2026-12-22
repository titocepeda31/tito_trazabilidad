// RT-013: una cuenta por venta, no por cuota, cheque o movimiento.
export const collectionStates={pending:'Pendiente',partial:'Pago parcial',overdue:'Vencida',paid:'Cobrada',adjusted:'Cerrada por ajustes',voided:'Anulada'};
// Labels describe local evidence, not fiscal approval. Never substitute sale_id for folio.
export function saleDocumentLabel(a){
  const d=a.sale_document;
  const type=({33:'Factura',34:'Factura exenta',39:'Boleta',41:'Boleta exenta'})[d?.document_type];
  if(!type)return 'Sin DTE registrado';
  if(d.state==='draft')return type+' · borrador sin folio';
  if(!d.folio)return 'Sin DTE registrado';
  if(d.state==='test')return type+' N° '+d.folio+' · PRUEBA (no tributaria)';
  if(d.state==='original')return type+' N° '+d.folio+(d.source==='external_manual'?' · externo registrado':' · original registrado');
  return 'Sin DTE registrado';
}
const n=v=>Number(v??0);
export function collectionState(a,today){
  if(a.status==='voided')return 'voided';
  const open=a.credit_mode==='UF_INDEXED'?n(a.uf_balance?.remaining_micros)>0:n(a.balance_clp)>0;
  if(open)return a.due_date&&a.due_date<today?'overdue':n(a.paid_clp)>0?'partial':'pending';
  if(a.credit_mode==='UF_INDEXED')return n(a.paid_clp)>0?'paid':'adjusted';
  return n(a.net_total_clp??(n(a.original_total_clp)-n(a.adjusted_clp)))>0&&n(a.paid_clp)>0?'paid':'adjusted';
}
export function collectionSummary(rows,today){
  const result={open:0,overdue:0,paid:0,paidAmount:0,outstanding:0,overdueAmount:0,refund:0,missingUF:0,missingOverdueUF:0};
  for(const a of rows){
    const state=collectionState(a,today);
    result.refund+=n(a.refund_due_clp);
    if(['pending','partial','overdue'].includes(state)){
      result.open++;
      if(a.balance_clp===null){result.missingUF++;if(state==='overdue')result.missingOverdueUF++;}
      else{result.outstanding+=n(a.balance_clp);if(state==='overdue')result.overdueAmount+=n(a.installment_plan?.overdue_clp??a.balance_clp);}
      if(state==='overdue')result.overdue++;
    }
    if(state==='paid'){
      result.paid++;
      // Net cash recorded on fully collected accounts, excluding excess pending refund.
      result.paidAmount+=a.credit_mode==='UF_INDEXED'?Math.max(0,n(a.paid_clp)-n(a.refunded_clp)):Math.max(0,Math.min(n(a.net_total_clp??(n(a.original_total_clp)-n(a.adjusted_clp))),n(a.paid_clp)-n(a.refunded_clp)));
    }
  }
  return result;
}
export function filterCollections(rows,{query='',state='open',from='',to='',currency='all'}={},today){
  const q=query.trim().toLocaleLowerCase('es-CL').replace(/^#/,'');
  return rows.filter(a=>{
    const s=collectionState(a,today);
    const created=String(a.created_at??'').slice(0,10);
    return (state==='all'||(state==='open'?['pending','partial','overdue'].includes(s):state==='refund'?n(a.refund_due_clp)>0:state===s))
      &&(!q||[a.client_name,a.sale_id,a.id,a.sale_document?.folio,saleDocumentLabel(a)].some(v=>String(v??'').toLocaleLowerCase('es-CL').includes(q)))
      &&(!from||created>=from)&&(!to||created<=to)&&(currency==='all'||(a.credit_mode||'CLP_FIXED')===currency);
  }).sort((a,b)=>{
    const priority=s=>s==='overdue'?0:['pending','partial'].includes(s)?1:2;
    return priority(collectionState(a,today))-priority(collectionState(b,today))||String(a.due_date||'9999-99-99').localeCompare(String(b.due_date||'9999-99-99'))||Number(b.id)-Number(a.id);
  });
}
