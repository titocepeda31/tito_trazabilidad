import React,{useEffect,useRef,useState} from 'react';
import {newId,pesos} from './api.js';
import {printCashReport} from './cashSessionReport.js';

const intClp=value=>{
  const text=String(value??'').trim();
  return /^\d{1,12}$/.test(text)?Number(text):NaN;
};
const clp=n=>pesos(Number(n)||0);
const denominations=[20000,10000,5000,2000,1000,500,100,50,10,5,1];
function SalesSummary({session}){
  if(!Array.isArray(session.sales_by_method))return <p className="helper">Resumen de ventas no disponible.</p>;
  const rows=session.sales_by_method;
  const total=rows.reduce((sum,p)=>sum+Number(p.total||0),0);
  const count=rows.reduce((sum,p)=>sum+Number(p.n||0),0);
  return <div style={{background:"#f0f9f5",border:"1px solid #c5e5d7",borderRadius:10,padding:14,margin:"12px 0"}}>
    <p className="eyebrow">VENTAS REGISTRADAS DEL TURNO</p>
    <h2 style={{marginBottom:4}}>{clp(total)}</h2><p className="helper">{count} ventas · Total bruto registrado, antes de devoluciones</p>
    {rows.map((p,i)=><div className="cash-breakdown" key={i}><span>{p.payment_method} ({p.n})</span><strong>{clp(p.total)}</strong></div>)}
    <p className="helper">El fondo inicial y los abonos de ventas anteriores no son ventas nuevas. El total vendido no equivale al efectivo en gaveta.</p>
  </div>;
}

/**
 * La sesión sigue al cajero; los equipos identificados siguen determinando la
 * sucursal y NO trasladan físicamente los billetes.
 */
