// RT-015: el precio final CLP sigue siendo el valor persistido por la API.
const isCLP=v=>v!==null&&v!==''&&Number.isSafeInteger(Number(v))&&Number(v)>=0&&Number(v)<=1000000000000;
const unaffected=t=>t==='exempt'||t==='non_taxable';
export function netUnitFromGross(gross,tax){
  if(!isCLP(gross))return null;
  const g=Number(gross);
  return unaffected(tax)?g:Math.round(g*100/119);
}
export function grossUnitFromNet(net,tax){
  if(!isCLP(net))return null;
  const n=Number(net),g=unaffected(tax)?n:Math.round(n*119/100);
  return isCLP(g)?g:null;
}
export function quoteVatBreakdown(gross, lines=[]){
  if(!isCLP(gross))return null;
  const total=Number(gross);
  const complete=lines.length>0&&lines.every(l=>isCLP(l.subtotal_clp))&&lines.reduce((s,l)=>s+Number(l.subtotal_clp),0)===total;
  const exempt=complete?lines.filter(l=>unaffected(l.tax_treatment)).reduce((s,l)=>s+Number(l.subtotal_clp),0):0;
  const affected=total-exempt;
  const estimated=!complete||lines.some(l=>!['vat19','exempt','non_taxable'].includes(l.tax_treatment));
  const netAffected=Math.round(affected*100/119);
  return {net:netAffected+exempt,vat:affected-netAffected,total,estimated,unaffected:exempt};
}
export const quoteVatNote=b=>b.estimated?'Desglose referencial: aplica IVA 19% incluido donde no consta la afectación tributaria; verificar por producto.':b.unaffected?'Neto incluye importes exentos/no afectos.':'IVA incluido en el precio final.';
