import React,{useEffect,useId,useRef,useState} from 'react';
import {userDisplayName,userRoleLabel} from './userIdentity.js';
import CreditAlertsIndicator from './CreditAlertsIndicator.jsx';
import AgendaAlertsIndicator from './AgendaAlertsIndicator.jsx';
import './session-identity.css';

export default function SessionIdentity({user,serverOk,loading=false,onRefresh,onLogout,request,onCreditAlerts,pendingApprovals=0,onApprovals,onAgendaAlerts,onAgendaNotify}){
 const [open,setOpen]=useState(false),[credit,setCredit]=useState({count:0,stale:false}),[agenda,setAgenda]=useState({count:0,stale:false});
 const container=useRef(null),trigger=useRef(null),panelId=useId();
 const creditCount=onCreditAlerts?credit.count:0;
 const approvalCount=onApprovals?pendingApprovals:0;
 const count=creditCount+approvalCount+(onAgendaAlerts?agenda.count:0),stale=Boolean((onCreditAlerts&&credit.stale)||(onAgendaAlerts&&agenda.stale));
 const name=userDisplayName(user);
 function close(restore=false){setOpen(false);if(restore)trigger.current?.focus();}
 useEffect(()=>{
  if(!open)return;
  const outside=e=>{if(!container.current?.contains(e.target))setOpen(false);};
  const escape=e=>{if(e.key==='Escape'){e.preventDefault();setOpen(false);trigger.current?.focus();}};
  document.addEventListener('pointerdown',outside);
  document.addEventListener('keydown',escape);
  return()=>{document.removeEventListener('pointerdown',outside);document.removeEventListener('keydown',escape);};
 },[open]);
 return <div className="session-identity" role="group" aria-label="Usuario conectado" ref={container} onBlur={e=>{if(e.relatedTarget&&!container.current?.contains(e.relatedTarget))setOpen(false);}}>
  <button type="button" className="session-menu-trigger" ref={trigger} aria-expanded={open} aria-controls={panelId} onClick={()=>setOpen(v=>!v)}>
   <span className="session-avatar" aria-hidden="true"/><strong className="session-menu-name" title={name}>{name}</strong>
   {(count>0||stale)&&<span className="session-alert-badge" aria-label={count+' alertas pendientes'+(stale?', alertas sin actualizar':'')}>{count||'!'}</span>}
   <span className="session-menu-chevron" aria-hidden="true"/>
  </button>
  <div className="session-menu-panel" id={panelId} hidden={!open} aria-label="Opciones de sesión">
   <div className="session-menu-info"><span className="session-menu-role">{userRoleLabel(user)}</span>{typeof serverOk==='boolean'&&<span className="connection"><i className={serverOk?'':'off'}/> {serverOk?'Conectado':'Conexión por comprobar'}</span>}</div>
   <div className="session-menu-actions">
    {onCreditAlerts&&<CreditAlertsIndicator key={user?.business_id} request={request} onAttentionChange={setCredit} onOpen={()=>{close(true);onCreditAlerts();}}/>}
    {onAgendaAlerts&&<AgendaAlertsIndicator request={request} onAttentionChange={setAgenda} onNotify={onAgendaNotify} onOpen={()=>{close(true);onAgendaAlerts();}}/>}
    {onApprovals&&approvalCount>0&&<button className="approval-top-action" type="button" onClick={()=>{close(true);onApprovals();}}>🔔 {approvalCount} pendiente{approvalCount!==1?'s':''}</button>}
    {onRefresh&&<button type="button" className="ghost mini" onClick={onRefresh} disabled={loading}>{loading?'Actualizando…':'↻ Actualizar'}</button>}
    {onLogout&&<button className="ghost mini session-menu-logout" type="button" onClick={()=>{close();onLogout();}}>Cerrar sesión</button>}
   </div>
  </div>
 </div>;
}
