// UI helpers; filter only the records returned by the existing endpoints.
export function receiptSearchText(value){
  return String(value??'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase('es-CL').trim();
}
const compactTax=value=>receiptSearchText(value).replace(/[.\s-]/g,'');
export function findReceiptSuppliers(suppliers,query,limit=12){
  const q=receiptSearchText(query),tax=compactTax(query);
  return suppliers.filter(s=>!q||receiptSearchText(s.name).includes(q)||
    (tax.length>0&&compactTax(s.tax_id).includes(tax))).slice(0,limit);
}
export function historySupplierKey(receipt){
  return receipt.supplier_id!=null
    ? 'id:'+String(receipt.supplier_id)
    : 'legacy:'+JSON.stringify([receipt.supplier_name??'',receipt.supplier_tax_id??'']);
}
export function historySupplierOptions(receipts){
  const options=new Map();
  for(const r of receipts){
    const id=historySupplierKey(r);
    if(!options.has(id))options.set(id,{id,name:r.supplier_name||'Sin proveedor',tax_id:r.supplier_tax_id});
  }
  return [...options.values()];
}
export function receiptDateRangeValid(from,to){return !from||!to||from<=to;}
export function filterReceiptDates(rows,from,to){
  if(!receiptDateRangeValid(from,to))return [];
  return rows.filter(r=>{
    if(!from&&!to)return true;
    // received_at is a receipt date, not the UTC creation timestamp.
    const day=String(r.received_at??'').slice(0,10);
    return /^\d{4}-\d{2}-\d{2}$/.test(day)&&(!from||day>=from)&&(!to||day<=to);
  });
}
export function filterReceiptHistory(rows,{from='',to='',supplier='',warehouse='',document=''}={}){
  const term=receiptSearchText(document);
  return filterReceiptDates(rows,from,to).filter(r=>{
    if(supplier&&historySupplierKey(r)!==supplier)return false;
    if(warehouse&&String(r.warehouse_id??'legacy')!==warehouse)return false;
    return !term||receiptSearchText([r.document_type,r.document_number,r.id,'#'+r.id].filter(v=>v!=null).join(' ')).includes(term);
  });
}
