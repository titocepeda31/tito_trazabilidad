import './cash-workspace.css';
import React,{useEffect,useRef,useState} from 'react';
import {newId,pesos} from './api.js';
import {printCashReport} from './cashSessionReport.js';
import {drawerStatus,filterDrawerGroups,drawerFilterOptions,drawerTurnId} from './cashDrawerFilters.js';
import './cash-drawers.css';

const intClp=value=>{
  const text=String(value??'').trim();
  return /^\d{1,12}$/.test(text)?Number(text):NaN;
};
const clp=n=>pesos(Number(n)||0);
const cashDifferenceLabel=n=>Number(n)===0?'Caja cuadrada':Number(n)<0?'Faltante: '+clp(Math.abs(Number(n))):'Sobrante: '+clp(n);
const hasReconciliation=session=>session?.status==='closed'&&session.closing_expected_clp!=null&&session.closing_difference_clp!=null;
const denominations=[20000,10000,5000,2000,1000,500,100,50,10,5,1];
// Native dialog provides focus trapping, Escape handling and a top-layer surface.
function DrawerDialog({title,busy=false,onDismiss,children}){
  const ref=useRef(null);
  useEffect(()=>{
    const dialog=ref.current;
    const trigger=document.activeElement;
    if(dialog&&!dialog.open)dialog.showModal();
    return ()=>{if(dialog?.open)dialog.close();if(trigger?.isConnected)trigger.focus({preventScroll:true});};
  },[]);
  return <dialog ref={ref} className="cash-drawer-dialog" aria-labelledby="cash-drawer-dialog-title" onCancel={e=>{e.preventDefault();if(!busy)onDismiss();}}>
    <header className="drawer-dialog-header"><h3 id="cash-drawer-dialog-title">{title}</h3><button type="button" className="ghost mini" disabled={busy} onClick={onDismiss} aria-label="Cerrar ventana">Cerrar</button></header>
    <div className="drawer-dialog-content">{children}</div>
  </dialog>;
}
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
 * La sesión sigue al cajero y a su gaveta, no al dispositivo.
 * La rendición siempre representa el efectivo físico.
 */
