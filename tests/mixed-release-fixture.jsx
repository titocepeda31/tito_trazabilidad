import React,{useRef,useState} from 'react';
import {createRoot} from 'react-dom/client';
import MixedPaymentPreview from '../src/MixedPaymentPreview.jsx';
import '../src/styles.css';
function Fixture(){
 const [mode,setMode]=useState('closed'),[calls,setCalls]=useState([]),[reviews,setReviews]=useState(0),[cart,setCart]=useState(1),[invalidations,setInvalidations]=useState(0);
 const pending=useRef(null);
 const request=async(path,{body})=>{
  setCalls(old=>[...old,{path,body}]);
  const result={preview_only:true,sale_enabled:false,cash_transfer_review_enabled:mode!=='closed',plan:{lines:body.payments,cash_clp:body.payments.filter(p=>p.method==='efectivo').reduce((s,p)=>s+p.amount_clp,0),noncash_clp:body.payments.filter(p=>p.method!=='efectivo').reduce((s,p)=>s+p.amount_clp,0),financed_clp:body.financed_clp}};
  if(mode==='delayed')return new Promise(resolve=>{pending.current=()=>resolve(result);});
  return result;
 };
 return <main><label>Escenario QA<select value={mode} onChange={e=>setMode(e.target.value)}><option value="closed">Bloqueado</option><option value="enabled">Piloto ficticio habilitado</option><option value="delayed">Respuesta tardía</option></select></label><button onClick={()=>{pending.current?.();pending.current=null;}}>Resolver respuesta QA</button><button onClick={()=>setCart(c=>c+1)}>Cambiar carrito QA</button>
 <MixedPaymentPreview key={mode} total={3000} canCredit request={request} canOperational={mode!=='closed'} cartKey={cart} onReview={()=>setReviews(n=>n+1)} onInvalidate={()=>setInvalidations(n=>n+1)}/>
 <output data-testid="calls">{JSON.stringify(calls)}</output><output data-testid="reviews">{reviews}</output><output data-testid="invalidations">{invalidations}</output></main>;
}
createRoot(document.getElementById('root')).render(<Fixture/>);
