export const TAX_TREATMENTS={
  vat_recoverable:'Afecto IVA · recuperable (según respaldo)',
  vat_nonrecoverable:'Afecto IVA · no recuperable',
  vat_unknown:'Afecto IVA · recuperabilidad por verificar',
  exempt:'Exento / sin IVA'
};
export function receiptCostSaleNet(product){
  const p=product?.commercial_price,catalog=Number(product?.price_clp);
  if(!p||p.price_unit!=='CLP'||Number(p.reference_clp)!==catalog||Number(p.final_amount)!==catalog)return null;
  if(['exempt','non_taxable'].includes(p.tax_treatment))return catalog;
  if(p.tax_treatment!=='vat19')return null;
  const net=p.source_basis==='net'?Number(p.source_amount):p.source_basis==='gross'?Math.round(catalog*100/119):null;
  return net!==null&&net+Math.floor((net*19+50)/100)===catalog?net:null;
}
export function receiptCostPreview(lines,xml=null){
  const rows=new Map();let base=0,taxable=0,vat=0,effective=0,known=true,complete=true;
  const ordered=xml?lines:[...lines].sort((a,b)=>a.new_product?(b.new_product?0:1):b.new_product?-1:Number(a.product_id)-Number(b.product_id));
  for(const [index,line] of ordered.entries()){
    const x=xml?.items[index];const qty=Number(line.quantity),unit=Number(line.unit_cost_clp);
    const amount=x?Number(x.amount):Math.round(Math.round(qty*1000)*unit/1000);
    const treatment=x?(x.is_exempt?'exempt':'vat_unknown'):line.tax_treatment;
    if(!Object.hasOwn(TAX_TREATMENTS,treatment)||line.unit_cost_clp===''||!Number.isSafeInteger(amount)||amount<0||amount>1e12||!Number.isFinite(qty)||qty<=0){complete=false;continue;}
    const oldVat=vat;if(treatment!=='exempt'){taxable+=amount;vat=Math.floor((taxable*19+50)/100);}
    if(base+amount>1e12){complete=false;break;}
    const tax=vat-oldVat,gross=amount+tax,cost=treatment==='vat_unknown'?null:treatment==='vat_nonrecoverable'?gross:amount;
    base+=amount;if(cost===null)known=false;else effective+=cost;
    const saleUnit=receiptCostSaleNet(line.product);
    const saleNet=saleUnit===null?null:Math.round(Math.round(qty*1000)*saleUnit/1000);
    const margin=cost!==null&&saleNet!==null&&saleNet>0?saleNet-cost:null;
    rows.set(line.line_key,{base_clp:amount,vat_clp:tax,gross_clp:gross,effective_cost_clp:cost,tax_treatment:treatment,unit_base_clp:unit,quantity:qty,sale_net_clp:saleNet,reference_margin_clp:margin,reference_margin_percent:margin===null?null:Math.round(10000*margin/saleNet)/100});
  }
  if(!lines.length)complete=false;
  if(xml&&(base!==Number(xml.net)+Number(xml.exempt)||vat!==Number(xml.vat)||base+vat!==Number(xml.total)))complete=false;
  return {rows,base_clp:base,vat_clp:vat,gross_clp:base+vat,effective_cost_clp:known&&complete?effective:null,complete};
}
