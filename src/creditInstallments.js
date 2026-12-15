// Calendario mensual con ajuste al último día del mes, sin desfase acumulado.
export function monthlyDate(first,offset){
 if(!/^\d{4}-\d{2}-\d{2}$/.test(first))return '';
 const [y,m,d]=first.split('-').map(Number);
 const base=new Date(Date.UTC(y,m-1,d));if(base.toISOString().slice(0,10)!==first)return '';
 const last=new Date(Date.UTC(y,m+offset,0)).getUTCDate();
 return new Date(Date.UTC(y,m-1+offset,Math.min(d,last))).toISOString().slice(0,10);
}
export function makeInstallments(total,pie,count,first){
 const balance=Number(total)-Number(pie),n=Number(count);
 if(!Number.isSafeInteger(balance)||balance<1||!Number.isSafeInteger(n)||n<1||n>36||balance<n||!monthlyDate(first,0))return [];
 const base=Math.floor(balance/n),extra=balance%n;
 return Array.from({length:n},(_,i)=>({due_on:monthlyDate(first,i),amount_clp:base+(i<extra?1:0)}));
}
export function installmentPayload(form,total,today){
 const pie=Number(form.pie),rows=form.rows||[];
 if(!Number.isSafeInteger(pie)||pie<1||pie>=total||!['efectivo','transferencia','tarjeta','otro'].includes(form.method)||form.method==='transferencia'&&!form.reference.trim()||rows.length<1||rows.length>36)return null;
 let prior='',sum=0;
 for(const r of rows){if(!monthlyDate(r.due_on,0)||r.due_on<today||r.due_on<=prior||!Number.isSafeInteger(Number(r.amount_clp))||Number(r.amount_clp)<1)return null;prior=r.due_on;sum+=Number(r.amount_clp);}
 if(sum!==total-pie)return null;
 return {initial_payment_clp:pie,initial_payment_method:form.method,initial_payment_reference:form.reference.trim()||null,installments:rows.map(r=>({due_on:r.due_on,amount_clp:Number(r.amount_clp)}))};
}
