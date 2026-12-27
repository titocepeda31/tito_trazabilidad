import React from 'react';
import {createRoot} from 'react-dom/client';
import ClientHistoryPanel from '../src/ClientHistoryPanel.jsx';
import '../src/styles.css';

const calls=[];
const account={id:301,client_id:12,sale_id:41,status:'active',credit_mode:'CLP_FIXED',balance_clp:1000,original_total_clp:1500,net_total_clp:1500,adjusted_clp:0,paid_clp:500,refunded_clp:0,refund_due_clp:0,due_date:'2026-12-20'};
let failOnce=true;
async function request(path,options){
 if(options?.method&&options.method!=='GET')throw new Error('QA no permite mutaciones');
 calls.push(path);
 if(path==='/clients/commercial/12/summary')return {summary:{profile:'buyer',quotes_total:1,sales_completed:1,sales_gross_clp:1500,last_sale_at:'2026-12-20',sales_voided:0,conversion_pct:100,quotes_with_sale:1,non_draft_quotes:1,credit:{signed_balance_clp:-1000,open_accounts:1,next_due_on:'2026-12-20',overdue_clp:1000,overdue_accounts:1,overdue_installments:0,open_installments:0,refund_due_clp:0,unknown_uf_accounts:0},documents:null,quote_states:{accepted:1}}};
 if(path==='/credit/accounts/301')return {account,payments:[]};
 const url=new URL(path,'http://qa.invalid');
 if(url.pathname!=='/clients/commercial/12/history')throw new Error('Ruta inesperada: '+path);
 const tab=url.searchParams.get('tab'),page=Number(url.searchParams.get('page'));
 if(tab==='service'&&failOnce){failOnce=false;throw new Error('Fallo temporal QA');}
 if(tab==='receivables')return {rows:page===1?[account]:[],more:page===1};
 if(tab==='quotes')return {rows:[{id:88,created_at:'2026-12-20',effective_status:'accepted',total_clp:1500}],more:false};
 return {rows:[],more:false};
}
window.qaHistoryCalls=()=>calls;
createRoot(document.getElementById('root')).render(<main className="main-content"><ClientHistoryPanel client={{id:12,name:'Cliente ficticio QA',rut:'11111111-1'}} request={request} onBack={()=>{window.qaBack=true;}}/></main>);
