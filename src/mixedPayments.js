export const mixedMethods={efectivo:'Efectivo',transferencia:'Transferencia',debito:'Débito',tarjeta_credito:'Tarjeta de crédito',otro:'Otro'};
const max=1000000000000;
export const emptyMixedPayment=(method='efectivo')=>({method,amount:'',reference:''});
// La referencia es opcional solo al preparar una distribución de vista previa.
export function mixedPaymentDraft(rows,total,financedRaw='0',{previewOnly=false}={}){
 const financed=Number(financedRaw||0);
 if(!Number.isSafeInteger(total)||total<1||total>max||!Number.isSafeInteger(financed)||financed<0||financed>=total||!Array.isArray(rows)||rows.length<1||rows.length>12)return null;
 let received=0,cash=0;const lines=[];
 for(const r of rows){
   const amount=Number(r.amount),reference=String(r.reference??'').trim();
   if(!Object.hasOwn(mixedMethods,r.method)||!Number.isSafeInteger(amount)||amount<=0||amount>max||reference.length>120||(!previewOnly&&r.method!=='efectivo'&&!reference))return null;
   received+=amount;if(received>total)return null;if(r.method==='efectivo')cash+=amount;
   lines.push({method:r.method,amount_clp:amount,reference:reference||null});
 }
 if(received+financed!==total||(lines.length<2&&!financed))return null;
 return {total_clp:total,financed_clp:financed,payments:lines,received_clp:received,cash_clp:cash,noncash_clp:received-cash};
}

// The reviewed methods and amounts are immutable; only references can be
// supplied during collection. This is UX validation, not server authorization.
export function paymentCollectionFor(payment,lines,total,bankSettings,bankReference=''){
 if(payment==='mixto')return {lines:lines||[],required:true,mixed:true};
 if(payment==='transferencia'&&bankSettings?.reference_ready)return {lines:[{method:'transferencia',amount_clp:total,reference:bankReference}],required:Boolean(bankSettings.reference_required),mixed:false};
 return null;
}
export function completePaymentReferences(collection,references){
 if(!collection||!Array.isArray(collection.lines)||!collection.lines.length||!Array.isArray(references)||references.length!==collection.lines.length)return null;
 const result=[],transfers=new Set();
 for(let i=0;i<collection.lines.length;i++){
  const line=collection.lines[i];
  if(typeof references[i]!=='string')return null;
  let ref=references[i].trim();
  if(line.method==='efectivo'){result.push({...line,reference:line.reference||null});continue;}
  if(ref.length>120||(!ref&&collection.required)||(collection.mixed&&ref==='0'))return null;
  if(line.method==='transferencia'&&ref){
   if(!/^[A-Za-z0-9._:-]{1,120}$/.test(ref))return null;
   ref=ref.toUpperCase();if(transfers.has(ref))return null;transfers.add(ref);
  }
  result.push({...line,reference:ref||null});
 }
 return result;
}