export default function CashSessionsPanel({request,notify,isAdmin,userId,initialClose=false,onCashStatusChanged,section='turns',onSectionChange,terminalReady=true,terminalWarehouseId=null}){
  const [current,setCurrent]=useState(null);
  const [locations,setLocations]=useState([]);
  const [cashiers,setCashiers]=useState([]);
  const [adminDrawers,setAdminDrawers]=useState([]);
  const [integratedDrawers,setIntegratedDrawers]=useState(false);
  const [assignedCashier,setAssignedCashier]=useState('');
  const [history,setHistory]=useState([]);
  const [detail,setDetail]=useState(null);
  const [busy,setBusy]=useState(false);
  const [loading,setLoading]=useState(true);
  const [opening,setOpening]=useState('0');
  const [drawerId,setDrawerId]=useState('');
  const [drawerLocation,setDrawerLocation]=useState('');
  const [drawerName,setDrawerName]=useState('');
  const [drawerCode,setDrawerCode]=useState('');
  const [pieces,setPieces]=useState({});
  const [countMode,setCountMode]=useState('pieces');
  const [manualCount,setManualCount]=useState('');
  const pieceValues=denominations.map(d=>pieces[d]??'');
  const validPieces=pieceValues.every(v=>v===''||(/^\d{1,12}$/.test(String(v))&&Number.isSafeInteger(Number(v))));
  const pieceTotal=validPieces?denominations.reduce((sum,d)=>sum+d*Number(pieces[d]||0),0):NaN;
  const counted=countMode==='pieces'?(validPieces&&pieceValues.some(v=>v!=='')?String(pieceTotal):''):manualCount;
  function resetCount(){setPieces({});setManualCount('');}
  const [closingReason,setClosingReason]=useState('');
  const [withdrawal,setWithdrawal]=useState('');
  const [receiver,setReceiver]=useState('');
  const [withdrawalReason,setWithdrawalReason]=useState('');
  const [pendingAction,setPendingAction]=useState(()=>{try{return JSON.parse(sessionStorage.getItem('tito_pending_cash_action')||'null');}catch{return null;}});
  const [printing,setPrinting]=useState(false);
  const [detailMode,setDetailMode]=useState('movements');
  const detailRef=useRef(null);
  const closeRef=useRef(null);
  const scrollTarget=useRef(null);
  const initialCloseHandled=useRef(false);
  useEffect(()=>{
    if(!detail||!scrollTarget.current)return;
    const target=scrollTarget.current==='close'?(closeRef.current||detailRef.current):detailRef.current;
    scrollTarget.current=null;
    target?.scrollIntoView({block:'start',behavior:'auto'});
    target?.focus({preventScroll:true});
  },[detail,detailMode]);

  async function refresh(){
    setLoading(true);
    try{
      // El administrador puede gestionar gavetas aunque este navegador no
      // tenga autorización de terminal. Nunca asumir una sucursal operativa.
      const jobs=[terminalReady?request('/cash/current'):Promise.resolve(null),request('/cash/history')];
      if(isAdmin)jobs.push(request('/warehouses'),request('/users'),request('/cash/drawers'));
      const results=await Promise.allSettled(jobs);
      const errors=[];
      const read=(index,name)=>{
        const result=results[index];
        if(result.status==='fulfilled')return result.value;
        errors.push(name+': '+result.reason?.message);return null;
      };
      const active=read(0,'Turno actual');
      setCurrent(active);onCashStatusChanged?.(active);
      setDrawerId(old=>active?.drawers?.some(d=>String(d.id)===old)?old:String(active?.drawers?.[0]?.id||''));
      const past=read(1,'Historial');if(past)setHistory(past.sessions||[]);
      if(isAdmin){
        const warehouseResult=read(2,'Sucursales');
        const userResult=read(3,'Usuarios');
        const drawerResult=read(4,'Gavetas');
        if(warehouseResult){
          const warehouses=(warehouseResult.warehouses||[]).filter(w=>Number(w.is_active)===1&&Number(w.is_sales_location)===1);
          setLocations(warehouses);
          setDrawerLocation(v=>warehouses.some(w=>String(w.id)===v)?v:String(warehouses.find(w=>Number(w.id)===Number(terminalWarehouseId))?.id||warehouses[0]?.id||''));
        }
        if(userResult){
          const users=(userResult.users||[]).filter(u=>Number(u.is_active)===1&&['admin','cashier'].includes(u.role)&&!u.custom_role);
          setCashiers(users);setAssignedCashier(v=>users.some(u=>String(u.id)===v)?v:String(users.find(u=>Number(u.id)===Number(userId))?.id||users[0]?.id||''));
        }
        if(drawerResult){setAdminDrawers(drawerResult.drawers||[]);setIntegratedDrawers(drawerResult.terminal_drawer_ready===true);}
      }
      if(errors.length)notify('No se pudieron cargar algunos datos: '+errors.join(' · '),'error');
      if(detail?.session?.id){
        const d=await request('/cash/sessions/'+detail.session.id);
        setDetail(d);
      }
    }catch(e){notify('No se pudo consultar la caja: '+e.message,'error');}
    finally{setLoading(false);}
  }
  useEffect(()=>{void refresh();},[terminalReady,terminalWarehouseId,isAdmin,userId]);
  useEffect(()=>{
    if(!initialClose||initialCloseHandled.current||loading||!current)return;
    initialCloseHandled.current=true;
    if(current.session?.status==='open')void viewDetail(current.session.id,'close');
  },[initialClose,loading,current]);

  async function viewDetail(id,mode='movements'){
    setBusy(true);
    try{
      const next=await request('/cash/sessions/'+id);
      resetCount();setClosingReason('');setWithdrawal('');setReceiver('');setWithdrawalReason('');
      scrollTarget.current=mode;setDetailMode(mode);setDetail(next);
    }
    catch(e){notify('No se pudo abrir la rendición: '+e.message,'error');}
    finally{setBusy(false);}
  }

  function applyConfirmedClose(url,result,body){
    const match=url.match(/^\/cash\/sessions\/(\d+)\/close$/);
    if(!match)return;
    const id=Number(match[1]);
    const patch={status:'closed',closing_counted_clp:result?.counted_clp??body.counted_clp,closing_expected_clp:result?.expected_clp,closing_difference_clp:result?.difference_clp,closing_reason:body.reason};
    setCurrent(prev=>Number(prev?.session?.id)===id?{...prev,session:null}:prev);
    if(Number(current?.session?.id)===id)onCashStatusChanged?.({...current,session:null});
    setDetail(prev=>Number(prev?.session?.id)===id?{...prev,session:{...prev.session,...patch}}:prev);
    setHistory(prev=>prev.map(row=>Number(row.id)===id?{...row,...patch}:row));
  }

  async function execute(action,call){
    if(busy||pendingAction)return;
    const pending={action,body:call.body,url:call.url};
    setPendingAction(pending);sessionStorage.setItem('tito_pending_cash_action',JSON.stringify(pending));
    setBusy(true);
    try{
      const result=await request(call.url,{method:'POST',body:call.body});
      applyConfirmedClose(call.url,result,call.body);
      setPendingAction(null);sessionStorage.removeItem('tito_pending_cash_action');
      notify(action+' registrada.','success');
      resetCount();setClosingReason('');setWithdrawal('');setReceiver('');setWithdrawalReason('');
      await refresh();
    }catch(e){
      notify(action+' sin confirmar: '+e.message+'. Revisa el historial antes de volver a operar.','error');
    }finally{setBusy(false);}
  }
  async function resume(){
    if(!pendingAction||busy)return;
    setBusy(true);
    try{
      const result=await request(pendingAction.url,{method:'POST',body:pendingAction.body});
      applyConfirmedClose(pendingAction.url,result,pendingAction.body);
      notify('Operación confirmada con su mismo identificador.','success');
      setPendingAction(null);sessionStorage.removeItem('tito_pending_cash_action');await refresh();
    }catch(e){notify('El resultado sigue sin confirmarse: '+e.message,'error');}
    finally{setBusy(false);}
  }
  async function printDetail(){
    if(!detail?.session||printing)return;
    const tab=window.open('','_blank');
    setPrinting(true);
    try{await printCashReport(detail,tab);}
    catch(e){if(tab&&!tab.closed)tab.close();notify('No se pudo imprimir la rendición: '+e.message,'error');}
    finally{setPrinting(false);}
  }
  async function createDrawer(e){
    e.preventDefault();if(busy)return;
    setBusy(true);
    try{
      await request('/cash/drawers',{method:'POST',body:{warehouse_id:Number(drawerLocation),code:drawerCode.trim(),name:drawerName.trim(),cashier_id:Number(assignedCashier)}});
      setDrawerCode('');setDrawerName('');notify('Gaveta registrada.','success');await refresh();
    }catch(e){notify('No se pudo crear la gaveta: '+e.message,'error');}
    finally{setBusy(false);}
  }
  async function updateDrawer(d,body){
    if(busy)return;
    setBusy(true);
    try{await request('/cash/drawers/'+d.id+'/update',{method:'POST',body});notify('Caja actualizada.','success');await refresh();}
    catch(e){notify(e.message,'error');}finally{setBusy(false);}
  }
  async function assignDrawer(id,cashierId){
    if(busy)return;
    const cashier=cashiers.find(u=>Number(u.id)===cashierId);
    if(!cashier||!window.confirm('¿Asignar esta gaveta a '+cashier.email+'? Solo puedes hacerlo sin un turno abierto.'))return;
    setBusy(true);
    try{
      await request('/cash/drawers/'+id+'/assign',{method:'POST',body:{cashier_id:cashierId}});
      notify('Gaveta asignada al cajero.','success');await refresh();
    }catch(e){notify('No se pudo reasignar la gaveta: '+e.message,'error');}
    finally{setBusy(false);}
  }
  async function toggleRequired(){
    if(busy||!current)return;
    const required=!current.required;
    const warning=required
      ?'Al activar la exigencia, NINGÚN usuario podrá vender, cobrar fiados ni devolver efectivo sin su gaveta abierta. Verifica primero que todos los cajeros tengan una gaveta asignada y probada. ¿Activar?'
      :'¿Desactivar temporalmente la exigencia? Las operaciones sin un turno de caja ya no quedarán incluidas en la cuadratura.';
    if(!window.confirm(warning))return;
    setBusy(true);
    try{
      await request('/cash/policy',{method:'POST',body:{required}});
      notify(required?'Ahora se exige turno de caja abierto.':'Modo gradual reactivado.','success');
      await refresh();
    }catch(e){notify('No se pudo cambiar la política de caja: '+e.message,'error');}
    finally{setBusy(false);}
  }
  const showTurns=section==='turns',showDrawers=section==='drawers'&&isAdmin,showHistory=section==='history';
  const session=current?.session?.status==='open'?current.session:null;
  const activeRows=history.filter(row=>row.status==='open');
  const closedRows=history.filter(row=>row.status==='closed');
  const selected=detail?.session;
  const detailIsOpen=selected?.status==='open';
  const owner=selected&&Number(selected.cashier_id)===Number(userId);
  const canClose=detailIsOpen&&(isAdmin||owner)&&!(owner&&current&&!session);
  const canWithdraw=detailIsOpen&&isAdmin;

  return <div className="cash-management">
    <div className="section-intro"><div>
      <h2>{showDrawers?'Gavetas y responsables':showHistory?'Historial de rendiciones':'Turnos activos'}</h2>
      <p className="muted">La sesión acompaña al cajero entre terminales de la misma sucursal; la gaveta física y el dinero deben permanecer bajo su custodia.</p>
    </div><button type="button" className="ghost mini" disabled={loading||busy} onClick={refresh}>{loading?'Cargando…':'Actualizar'}</button></div>

    {current?.required?<p className="warning-box">Este negocio exige un turno abierto para registrar ventas. Si cambias de sucursal, cierra o entrega formalmente tu gaveta.</p>:<p className="helper">Modo gradual: las ventas realizadas sin un turno abierto todavía pueden registrarse, pero NO aparecerán en una rendición de caja. Antes de habilitarla, comprueba que cada empleado tenga su gaveta y que los cobros y devoluciones se registren correctamente.</p>}

    {showDrawers&&current&&<section className="panel pad">
      <h3>Política de rendición del negocio</h3>
      <p className="helper">{current.required?'Todas las ventas y cobros requieren un turno abierto.':'Actualmente las ventas sin caja abierta siguen permitidas para facilitar la transición.'}</p>
      <button className="ghost" type="button" disabled={busy} onClick={toggleRequired}>
        {current.required?'Volver temporalmente a modo gradual':'Exigir turno abierto para operar'}
      </button>
      <p className="helper">La activación no crea fondos de efectivo. Registra gavetas, asígnalas a cada usuario y abre sus turnos antes de exigir este control.</p>
    </section>}

    {pendingAction&&<div className="warning-box">
      <strong>Operación pendiente de confirmar: {pendingAction.action}</strong>
      <p>No registres otra operación equivalente. Reintenta únicamente el mismo identificador, después de revisar el historial.</p>
      <div className="inline-actions">
        <button className="ghost" type="button" disabled={busy} onClick={resume}>Reintentar la misma operación</button>
        <button className="ghost mini" type="button" disabled={busy} onClick={()=>{
          if(window.confirm('Descarta solo después de revisar los movimientos. El registro del servidor no se borra. ¿Continuar?')){
            sessionStorage.removeItem('tito_pending_cash_action');setPendingAction(null);
          }
        }}>Descartar aviso tras verificar</button>
      </div>
    </div>}

    {showTurns&&(session?<section className="panel pad">
      <p className="eyebrow">TURNO ABIERTO · SUCURSAL {session.warehouse_name}</p>
      <h3>{session.drawer_name} · {session.drawer_code}</h3>
      <SalesSummary session={session}/>
      <p className="helper">A cargo de {session.cashier_email}. Comenzó {session.opened_at} UTC. No está asociado de manera permanente a ningún computador o celular.</p>
      <div className="cash-figures">
        <div><span>Fondo inicial</span><strong>{clp(session.opening_clp)}</strong></div>
        <div><span>Ventas en efectivo</span><strong>{clp(session.cash_sales_clp)}</strong></div>
        <div><span>Abonos de fiados en efectivo</span><strong>+{clp(session.credit_received_cash_clp)}</strong></div><div><span>Anticipos en efectivo</span><strong>+{clp(session.quote_advance_cash_clp||0)}</strong></div><div><span>Reembolsos de anticipos</span><strong>−{clp(session.quote_advance_refund_cash_clp||0)}</strong></div>
        <div><span>Devoluciones de productos en efectivo</span><strong>−{clp(session.customer_refunds_cash_clp)}</strong></div>
        <div><span>Reembolsos de crédito en efectivo</span><strong>−{clp(session.credit_refunds_cash_clp)}</strong></div>
        <div><span>Retirado por recaudación</span><strong>−{clp(session.withdrawals_clp)}</strong></div>
        <div><span>Efectivo esperado</span><strong>{clp(session.current_expected_clp)}</strong></div>
      </div>
      <div className="inline-actions" style={{flexWrap:"wrap",marginTop:12}}><button className="ghost" type="button" disabled={busy} onClick={()=>viewDetail(session.id)}>Ver movimientos</button><button className="primary" type="button" disabled={busy||Boolean(pendingAction)} onClick={()=>viewDetail(session.id,"close")}>Cerrar y cuadrar caja</button></div>
      <p className="helper">Tarjetas, transferencias y fiados sin pagar no suman efectivo. Los abonos cobrados y reembolsos entregados sí ajustan el libro de dinero.</p>
    </section>:
    <section className="panel pad">
      <h3>Abrir una gaveta</h3>
      {current&&!loading&&<p className="helper"><strong>No tienes un turno abierto.</strong> Para registrar nuevas operaciones, abre un nuevo turno.</p>}
      <p className="helper">El fondo inicial debe corresponder al efectivo que recibes físicamente. Solo puedes tener un turno abierto.</p>
      <form className="formstack" onSubmit={e=>{
        e.preventDefault();
        const amount=intClp(opening);
        if(!Number.isSafeInteger(amount)){notify('Ingresa un fondo inicial válido en pesos.','error');return;}
        if(!window.confirm('¿Confirmas haber recibido '+clp(amount)+' para abrir esta gaveta?'))return;
        void execute('Apertura de caja',{url:'/cash/sessions/open',body:{request_id:newId(),drawer_id:Number(drawerId),opening_clp:amount}});
      }}>
        <label>Gaveta de este local<select value={drawerId} disabled={busy} onChange={e=>setDrawerId(e.target.value)}>
          {(current?.drawers||[]).map(d=><option key={d.id} value={d.id}>{d.name} · {d.code}</option>)}
        </select></label>
        <label>Fondo inicial (CLP)<input type="number" min="0" max="100000000000" step="1" required value={opening} onChange={e=>setOpening(e.target.value)}/></label>
        <button className="primary" disabled={busy||!drawerId||Boolean(pendingAction)}>Abrir turno de caja</button>
      </form>
      {!loading&&current&&(current.drawers||[]).length===0&&<div className="warning-box">No tienes una gaveta asignada en este local. {isAdmin?<button type="button" className="ghost mini" onClick={()=>onSectionChange?.(current.linked_drawer_id!=null?'devices':'drawers')}>Crear o asignar gaveta</button>:'Pide al administrador que te asigne una.'}</div>}
    </section>)}

    {selected&&(showTurns||showHistory)&&<section ref={detailRef} tabIndex={-1} style={{scrollMarginTop:20}} className="panel pad">
      <h3>Rendición del turno #{selected.id}</h3>
      <p className="helper">{selected.cashier_email} · {selected.drawer_name} · {selected.warehouse_name}</p>
      {canClose&&<form ref={closeRef} tabIndex={-1} style={{scrollMarginTop:20,border:"1px solid #b7dfd1",borderRadius:10,padding:16,margin:"14px 0"}} className="formstack" onSubmit={e=>{
        e.preventDefault();
        const amount=intClp(counted);
        if(!Number.isSafeInteger(amount)){notify('Ingresa un monto contado válido.','error');return;}
        if(amount!==Number(selected.current_expected_clp)&&closingReason.trim().length<5){notify('Explica el faltante o sobrante antes de cerrar.','error');return;}
        if(!window.confirm('¿Cerrar definitivamente este turno con '+clp(amount)+' contados?'))return;
        void execute('Cuadratura y cierre',{url:'/cash/sessions/'+selected.id+'/close',body:{counted_clp:amount,reason:closingReason.trim()}});
      }}>
        <h3>Arqueo y cierre definitivo</h3>
        <p className="helper">Efectivo esperado: <strong>{clp(selected.current_expected_clp)}</strong>. Ingresa el dinero contado físicamente; no incluyas tarjetas ni transferencias.</p>
        <label>Método de conteo<select value={countMode} onChange={e=>{setCountMode(e.target.value);resetCount();}}><option value="pieces">Por monedas y billetes</option><option value="manual">Ingresar total manualmente</option></select></label>
        {countMode==='pieces'?<div style={{display:"grid",gridTemplateColumns:"repeat(auto-fit,minmax(145px,1fr))",gap:10}}>
          {denominations.map(d=><label key={d} style={{border:"1px solid #dce7e3",borderRadius:8,padding:10}}>{d>=1000?'Billetes':'Monedas'} de {clp(d)}<input aria-label={'Cantidad de '+clp(d)} type="number" min="0" step="1" max="100000000000" placeholder="0" value={pieces[d]??''} onChange={e=>setPieces(old=>({...old,[d]:e.target.value}))}/><span className="helper">Subtotal: {clp(d*Number(pieces[d]||0))}</span></label>)}
          <p className="helper">Deja en blanco las denominaciones que no tienes. Si no hay efectivo, escribe 0 en al menos una cantidad.</p>
        </div>:<label>Efectivo contado físicamente (CLP)<input type="number" min="0" step="1" required value={manualCount} onChange={e=>setManualCount(e.target.value)}/></label>}
        {counted!==''&&Number.isSafeInteger(intClp(counted))&&<div role="status" style={{padding:14,borderRadius:8,background:intClp(counted)===Number(selected.current_expected_clp)?"#e5f7ed":"#fff2e4"}}>
          <p>Total contado: <strong>{clp(intClp(counted))}</strong></p>
          <strong>{intClp(counted)===Number(selected.current_expected_clp)?'Caja cuadrada':intClp(counted)<Number(selected.current_expected_clp)?'Faltante: '+clp(Number(selected.current_expected_clp)-intClp(counted)):'Sobrante: '+clp(intClp(counted)-Number(selected.current_expected_clp))}</strong>
        </div>}
        <label>Justificación (obligatoria ante diferencia)<textarea rows={2} maxLength={250} value={closingReason} onChange={e=>setClosingReason(e.target.value)}/></label>
        <button className="primary" disabled={busy||Boolean(pendingAction)||counted===''||!Number.isSafeInteger(intClp(counted))}>Cerrar y cuadrar caja</button>
      </form>}
      <details open={detailMode==="movements"} key={detailMode+selected.id}><summary style={{cursor:"pointer",fontWeight:700,padding:"10px 0"}}>Detalle de movimientos y recaudaciones</summary>
      <div className="cash-figures">
        <div><span>Fondo inicial</span><strong>{clp(selected.opening_clp)}</strong></div>
        <div><span>Ventas en efectivo</span><strong>{clp(selected.cash_sales_clp)}</strong></div>
        <div><span>Abonos de fiados en efectivo</span><strong>+{clp(selected.credit_received_cash_clp)}</strong></div><div><span>Anticipos en efectivo</span><strong>+{clp(selected.quote_advance_cash_clp||0)}</strong></div><div><span>Reembolsos de anticipos</span><strong>−{clp(selected.quote_advance_refund_cash_clp||0)}</strong></div>
        <div><span>Devoluciones de productos en efectivo</span><strong>−{clp(selected.customer_refunds_cash_clp)}</strong></div>
        <div><span>Reembolsos de crédito en efectivo</span><strong>−{clp(selected.credit_refunds_cash_clp)}</strong></div>
        <div><span>Recaudaciones</span><strong>−{clp(selected.withdrawals_clp)}</strong></div>
        <div><span>Efectivo esperado</span><strong>{clp(selected.current_expected_clp)}</strong></div>
      </div>
      <h4>Ventas registradas por medio</h4>
      {(selected.sales_by_method||[]).map((p,i)=><div className="cash-breakdown" key={i}><span>{p.payment_method} ({p.n})</span><strong>{clp(p.total)}</strong></div>)}
      <h4>Abonos recibidos de fiados por medio</h4>
      {(selected.credit_payments_by_method||[]).map((p,i)=><div className="cash-breakdown" key={'abono'+i}><span>{p.method} ({p.n})</span><strong>{clp(p.total)}</strong></div>)}
      <h4>Devoluciones de productos por medio</h4>
      {(selected.customer_refunds_by_method||[]).map((p,i)=><div className="cash-breakdown" key={'devolucion'+i}><span>{p.method} ({p.n})</span><strong>−{clp(p.total)}</strong></div>)}
      <h4>Reembolsos de crédito por medio</h4>
      {(selected.credit_refunds_by_method||[]).map((p,i)=><div className="cash-breakdown" key={'credito'+i}><span>{p.method} ({p.n})</span><strong>−{clp(p.total)}</strong></div>)}
      <p className="helper">Tarjetas y transferencias se informan, pero no cuentan como efectivo físico ni como liquidaciones bancarias acreditadas.</p>
      {!detailIsOpen&&<div className="cash-close-result">
        <strong>Turno cerrado · Efectivo contado: {clp(selected.closing_counted_clp)}</strong>
        <p>{Number(selected.closing_difference_clp)===0?'Caja cuadrada':Number(selected.closing_difference_clp)<0?'Faltante: '+clp(Math.abs(Number(selected.closing_difference_clp))):'Sobrante: '+clp(selected.closing_difference_clp)}. Este turno no se puede cerrar nuevamente.</p>
        <p>Esperado al cierre: {clp(selected.closing_expected_clp)} · Diferencia: {clp(selected.closing_difference_clp)}</p>
        {selected.closing_reason&&<p>Justificación: {selected.closing_reason}</p>}
      </div>}
      <div className="cash-movements">
        <h4>Movimientos de efectivo (últimos 200)</h4>
        {(detail.movements||[]).map(m=><div className="cash-breakdown" key={m.id}>
          <span>{m.movement_type==='cash_sale'?'Venta #'+m.source_sale_id:
            m.movement_type==='credit_payment'?'Abono de fiado #'+m.source_credit_payment_id:
            m.movement_type==='customer_refund'?'Reembolso por devolución #'+m.source_customer_return_id:
            m.movement_type==='credit_refund'?'Reembolso de crédito #'+m.source_credit_refund_id:
            m.movement_type==='quote_advance'?'Anticipo #'+m.source_quote_advance_id:
            m.movement_type==='quote_advance_refund'?'Reembolso anticipo #'+m.source_quote_advance_id:
            m.movement_type==='withdrawal'?'Retiro · '+(m.reference||''):'Ingreso'}
            <small>{m.reason} · {m.created_at} UTC</small></span>
          <strong>{Number(m.amount_delta_clp)>0?'+':''}{clp(m.amount_delta_clp)}</strong>
        </div>)}
      </div>
      {canWithdraw&&<form className="formstack" onSubmit={e=>{
        e.preventDefault();
        const amount=intClp(withdrawal);
        if(!Number.isSafeInteger(amount)||amount<=0){notify('Ingresa un retiro positivo en pesos.','error');return;}
        if(!window.confirm('¿Confirmas que '+receiver+' recibió físicamente '+clp(amount)+' desde esta gaveta?'))return;
        void execute('Recaudación parcial',{url:'/cash/sessions/'+selected.id+'/withdraw',body:{request_id:newId(),amount_clp:amount,receiver:receiver.trim(),reason:withdrawalReason.trim()}});
      }}>
        <h4>Registrar recaudación / retiro por el administrador</h4>
        <label>Monto entregado (CLP)<input type="number" min="1" required value={withdrawal} onChange={e=>setWithdrawal(e.target.value)}/></label>
        <label>Recibido por<input required maxLength={120} value={receiver} onChange={e=>setReceiver(e.target.value)}/></label>
        <label>Motivo<input required maxLength={250} value={withdrawalReason} onChange={e=>setWithdrawalReason(e.target.value)}/></label>
        <button className="ghost" disabled={busy||Boolean(pendingAction)}>Registrar entrega de dinero</button>
      </form>}
      </details>
      <button type="button" className="ghost" disabled={printing} onClick={printDetail}>Imprimir rendición · PDF 80 mm</button>
      <button type="button" className="ghost mini" onClick={()=>setDetail(null)}>Cerrar detalle</button>
    </section>}

    {showDrawers&&<section className="panel pad">
      <h3>{integratedDrawers?'Gavetas de las cajas':'Crear caja con gaveta'}</h3>
      {integratedDrawers?<div className="warning-box"><p>La gaveta se asigna desde su caja. Para crear una nueva, vincular una existente o cambiar el responsable, entra a Cajas y gavetas.</p><button type="button" className="primary" onClick={()=>onSectionChange?.('devices')}>Gestionar cajas y gavetas</button></div>:<>
      <p className="helper">Cada gaveta tiene un código único por local. Asígnala al usuario que venderá desde ese local (puede ser un administrador). Crear una gaveta no abre un turno ni cambia el efectivo.</p>
      {!terminalReady&&<p className="helper">Puedes administrar cajas sin turno abierto. Para abrir tu turno necesitas una sucursal y una gaveta asignadas.</p>}
      <form className="formstack" onSubmit={createDrawer}>
        <label>Sucursal<select value={drawerLocation} disabled={busy} onChange={e=>setDrawerLocation(e.target.value)}>{locations.map(w=><option key={w.id} value={w.id}>{w.name}</option>)}</select></label>
        <label>Cajero responsable<select value={assignedCashier} disabled={busy} onChange={e=>setAssignedCashier(e.target.value)}>{cashiers.map(u=><option key={u.id} value={u.id}>{u.email} · {u.role}</option>)}</select></label>
        <label>Nombre<input required maxLength={100} placeholder="Ej. Gaveta del mostrador 1" value={drawerName} onChange={e=>setDrawerName(e.target.value)}/></label>
        <label>Código<input required maxLength={32} pattern="[A-Za-z0-9][A-Za-z0-9_-]*" placeholder="CAJA-01" value={drawerCode} onChange={e=>setDrawerCode(e.target.value)}/></label>
        <button className="ghost" type="submit" disabled={busy||!drawerLocation||!assignedCashier}>Crear caja y asignar gaveta</button>
      </form>
      </>}
      <div className="inline-actions"><button type="button" className="ghost" onClick={()=>onSectionChange?.('turns')}>Ir a abrir mi turno</button></div>
      <h4>Gavetas existentes</h4>
      {adminDrawers.map(d=><div className="cash-history-row" key={d.id}>
        <div><strong>{d.name} · {d.code}</strong><small>{d.warehouse_name} · Responsable actual: {d.assigned_email||'Sin asignar'}</small>{integratedDrawers&&<small>{d.terminal_id?'Caja asociada: '+d.terminal_label+' · #'+d.terminal_id:'Sin caja vinculada'}</small>}</div>
        {!integratedDrawers&&<select aria-label={'Asignar gaveta '+d.name} value={d.assigned_cashier_id||''} disabled={busy||Number(d.active_sessions)>0}
          onChange={e=>assignDrawer(Number(d.id),Number(e.target.value))}>
          <option value="">Seleccionar cajero</option>
          {cashiers.map(u=><option key={u.id} value={u.id}>{u.email}</option>)}
        </select>}
        {!integratedDrawers&&<div className="inline-actions"><button type="button" className="ghost mini" disabled={busy} onClick={()=>{const name=window.prompt('Nombre de la caja',d.name);if(name?.trim()&&name.trim()!==d.name)void updateDrawer(d,{name:name.trim()});}}>Editar nombre</button><button type="button" className="ghost mini" disabled={busy||Number(d.active_sessions)>0} onClick={()=>{if(window.confirm('¿Cambiar estado de esta caja? Se conserva su historial.'))void updateDrawer(d,{is_active:Number(d.is_active)!==1});}}>{Number(d.is_active)===1?'Desactivar':'Activar'}</button></div>}
      </div>)}
      <p className="helper">Una gaveta abierta no puede reasignarse hasta cerrar su turno y rendir el dinero.</p>
    </section>}

    {(showHistory||(showTurns&&isAdmin))&&<section className="panel pad">
      <h3>{showHistory?'Turnos cerrados recientes':'Turnos abiertos recientes de la empresa'}</h3>
      {!(showHistory?closedRows:activeRows).length?<p className="helper">{loading?'Cargando…':'No hay turnos en este listado.'}</p>:<div className="cash-history">
        {(showHistory?closedRows:activeRows).map(s=><div className="cash-history-row" key={s.id}>
          <div><strong>#{s.id} · {s.drawer_name}</strong><small>{s.warehouse_name} · {s.cashier_email} · {s.status==='open'?'Abierto':'Cerrado'}</small></div>
          <div className="inline-actions"><button className="ghost mini" disabled={busy} onClick={()=>viewDetail(s.id)}>Ver</button>{s.status==='open'&&<button type="button" className="ghost mini" disabled={busy||Boolean(pendingAction)} onClick={()=>viewDetail(s.id,'close')}>Cuadrar y cerrar</button>}</div>
        </div>)}
      </div>}
    </section>}


  </div>;
}
