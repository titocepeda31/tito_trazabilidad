import React,{useEffect,useRef,useState} from 'react';
import {parseAgendaAlerts,shouldNotifyAgenda} from './agendaAlerts.js';

export default function AgendaAlertsIndicator({request,onOpen,onAttentionChange,onNotify}){
 const [summary,setSummary]=useState(null),[stale,setStale]=useState(false);
 const callbacks=useRef({request,onNotify});callbacks.current={request,onNotify};
 const previous=useRef(null);
 useEffect(()=>{let active=true,busy=false,again=false;
  async function load(){
   if(document.visibilityState==='hidden')return;
   if(busy){again=true;return;}busy=true;
   try{
    const next=parseAgendaAlerts(await callbacks.current.request('/quotes/agenda-alerts'));
    if(!active)return;
    setSummary(next);setStale(false);
    if(shouldNotifyAgenda(previous.current,next))callbacks.current.onNotify?.('Agenda comercial: '+next.todayCount+' para hoy, '+next.overdueCount+' atrasadas. Revisa tus alertas.','info');
    previous.current=next;
   }catch{if(active)setStale(true);}
   finally{busy=false;if(again&&active){again=false;void load();}}
  }
  void load();
  const timer=setInterval(load,120000),visible=()=>{if(document.visibilityState==='visible')void load();};
  document.addEventListener('visibilitychange',visible);window.addEventListener('tito-agenda-changed',load);
  return()=>{active=false;clearInterval(timer);document.removeEventListener('visibilitychange',visible);window.removeEventListener('tito-agenda-changed',load);};
 },[]);
 const today=summary?.todayCount??0,overdue=summary?.overdueCount??0,count=today+overdue;
 useEffect(()=>{onAttentionChange?.({count,stale});},[onAttentionChange,count,stale]);
 if(!count&&!stale)return null;
 return <button type="button" className="ghost mini" onClick={onOpen} aria-label={'Alertas de agenda comercial: '+today+' para hoy, '+overdue+' atrasadas'+(stale?', sin actualizar':'')}>Agenda: {today} hoy · {overdue} atrasadas{stale?' · sin actualizar':''}</button>;
}
