import React,{useEffect,useRef,useState} from 'react';
export default function CreditAlertsIndicator({request,onOpen,onAttentionChange}){
 const [summary,setSummary]=useState(null),[stale,setStale]=useState(false);
 const ref=useRef(request);ref.current=request;
 useEffect(()=>{let active=true,busy=false;
 async function load(){
   if(busy||document.visibilityState==='hidden')return;busy=true;
   try{const r=await ref.current('/credit/alerts?per_page=1');if(active){if(!r.summary)throw Error('Respuesta incompleta');setSummary(r.summary);setStale(false);}}
   catch(e){if(active)setStale(true);}finally{busy=false;}
 }
 void load();const timer=setInterval(load,120000),visible=()=>{if(document.visibilityState==='visible')void load();};document.addEventListener('visibilitychange',visible);
 return()=>{active=false;clearInterval(timer);document.removeEventListener('visibilitychange',visible);};
 },[]);
 const overdue=Number(summary?.overdue?.count||0),today=Number(summary?.today?.count||0),upcoming=Number(summary?.upcoming?.count||0),undated=Number(summary?.undated?.count||0),total=overdue+today+upcoming+undated;
 useEffect(()=>{onAttentionChange?.({count:total,stale});},[onAttentionChange,total,stale]);
 if(!summary&&!stale)return null;
 if(!total&&!stale)return null;
 return <button type="button" className="ghost mini" onClick={onOpen} aria-label={'Alertas de cobranza: '+overdue+' vencidas, '+today+' hoy, '+upcoming+' próximas, '+undated+' sin fecha'+(stale?', última consulta':'' )}>Cobranza: {total}{stale?' · sin actualizar':''}</button>;
}
