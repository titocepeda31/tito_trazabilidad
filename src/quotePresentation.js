// Shared display model; preserves agreed amounts and historical quote author.
const clean=v=>String(v??'').replace(/[\u0000-\u001f\u007f]/g,' ').trim();
const states={draft:'Borrador',sent:'Enviada',accepted:'Aprobada',rejected:'Rechazada',expired:'Vencida',reserved:'Reservada',reservation_expired:'Reserva vencida',partial_closed:'Cerrada parcialmente',converted:'Convertida'};
const clp=new Intl.NumberFormat('es-CL',{style:'currency',currency:'CLP',maximumFractionDigits:0});
export const commercialTerms='Precios sujetos a vigencia, disponibilidad de stock y condiciones comerciales acordadas. No constituye factura, boleta ni documento tributario.';
export function quotePresentationModel(data,businessName){
 const {quote,items}=data,p=data.presentation||{},company=p.company||{};
 const bank=p.bank&&p.bank.holder&&p.bank.bank&&p.bank.account_type&&p.bank.account_number?p.bank:null;
 return {name:clean(company.name||businessName||'Negocio'),legal:clean(company.legal_name),rut:clean(company.tax_id),address:[company.address,company.city].map(clean).filter(Boolean).join(', '),contact:[company.email,company.phone].map(clean).filter(Boolean).join(' · '),logo:typeof p.logo==='string'&&/^data:image\/(png|jpeg);base64,[A-Za-z0-9+/=]+$/.test(p.logo)?p.logo:null,bank,bankLines:bank?[['Titular',bank.holder],['RUT',bank.rut],['Banco',bank.bank],['Tipo de cuenta',bank.account_type],['Número de cuenta',bank.account_number],['Correo',bank.email]].filter(([,v])=>clean(v)).map(([k,v])=>k+': '+clean(v)):[],conditions:clean(p.conditions),terms:commercialTerms,seller:clean(quote.created_by_email),revision:quote.revision??null,status:states[quote.effective_status||quote.status]||'',rows:items.map(i=>{
 const line=quote.commercial?.lines?.find(l=>Number(l.product_id)===Number(i.product_id));
 const discount=Number(line?.discount_basis_points||0);
 const list=Number(i.list_price_clp),price=Number(i.unit_price_clp);
 const label=discount>0?(discount/100).toLocaleString('es-CL')+'%':!quote.commercial&&i.list_price_clp!=null&&Number.isFinite(list)&&list>price?clp.format(Math.round((list-price)*Number(i.quantity))):'';
 return {...i,discountLabel:label};
 })};
}
