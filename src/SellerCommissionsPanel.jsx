import React,{useEffect,useRef,useState} from 'react';
import './seller-commissions.css';
export const pct=n=>n==null?'Sin configurar':(Number(n)/100).toLocaleString('es-CL',{maximumFractionDigits:2})+'%';
const date=s=>s?new Date(s.replace(' ','T')+'Z').toLocaleString('es-CL',{timeZone:'America/Santiago'}):'—';
export function UserManagementDialog({title,close,children,busy}){
 const ref=useRef(null);
 useEffect(()=>{const el=ref.current;const previous=document.activeElement;el?.showModal();return()=>{if(el?.open)el.close();if(previous?.isConnected)previous.focus({preventScroll:true});};},[]);
 return <dialog ref={ref} className="commission-dialog" aria-label={title} onCancel={e=>{e.preventDefault();if(!busy)close();}}><div className="commission-head"><h3>{title}</h3><button type="button" className="ghost" disabled={busy} onClick={close}>Cerrar</button></div><div className="commission-body">{children}</div></dialog>;
}
export function useSellerCommissions({request,notify}){
 const [rows,setRows]=useState(null),[error,setError]=useState(''),[loading,setLoading]=useState(true);
 const [edit,setEdit]=useState(null),[rate,setRate]=useState(''),[reason,setReason]=useState(''),[busy,setBusy]=useState(false),[editError,setEditError]=useState('');
 const [history,setHistory]=useState(null);
 async function load(){setLoading(true);setError('');try{const data=await request('/users/commissions');setRows(data.commissions||[]);}catch(e){setRows(null);setError(e.status===404?'Actualiza la API de cPanel para configurar comisiones.':e.message);}finally{setLoading(false);}}
 useEffect(()=>{void load();},[]);
 function openEdit(u,r){setEdit({user:u,version:r?.version_id==null?null:Number(r.version_id),bps:r?.commission_bps??null});setRate(r?.commission_bps==null?'':String(Number(r.commission_bps)/100));setReason('');setEditError('');}
 async function save(e){e.preventDefault();setEditError('');const normalized=rate.trim().replace(',','.');if(!/^\d{1,3}(\.\d{1,2})?$/.test(normalized)||Number(normalized)>100){setEditError('Ingresa un porcentaje válido entre 0 y 100, con hasta dos decimales.');return;}setBusy(true);try{const result=await request('/users/'+edit.user.id+'/commission',{method:'POST',body:{commission_bps:Math.round(Number(normalized)*100),expected_version_id:edit.version,reason:reason.trim()}});setEdit(null);notify(result.changed?'Porcentaje guardado.':'El porcentaje no cambió.','success');await load();}catch(e){setEditError(e.message);}finally{setBusy(false);}}
 async function readHistory(u,before=null,existing=[]){setHistory({user:u,items:existing,loading:true,error:'',next:before});try{const data=await request('/users/'+u.id+'/commission-history'+(before?'?before='+before:''));setHistory(old=>old&&old.user.id===u.id?{user:u,items:[...existing,...(data.history||[])],loading:false,error:'',next:data.next_before}:old);}catch(e){setHistory(old=>old&&old.user.id===u.id?{...old,loading:false,error:e.message}:old);}}
 const index=new Map((rows||[]).map(r=>[Number(r.user_id),r]));
 const dialogs=<>
 {edit&&<UserManagementDialog title={'Comisión · '+edit.user.email} close={()=>setEdit(null)} busy={busy}><form className="formstack" onSubmit={save}><p>Porcentaje actual: <strong>{pct(edit.bps)}</strong></p><label>Nuevo porcentaje (%)<input inputMode="decimal" value={rate} onChange={e=>setRate(e.target.value)} required disabled={busy} placeholder="Ej. 2,5"/></label><label>Motivo del cambio<textarea value={reason} onChange={e=>setReason(e.target.value)} required minLength={5} maxLength={250} disabled={busy}/></label><p className="helper">0% es válido. Los cambios se aplican a futuras ventas, no a las anteriores.</p>{editError&&<p role="alert" className="warning-box">{editError}</p>}<button className="primary" disabled={busy}>{busy?'Guardando…':'Guardar porcentaje'}</button></form></UserManagementDialog>}
 {history&&<UserManagementDialog title={'Historial · '+history.user.email} close={()=>setHistory(null)} busy={false}>{history.loading&&<p role="status">Cargando historial…</p>}{history.error&&<p role="alert" className="warning-box">{history.error} <button className="ghost mini" onClick={()=>readHistory(history.user,history.next,history.items)}>Reintentar</button></p>}{!history.loading&&!history.error&&!history.items.length&&<p>Todavía no hay cambios registrados.</p>}{history.items.map(h=><article className="commission-event" key={h.id}><strong>{pct(h.previous_bps)} → {pct(h.new_bps)}</strong><p>{h.reason}</p><small>{date(h.changed_at)} · {h.actor_email}</small></article>)}{history.next&&!history.loading&&!history.error&&<button className="ghost" onClick={()=>readHistory(history.user,history.next,history.items)}>Ver más cambios</button>}</UserManagementDialog>}
 </>;
 return {index,loading,error,available:rows!==null,load,openEdit,readHistory,dialogs,busy};
}
