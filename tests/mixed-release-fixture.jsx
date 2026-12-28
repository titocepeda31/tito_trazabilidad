import React,{useRef,useState} from 'react';
import {createRoot} from 'react-dom/client';
import SaleDraftReview from '../src/SaleDraftReview.jsx';
import {paymentCollectionFor,completePaymentReferences} from '../src/mixedPayments.js';
import MixedPaymentPreview from '../src/MixedPaymentPreview.jsx';
import '../src/styles.css';
function Fixture(){
 const [mode,setMode]=useState('closed'),[calls,setCalls]=useState([]),[reviews,setReviews]=useState(0),[cart,setCart]=useState(1),[invalidations,setInvalidations]=useState(0);
 const pending=useRef(null);const [draft,setDraft]=useState(null),[submitted,setSubmitted]=useState(null);
 const request=async(path,{body})=>{
  setCalls(old=>[...old,{path,body}]);
  const result={preview_only:true,sale_enabled:false,cash_transfer_review_enabled:false,mixed_draft_allowed:mode!=='closed',plan:{lines:body.payments,cash_clp:body.payments.filter(p=>p.method==='efectivo').reduce((s,p)=>s+p.amount_clp,0),noncash_clp:body.payments.filter(p=>p.method!=='efectivo').reduce((s,p)=>s+p.amount_clp,0),financed_clp:body.financed_clp}};
  if(mode==='delayed')return new Promise(resolve=>{pending.current=()=>resolve(result);});
  return result;
 };
 return <main><label>Escenario QA<select value={mode} onChange={e=>setMode(e.target.value)}><option value="closed">Bloqueado</option><option value="enabled">Piloto ficticio habilitado</option><option value="collect">Revisión y cobro</option><option value="delayed">Respuesta tardía</option></select></label><button onClick={()=>{pending.current?.();pending.current=null;}}>Resolver respuesta QA</button><button onClick={()=>setCart(c=>c+1)}>Cambiar carrito QA</button>
 <MixedPaymentPreview key={mode} total={3000} canCredit request={request} canOperational={mode!=='closed'} cartKey={cart} onReview={lines=>{setReviews(n=>n+1);if(mode==='collect')setDraft(lines);}} onInvalidate={()=>setInvalidations(n=>n+1)}/>
 {draft&&<SaleDraftReview modal customer={{name:'Cliente QA'}} payment="mixto" documentLabel="Prueba" rows={[{id:1,name:'Producto QA',quantity:1,unit_price_clp:3000,subtotal_clp:3000}]} total={3000} paymentCollection={paymentCollectionFor('mixto',draft,3000)} onBack={()=>setDraft(null)} onConfirm={refs=>{setSubmitted(completePaymentReferences(paymentCollectionFor('mixto',draft,3000),refs));setDraft(null);}}/>}<output data-testid="submitted">{JSON.stringify(submitted)}</output><output data-testid="calls">{JSON.stringify(calls)}</output><output data-testid="reviews">{reviews}</output><output data-testid="invalidations">{invalidations}</output></main>;
}
createRoot(document.getElementById('root')).render(<Fixture/>);
