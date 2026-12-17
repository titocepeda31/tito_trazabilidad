// RT-018: local-only review; no mutations, IDs or fiscal folios.
export const saleReviewKeyOf=snapshot=>JSON.stringify(snapshot);
export function saleReviewMatches(reviewKey,snapshot){return typeof reviewKey==='string'&&reviewKey===saleReviewKeyOf(snapshot);}
export function saleDraftRows(cart,commercial=null){
  return cart.map(c=>{
    const l=commercial?.lines?.find(x=>Number(x.product_id)===Number(c.product.id));
    return {id:c.product.id,name:c.product.name,quantity:Number(c.quantity),unit:c.product.sale_unit,
      unit_price_clp:commercial?Number(l?.unit_price_clp):Number(c.unitPrice),
      subtotal_clp:commercial?Number(l?.subtotal_clp):Math.round(Number(c.unitPrice)*Number(c.quantity)),
      tax_treatment:commercial?l?.tax_treatment:c.product.commercial_price?.tax_treatment,
      serials:c.serials||[]};
  });
}
export function saleDraftAmountsValid(rows,total){
  return rows.length>0&&Number.isSafeInteger(Number(total))&&Number(total)>=0&&rows.every(r=>Number.isFinite(r.quantity)&&r.quantity>0&&Number.isSafeInteger(r.unit_price_clp)&&r.unit_price_clp>=0&&Number.isSafeInteger(r.subtotal_clp)&&r.subtotal_clp>=0)&&rows.reduce((s,r)=>s+r.subtotal_clp,0)===Number(total);
}
export const salePaymentLabel=p=>({efectivo:'Efectivo',transferencia:'Transferencia',tarjeta:'Tarjeta',otro:'Otro',credito:'Crédito / pago a plazo'}[p]||p);
