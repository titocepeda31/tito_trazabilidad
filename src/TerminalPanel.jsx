import React,{useEffect,useState} from 'react';
import {TERMINAL_KEY} from './api.js';

const QR_KEY='tito_pending_terminal_activation';
const kindLabel=k=>k==='permanent'?'Permanente':k==='fixed'?'Caja fija · 90 días':'Temporal · 12 horas';
const isCode=value=>/^[a-f0-9]{32}$/.test(String(value||'').toLowerCase().trim());
const cleanCode=value=>String(value||'').replace(/[^0-9a-f]/gi,'').toLowerCase().slice(0,32);

export default function TerminalPanel({request,notify,isAdmin,onActivated}){
  const [status,setStatus]=useState(null);
  const [locations,setLocations]=useState([]);
  const [registered,setRegistered]=useState([]);
  const [registryReady,setRegistryReady]=useState(false);
  const [permanentReady,setPermanentReady]=useState(false);
  const [editing,setEditing]=useState(null);
  const [drawerReady,setDrawerReady]=useState(false);
  const [drawers,setDrawers]=useState([]);
  const [cashiers,setCashiers]=useState([]);
  const [newDrawer,setNewDrawer]=useState({choice:'auto',cashier:''});
  const [linking,setLinking]=useState(null);
  const [labelEdited,setLabelEdited]=useState(false);
  const [pairSeconds,setPairSeconds]=useState(0);
  const [selected,setSelected]=useState('');
  const [kind,setKind]=useState('shift');
  const [label,setLabel]=useState('');
  const [pair,setPair]=useState(null);
  const [qr,setQr]=useState('');
  const [code,setCode]=useState(()=>sessionStorage.getItem(QR_KEY)||'');
  const [busy,setBusy]=useState(false);
  const [loading,setLoading]=useState(true);
  const [error,setError]=useState('');

  async function load(){
    setLoading(true);setError('');
    try{
      const active=await request('/account/terminal-status');
      setStatus(active);
      if(isAdmin){
        const [warehouses,terminals]=await Promise.all([request('/warehouses'),request('/terminals')]);
        const options=(warehouses.warehouses||[]).filter(w=>Number(w.is_sales_location)===1&&Number(w.is_active)===1);
        setLocations(options);setRegistered(terminals.terminals||[]);setRegistryReady(terminals.registry_ready===true);setPermanentReady(terminals.permanent_ready===true);
        setSelected(old=>options.some(w=>String(w.id)===old)?old:String(options[0]?.id||''));
        setDrawerReady(terminals.drawer_link_ready===true);
        if(terminals.drawer_link_ready===true){
          const [d,u]=await Promise.all([request('/cash/drawers'),request('/users')]);
          setDrawers(d.drawers||[]);setCashiers((u.users||[]).filter(x=>Number(x.is_active)===1&&['admin','cashier'].includes(x.role)&&!x.custom_role));
        }
      }
    }catch(e){setError('No se pudo consultar la identificación de caja: '+e.message);}
    finally{setLoading(false);}
  }
  useEffect(()=>{void load();},[isAdmin]);
  function suggestedName(wid){
    const branch=locations.find(w=>Number(w.id)===Number(wid))?.name;
    if(!branch)return '';
    const prefix='Caja '+branch.slice(0,65)+' ';
    const names=new Set(registered.filter(t=>Number(t.warehouse_id)===Number(wid)).map(t=>String(t.label).trim().toLocaleLowerCase('es-CL')));
    let n=1;while(names.has((prefix+String(n).padStart(2,'0')).toLocaleLowerCase('es-CL')))n++;
    return prefix+String(n).padStart(2,'0');
  }
  const suggestion=suggestedName(selected);
  useEffect(()=>{if(!labelEdited)setLabel(suggestion);},[suggestion,labelEdited]);
  function availableDrawers(wid,tid=null){
    const occupied=new Set(registered.filter(t=>Number(t.id)!==Number(tid)&&t.cash_drawer_id).map(t=>Number(t.cash_drawer_id)));
    return drawers.filter(d=>Number(d.warehouse_id)===Number(wid)&&Number(d.is_active)===1&&Number(d.active_sessions||0)===0&&!occupied.has(Number(d.id)));
  }
  function suggestedCashier(wid,t=null){
    const valid=id=>cashiers.find(u=>Number(u.id)===Number(id)&&Number(id)>0);
    const assigned=valid(t?.assigned_cashier_id);
    if(assigned)return {cashier:String(assigned.id),reason:'Responsable actual de la gaveta'};
    const activated=valid(t?.registered_only===1||Number(t?.registered_only)===1?null:t?.activated_by);
    const local=cashiers.filter(u=>u.role==='cashier'&&Number(u.sales_warehouse_id)===Number(wid));
    if(activated?.role==='cashier'&&Number(activated.sales_warehouse_id)===Number(wid))return {cashier:String(activated.id),reason:'Cajero que activó esta caja y pertenece a esta sucursal'};
    if(local.length===1)return {cashier:String(local[0].id),reason:'Único cajero asignado a esta sucursal'};
    return {cashier:'',reason:''};
  }
  function startDrawer(t){
    const current=drawers.find(d=>Number(d.id)===Number(t.cash_drawer_id));
    const options=availableDrawers(t.warehouse_id,t.id);
    const choice=current?(options.some(d=>Number(d.id)===Number(current.id))?String(current.id):''):'auto';
    setLinking({id:t.id,choice,...suggestedCashier(t.warehouse_id,t)});
  }
  useEffect(()=>{
    if(!newDrawer.cashier&&!newDrawer.touched&&newDrawer.choice==='auto'){
      const next=suggestedCashier(selected);
      if(next.cashier)setNewDrawer(old=>({...old,...next}));
    }
  },[selected,cashiers,newDrawer.cashier,newDrawer.choice,newDrawer.touched]);
  function validDrawer(form){return (form.choice==='auto'||Number(form.choice)>0)&&Number(form.cashier)>0;}
  function drawerBody(form){return {cashier_id:Number(form.cashier),...(form.choice==='auto'?{}:{drawer_id:Number(form.choice)})};}
  function drawerFields(wid,form,onChange,tid=null){
    const options=availableDrawers(wid,tid);
    const terminal=registered.find(t=>Number(t.id)===Number(tid));
    const local=cashiers.filter(u=>u.role==='cashier'&&Number(u.sales_warehouse_id)===Number(wid));
    const others=cashiers.filter(u=>!local.some(x=>Number(x.id)===Number(u.id)));
    return <><label>Gaveta de esta caja<select required disabled={busy} value={form.choice} onChange={e=>{const choice=e.target.value;const d=options.find(x=>String(x.id)===choice);const assigned=cashiers.find(u=>Number(u.id)===Number(d?.assigned_cashier_id));const next=assigned?{cashier:String(assigned.id),reason:'Responsable actual de la gaveta seleccionada'}:form.cashier?{cashier:form.cashier,reason:form.reason}:suggestedCashier(wid,terminal);onChange({...form,choice,...next});}}><option value="">Seleccionar gaveta</option>{options.map(d=><option key={d.id} value={d.id}>{d.name} · {d.code} · {d.assigned_email}</option>)}<option value="auto">Generar gaveta automáticamente</option></select></label>
    {form.choice&&<><label>Responsable de la gaveta<select required disabled={busy} value={form.cashier} onChange={e=>onChange({...form,cashier:e.target.value,reason:'',touched:true})}><option value="">Seleccionar administrador o cajero</option>{local.length>0&&<optgroup label="Cajeros de esta sucursal">{local.map(u=><option key={u.id} value={u.id}>{u.email}</option>)}</optgroup>}{others.length>0&&<optgroup label="Otros usuarios autorizados">{others.map(u=><option key={u.id} value={u.id}>{u.email} · {u.role==='admin'?'Administrador':'Otra sucursal o sin asignación'}</option>)}</optgroup>}</select></label>{form.reason&&<p className="helper">{form.reason}. Puedes cambiarlo si corresponde.</p>}</>}
    <p className="helper">Una gaveta por caja, de la misma sucursal. Si eliges generar una, el nombre y código se crean automáticamente. No se abrirá ningún turno.</p></>;
  }
  async function saveDrawer(e,t){
    e.preventDefault();if(busy||!linking||!validDrawer(linking))return;
    setBusy(true);
    try{await request('/terminals/'+t.id+'/drawer',{method:'POST',body:drawerBody(linking)});setLinking(null);await load();onActivated(false);notify('Gaveta vinculada a la caja.','success');}
    catch(e){notify('No se pudo asignar la gaveta: '+e.message,'error');}finally{setBusy(false);}
  }

  async function activate(raw){
    const value=cleanCode(raw);
    if(busy||!isCode(value)){notify('Código inválido. Revisa los 32 caracteres o vuelve a escanear el QR.','error');return;}
    setBusy(true);
    try{
      const result=await request('/account/terminal-activate',{method:'POST',body:{code:value}});
      localStorage.setItem(TERMINAL_KEY,result.terminal_token);
      sessionStorage.removeItem(QR_KEY);setCode('');
      notify('Caja identificada automáticamente: '+result.terminal.warehouse_name+'.','success');
      await load();onActivated(true);
    }catch(e){sessionStorage.removeItem(QR_KEY);setCode('');notify('No se pudo activar esta caja: '+e.message,'error');}
    finally{setBusy(false);}
  }
  // Al escanear el QR desde un celular con sesión abierta, la activación se ejecuta
  // una sola vez. Si aún no había sesión, App trae aquí al cajero tras login.
  useEffect(()=>{
    const pending=sessionStorage.getItem(QR_KEY);
    if(pending&&isCode(pending)&&!busy)void activate(pending);
  },[]);

  useEffect(()=>{if(!pair?.deadline)return;const tick=()=>setPairSeconds(Math.max(0,Math.ceil((pair.deadline-Date.now())/1000)));tick();const timer=setInterval(tick,1000);return()=>clearInterval(timer);},[pair]);
  async function issue(e,terminal=null){
    e?.preventDefault();if(busy||(!terminal&&drawerReady&&!validDrawer(newDrawer)))return;
    if(terminal&&Number(terminal.is_active)===1&&!window.confirm('Al utilizar el nuevo código, el equipo anterior perderá su autorización. ¿Continuar?'))return;
    setBusy(true);setPair(null);setQr('');
    try{
      const data=await request('/terminals/pair',{method:'POST',body:terminal?{terminal_id:Number(terminal.id)}:{warehouse_id:Number(selected),kind,label:label.trim(),...(drawerReady?drawerBody(newDrawer):{})}});
      const link=window.location.origin+window.location.pathname+'#tito_activate='+data.code;
      setPairSeconds(Number(data.expires_in_seconds)||300);setPair({...data,link,deadline:Date.now()+(Number(data.expires_in_seconds)||300)*1000});
      const lib=await import('qrcode');
      setQr(await lib.default.toDataURL(link,{width:256,margin:2,errorCorrectionLevel:'M'}));
      if(!terminal){setLabelEdited(false);setNewDrawer({choice:'auto',cashier:''});}
      notify('Código temporal emitido. Solo podrá usarse una vez durante cinco minutos.','info');await load();
    }catch(e){notify('No se pudo emitir código: '+e.message,'error');}
    finally{setBusy(false);}
  }
  async function revokeSelf(){
    if(busy||!window.confirm('¿Desactivar esta caja? Para vender habrá que volver a autorizarla.'))return;
    setBusy(true);
    try{
      await request('/account/terminal-revoke-self',{method:'POST',body:{}});
      localStorage.removeItem(TERMINAL_KEY);await load();onActivated(false);
      notify('Caja desvinculada. Ya no puede registrar ventas con este permiso.','success');
    }catch(e){notify('No se pudo desactivar la caja: '+e.message,'error');}
    finally{setBusy(false);}
  }
  async function revokeTerminal(id){
    if(busy||!window.confirm('¿Revocar esta caja de todos los dispositivos donde se use su autorización?'))return;
    setBusy(true);
    try{
      await request('/terminals/'+id+'/revoke',{method:'POST',body:{}});
      if(Number(pair?.terminal_id)===Number(id)){setPair(null);setQr('');}
      notify('Autorización revocada.','success');await load();onActivated(false);
    }catch(e){notify('No se pudo revocar: '+e.message,'error');}
    finally{setBusy(false);}
  }
  async function saveEdit(e){
    e.preventDefault();if(busy||!editing)return;
    const old=registered.find(t=>Number(t.id)===Number(editing.id));
    if(!old){notify('La caja ya no está disponible. Actualiza el listado.','error');return;}
    const changedLocation=Number(old.warehouse_id)!==Number(editing.warehouse_id),changedKind=old.kind!==editing.kind;
    if((changedLocation||changedKind)&&!window.confirm('Se revocará el acceso anterior y se cancelarán los códigos pendientes. Las ventas y turnos anteriores no cambian. ¿Guardar?'))return;
    setBusy(true);
    try{
      const result=await request('/terminals/'+editing.id+'/update',{method:'POST',body:{warehouse_id:Number(editing.warehouse_id),kind:editing.kind,label:editing.label.trim()}});
      if(!result.ok||Number(result.id)!==Number(editing.id))throw Error('La actualización no fue confirmada. Revisa el listado.');
      if(result.codes_cancelled&&Number(pair?.terminal_id)===Number(editing.id)){setPair(null);setQr('');}
      setEditing(null);await load();onActivated(false);
      notify(result.reactivation_required?'Caja actualizada. Genera un nuevo QR para activarla.':'Caja actualizada.','success');
    }catch(e){notify('No se pudo editar la caja: '+e.message,'error');}finally{setBusy(false);}
  }
  async function archiveTerminal(t){
    if(busy||!window.confirm('¿Dar de baja '+t.label+'? Se revocará su autorización y sus códigos pendientes. Se conserva el historial de ventas y la gaveta.'))return;
    setBusy(true);
    try{await request('/terminals/'+t.id+'/archive',{method:'POST',body:{}});if(Number(pair?.terminal_id)===Number(t.id)){setPair(null);setQr('');}await load();onActivated(false);notify('Caja dada de baja. Historial conservado.','success');}
    catch(e){notify('No se pudo dar de baja: '+e.message,'error');}finally{setBusy(false);}
  }
  async function changeEnforcement(enabled){
    if(busy||!window.confirm(enabled
      ?'Al activar esta protección, NINGÚN cajero ni administrador podrá vender desde una caja sin autorización. ¿Continuar?'
      :'¿Desactivar la exigencia de cajas registradas? Volverán a usarse las asignaciones anteriores de usuario.'))return;
    setBusy(true);
    try{
      await request('/terminals/enforcement',{method:'POST',body:{enabled}});
      notify(enabled?'Ahora todas las ventas exigen una caja registrada.':'Se restauró temporalmente el funcionamiento con asignación anterior.','success');
      await load();onActivated(false);
    }catch(e){notify('No se pudo cambiar la política: '+e.message,'error');}
    finally{setBusy(false);}
  }

  function renderPair(t){
    return <div className="terminal-pair-result">
      <strong>{pairSeconds>0?'Código temporal · '+Math.floor(pairSeconds/60)+':'+String(pairSeconds%60).padStart(2,'0'):'El código venció'}</strong>
      <p>{pair.label||t?.label||label} · {locations.find(w=>Number(w.id)===Number(pair.warehouse_id))?.name||'Sucursal'}</p>
      {pairSeconds>0?<>{qr&&<img alt="QR de activación temporal de sucursal" width="220" height="220" src={qr}/>}
      <p className="mono">{pair.code}</p>
      <div className="inline-actions"><button type="button" className="ghost mini" onClick={()=>navigator.clipboard?.writeText(pair.link)}>Copiar enlace</button><button type="button" className="ghost mini" onClick={()=>navigator.clipboard?.writeText(pair.code)}>Copiar código</button></div>
      <p className="helper">De un solo uso. No lo publiques.</p></>:<button type="button" className="primary" disabled={busy} onClick={()=>issue(null,t)}>Generar otro código</button>}
    </div>;
  }
  return <div className="terminal-management">
    <div className="section-intro"><div><p className="eyebrow">SUCURSAL AUTOMÁTICA</p><h2>Cajas y gavetas</h2><p className="muted">La sucursal se reconoce en el servidor mediante una autorización de este navegador. No depende de IP fija ni GPS.</p></div></div>
    {loading?<p className="helper">Comprobando identificación…</p>:error?<div className="warning-box">{error}</div>:null}
    {status?.feature_ready&&<section className="panel pad">
      <h3>Este dispositivo</h3>
      {status.invalid_terminal&&<div className="warning-box">
        La autorización anterior de este navegador venció o fue revocada.
        <button type="button" className="ghost mini" onClick={()=>{localStorage.removeItem(TERMINAL_KEY);void load();onActivated(false);}}>Olvidar autorización anterior</button>
      </div>}
      {status.terminal?<div className="terminal-bound">
        <strong>✓ {status.terminal.warehouse_name}</strong>
        <p>{status.terminal.label} · {kindLabel(status.terminal.kind)}</p>
        <p className="helper">{status.terminal.kind==='permanent'?'Autorización sin vencimiento programado.':'Vigencia hasta: '+status.terminal.expires_at+' UTC.'} Todas las ventas desde este navegador se asignarán a esta sucursal.</p>
        <button type="button" className="ghost" disabled={busy} onClick={revokeSelf}>Desactivar esta caja</button>
      </div>:<div className="warning-box"><strong>Dispositivo sin sucursal reconocida</strong>
        <p>{status.enforced?'Ventas bloqueadas hasta activar una caja.':'Aún se utiliza la asignación de sucursal del usuario. Registra esta caja antes de activar el modo estricto.'}</p>
      </div>}
      <p className="helper">La autorización pertenece a este navegador. Si cambias de navegador, borras sus datos o usas incógnito, será necesario activarlo otra vez. No es una prueba de ubicación física.</p>
    </section>}
    {!loading&&!status?.feature_ready&&<div className="warning-box">La identificación automática requiere instalar primero la migración segura de cajas en cPanel. Las ventas actuales no se han cambiado.</div>}
    <section className="panel pad">
      <h3>Activar este celular o computador</h3>
      <p className="helper">Escanea el QR temporal autorizado por el administrador o escribe el código recibido. Sin una sucursal identificada, Vender y Rendición permanecen bloqueados. Al activar el equipo podrás comenzar a operar.</p>
      <form className="formstack" onSubmit={e=>{e.preventDefault();void activate(code);}}>
        <label>Código de activación (32 caracteres)<input aria-label="Código de activación de caja" autoComplete="off" maxLength={32} placeholder="Código temporal de una sola vez" value={code} onChange={e=>setCode(cleanCode(e.target.value))}/></label>
        <button type="submit" className="primary" disabled={busy||!isCode(code)||!status?.feature_ready}>{busy?'Activando…':'Identificar este dispositivo'}</button>
      </form>
    </section>
    {isAdmin&&status?.feature_ready&&<>
      <section className="panel pad">
        <h3>{registryReady?'Registrar nueva caja':'Autorizar nueva caja'}</h3>
        {registryReady&&<div className="warning-box">Este formulario crea una caja nueva. Para añadir una gaveta o modificar una caja existente, utiliza su registro en el listado inferior. <button type="button" className="ghost mini" onClick={()=>document.getElementById('registered-boxes')?.scrollIntoView({behavior:'smooth',block:'start'})}>Ver cajas existentes</button></div>}
        {!registryReady&&<p className="helper">Instala SQL 081 para habilitar la reutilización y baja de cajas.</p>}
        {registryReady&&!permanentReady&&<p className="helper">La modalidad permanente requiere instalar SQL 082; puedes seguir usando las modalidades actuales.</p>}
        <p className="helper">Un administrador crea un QR o código de un solo uso, válido durante cinco minutos. Debe entregarse únicamente a un empleado autorizado del local correspondiente.</p>
        <form className="formstack" onSubmit={e=>issue(e)}>
          <label>Sucursal<select value={selected} onChange={e=>{setSelected(e.target.value);setLabelEdited(false);setNewDrawer({choice:'auto',cashier:''});}} disabled={busy}>{locations.map(w=><option key={w.id} value={w.id}>{w.name}</option>)}</select></label>
          <label>Modalidad<select value={kind} onChange={e=>setKind(e.target.value)} disabled={busy}><option value="fixed">Caja fija · válida hasta 90 días</option><option value="shift">Celular · turno de hasta 12 horas</option>{permanentReady&&<option value="permanent">Permanente · hasta revocación</option>}</select></label>
          <label>Nombre de la caja<input maxLength={80} required minLength={2} value={label} disabled={busy} onChange={e=>{setLabel(e.target.value);setLabelEdited(true);}} placeholder={suggestion||"Ej. Caja Bodega Norte 01"}/></label>
          <button type="button" className="ghost mini" disabled={busy||!suggestion} onClick={()=>{setLabelEdited(false);setLabel(suggestion);}}>Usar nombre sugerido</button>
          {drawerReady&&drawerFields(selected,newDrawer,setNewDrawer)}
          {registryReady&&!drawerReady&&<p className="warning-box">Instala SQL 083 para gestionar la gaveta obligatoria desde cada caja.</p>}
          <button className="primary" disabled={busy||!selected||label.trim().length<2||(drawerReady&&!validDrawer(newDrawer))}>{drawerReady?'Registrar caja con gaveta y generar QR':registryReady?'Registrar y generar QR':'Crear QR temporal'}</button>
        </form>

      </section>
      <section className="panel pad">
        <h3>Política de ventas</h3>
        <p>{status.enforced?'🔒 El servidor exige una caja identificada para vender.':'La interfaz exige identificar el equipo, pero la API todavía conserva compatibilidad para accesos anteriores. Activa la protección del servidor después de registrar los dispositivos necesarios.'}</p>
        <button type="button" className="ghost" disabled={busy} onClick={()=>changeEnforcement(!status.enforced)}>{status.enforced?'Desactivar exigencia temporalmente':'Exigir caja identificada en todas las ventas'}</button>
      </section>
      <section className="panel pad">
        <div className="inline-actions" style={{justifyContent:'space-between',flexWrap:'wrap'}}><h3 id="registered-boxes">Cajas registradas</h3><button type="button" className="ghost mini" disabled={busy||loading} onClick={load}>Actualizar listado</button></div>
        {registered.length===0?<p className="helper">Todavía no se han registrado cajas.</p>:registered.map(t=><div key={t.id} className="terminal-row" style={{flexWrap:'wrap',gap:10}}>
          <div><strong>{t.label} · #{t.id}</strong><small>{t.warehouse_name} · {kindLabel(t.kind)} · {Number(t.is_active)===1?'Activa':Number(t.pending_code)>0?'QR pendiente':Number(t.registered_only)===1?'Sin activar':t.revoked_at?'Revocada':'Vencida o sucursal inactiva'}</small></div>
          {drawerReady&&<div style={{flexBasis:'100%'}}>{Number(t.drawer_ready)===1?<p className="helper">Gaveta: <strong>{t.drawer_name}</strong> · {t.drawer_cashier_email}</p>:<p className="warning-box">Pendiente: asignar gaveta y responsable antes de operar.</p>}</div>}
          <div className="inline-actions" style={{flexWrap:'wrap'}}>
            {drawerReady&&<button type="button" className="ghost mini" disabled={busy} onClick={()=>startDrawer(t)}>{Number(t.drawer_ready)===1?'Gaveta y responsable':'Asignar gaveta'}</button>}
            {registryReady&&<button type="button" className="ghost mini" disabled={busy} onClick={()=>setEditing({id:t.id,label:t.label,warehouse_id:String(t.warehouse_id),kind:t.kind})}>Editar</button>}
            {registryReady&&<button type="button" className="ghost mini" disabled={busy||Number(editing?.id)===Number(t.id)||(drawerReady&&Number(t.drawer_ready)!==1)} onClick={()=>issue(null,t)}>{Number(t.is_active)===1?'Cambiar dispositivo':'Generar nuevo QR'}</button>}
            {Number(t.is_active)===1&&<button type="button" className="ghost mini" disabled={busy} onClick={()=>revokeTerminal(t.id)}>Revocar</button>}
            {registryReady&&<button type="button" className="ghost mini" disabled={busy} onClick={()=>archiveTerminal(t)}>Dar de baja</button>}
          </div>
          {drawerReady&&Number(linking?.id)===Number(t.id)&&<form className="formstack" style={{flexBasis:'100%'}} onSubmit={e=>saveDrawer(e,t)}>
            <h4>Asignar gaveta a {t.label} · #{t.id}</h4>
            <p className="helper">Sucursal: {t.warehouse_name}. No se creará otra caja.</p>
            {linking.choice==='auto'&&<p>Nombre de la nueva gaveta: <strong>{('Gaveta '+t.label).slice(0,100)}</strong></p>}
            {drawerFields(t.warehouse_id,linking,setLinking,t.id)}
            <div className="inline-actions"><button className="primary" disabled={busy||!validDrawer(linking)}>Guardar asignación</button><button type="button" className="ghost" disabled={busy} onClick={()=>setLinking(null)}>Cancelar</button></div>
          </form>}
          {Number(editing?.id)===Number(t.id)&&<form className="formstack" style={{flexBasis:'100%',border:'1px solid #dce7e3',borderRadius:8,padding:14}} onSubmit={saveEdit}>
            <h4>Editar caja #{t.id}</h4>
            <label>Nombre<input required minLength={2} maxLength={80} disabled={busy} value={editing.label} onChange={e=>setEditing(old=>({...old,label:e.target.value}))}/></label>
            <label>Sucursal<select required disabled={busy} value={editing.warehouse_id} onChange={e=>setEditing(old=>({...old,warehouse_id:e.target.value}))}>{!locations.some(w=>String(w.id)===editing.warehouse_id)&&<option value={editing.warehouse_id} disabled>{t.warehouse_name} (inactiva)</option>}{locations.map(w=><option key={w.id} value={w.id}>{w.name}</option>)}</select></label>
            <label>Modalidad<select disabled={busy} value={editing.kind} onChange={e=>setEditing(old=>({...old,kind:e.target.value}))}><option value="fixed">Caja fija · 90 días</option><option value="shift">Temporal · 12 horas</option>{permanentReady&&<option value="permanent">Permanente · hasta revocación</option>}</select></label>
            <p className="helper">Cambiar sucursal o modalidad exige un nuevo QR. Si cambias de sucursal, asigna una gaveta del nuevo local. El historial se conserva.</p>
            <div className="inline-actions"><button type="submit" className="primary" disabled={busy||editing.label.trim().length<2||!locations.some(w=>String(w.id)===editing.warehouse_id)}>Guardar cambios</button><button type="button" className="ghost" disabled={busy} onClick={()=>setEditing(null)}>Cancelar</button></div>
          </form>}
          {pair&&Number(pair.terminal_id)===Number(t.id)&&Number(editing?.id)!==Number(t.id)&&<div style={{flexBasis:'100%'}}>{renderPair(t)}</div>}
        </div>)}
        {pair&&!pair.terminal_id&&renderPair(null)}
      </section>
    </>}
  </div>;
}
