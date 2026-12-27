export async function loadProductCatalog(request){
 const rows=[],seen=new Set();let after=0;
 for(let page=0;page<200;page++){
  const r=await request('/products?after_id='+after);
  if(!Array.isArray(r.products)||!Object.hasOwn(r,'next_after_id'))throw new Error('Actualiza la API: el catálogo no confirmó su paginación.');
  for(const p of r.products){if(!seen.has(Number(p.id))){seen.add(Number(p.id));rows.push(p);}}
  if(r.next_after_id==null)return rows.sort((a,b)=>a.name.localeCompare(b.name,'es'));
  const next=Number(r.next_after_id);if(!Number.isSafeInteger(next)||next<=after)throw new Error('El catálogo no confirmó su paginación.');after=next;
 }
 throw new Error('Catálogo demasiado grande: consulta por lotes antes de continuar.');
}
export function catalogPrice(p){const c=p.commercial_price;return c?Number(c.final_amount).toLocaleString('es-CL',{maximumFractionDigits:6})+' '+c.price_unit:Number(p.price_clp).toLocaleString('es-CL',{style:'currency',currency:'CLP',maximumFractionDigits:0});}
export function changedPrice(c){return c.before?.price_clp!==c.after?.price_clp||!!c.after?.commercial_price;}
export function historicalPrice(values){return values?.commercial_price?catalogPrice({commercial_price:values.commercial_price}):values?.price_clp!=null?catalogPrice(values):'Sin registro';}
export function catalogDate(value){if(!value)return 'Sin registro';const raw=String(value).replace(' ','T');const d=new Date(/[zZ]|[+-]\d\d:\d\d$/.test(raw)?raw:raw+'Z');return Number.isNaN(d.valueOf())?String(value):d.toLocaleString('es-CL',{timeZone:'America/Santiago'});}
