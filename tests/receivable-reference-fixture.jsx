import React from 'react';
import {createRoot} from 'react-dom/client';
import ClientReceivablePanel from '../src/ClientReceivablePanel.jsx';
import '../src/styles.css';
const calls=[];
let payments=[],balance=1000,failOnce=true;
async function request(path,options){
 if(path==='/credit/accounts/1')return {account:{id:1,client_id:1,sale_id:41,status:'active',credit_mode:'CLP_FIXED',balance_clp:balance,original_total_clp:1000,net_total_clp:1000,adjusted_clp:0,paid_clp:1000-balance,refunded_clp:0,refund_due_clp:0},payments:[...payments]};
 if(path==='/credit/accounts/1/payments'&&options?.method==='POST'){
  const b=structuredClone(options.body);calls.push(b);
  if(b.reference==='DUPLICADA')throw Object.assign(new Error('Referencia ya utilizada en otro cobro.'),{status:409});
  if(b.reference==='INCIERTA'&&failOnce){failOnce=false;throw Object.assign(new Error('Sin respuesta'),{status:503});}
  payments.push({id:25+payments.length,amount_clp:b.amount_clp,method:b.method,reference:b.reference,received_by_email:'qa@example.invalid',created_at:'2026-12-26 12:00'});balance-=b.amount_clp;
  return {ok:true,payment_id:payments.at(-1).id};
 }
 throw new Error('Ruta inesperada: '+path);
}
window.qaReceiptCalls=()=>calls;
createRoot(document.getElementById('root')).render(<main className="main-content"><ClientReceivablePanel accountId={1} client={{id:1,name:'Cliente ficticio QA'}} request={request} onBack={()=>{}}/></main>);
