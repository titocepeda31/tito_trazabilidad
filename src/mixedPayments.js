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
