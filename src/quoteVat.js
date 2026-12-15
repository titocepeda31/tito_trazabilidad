// RT-015: precio final CLP almacenado, no se vuelve a sumar IVA.
export function quoteVatBreakdown(gross, lines=[]){
  if(gross===null||gross===''||!Number.isSafeInteger(Number(gross))||Number(gross)<0)return null;
  const total=Number(gross);
  const known=lines.length>0&&lines.every(l=>['vat19','exempt','non_taxable'].includes(l.tax_treatment)&&Number.isSafeInteger(Number(l.subtotal_clp))&&Number(l.subtotal_clp)>=0)&&lines.reduce((s,l)=>s+Number(l.subtotal_clp),0)===total;
  if(!known){
    const net=Math.round(total*100/119);
    return {net,vat:total-net,total,estimated:true,unaffected:0};
  }
  const affected=lines.filter(l=>l.tax_treatment==='vat19').reduce((s,l)=>s+Number(l.subtotal_clp),0);
  const unaffected=total-affected;
  const netAffected=Math.round(affected*100/119);
  return {net:netAffected+unaffected,vat:affected-netAffected,total,estimated:false,unaffected};
}
export const quoteVatNote=b=>b.estimated?'Desglose referencial: supone que todo el importe incluye IVA 19%; verificar afectación tributaria por producto.':b.unaffected?'Neto incluye importes exentos/no afectos.':'IVA incluido en el precio final.';
