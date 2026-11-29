export const bankColumns=[
 ['date','Fecha',['fecha','fechamovimiento','fechacontable','bookedon']],
 ['reference','Referencia única',['referencia','numerodocumento','nrodocumento','idmovimiento','operacion','bankreference']],
 ['amount','Monto con signo',['monto','importe','valor','amount']],
 ['deposit','Abono / ingreso',['abono','abonos','deposito','depositos','ingreso','credito']],
 ['withdrawal','Cargo / salida',['cargo','cargos','retiro','retiros','egreso','debito']],
 ['note','Descripción opcional',['descripcion','detalle','glosa','observacion','nota']]
];
const str=v=>String(v??'').trim();
const clean=v=>str(v).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]/g,'');
export const bankSuggest=header=>Object.fromEntries(bankColumns.map(([k,l,h])=>[k,header.findIndex(x=>h.includes(clean(x)))]));
export function bankDate(v){
 let result;
 if(v instanceof Date&&!Number.isNaN(v.getTime()))result=v.toISOString().slice(0,10);
 else{
   const s=str(v),m=s.match(/^(\d{1,2})[\/.-](\d{1,2})[\/.-](20\d{2})$/);
   result=m?m[3]+'-'+m[2].padStart(2,'0')+'-'+m[1].padStart(2,'0'):s;
 }
 if(!/^20\d{2}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/.test(result))throw Error('Fecha inválida: usa DD/MM/AAAA o AAAA-MM-DD.');
 const d=new Date(result+'T00:00:00Z');if(Number.isNaN(d.getTime())||d.toISOString().slice(0,10)!==result)throw Error('Fecha inexistente.');
 return result;
}
export function bankAmount(v){
 if(str(v)==='')return 0;
 let n;
 if(typeof v==='number')n=v;
 else{
   let s=str(v).replace(/[$\s\u00a0]/g,'');if(/^\(.+\)$/.test(s))s='-'+s.slice(1,-1);
   if(/^[+-]?\d{1,3}(\.\d{3})+(,00)?$/.test(s))s=s.replace(/\./g,'').replace(/,00$/,'');
   else if(/^[+-]?\d+(,00)?$/.test(s))s=s.replace(/,00$/,'');
   else throw Error('Monto CLP inválido: entero, miles con punto y decimales solo ,00.');
   n=Number(s);
 }
 if(!Number.isSafeInteger(n)||Math.abs(n)>1000000000000)throw Error('Monto CLP fuera de rango.');
 return n;
}
export function normalizeBankRows(matrix,headerIndex,mapping,mode,month,makeId){
 const rows=[],errors=[],refs=new Set();
 matrix.slice(headerIndex+1).forEach((r,i)=>{
   const line=i+headerIndex+2;if(r.every(v=>str(v)===''))return;
   try{
     const cell=k=>mapping[k]>=0?r[mapping[k]]:null;
     const date=bankDate(cell('date'));if(!date.startsWith(month+'-'))throw Error('Fecha fuera del mes seleccionado.');
     const raw=cell('reference');
     if(typeof raw==='number'&&(!Number.isSafeInteger(raw)||raw<0||raw>999999999999999))throw Error('Referencia numérica insegura; usa texto.');
     if(raw instanceof Date||typeof raw==='object'&&raw!==null)throw Error('Referencia inválida; usa texto.');
     const reference=str(raw),note=str(cell('note'));
     if(!reference||reference.length>120||note.length>250)throw Error('Referencia obligatoria (máx. 120); glosa máx. 250.');
     const refKey=clean(reference);if(refs.has(refKey))throw Error('Referencia repetida en el archivo.');refs.add(refKey);
     let amount,direction;
     if(mode==='signed'){const n=bankAmount(cell('amount'));if(!n)throw Error('Monto cero o vacío.');amount=Math.abs(n);direction=n>0?'in':'out';}
     else{const a=bankAmount(cell('deposit')),b=bankAmount(cell('withdrawal'));if(a<0||b<0||Boolean(a)===Boolean(b))throw Error('Debe existir un único abono o cargo positivo.');amount=a||b;direction=a?'in':'out';}
     rows.push({line,request_id:makeId(),bank_reference:reference,booked_on:date,direction,amount_clp:amount,note:note||null});
   }catch(e){errors.push({line,message:e.message});}
 });
 if(rows.length+errors.length>500)errors.push({line:0,message:'Máximo 500 movimientos por lote. Divide la cartola.'});
 if(!rows.length&&!errors.length)errors.push({line:0,message:'No hay movimientos.'});
 return {rows,errors};
}