export default function CashSessionsPanel({request,notify,isAdmin,userId,initialClose=false,onCashStatusChanged,section='turns',onSectionChange,terminalReady=true,terminalWarehouseId=null}){
  const [current,setCurrent]=useState(null);
  const [locations,setLocations]=useState([]);
  const [cashiers,setCashiers]=useState([]);
  const [adminDrawers,setAdminDrawers]=useState([]);
  const [drawerFilters,setDrawerFilters]=useState({warehouse:'',status:'',cashier:'',query:''});
  const [showCreateDrawer,setShowCreateDrawer]=useState(false);
  const [historyDrawer,setHistoryDrawer]=useState(null);
  const [integratedDrawers,setIntegratedDrawers]=useState(false);
  const [assignedCashier,setAssignedCashier]=useState('');
  const [history,setHistory]=useState([]);
  const [closureFilters,setClosureFilters]=useState({from:'',to:'',warehouse_id:'',cashier_id:''});
  const [closureCursor,setClosureCursor]=useState('');
  const [closureData,setClosureData]=useState({sessions:[],filters:{warehouses:[],cashiers:[]},next_cursor:null});
  const [closureLoading,setClosureLoading]=useState(false);
  const [closureError,setClosureError]=useState('');
  const [closureRevision,setClosureRevision]=useState(0);
  const closurePath=section==='history'&&isAdmin?'/cash/history?'+new URLSearchParams(Object.entries({...closureFilters,closed:'1',cursor:closureCursor,drawer_id:historyDrawer?.id||''}).filter(([,v])=>String(v)!=='')):null;
  function changeClosureFilter(key,value){setClosureCursor('');setClosureFilters(prev=>({...prev,[key]:value}));}
  function clearClosureFilters(){setClosureCursor('');setClosureFilters({from:'',to:'',warehouse_id:'',cashier_id:''});setHistoryDrawer(null);}
  useEffect(()=>{
    if(!closurePath)return;
    let active=true;setClosureLoading(true);setClosureError('');
    request(closurePath).then(data=>{if(!Array.isArray(data?.sessions)||!data.filters||!Array.isArray(data.filters.warehouses)||!Array.isArray(data.filters.cashiers)||!Object.prototype.hasOwnProperty.call(data,'next_cursor'))throw Error('Actualiza la API para habilitar la búsqueda histórica.');if(active)setClosureData(data);}).catch(e=>{if(active){setClosureData(prev=>({...prev,sessions:[],next_cursor:null}));setClosureError(e.message);}}).finally(()=>{if(active)setClosureLoading(false);});
    return ()=>{active=false;};
  },[closurePath,closureRevision,userId]);
  const [detail,setDetail]=useState(null);
  const [detailSection,setDetailSection]=useState(null);
  const [busy,setBusy]=useState(false);
  const [loading,setLoading]=useState(true);
  const [fixedFundReady,setFixedFundReady]=useState(false);
  const [drawerFund,setDrawerFund]=useState('');
  const [fundReason,setFundReason]=useState('');
  const [fundHistoryReady,setFundHistoryReady]=useState(false);
  const [fundHistory,setFundHistory]=useState(null);
  const [manageDrawerId,setManageDrawerId]=useState(null);
  const [fundEdit,setFundEdit]=useState(null);
  const [discrepancies,setDiscrepancies]=useState({ready:false,rows:[]});
  const [reportEdit,setReportEdit]=useState(null);
  const [resolveEdit,setResolveEdit]=useState(null);
  const [fundEditError,setFundEditError]=useState('');
  const [rectifyEdit,setRectifyEdit]=useState(null);
  const [rectifyError,setRectifyError]=useState('');
  const [fundHistoryLoading,setFundHistoryLoading]=useState(false);
  const [fundHistoryError,setFundHistoryError]=useState('');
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
  const sectionVersion=useRef(0);
  useEffect(()=>{
    sectionVersion.current++;
    setDetail(null);
    setDetailSection(null);
    setManageDrawerId(null);
    setShowCreateDrawer(false);
    setFundEdit(null);
    setRectifyEdit(null);setRectifyError('');
    setFundHistory(null);
    scrollTarget.current=null;
    if(section!=='history'){setHistoryDrawer(null);setClosureCursor('');}
  },[section]);
  useEffect(()=>{
    if(!detail||detailSection!==section||!scrollTarget.current)return;
    const target=scrollTarget.current==='close'?(closeRef.current||detailRef.current):detailRef.current;
    scrollTarget.current=null;
    target?.scrollIntoView({block:'start',behavior:'auto'});
    target?.focus({preventScroll:true});
  },[detail,detailMode,detailSection,section]);

  async function refresh(){
    setLoading(true);setClosureRevision(v=>v+1);
    try{
      // Administración independiente del turno propio del usuario.
      const jobs=[terminalReady?request('/cash/current'):Promise.resolve(null),request('/cash/history')];
      if(isAdmin)jobs.push(request('/warehouses'),request('/users'),request('/cash/drawers'));
      jobs.push(request('/cash/fund-discrepancies'));
      const results=await Promise.allSettled(jobs);
      const requestsResult=results[results.length-1];
      if(requestsResult.status==='fulfilled')setDiscrepancies(requestsResult.value);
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
        if(drawerResult){setAdminDrawers(drawerResult.drawers||[]);setIntegratedDrawers(drawerResult.terminal_drawer_ready===true);setFixedFundReady(drawerResult.fixed_fund_ready===true);setFundHistoryReady(drawerResult.fund_history_ready===true);}
      }
      if(errors.length)notify('No se pudieron cargar algunos datos: '+errors.join(' · '),'error');
      if(detail?.session?.id){
        const id=detail.session.id;
        const d=await request('/cash/sessions/'+id);
        setDetail(prev=>prev?.session?.id===id?d:prev);
      }
    }catch(e){notify('No se pudo consultar la caja: '+e.message,'error');}
    finally{setLoading(false);}
  }
  useEffect(()=>{void refresh();},[terminalReady,terminalWarehouseId,isAdmin,userId]);
  useEffect(()=>{
    let active=true;let running=false;
    const timer=setInterval(async()=>{
      if(running)return;
      running=true;
      try{const data=await request('/cash/fund-discrepancies');if(active)setDiscrepancies(data);}
      catch{}finally{running=false;}
    },20000);
    return()=>{active=false;clearInterval(timer);};
  },[request,userId,isAdmin]);
  useEffect(()=>{
    if(!initialClose||initialCloseHandled.current||loading||!current)return;
    initialCloseHandled.current=true;
    if(current.session?.status==='open')void viewDetail(current.session.id,'close');
  },[initialClose,loading,current]);

  async function viewDetail(id,mode='movements'){
    const version=sectionVersion.current;
    setBusy(true);
    try{
      const next=await request('/cash/sessions/'+id);
      if(version!==sectionVersion.current)return;
      resetCount();setClosingReason('');setWithdrawal('');setReceiver('');setWithdrawalReason('');
      scrollTarget.current=mode;setDetailSection(section);setDetailMode(mode);setDetail(next);
    }
    catch(e){notify('No se pudo abrir la rendición: '+e.message,'error');}
    finally{setBusy(false);}
  }

  function applyConfirmedClose(url,result,body){
    const match=url.match(/^\/cash\/sessions\/(\d+)\/close$/);
    if(!match)return;
    const id=Number(match[1]);
    const patch={status:'closed',closing_counted_clp:result?.counted_clp??body.counted_clp,closing_reason:body.reason};
    if(isAdmin&&result?.expected_clp!=null&&result?.difference_clp!=null){
      patch.closing_expected_clp=result.expected_clp;
      patch.closing_difference_clp=result.difference_clp;
    }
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
    if(!isAdmin||!hasReconciliation(detail?.session)||detail.session.current_expected_clp==null||printing)return;
    const tab=window.open('','_blank');
    setPrinting(true);
    try{await printCashReport(detail,tab);}
    catch(e){if(tab&&!tab.closed)tab.close();notify('No se pudo imprimir la rendición: '+e.message,'error');}
    finally{setPrinting(false);}
  }
  async function createDrawer(e){
    e.preventDefault();if(busy)return;
    const fund=intClp(drawerFund);
    if(fundReason.trim().length<5){notify('Ingresa el motivo de la configuración inicial.','error');return;}
    if(!Number.isSafeInteger(fund)||fund>100000000000){notify('Configura un fondo fijo válido en pesos, incluso si es cero.','error');return;}
    setBusy(true);
    try{
      await request('/cash/drawers',{method:'POST',body:{warehouse_id:Number(drawerLocation),code:drawerCode.trim(),name:drawerName.trim(),cashier_id:Number(assignedCashier),default_opening_clp:fund,reason:fundReason.trim()}});
      setDrawerCode('');setDrawerName('');setDrawerFund('');setFundReason('');setShowCreateDrawer(false);notify('Caja registrada con fondo fijo.','success');await refresh();
    }catch(e){notify('No se pudo crear la gaveta: '+e.message,'error');}
    finally{setBusy(false);}
  }
  function configureFund(d){
    if(busy||!fixedFundReady||!fundHistoryReady)return;
    setManageDrawerId(null);setFundEditError('');
    setFundEdit({id:d.id,name:d.terminal_label||d.name,warehouse:d.warehouse_name,previous:d.default_opening_clp==null?null:Number(d.default_opening_clp),amount:d.default_opening_clp==null?'':String(d.default_opening_clp),reason:'',open:Number(d.active_sessions)>0});
  }
  async function saveFund(e){
    e.preventDefault();if(busy||!fundEdit)return;
    const fund=intClp(fundEdit.amount),reason=fundEdit.reason.trim();
    if(!Number.isSafeInteger(fund)||fund>100000000000){setFundEditError('Ingresa un fondo válido en pesos enteros (0 permitido).');return;}
    if(fundEdit.previous===fund){setFundEditError('El monto es igual al fondo actual.');return;}
    if(reason.length<5||reason.length>250){setFundEditError('Ingresa un motivo de 5 a 250 caracteres.');return;}
    setBusy(true);setFundEditError('');
    try{
      await request('/cash/drawers/'+fundEdit.id+'/opening-fund',{method:'POST',body:{default_opening_clp:fund,expected_previous_clp:fundEdit.previous,reason}});
      setFundEdit(null);notify('Fondo fijo actualizado y cambio registrado.','success');await refresh();
    }catch(e){setFundEditError(e.message);await refresh();}finally{setBusy(false);}
  }
  async function viewFundHistory(d,before=null){
    if(busy||!fundHistoryReady||fundHistoryLoading)return;
    setManageDrawerId(null);
    if(!before)setFundHistory({drawer:{id:d.id,name:d.terminal_label||d.name,default_opening_clp:d.default_opening_clp},changes:[],next_before_id:null});
    setFundHistoryLoading(true);setFundHistoryError('');
    try{
      const result=await request('/cash/drawers/'+d.id+'/fund-history'+(before?'?before_id='+encodeURIComponent(before):''));
      setFundHistory(old=>({...result,drawer:{...result.drawer,name:old?.drawer?.name||result.drawer.name},changes:before&&Number(old?.drawer?.id)===Number(d.id)?[...old.changes,...result.changes]:result.changes}));
    }catch(e){setFundHistoryError('No se pudo consultar el historial: '+e.message);}
    finally{setFundHistoryLoading(false);}
  }
  async function updateDrawer(d,body){
    if(busy)return;
    setBusy(true);
    try{await request('/cash/drawers/'+d.id+'/update',{method:'POST',body});setManageDrawerId(null);notify('Caja actualizada.','success');await refresh();}
    catch(e){notify(e.message,'error');}finally{setBusy(false);}
  }
  async function assignDrawer(id,cashierId){
    if(busy)return;
    const cashier=cashiers.find(u=>Number(u.id)===cashierId);
    if(!cashier||!window.confirm('¿Asignar esta gaveta a '+cashier.email+'? Solo puedes hacerlo sin un turno abierto.'))return;
    setBusy(true);
    try{
      await request('/cash/drawers/'+id+'/assign',{method:'POST',body:{cashier_id:cashierId}});
      setManageDrawerId(null);notify('Responsable permanente actualizado.','success');await refresh();
    }catch(e){notify('No se pudo reasignar la gaveta: '+e.message,'error');}
    finally{setBusy(false);}
  }
  const showTurns=section==='turns',showDrawers=section==='drawers'&&isAdmin,showHistory=section==='history';
  const session=current?.session?.status==='open'?current.session:null;
  const activeRows=history.filter(row=>row.status==='open');
  const closedRows=(isAdmin?closureData.sessions:history).filter(row=>row.status==='closed'&&(!historyDrawer||Number(row.drawer_id)===Number(historyDrawer.id)));
  const drawerOptions=drawerFilterOptions(adminDrawers);
  const drawerGroups=filterDrawerGroups(adminDrawers,drawerFilters);
  const filteredCount=drawerGroups.reduce((n,g)=>n+g.drawers.length,0);
  const pendingDrawers=adminDrawers.filter(d=>Number(d.active_sessions)>0).length;
  const selectedDrawer=(current?.drawers||[]).find(d=>String(d.id)===String(drawerId));
  const authorizedFund=selectedDrawer?.default_opening_clp;
  const canOpenFixed=current?.fixed_fund_ready===true&&authorizedFund!=null&&Number(selectedDrawer?.opening_fund_set_by)>0&&Boolean(selectedDrawer?.opening_fund_set_at)&&Number.isSafeInteger(Number(authorizedFund))&&Number(authorizedFund)>=0&&Number(authorizedFund)<=100000000000;
  const pendingDiscrepancy=(discrepancies.rows||[]).find(d=>d.status==='pending'&&String(d.drawer_id)===String(drawerId));
  const managed=adminDrawers.find(d=>String(d.id)===String(manageDrawerId));
  const selected=detailSection===section?detail?.session:null;
  const showingDetail=Boolean(selected);
  const detailIsOpen=selected?.status==='open';
  const owner=selected&&Number(selected.cashier_id)===Number(userId);
  const canClose=detailIsOpen&&(isAdmin||owner);
  const canWithdraw=detailIsOpen&&isAdmin;
  const canViewReconciliation=isAdmin&&hasReconciliation(selected);
  const canViewReport=canViewReconciliation&&selected.current_expected_clp!=null;

  return <div className="cash-management">
    {!showingDetail&&<div className="drawer-list-head">
      <p className="helper">{showDrawers?'Administra las cajas y sus responsables.':showHistory?'Consulta turnos cerrados y sus rendiciones.':'Para vender o cobrar necesitas un turno abierto de tu sucursal.'}</p>
      <button type="button" className="ghost mini" disabled={loading||busy} onClick={refresh}>{loading?'Cargando…':'Actualizar'}</button>
    </div>}

    {(discrepancies.rows||[]).length>0&&<section className="panel pad">
      <h3>{isAdmin?'Regularización de fondos':'Mis solicitudes de regularización'}</h3>
      {(discrepancies.rows||[]).map(row=><div key={row.id} className={row.status==='pending'?'warning-box':'drawer-current-fund'}>
        <strong>{row.status==='pending'?'Pendiente':'Resuelta'} · {row.drawer_name} · #{row.id}</strong>
        <p>{isAdmin?row.reporter_email+' · ':''}{row.created_at} UTC</p>
        <p>Autorizado: {clp(row.authorized_clp)} · Recibido: {clp(row.received_clp)} · {cashDifferenceLabel(Number(row.received_clp)-Number(row.authorized_clp))}</p>
        <p>Motivo: {row.reason}</p>
        {row.status==='resolved'?<p>Resolución: {row.resolution_note} · Fondo confirmado: {clp(row.resolved_fund_clp)} · {row.resolved_at} UTC</p>:
          isAdmin?<button type="button" className="primary mini" disabled={busy||Boolean(pendingAction)||row.current_fund_clp==null} onClick={()=>setResolveEdit({...row,note:'',confirmed:false})}>Revisar y resolver</button>:<p>Espera la regularización del administrador antes de abrir la caja.</p>}
      </div>)}
    </section>}
    {reportEdit&&<DrawerDialog title="Informar diferencia de fondo" busy={busy} onDismiss={()=>setReportEdit(null)}>
      <p>Gaveta: {reportEdit.name} · Fondo autorizado: <strong>{clp(reportEdit.default_opening_clp)}</strong></p>
      <form className="formstack" onSubmit={e=>{
        e.preventDefault();
        const amount=intClp(reportEdit.received);
        if(!Number.isSafeInteger(amount)||amount>100000000000||amount===Number(reportEdit.default_opening_clp)||reportEdit.reason.trim().length<5)return;
        const body={request_id:newId(),drawer_id:Number(reportEdit.id),expected_fund_clp:Number(reportEdit.default_opening_clp),expected_fund_set_at:reportEdit.opening_fund_set_at,received_clp:amount,reason:reportEdit.reason.trim()};
        setReportEdit(null);void execute('Solicitud de regularización',{url:'/cash/fund-discrepancies',body});
      }}>
        <label>¿Cuánto efectivo recibiste?<input required type="text" inputMode="numeric" pattern="[0-9]{1,12}" value={reportEdit.received} onChange={e=>setReportEdit(old=>({...old,received:e.target.value}))}/></label>
        {Number.isSafeInteger(intClp(reportEdit.received))&&<p>Recibido: {clp(intClp(reportEdit.received))} · {cashDifferenceLabel(intClp(reportEdit.received)-Number(reportEdit.default_opening_clp))}</p>}
        <label>Motivo (obligatorio)<textarea required minLength={5} maxLength={250} value={reportEdit.reason} onChange={e=>setReportEdit(old=>({...old,reason:e.target.value}))}/></label>
        <p className="helper">La solicitud no cambia el fondo ni abre la caja.</p>
        <button className="primary" disabled={busy||Boolean(pendingAction)||!Number.isSafeInteger(intClp(reportEdit.received))||intClp(reportEdit.received)>100000000000||intClp(reportEdit.received)===Number(reportEdit.default_opening_clp)||reportEdit.reason.trim().length<5}>Enviar al administrador</button>
      </form>
    </DrawerDialog>}
    {resolveEdit&&<DrawerDialog title="Regularizar diferencia de fondo" busy={busy} onDismiss={()=>setResolveEdit(null)}>
      <p>{resolveEdit.drawer_name} · Recibido inicialmente: <strong>{clp(resolveEdit.received_clp)}</strong></p>
      <p>Fondo autorizado vigente: <strong>{clp(resolveEdit.current_fund_clp)}</strong></p>
      <p className="helper">Regulariza físicamente la entrega o, si corresponde, cambia el fondo desde Gestionar caja. Actualiza y revisa nuevamente antes de resolver. Esta acción no modifica el fondo.</p>
      <form className="formstack" onSubmit={e=>{
        e.preventDefault();
        if(!resolveEdit.confirmed||resolveEdit.note.trim().length<5)return;
        const body={expected_current_clp:Number(resolveEdit.current_fund_clp),expected_current_set_at:resolveEdit.current_fund_set_at,confirmed_regularization:true,reason:resolveEdit.note.trim()};
        setResolveEdit(null);void execute('Regularización de fondo',{url:'/cash/fund-discrepancies/'+resolveEdit.id+'/resolve',body});
      }}>
        <label>Motivo de resolución (obligatorio)<textarea required minLength={5} maxLength={250} value={resolveEdit.note} onChange={e=>setResolveEdit(old=>({...old,note:e.target.value}))}/></label>
        <label className="inline-actions"><input type="checkbox" checked={resolveEdit.confirmed} onChange={e=>setResolveEdit(old=>({...old,confirmed:e.target.checked}))}/>Confirmo que el efectivo entregado coincide con el fondo autorizado vigente.</label>
        <button className="primary" disabled={busy||Boolean(pendingAction)||!resolveEdit.confirmed||resolveEdit.note.trim().length<5}>Marcar como resuelta</button>
      </form>
    </DrawerDialog>}
    {rectifyEdit&&isAdmin&&<DrawerDialog title="Rectificar cierre de caja" busy={busy} onDismiss={()=>{setRectifyEdit(null);setRectifyError('');}}>
      <form className="formstack" onSubmit={e=>{
        e.preventDefault();if(busy||pendingAction)return;
        const amount=intClp(rectifyEdit.amount),reason=rectifyEdit.reason.trim();
        if(!Number.isSafeInteger(amount)||amount>100000000000||amount===rectifyEdit.previous){setRectifyError('Ingresa un conteo distinto del vigente, en pesos enteros.');return;}
        if(reason.length<5||reason.length>250||!rectifyEdit.confirmed){setRectifyError('Indica el motivo y confirma el recuento físico.');return;}
        const call={url:'/cash/sessions/'+rectifyEdit.id+'/rectify',body:{request_id:newId(),expected_rectification_id:rectifyEdit.revision,counted_clp:amount,reason,confirmed_recount:true}};
        setRectifyEdit(null);setRectifyError('');void execute('Rectificación de cierre',call);
      }}>
        <p className="helper">Turno #{rectifyEdit.id} · Esperado al cierre: {clp(rectifyEdit.expected)} · Contado vigente: {clp(rectifyEdit.previous)}. Se conserva el cierre original; no se registra un movimiento de dinero.</p>
        <label>Efectivo recontado (CLP)<input type="number" min="0" max="100000000000" step="1" required value={rectifyEdit.amount} onChange={e=>setRectifyEdit(v=>({...v,amount:e.target.value}))}/></label>
        {Number.isSafeInteger(intClp(rectifyEdit.amount))&&intClp(rectifyEdit.amount)<=100000000000&&<p role="status">{cashDifferenceLabel(intClp(rectifyEdit.amount)-rectifyEdit.expected)}</p>}
        <label>Motivo de la rectificación<textarea required minLength={5} maxLength={250} rows={3} value={rectifyEdit.reason} onChange={e=>setRectifyEdit(v=>({...v,reason:e.target.value}))}/></label>
        <label className="cash-rectify-confirm"><input type="checkbox" checked={rectifyEdit.confirmed} onChange={e=>setRectifyEdit(v=>({...v,confirmed:e.target.checked}))}/>Confirmo el recuento físico del cierre, no un ingreso o retiro posterior.</label>
        {rectifyError&&<p role="alert">{rectifyError}</p>}
        <button className="primary" disabled={busy||Boolean(pendingAction)||!rectifyEdit.confirmed||rectifyEdit.reason.trim().length<5||!Number.isSafeInteger(intClp(rectifyEdit.amount))||intClp(rectifyEdit.amount)===rectifyEdit.previous||intClp(rectifyEdit.amount)>100000000000}>Registrar rectificación</button>
      </form>
    </DrawerDialog>}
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

    {showTurns&&!showingDetail&&(session?<section className="panel pad">
      <p className="eyebrow">TURNO ABIERTO · SUCURSAL {session.warehouse_name}</p>
      <h3>{session.drawer_name} · {session.drawer_code}</h3>
      <p className="helper">Turno activo. El resultado del arqueo se registra al confirmar el cierre.</p>
      {session.opening_authorized_by&&<p className="helper">Fondo autorizado por {session.opening_authorized_email||('Usuario #'+session.opening_authorized_by)} · {session.opening_authorized_at} UTC.</p>}
      <p className="helper">A cargo de {session.cashier_email}. Comenzó {session.opened_at} UTC. No está asociado de manera permanente a ningún computador o celular.</p>
      <div className="inline-actions" style={{flexWrap:"wrap",marginTop:12}}><button className="ghost" type="button" disabled={busy} onClick={()=>viewDetail(session.id)}>Ver turno</button><button className="primary" type="button" disabled={busy||Boolean(pendingAction)} onClick={()=>viewDetail(session.id,"close")}>Cerrar y cuadrar caja</button></div>
      <p className="helper">Tarjetas, transferencias y fiados sin pagar no suman efectivo. Los abonos cobrados y reembolsos entregados sí ajustan el libro de dinero.</p>
    </section>:
    <section className="panel pad">
      <h3>Abrir una gaveta</h3>
      {current&&!loading&&<p className="helper"><strong>No tienes un turno abierto.</strong> Para registrar nuevas operaciones, abre un nuevo turno.</p>}
      <p className="helper">El fondo fijo lo configura el administrador. Cuenta el efectivo recibido antes de confirmar la apertura. Solo puedes tener un turno abierto.</p>
      <form className="formstack" onSubmit={e=>{
        e.preventDefault();
        if(pendingDiscrepancy){notify('Hay una solicitud de regularización pendiente.','error');return;}
        if(!canOpenFixed){notify('El administrador debe configurar el fondo fijo de esta caja.','error');return;}
        const amount=Number(authorizedFund);
        if(!window.confirm('¿Confirmas haber contado y recibido físicamente '+clp(amount)+'? Si no coincide, cancela y avisa al administrador.'))return;
        void execute('Apertura de caja',{url:'/cash/sessions/open',body:{request_id:newId(),drawer_id:Number(drawerId),opening_clp:amount,confirmed_receipt:true}});
      }}>
        <label>Gaveta de este local<select value={drawerId} disabled={busy} onChange={e=>setDrawerId(e.target.value)}>
          {(current?.drawers||[]).map(d=><option key={d.id} value={d.id}>{d.name} · {d.code}</option>)}
        </select></label>
        <div className="drawer-pending"><span className="helper">Fondo inicial autorizado</span><h3>{canOpenFixed?clp(authorizedFund):'Sin configurar'}</h3><p className="helper">{canOpenFixed?'Este monto no puede ser modificado por el vendedor.':'Solicita al administrador que configure el fondo fijo antes de abrir.'}</p></div>
        <button className="primary" disabled={busy||!drawerId||!canOpenFixed||Boolean(pendingAction)||Boolean(pendingDiscrepancy)}>Confirmar recepción y abrir caja</button>
        {canOpenFixed&&<button className="ghost" type="button" disabled={busy||Boolean(pendingAction)||Boolean(pendingDiscrepancy)||!discrepancies.ready} onClick={()=>setReportEdit({...selectedDrawer,received:'',reason:''})}>El efectivo recibido no coincide</button>}
        {canOpenFixed&&!discrepancies.ready&&<p className="helper">El aviso automático no está disponible. Si el fondo no coincide, no abras la caja y contacta al administrador.</p>}
      </form>
      {!loading&&current&&(current.drawers||[]).length===0&&<div className="warning-box">No tienes una gaveta asignada en este local. {isAdmin?<button type="button" className="ghost mini" onClick={()=>onSectionChange?.(current.linked_drawer_id!=null?'devices':'drawers')}>Crear o asignar gaveta</button>:'Pide al administrador que te asigne una.'}</div>}
    </section>)}

    {showingDetail&&(showTurns||showHistory||showDrawers)&&<section ref={detailRef} tabIndex={-1} style={{scrollMarginTop:20}} className="panel pad">
      <div className="drawer-list-head"><h3>Rendición del turno #{selected.id}</h3><button type="button" className="ghost" disabled={busy} onClick={()=>setDetail(null)}>Volver al listado</button></div>
      <p className="helper">{selected.cashier_email} · {selected.drawer_name} · {selected.warehouse_name}</p>
      {selected.opening_authorized_by?<p className="helper">Fondo inicial de {clp(selected.opening_clp)} autorizado por {selected.opening_authorized_email||('Usuario #'+selected.opening_authorized_by)} el {selected.opening_authorized_at} UTC y confirmado por el cajero al abrir.</p>:<p className="helper">Turno histórico sin autorización de fondo fijo registrada.</p>}
      {canClose&&<form ref={closeRef} tabIndex={-1} style={{scrollMarginTop:20,border:"1px solid #b7dfd1",borderRadius:10,padding:16,margin:"14px 0"}} className="formstack cash-close-form" onSubmit={e=>{
        e.preventDefault();
        const amount=intClp(counted);
        if(!Number.isSafeInteger(amount)){notify('Ingresa un monto contado válido.','error');return;}
        if(!window.confirm('¿Cerrar definitivamente este turno con '+clp(amount)+' contados?'))return;
        void execute('Cuadratura y cierre',{url:'/cash/sessions/'+selected.id+'/close',body:{counted_clp:amount,reason:closingReason.trim()}});
      }}>
        <h3>Arqueo y cierre definitivo</h3>
        <p className="helper">Cierre ciego: ingresa el dinero contado físicamente, sin incluir tarjetas ni transferencias.</p>
        <label>Método de conteo<select value={countMode} onChange={e=>{setCountMode(e.target.value);resetCount();}}><option value="pieces">Por monedas y billetes</option><option value="manual">Ingresar total manualmente</option></select></label>
        {countMode==='pieces'?<div className="cash-count-groups">
          {[['Billetes',denominations.filter(d=>d>=1000)],['Monedas',denominations.filter(d=>d<1000)]].map(([title,values])=><fieldset className="cash-count-group" key={title}><legend>{title}</legend><div className="cash-count-row cash-count-heading"><span>Valor</span><span>Cantidad</span><span>Subtotal</span></div>{values.map(d=><label className="cash-count-row" key={d}><span>{clp(d)}</span><input aria-label={'Cantidad de '+clp(d)} type="number" min="0" step="1" max="100000000000" placeholder="0" value={pieces[d]??''} onChange={e=>setPieces(old=>({...old,[d]:e.target.value}))}/><strong>{clp(d*Number(pieces[d]||0))}</strong></label>)}</fieldset>)}
          <p className="helper cash-count-hint">Deja en blanco las denominaciones que no tienes. Si no hay efectivo, escribe 0 en al menos una cantidad.</p>
        </div>:<label>Efectivo contado físicamente (CLP)<input type="number" min="0" step="1" required value={manualCount} onChange={e=>setManualCount(e.target.value)}/></label>}
        {counted!==''&&Number.isSafeInteger(intClp(counted))&&<div role="status" className="cash-count-total"><span>Total efectivo contado</span><strong>{clp(intClp(counted))}</strong></div>}
        <label>Observaciones del cierre (opcional)<textarea rows={2} maxLength={250} value={closingReason} onChange={e=>setClosingReason(e.target.value)}/></label>
        <button className="primary" disabled={busy||Boolean(pendingAction)||counted===''||!Number.isSafeInteger(intClp(counted))}>Cerrar y cuadrar caja</button>
      </form>}
      {!detailIsOpen&&<div className="cash-close-result" role="status">
        <strong>Turno cerrado · Efectivo contado: {clp(selected.closing_counted_clp)}</strong>
        {canViewReconciliation&&<>
          <h3>{cashDifferenceLabel(selected.closing_difference_clp)}</h3>
          <p>Esperado al cierre: {clp(selected.closing_expected_clp)} · Diferencia: {clp(selected.closing_difference_clp)}</p>
        </>}
        {isAdmin&&!canViewReconciliation&&<p>Actualiza el detalle para consultar el resultado de la cuadratura.</p>}
        <p>Este turno no se puede cerrar nuevamente.</p>
        {selected.closing_reason&&<p>Observaciones: {selected.closing_reason}</p>}
      </div>}
      {!detailIsOpen&&canViewReconciliation&&<div className="drawer-current-fund">
        <h4>Rectificación del cierre</h4>
        {detail?.rectification_ready===true?<button type="button" className="ghost" disabled={busy||Boolean(pendingAction)} onClick={()=>{setRectifyError('');setRectifyEdit({id:selected.id,revision:Number(selected.rectification_id||0),previous:Number(selected.closing_counted_clp),expected:Number(selected.closing_expected_clp),amount:'',reason:'',confirmed:false});}}>Rectificar cierre</button>:<p className="helper">Rectificación no disponible hasta instalar SQL116.</p>}
        {Number(selected.rectification_id)>0&&<>
          <p><strong>Cierre original:</strong> {clp(selected.original_closing_counted_clp)} · {cashDifferenceLabel(selected.original_closing_difference_clp)}</p>
          <p><strong>Conteo rectificado:</strong> {clp(selected.closing_counted_clp)} · {cashDifferenceLabel(selected.closing_difference_clp)}</p>
          <details><summary>Historial de rectificaciones (últimas 100)</summary>{(detail.rectifications||[]).map(row=><div className="cash-breakdown" key={row.id}>
            <div><strong>{row.actor_email||('Usuario #'+row.created_by)}</strong><p>{row.created_at} UTC · {row.reason}</p><p>{clp(row.previous_counted_clp)} → {clp(row.new_counted_clp)}</p></div>
            <strong>{cashDifferenceLabel(Number(row.new_counted_clp)-Number(row.expected_clp))}</strong>
          </div>)}</details>
        </>}
      </div>}
      {canViewReport&&<details open={detailMode==="movements"} key={detailMode+selected.id}><summary style={{cursor:"pointer",fontWeight:700,padding:"10px 0"}}>Detalle de movimientos y recaudaciones</summary>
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
      <div className="cash-movements">
        <h4>Movimientos de efectivo (últimos 200)</h4>
        {(detail.movements||[]).map(m=><div className="cash-breakdown" key={m.id}>
          <span>{m.movement_type==='cash_sale'?'Venta #'+m.source_sale_id:
            m.movement_type==='credit_payment'?'Abono de fiado #'+m.source_credit_payment_id+(m.credit_sale_id?' · Venta #'+m.credit_sale_id:''):
            m.movement_type==='customer_refund'?'Reembolso por devolución #'+m.source_customer_return_id:
            m.movement_type==='credit_refund'?'Reembolso de crédito #'+m.source_credit_refund_id:
            m.movement_type==='quote_advance'?'Anticipo #'+m.source_quote_advance_id:
            m.movement_type==='quote_advance_refund'?'Reembolso anticipo #'+m.source_quote_advance_id:
            m.movement_type==='withdrawal'?'Retiro · '+(m.reference||''):'Ingreso'}
            <small>{m.reason} · {m.created_at} UTC{m.actor_email?' · '+m.actor_email:''}</small></span>
          <strong>{Number(m.amount_delta_clp)>0?'+':''}{clp(m.amount_delta_clp)}</strong>
        </div>)}
      </div>
      </details>}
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
      {canViewReport&&<button type="button" className="ghost" disabled={printing} onClick={printDetail}>Imprimir rendición · PDF 80 mm</button>}
 
    </section>}

    {showDrawers&&!showingDetail&&<section className="panel pad">
      <div className="drawer-list-head"><div><h3>Cajas por bodega</h3><p className="helper">{adminDrawers.length} cajas · {pendingDrawers} con turno pendiente de rendición</p></div><button type="button" className="primary" aria-expanded={showCreateDrawer} disabled={busy||integratedDrawers||!fixedFundReady||!fundHistoryReady} onClick={()=>setShowCreateDrawer(v=>!v)}>{showCreateDrawer?'Cerrar formulario':'+ Nueva caja'}</button></div>
      {showCreateDrawer&&<DrawerDialog title="Nueva caja con gaveta" busy={busy} onDismiss={()=>setShowCreateDrawer(false)}>
      {integratedDrawers?<div className="warning-box"><p>La gaveta se asigna desde su caja. Para crear una nueva, vincular una existente o cambiar el responsable, entra a Cajas y gavetas.</p><button type="button" className="primary" onClick={()=>onSectionChange?.('devices')}>Gestionar cajas y gavetas</button></div>:<>
      <p className="helper">Cada gaveta tiene un código único por local. Asígnala al usuario que venderá desde ese local (puede ser un administrador). Crear una gaveta no abre un turno ni cambia el efectivo.</p>
      {!terminalReady&&<p className="helper">Puedes administrar cajas sin turno abierto. Para abrir tu turno necesitas una sucursal y una gaveta asignadas.</p>}
      <form className="formstack" onSubmit={createDrawer}>
        <label>Sucursal<select value={drawerLocation} disabled={busy} onChange={e=>setDrawerLocation(e.target.value)}>{locations.map(w=><option key={w.id} value={w.id}>{w.name}</option>)}</select></label>
        <label>Cajero responsable<select value={assignedCashier} disabled={busy} onChange={e=>setAssignedCashier(e.target.value)}>{cashiers.map(u=><option key={u.id} value={u.id}>{u.email} · {u.role}</option>)}</select></label>
        <label>Nombre<input required maxLength={100} placeholder="Ej. Gaveta del mostrador 1" value={drawerName} onChange={e=>setDrawerName(e.target.value)}/></label>
        <label>Código<input required maxLength={32} pattern="[A-Za-z0-9][A-Za-z0-9_-]*" placeholder="CAJA-01" value={drawerCode} onChange={e=>setDrawerCode(e.target.value)}/></label>
        <label>Fondo fijo inicial (CLP)<input required type="number" min="0" max="100000000000" step="1" placeholder="Ej. 50000" value={drawerFund} onChange={e=>setDrawerFund(e.target.value)}/></label>
        <label>Motivo de configuración inicial<textarea required minLength={5} maxLength={250} rows={2} value={fundReason} onChange={e=>setFundReason(e.target.value)}/></label>
        <button className="ghost" type="submit" disabled={busy||!drawerLocation||!assignedCashier||!fixedFundReady||!fundHistoryReady}>Crear caja y asignar gaveta</button>
      </form>
      </>}
      </DrawerDialog>}
      {integratedDrawers&&<p className="warning-box">Actualiza la API para administrar las cajas sin registro de dispositivos.</p>}
      {!fixedFundReady&&!loading&&<p className="warning-box">Configuración de fondos no disponible. Comprueba la actualización de la API y SQL 084. Las rendiciones existentes se conservan.</p>}
      {fixedFundReady&&!fundHistoryReady&&!loading&&<p className="warning-box">Falta instalar SQL 085 o actualizar la API. Los fondos existentes siguen disponibles; no se permiten cambios sin auditoría.</p>}
      {fundHistory&&<DrawerDialog title={'Historial de fondos · '+fundHistory.drawer.name} busy={fundHistoryLoading} onDismiss={()=>setFundHistory(null)}>
        <div className="drawer-current-fund"><span className="helper">Fondo fijo actual</span><strong>{fundHistory.drawer.default_opening_clp==null?'Sin configurar':clp(fundHistory.drawer.default_opening_clp)}</strong></div>
        <p className="helper">Cambios registrados desde la instalación de la auditoría.</p>
        {fundHistoryLoading&&<p role="status" className="drawer-loading">Consultando historial de fondos…</p>}
        {fundHistoryError&&<div role="alert" className="warning-box">{fundHistoryError}<button type="button" className="ghost mini" disabled={fundHistoryLoading} onClick={()=>viewFundHistory(fundHistory.drawer)}>Reintentar</button></div>}
        {!fundHistoryLoading&&!fundHistoryError&&!fundHistory.changes.length&&<p className="helper">Todavía no hay modificaciones auditadas.</p>}
        {fundHistory.changes.map(h=><article key={h.id} className="drawer-history-entry"><strong>{h.previous_clp==null?'Sin configurar':clp(h.previous_clp)} → {clp(h.new_clp)}</strong><small>{h.changed_at} UTC · {h.actor_email||('Usuario #'+h.changed_by)}</small><p><b>Motivo:</b> {h.reason}</p></article>)}
        {fundHistory.next_before_id&&<button type="button" className="ghost" disabled={fundHistoryLoading} onClick={()=>viewFundHistory(fundHistory.drawer,fundHistory.next_before_id)}>Ver cambios anteriores</button>}
      </DrawerDialog>}
      {fundEdit&&<DrawerDialog title={(fundEdit.previous==null?'Configurar fondo · ':'Cambiar fondo · ')+fundEdit.name} busy={busy} onDismiss={()=>setFundEdit(null)}>
        <p className="helper">{fundEdit.warehouse} · El nuevo monto se aplica a las próximas aperturas.</p>
        <div className="drawer-current-fund"><span className="helper">Fondo actual</span><strong>{fundEdit.previous==null?'Sin configurar':clp(fundEdit.previous)}</strong></div>
        {fundEdit.open&&<p className="warning-box">Hay un turno abierto. Su fondo inicial y su rendición no cambiarán.</p>}
        <form className="formstack" onSubmit={saveFund}>
          <label>Nuevo fondo (CLP)<input required type="number" min="0" max="100000000000" step="1" value={fundEdit.amount} onChange={e=>setFundEdit(f=>({...f,amount:e.target.value}))} disabled={busy}/></label>
          <label>Motivo del cambio<textarea required minLength={5} maxLength={250} rows={3} value={fundEdit.reason} onChange={e=>setFundEdit(f=>({...f,reason:e.target.value}))} disabled={busy}/></label>
          {fundEditError&&<p role="alert" className="warning-box">{fundEditError}</p>}
          <div className="inline-actions"><button className="primary" disabled={busy}>{busy?'Guardando…':'Guardar fondo'}</button><button type="button" className="ghost" disabled={busy} onClick={()=>setFundEdit(null)}>Cancelar</button></div>
        </form>
      </DrawerDialog>}
      {managed&&<DrawerDialog title={'Gestionar caja · '+(managed.terminal_label||managed.name)} busy={busy} onDismiss={()=>setManageDrawerId(null)}>
        <p className="helper">{managed.warehouse_name} · {managed.code}</p>
        <div className="drawer-current-fund"><span className="helper">Fondo fijo</span><strong>{managed.default_opening_clp==null?'Sin configurar':clp(managed.default_opening_clp)}</strong></div>
        {Number(managed.active_sessions)>0&&<p className="warning-box">Turno abierto: puedes cambiar el fondo para próximas aperturas, pero no reasignar ni desactivar la caja hasta rendir.</p>}
        <div className="formstack">
          <button type="button" className="ghost" disabled={busy||integratedDrawers||!fixedFundReady||!fundHistoryReady} onClick={()=>configureFund(managed)}>{managed.default_opening_clp==null?'Configurar fondo':'Cambiar fondo'}</button>
          <button type="button" className="ghost" disabled={busy||!fundHistoryReady} onClick={()=>viewFundHistory(managed)}>Historial de fondos</button>
          <button type="button" className="ghost" disabled={busy} onClick={()=>{setClosureCursor('');setClosureFilters({from:'',to:'',warehouse_id:'',cashier_id:''});setHistoryDrawer({id:managed.id,name:managed.terminal_label||managed.name});setManageDrawerId(null);setDetail(null);onSectionChange?.('history');}}>Historial de rendiciones</button>
          {!integratedDrawers&&<>
            <label>Responsable permanente<select aria-label="Cambiar responsable permanente" value={managed.assigned_cashier_id||''} disabled={busy||Number(managed.active_sessions)>0} onChange={e=>assignDrawer(Number(managed.id),Number(e.target.value))}>
              <option value="" disabled>Seleccionar cajero</option>
              {managed.assigned_cashier_id&&!cashiers.some(u=>Number(u.id)===Number(managed.assigned_cashier_id))&&<option value={managed.assigned_cashier_id} disabled>{managed.assigned_email||'Responsable no disponible'}</option>}
              {cashiers.map(u=><option key={u.id} value={u.id}>{u.email}</option>)}
            </select></label>
            <button type="button" className="ghost" disabled={busy} onClick={()=>{const title=managed.terminal_label||managed.name;const name=window.prompt('Nombre de la caja',title);if(name?.trim()&&name.trim()!==title)void updateDrawer(managed,{name:name.trim()});}}>Editar nombre</button>
            <button type="button" className="ghost" disabled={busy||Number(managed.active_sessions)>0} onClick={()=>{const active=Number(managed.is_active)===1;if(window.confirm(active?'¿Desactivar esta caja? Se conserva su historial.':'¿Reactivar esta caja?'))void updateDrawer(managed,{is_active:!active});}}>{Number(managed.is_active)===1?'Desactivar caja':'Reactivar caja'}</button>
          </>}
        </div>
      </DrawerDialog>}
      <div className="drawer-filter-grid">
        <label>Buscar<input type="search" placeholder="Nombre, código o responsable" value={drawerFilters.query} onChange={e=>setDrawerFilters(f=>({...f,query:e.target.value}))}/></label>
        <label>Bodega<select value={drawerFilters.warehouse} onChange={e=>setDrawerFilters(f=>({...f,warehouse:e.target.value}))}><option value="">Todas las bodegas</option>{drawerOptions.warehouses.map(w=><option key={w.id} value={w.id}>{w.name}</option>)}</select></label>
        <label>Estado<select value={drawerFilters.status} onChange={e=>setDrawerFilters(f=>({...f,status:e.target.value}))}><option value="">Todos los estados</option><option value="open">Turno abierto</option><option value="available">Disponible</option><option value="inactive">Desactivada</option><option value="unassigned">Sin responsable activo</option></select></label>
        <label>Responsable<select value={drawerFilters.cashier} onChange={e=>setDrawerFilters(f=>({...f,cashier:e.target.value}))}><option value="">Todos</option>{drawerOptions.cashiers.map(u=><option key={u.id} value={u.id}>{u.name}</option>)}</select></label>
      </div>
      <div className="drawer-list-head"><p className="helper" role="status">{filteredCount} de {adminDrawers.length} cajas</p><button type="button" className="ghost filter-reset" onClick={()=>setDrawerFilters({warehouse:'',status:'',cashier:'',query:''})}>Limpiar filtros</button></div>
      {!filteredCount&&<p className="helper">{loading?'Cargando cajas…':'No hay cajas que coincidan con los filtros.'}</p>}
      {drawerGroups.map(group=><section key={group.id} className="drawer-warehouse">
        <div className="drawer-list-head"><h4>{group.name}</h4><span className="helper">{group.drawers.length} cajas · {group.drawers.filter(d=>Number(d.active_sessions)>0).length} con turno abierto</span></div>
        <div className="drawer-table-wrap"><table className="drawer-table" aria-label={'Cajas de '+group.name}>
          <thead><tr><th scope="col">Caja / código</th><th scope="col">Responsable</th><th scope="col">Fondo fijo</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
          <tbody>{group.drawers.map(d=>{
            const state=drawerStatus(d),turnId=drawerTurnId(d,history),open=Number(d.active_sessions)>0;
            const title=d.terminal_label||d.name;
            const latest=history.filter(s=>Number(s.drawer_id)===Number(d.id)).sort((a,b)=>String(b.opened_at||'').localeCompare(String(a.opened_at||'')))[0];
            return <tr key={d.id}>
              <td className="drawer-name-cell"><strong>{title}</strong><small>{d.code}</small>{d.terminal_label&&d.name!==title&&<small>{d.name}</small>}</td>
              <td data-label="Responsable"><span>{d.assigned_email||'Sin asignar'}</span></td>
              <td data-label="Fondo fijo"><strong>{d.default_opening_clp==null?'Sin configurar':clp(d.default_opening_clp)}</strong><button type="button" className="drawer-link" disabled={busy||!fundHistoryReady} onClick={()=>viewFundHistory(d)}>Historial de fondos</button></td>
              <td data-label="Estado"><span className={'drawer-state drawer-state-'+state.key}>{state.label}</span>{open&&turnId&&<small>Turno #{turnId}</small>}{latest?.opened_at&&<small>Apertura: {latest.opened_at} UTC</small>}{!open&&latest?.closed_at&&<small>Cierre: {latest.closed_at} UTC</small>}</td>
              <td className="drawer-table-actions"><div className="drawer-actions">
                {open&&<button type="button" className="primary mini" disabled={busy||Boolean(pendingAction)} onClick={()=>turnId?void viewDetail(turnId,'close'):onSectionChange?.('turns')}>{turnId?'Rendir turno':'Ver turnos'}</button>}
                <button type="button" className="ghost mini" disabled={busy} onClick={()=>setManageDrawerId(d.id)}>Gestionar</button>
              </div></td>
            </tr>;
          })}</tbody>
        </table></div>
      </section>)}
      <p className="helper">Gestionar permite cambiar fondo, responsable y consultar rendiciones. Un turno abierto impide reasignar o desactivar la caja.</p>
    </section>}

    {!showingDetail&&(showHistory||(showTurns&&isAdmin))&&<section className="panel pad">
      <h3>{showHistory?(isAdmin?'Historial de cierres':'Turnos cerrados recientes'):'Turnos abiertos recientes de la empresa'}</h3>
      {showHistory&&isAdmin&&<div className="cash-closure-filters">
        <label>Desde<input aria-label="Desde" type="date" value={closureFilters.from} onChange={e=>changeClosureFilter('from',e.target.value)}/></label>
        <label>Hasta<input aria-label="Hasta" type="date" value={closureFilters.to} onChange={e=>changeClosureFilter('to',e.target.value)}/></label>
        <label>Bodega<select aria-label="Bodega" value={closureFilters.warehouse_id} onChange={e=>changeClosureFilter('warehouse_id',e.target.value)}><option value="">Todas las bodegas</option>{(closureData.filters?.warehouses||[]).map(w=><option key={w.id} value={w.id}>{w.label}</option>)}</select></label>
        <label>Cajero<select aria-label="Cajero" value={closureFilters.cashier_id} onChange={e=>changeClosureFilter('cashier_id',e.target.value)}><option value="">Todos los cajeros</option>{(closureData.filters?.cashiers||[]).map(u=><option key={u.id} value={u.id}>{u.label}</option>)}</select></label>
        <button type="button" className="ghost" onClick={clearClosureFilters}>Limpiar filtros</button>
      </div>}
      {showHistory&&isAdmin&&<p className="helper">Fecha de cierre · hora de Chile.</p>}
      {showHistory&&isAdmin&&closureError&&<p role="alert" className="warning-box">No se pudieron consultar los cierres: {closureError}</p>}
      {showHistory&&historyDrawer&&<div className="drawer-list-head"><p>Filtrado por caja: <strong>{historyDrawer.name}</strong></p><button type="button" className="ghost mini" onClick={()=>{setHistoryDrawer(null);setClosureCursor('');}}>Ver todas las cajas</button></div>}
      {showHistory&&isAdmin&&closureLoading?<p role="status" className="helper">Cargando cierres…</p>:!(showHistory?closedRows:activeRows).length?<p className="helper">{loading?'Cargando…':'No hay turnos en este listado.'}</p>:showHistory&&isAdmin?<div className="drawer-table-wrap cash-closures-table-wrap">
        <table className="drawer-table cash-closures-table" aria-label="Cierres de caja">
          <thead><tr><th scope="col">Caja / turno</th><th scope="col">Fecha de cierre</th><th scope="col">Bodega</th><th scope="col">Cajero</th><th scope="col" className="cash-closure-amount">Esperado</th><th scope="col" className="cash-closure-amount">Contado</th><th scope="col">Resultado</th><th scope="col">Acción</th></tr></thead>
          <tbody>{closedRows.map(s=>{
            const reconciled=hasReconciliation(s),difference=reconciled?Number(s.closing_difference_clp):null;
            return <tr key={s.id}>
              <td className="drawer-name-cell"><strong>#{s.id} · {s.drawer_name}</strong></td>
              <td data-label="Cierre">{s.closed_at?new Date(String(s.closed_at).replace(' ','T')+'Z').toLocaleString('es-CL',{timeZone:'America/Santiago'}):'—'}</td>
              <td data-label="Bodega">{s.warehouse_name}</td>
              <td data-label="Cajero">{s.cashier_email}</td>
              <td data-label="Esperado" className="cash-closure-amount">{reconciled?clp(s.closing_expected_clp):'—'}</td>
              <td data-label="Contado" className="cash-closure-amount">{s.closing_counted_clp!=null?clp(s.closing_counted_clp):'—'}</td>
              <td data-label="Resultado"><span className={'cash-closure-result '+(difference===null?'unavailable':difference===0?'balanced':difference<0?'shortage':'surplus')}>{difference===null?'Sin cuadratura':cashDifferenceLabel(difference)}</span></td>
              <td className="drawer-table-actions"><button type="button" className="ghost mini" disabled={busy} onClick={()=>viewDetail(s.id)}>Ver</button></td>
            </tr>;
          })}</tbody>
        </table>
      </div>:<div className="cash-history">
        {(showHistory?closedRows:activeRows).map(s=><div className="cash-history-row" key={s.id}>
          <div><strong>#{s.id} · {s.drawer_name}</strong><small>{s.warehouse_name} · {s.cashier_email} · {s.status==='open'?'Abierto':'Cerrado'}</small>{showHistory&&s.closed_at&&<small>Cierre: {new Date(String(s.closed_at).replace(' ','T')+'Z').toLocaleString('es-CL',{timeZone:'America/Santiago'})}</small>}{isAdmin&&hasReconciliation(s)&&<strong>{cashDifferenceLabel(s.closing_difference_clp)}</strong>}</div>
          <div className="inline-actions"><button className="ghost mini" disabled={busy} onClick={()=>viewDetail(s.id)}>Ver</button>{s.status==='open'&&<button type="button" className="ghost mini" disabled={busy||Boolean(pendingAction)} onClick={()=>viewDetail(s.id,'close')}>Cuadrar y cerrar</button>}</div>
        </div>)}
      </div>}
      {showHistory&&isAdmin&&(closureCursor||closureData.next_cursor)&&<div className="inline-actions"><button type="button" className="ghost mini" disabled={!closureCursor||closureLoading} onClick={()=>setClosureCursor('')}>Primera página</button><button type="button" className="ghost mini" disabled={!closureData.next_cursor||closureLoading} onClick={()=>setClosureCursor(closureData.next_cursor)}>Siguiente página</button></div>}
    </section>}


  </div>;
}
