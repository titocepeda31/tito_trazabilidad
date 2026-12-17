// Keep barcodes as strings: GTINs may begin with zero. Internal codes remain valid.
export function eanCheck(code){
 if(typeof code!=='string'||!/^([0-9]{8}|[0-9]{13})$/.test(code))return null;
 let sum=0,weight=3;
 for(let i=code.length-2;i>=0;i--){sum+=Number(code[i])*weight;weight=weight===3?1:3;}
 return {type:'EAN-'+code.length,valid:(10-sum%10)%10===Number(code.at(-1))};
}
export function resolveScannedProduct(products,raw){
 const code=String(raw??'').trim();
 if(!code)return {status:'empty'};
 const matches=products.filter(p=>String(p.barcode??'')===code||String(p.sku??'')===code);
 if(!matches.length)return {status:'missing'};
 if(matches.length>1)return {status:'ambiguous'};
 return {status:'found',product:matches[0]};
}
