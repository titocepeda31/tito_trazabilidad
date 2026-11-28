import {pesos} from './api.js';
const formatUf=new Intl.NumberFormat('es-CL',{minimumFractionDigits:2,maximumFractionDigits:6});
const rateFormat=new Intl.NumberFormat('es-CL',{minimumFractionDigits:2,maximumFractionDigits:2});
export const quoteUF=v=>formatUf.format(Number(v))+' UF';
export function quoteTotalLabel(q){return q.commercial?.operation_unit==='UF'?quoteUF(q.commercial.total_uf):pesos(q.total_clp);}
export function quoteLineLabel(q,i,subtotal=false){
 const line=q.commercial?.lines?.find(x=>Number(x.product_id)===Number(i.product_id));
 if(q.commercial?.operation_unit==='UF'&&line)return quoteUF(subtotal?line.subtotal_uf:line.unit_price_uf);
 return pesos(subtotal?i.subtotal_clp:i.unit_price_clp);
}
export function quoteReferenceLabel(q){
 const v=q.commercial;if(!v?.clp_per_uf)return '';
 return 'UF de referencia '+v.reference_date+': $'+rateFormat.format(Number(v.clp_per_uf))+' · '+(v.operation_unit==='UF'?'Equivalente referencial '+pesos(q.total_clp)+'; total acordado en UF.':'Total acordado en CLP; equivalente referencial '+quoteUF(v.total_uf)+'.');
}
