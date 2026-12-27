export async function loadProductCatalog(request){
 const rows=[],seen=new Set();let after=0;
 for(let page=0;page<200;page++){
  const r=await request('/products?after_id='+after+'&include_costs=1');
  if(!Array.isArray(r.products)||!Object.hasOwn(r,'next_after_id'))throw new Error('Actualiza la API: el catálogo no confirmó su paginación.');
  for(const p of r.products){if(!seen.has(Number(p.id))){seen.add(Number(p.id));rows.push(p);}}
  if(r.next_after_id==null)return rows.sort((a,b)=>a.name.localeCompare(b.name,'es'));
  const next=Number(r.next_after_id);if(!Number.isSafeInteger(next)||next<=after)throw new Error('El catálogo no confirmó su paginación.');after=next;
 }
 throw new Error('Catálogo demasiado grande: consulta por lotes antes de continuar.');
}
export function formatCommercial(value,unit='CLP'){
 if(value==null||!Number.isFinite(Number(value)))return '—';
 return unit==='UF'?Number(value).toLocaleString('es-CL',{maximumFractionDigits:6})+' UF':Number(value).toLocaleString('es-CL',{style:'currency',currency:'CLP',maximumFractionDigits:0});
}
export function catalogPrice(p){const c=p.commercial_price;return c?formatCommercial(c.final_amount,c.price_unit):formatCommercial(p.price_clp);}
export function commercialBreakdown({price_unit:unit,source_amount:raw,source_basis:basis,tax_treatment:tax}){
 const value=String(raw??'').replace(',','.');
 if(!['CLP','UF'].includes(unit)||!['net','gross'].includes(basis)||!['vat19','exempt','non_taxable'].includes(tax))return null;
 if(!(unit==='CLP'?/^\d{1,10}$/:/^\d{1,5}(\.\d{1,4})?$/).test(value))return null;
 const scale=unit==='UF'?1e6:1,amount=Math.round(Number(value)*scale);
 const final=basis==='net'&&tax==='vat19'?amount+Math.round(amount*19/100):amount;
 if(unit==='CLP'&&final>1e9)return null;
 const net=basis==='gross'&&tax==='vat19'?Math.round(final*100/119):amount;
 // Match receiptCostSaleNet: reject impossible CLP unit reconciliation.
 const comparable=tax!=='vat19'||unit==='UF'||net+Math.round(net*19/100)===final;
 return {unit,net:comparable?net/scale:null,final:final/scale,vat:comparable?(final-net)/scale:null};
}
export function catalogBreakdown(p){
 const c=p.commercial_price;
 if(!c)return {unit:'CLP',net:null,vat:null,final:p.price_clp??null};
 const b=commercialBreakdown({...c,source_amount:c.source_amount==null?null:String(Number(c.source_amount))});
 if(!b||Number(c.final_amount)!==b.final||(c.price_unit==='CLP'&&Number(p.price_clp)!==b.final))return {unit:c.price_unit,net:null,vat:null,final:c.final_amount};
 return b;
}
export function acquisitionMargin(p,b=catalogBreakdown(p)){
 const value=p.latest_acquisition?.unit_effective_clp;
 if(value==null||!Number.isFinite(Number(value))||Number(value)<0||b?.unit!=='CLP'||!(b.net>0))return null;
 return 100*(b.net-Number(value))/b.net;
}
export function formatCost(value){return value==null?'—':Number(value).toLocaleString('es-CL',{style:'currency',currency:'CLP',minimumFractionDigits:0,maximumFractionDigits:2});}
export function marginLabel(m){return m==null?'—':m.toLocaleString('es-CL',{minimumFractionDigits:1,maximumFractionDigits:1})+'%';}
export function acquisitionDate(a){return a?.received_at?String(a.received_at).slice(0,10).split('-').reverse().join('/'):'Sin recepción';}

export function changedPrice(c){return c.before?.price_clp!==c.after?.price_clp||!!c.after?.commercial_price;}
export function historicalPrice(values){return values?.commercial_price?catalogPrice({commercial_price:values.commercial_price}):values?.price_clp!=null?catalogPrice(values):'Sin registro';}
export function catalogDate(value){if(!value)return 'Sin registro';const raw=String(value).replace(' ','T');const d=new Date(/[zZ]|[+-]\d\d:\d\d$/.test(raw)?raw:raw+'Z');return Number.isNaN(d.valueOf())?String(value):d.toLocaleString('es-CL',{timeZone:'America/Santiago'});}
