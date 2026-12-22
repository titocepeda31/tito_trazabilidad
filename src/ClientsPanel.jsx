import {SectionNav,SectionNavItem} from './SectionNav.jsx';
import React,{useEffect,useMemo,useState} from 'react';
import {newId,pesos} from './api.js';
import CreditOperationsPanel from './CreditOperationsPanel.jsx';
import CreditAlertsPanel from './CreditAlertsPanel.jsx';
import CreditChequesPanel from './CreditChequesPanel.jsx';
import CreditBankTransfersPanel from './CreditBankTransfersPanel.jsx';
import CommercialClientsPanel from './CommercialClientsPanel.jsx';
import ClientImportPanel from './ClientImportPanel.jsx';
import {collectionStates,collectionState,collectionSummary,filterCollections,saleDocumentLabel} from './collections.js';
import {quoteDateInChile} from './quoteDates.js';

const pendingKey='tito_pending_credit_payment';
const methodNames={efectivo:'Efectivo',transferencia:'Transferencia',tarjeta:'Tarjeta',otro:'Otro'};
const emptyClient={name:'',phone:'',notes:'',credit_enabled:false,credit_limit_clp:''};
const dateChile=s=>{
  if(!s)return 'Sin fecha';
  const d=new Date(String(s).replace(' ','T')+'Z');
  return Number.isFinite(d.valueOf())?d.toLocaleDateString('es-CL',{timeZone:'America/Santiago'}):String(s);
};
export default function ClientsPanel(props){
  const [tab,setTab]=useState(props.initialCollection||props.initialAlerts?'credit':'commercial'),[editing,setEditing]=useState(false);
  useEffect(()=>{if(props.initialAlerts&&!props.createForSale){setEditing(false);setTab('credit');}},[props.initialAlerts,props.createForSale]);
  return <>{!editing&&!props.createForSale&&<SectionNav label="Gestión de clientes">
    <SectionNavItem active={tab==='commercial'} onClick={()=>setTab('commercial')}>Clientes</SectionNavItem>
    <SectionNavItem active={tab==='import'} onClick={()=>setTab('import')}>Importar clientes</SectionNavItem>
    <SectionNavItem active={tab==='credit'} onClick={()=>setTab('credit')}>Documentos por cobrar</SectionNavItem>
    <SectionNavItem active={tab==='cheques'} onClick={()=>setTab('cheques')}>Cheques</SectionNavItem>
    <SectionNavItem active={tab==='transfers'} onClick={()=>setTab('transfers')}>Transferencias</SectionNavItem>
  </SectionNav>}{props.createForSale||tab==='commercial'?<CommercialClientsPanel {...props} onEditingChange={setEditing}/>:tab==='import'?<ClientImportPanel {...props} onBack={()=>setTab('commercial')}/>:tab==='cheques'?<CreditChequesPanel {...props}/>:tab==='transfers'?<CreditBankTransfersPanel {...props}/>:<LegacyCreditPanel {...props}/>}</>;
}
function LegacyCreditPanel({request,notify,onChange,initialCollection=null}){
  const [clients,setClients]=useState([]);
  const [accounts,setAccounts]=useState([]);
  const [alertRevision,setAlertRevision]=useState(0);
  const [loading,setLoading]=useState(true);
  const [busy,setBusy]=useState(false);
  const [form,setForm]=useState(null);
  const [editingId,setEditingId]=useState(null);
  const [activeAccount,setActiveAccount]=useState(null);
  const [accountDetail,setAccountDetail]=useState(null);
  const [filters,setFilters]=useState({query:'',state:'open',from:'',to:'',currency:'all'});
  const changeFilter=(key,value)=>setFilters(old=>({...old,[key]:value}));
  const [amount,setAmount]=useState('');
  const [method,setMethod]=useState('transferencia');
  const [reference,setReference]=useState('');
  const [pending,setPending]=useState(()=>{
    try{return JSON.parse(sessionStorage.getItem(pendingKey)||'null');}catch{return null;}
  });
  const today=quoteDateInChile();
  const totals=useMemo(()=>collectionSummary(accounts,today),[accounts,today]);
  const shown=useMemo(()=>filterCollections(accounts,filters,today),[accounts,filters,today]);
  const locked=busy||Boolean(pending);
  async function refresh(){
    setLoading(true);
    try{
      const [c,a]=await Promise.all([request('/clients'),request('/credit/accounts')]);
      setClients(c.clients||[]);setAccounts(a.accounts||[]);setAlertRevision(v=>v+1);
    }catch(e){notify('No se pudieron cargar clientes y cuentas por cobrar: '+e.message,'error');}
    finally{setLoading(false);}
  }
  useEffect(()=>{void refresh();if(initialCollection){if(pending)notify('Hay un abono sin confirmar. Verifica el resultado antes de abrir otra cuenta.','error');else void inspect(initialCollection);}},[]);
  async function inspect(accountId){
    try{
      const result=await request('/credit/accounts/'+accountId);
      setAccountDetail(result);
      setActiveAccount(accountId);
      setAmount(String(result.account.balance_clp));
    }catch(e){notify('No se pudo abrir la cuenta: '+e.message,'error');}
  }
  function startCreate(){setForm({...emptyClient});setEditingId(null);}
  function startEdit(c){
    setForm({name:c.name,phone:c.phone||'',notes:c.notes||'',credit_enabled:Number(c.credit_enabled)===1,credit_limit_clp:String(c.credit_limit_clp||''),is_active:Number(c.is_active)===1});
    setEditingId(Number(c.id));
  }
  async function saveClient(e){
    e.preventDefault();if(!form||locked)return;
    const body={name:form.name.trim(),phone:form.phone.trim()||null,notes:form.notes.trim()||null,credit_enabled:Boolean(form.credit_enabled),credit_limit_clp:Number(form.credit_limit_clp||0)};
    if(editingId!==null)body.is_active=Boolean(form.is_active);
    if(!body.name){notify('Indica el nombre del cliente.','error');return;}
    if(!Number.isSafeInteger(body.credit_limit_clp)||body.credit_limit_clp<0||(body.credit_enabled&&body.credit_limit_clp<=0)){notify('El límite de crédito debe ser un monto positivo para clientes habilitados.','error');return;}
    setBusy(true);
    try{
      await request(editingId===null?'/clients':'/clients/'+editingId+'/update',{method:'POST',body});
      notify(editingId===null?'Cliente registrado.':'Cliente actualizado.','success');
      setForm(null);setEditingId(null);await refresh();
    }catch(err){notify('No se pudo guardar el cliente: '+err.message,'error');}
    finally{setBusy(false);}
  }
  function beginPayment(a){
    if(pending){notify('Hay un abono sin confirmar: verifica su resultado antes de registrar otro.','error');return;}
    void inspect(Number(a.id));
  }
  async function savePayment(body){
    setBusy(true);
    try{
      const result=await request('/credit/accounts/'+body.account_id+'/payments',{
        method:'POST',
        body:{request_id:body.request_id,amount_clp:body.amount_clp,method:body.method,reference:body.reference}
      });
      sessionStorage.removeItem(pendingKey);setPending(null);
      notify(result.already_recorded?'El abono ya había sido registrado; no se duplicó.':'Abono registrado. Saldo restante: '+pesos(result.balance_clp),'success');
      await refresh();await inspect(body.account_id);await onChange();
      setReference('');
    }catch(e){notify('No se pudo confirmar el abono: '+e.message+'. Verifica el historial y reintenta con el mismo identificador; no registres otro abono.','error');}
    finally{setBusy(false);}
  }
  function submitPayment(e){
    e.preventDefault();
    if(!activeAccount||locked||!accountDetail)return;
    const value=Number(amount),balance=Number(accountDetail.account.balance_clp);
    if(!Number.isSafeInteger(value)||value<=0||value>balance){notify('El abono debe ser mayor a cero y no superar el saldo pendiente.','error');return;}
    if(method==='transferencia'&&!/^[A-Za-z0-9._:-]{1,120}$/.test(reference.trim())){notify('Indica el número de operación de la transferencia.','error');return;}
    if(!window.confirm('¿Confirmas que RECIBISTE '+pesos(value)+' mediante '+methodNames[method]+'? Tito POS solo registra el cobro, no procesa pagos.'))return;
    const body={request_id:newId(),account_id:activeAccount,amount_clp:value,method,reference:reference.trim()||null};
    sessionStorage.setItem(pendingKey,JSON.stringify(body));
    setPending(body);void savePayment(body);
  }
  return <div className="clients-page">
    <div className="section-intro">
      <div><p className="eyebrow">COBRANZA</p><h2>Documentos por cobrar</h2>
        <p className="muted">Autoriza crédito para clientes de confianza y registra los abonos cuando recibas el dinero.</p></div>
      <p className="helper">Los nuevos clientes se registran en la pestaña Clientes.</p>
    </div>
    <CreditAlertsPanel request={request} onInspect={id=>beginPayment({id})} disabled={locked} revision={alertRevision}/>
    <div className="stats-grid">
      <div className="stat-card"><div className="stat-head"><span>Saldo por cobrar</span></div><strong>{totals.missingUF?'No valorizado completo':pesos(totals.outstanding)}</strong><small>{totals.open} cuentas abiertas{totals.missingUF?' · '+totals.missingUF+' UF sin tasa disponible':''}</small></div>
      <div className="stat-card"><div className="stat-head"><span>Vencidas</span></div><strong>{totals.missingOverdueUF?'No valorizado completo':pesos(totals.overdueAmount)}</strong><small>{totals.overdue} cuentas vencidas, incluidas en saldo por cobrar.</small></div>
      <div className="stat-card"><div className="stat-head"><span>Cobradas</span></div><strong>{totals.paid}</strong><small>{pesos(totals.paidAmount)} aplicados a cuentas liquidadas.</small></div>
      <div className="stat-card"><div className="stat-head"><span>Por reembolsar</span></div><strong>{pesos(totals.refund)}</strong><small>Excedentes pendientes de reembolso.</small></div>
    </div>
    <p className="helper">Resumen de las últimas {accounts.length} cuentas (máximo 200), no del total histórico. Una cuenta por venta a crédito; no se cuentan cuotas o cheques por separado.</p>
    <section className="panel credit-client-panel">
      <div className="panel-heading pad"><div><h3>Clientes habituales</h3><p>Solo el administrador habilita crédito y establece su límite.</p></div>
        <button className="ghost mini" onClick={()=>void refresh()} disabled={loading}>↻ Actualizar</button>
      </div>
      <div className="table-wrap">
        <table><thead><tr><th>Cliente</th><th>Contacto</th><th>Crédito</th><th>Límite</th><th>Pendiente</th><th></th></tr></thead>
          <tbody>{clients.map(c=><tr key={c.id}>
            <td><strong>{c.name}</strong>{Number(c.is_active)!==1&&<small className="sub">Inactivo</small>}</td>
            <td>{c.phone||'—'}</td>
            <td><span className={'pill '+(Number(c.credit_enabled)===1?'green':'amber')}>{Number(c.credit_enabled)===1?'Autorizado':'No autorizado'}</span></td>
            <td>{pesos(c.credit_limit_clp)}</td>
            <td><strong>{pesos(c.outstanding_clp)}</strong></td>
            <td><button className="ghost mini" disabled={locked} onClick={()=>startEdit(c)}>Editar</button></td>
          </tr>)}</tbody></table>
        {!clients.length&&!loading&&<div className="receipt-empty">No hay clientes habituales. Crea uno y autoriza el crédito solo cuando corresponda.</div>}
      </div>
    </section>
    <section className="panel credit-account-panel">
      <div className="panel-heading pad"><div><h3>Cuentas por cobrar</h3><p>Ventas fiadas y pagos recibidos, con historial por cliente.</p></div>
        <button type="button" className="ghost mini" disabled={loading} onClick={refresh}>Actualizar cobranza</button>
      </div>
      <div className="toolbar compact-filters"><label>Buscar cliente, venta o folio<input type="search" value={filters.query} onChange={e=>changeFilter('query',e.target.value)}/></label><label>Estado<select value={filters.state} onChange={e=>changeFilter('state',e.target.value)}><option value="open">Por cobrar</option><option value="all">Todas</option>{Object.entries(collectionStates).map(([k,v])=><option key={k} value={k}>{v}</option>)}<option value="refund">Reembolso pendiente</option></select></label><label>Desde (creación)<input type="date" value={filters.from} onChange={e=>changeFilter('from',e.target.value)}/></label><label>Hasta (creación)<input type="date" value={filters.to} onChange={e=>changeFilter('to',e.target.value)}/></label><label>Moneda<select value={filters.currency} onChange={e=>changeFilter('currency',e.target.value)}><option value="all">Todas</option><option value="CLP_FIXED">CLP</option><option value="UF_INDEXED">UF reajustable</option></select></label><button type="button" className="ghost mini" onClick={()=>setFilters({query:'',state:'open',from:'',to:'',currency:'all'})}>Limpiar filtros</button></div><p className="helper pad">{shown.length} de {accounts.length} cuentas · los indicadores superiores no cambian con los filtros.</p>
      <div className="table-wrap">
        <table><thead><tr><th>Documento / venta</th><th>Cliente</th><th>Estado</th><th>Compromiso</th><th>Original</th><th>Ajustes</th><th>Pagado</th><th>Saldo</th><th>A favor</th><th>Acción</th></tr></thead>
          <tbody>{shown.map(a=><tr key={a.id}>
            <td><strong>{saleDocumentLabel(a)}</strong><small className="sub">Venta #{a.sale_id} · {dateChile(a.created_at)}</small></td>
            <td>{a.client_name}</td>
            <td><span className={'pill '+(collectionState(a,today)==='paid'?'green':['overdue','partial'].includes(collectionState(a,today))?'amber':'')}>{collectionStates[collectionState(a,today)]}</span>{a.credit_mode==='UF_INDEXED'&&<small className="sub">UF reajustable</small>}</td>
            <td>{a.due_date||'Sin fecha acordada'}</td>
            <td>{pesos(a.original_total_clp)}</td>
            <td>{pesos(a.adjusted_clp??0)}</td>
            <td>{pesos(a.paid_clp)}</td>
            <td><strong>{a.balance_clp===null?'Sin tasa UF':pesos(a.balance_clp)}</strong>{a.uf_balance&&<small className="sub">{a.uf_balance.remaining_uf} UF</small>}</td>
            <td><strong>{pesos(a.refund_due_clp??0)}</strong></td>
            <td><button className="ghost mini" disabled={busy} onClick={()=>beginPayment(a)}>Ver / gestionar</button></td>
          </tr>)}</tbody>
        </table>
        {!shown.length&&!loading&&<div className="receipt-empty">No se encontraron cuentas para mostrar.</div>}
      </div>
      <p className="helper pad">Las cuentas conservan el valor original; los ajustes de devoluciones y anulaciones se registran por separado. Los totales superiores corresponden solo a las 200 cuentas listadas. El sistema no mueve dinero ni emite documentos tributarios.</p>
    </section>

    {form&&<div className="modal-backdrop" onMouseDown={e=>{if(e.target===e.currentTarget&&!busy)setForm(null);}}>
      <div className="modal" role="dialog" aria-modal="true" aria-label="Ficha de cliente habitual">
        <div className="modal-head"><h3>{editingId===null?'Nuevo cliente habitual':'Editar cliente habitual'}</h3>
          <button className="ghost close" type="button" disabled={busy} onClick={()=>setForm(null)} aria-label="Cerrar">×</button></div>
        <form className="formstack" onSubmit={saveClient}>
          <label>Nombre del cliente o empresa<input required maxLength={150} value={form.name} disabled={busy} onChange={e=>setForm(c=>({...c,name:e.target.value}))}/></label>
          <label>Teléfono o contacto<input maxLength={80} value={form.phone} disabled={busy} onChange={e=>setForm(c=>({...c,phone:e.target.value}))}/></label>
          <label>Observaciones<input maxLength={300} value={form.notes} disabled={busy} onChange={e=>setForm(c=>({...c,notes:e.target.value}))}/></label>
          <label className="credit-toggle"><input type="checkbox" checked={form.credit_enabled} disabled={busy} onChange={e=>setForm(c=>({...c,credit_enabled:e.target.checked}))}/> Autorizar compras a crédito</label>
          <label>Límite máximo de deuda ($ CLP)<input type="number" min="0" step="1" required={form.credit_enabled} value={form.credit_limit_clp} disabled={busy} onChange={e=>setForm(c=>({...c,credit_limit_clp:e.target.value}))} placeholder="Ej. 300000"/></label>
          {editingId!==null&&<label className="credit-toggle"><input type="checkbox" checked={form.is_active} disabled={busy} onChange={e=>setForm(c=>({...c,is_active:e.target.checked}))}/> Cliente activo</label>}
          <p className="helper">El límite se aplica a la suma de todas sus cuentas pendientes. Habilitar crédito no implica entregar dinero automáticamente.</p>
          <button className="primary wide" disabled={busy}>{busy?'Guardando…':'Guardar cliente'}</button>
        </form>
      </div>
    </div>}
    {activeAccount!==null&&accountDetail&&<div className="modal-backdrop" onMouseDown={e=>{if(e.target===e.currentTarget&&!busy)setActiveAccount(null);}}>
      <div className="modal" role="dialog" aria-modal="true" aria-label="Detalle de cuenta por cobrar">
        <div className="modal-head"><h3>Cuenta por cobrar · Venta #{accountDetail.account.sale_id}</h3>
          <button className="ghost close" type="button" disabled={busy} onClick={()=>setActiveAccount(null)} aria-label="Cerrar">×</button></div>
        <p><strong>{accountDetail.account.client_name}</strong></p><p>{saleDocumentLabel(accountDetail.account)}</p>
        <div className="credit-detail-summary">
          <span>Venta original: <strong>{pesos(accountDetail.account.original_total_clp)}</strong></span>
          <span>Ajustes aceptados: <strong>{pesos(accountDetail.account.adjusted_clp??0)}</strong></span>
          <span>Venta neta: <strong>{pesos(accountDetail.account.net_total_clp??accountDetail.account.original_total_clp)}</strong></span>
          <span>Abonos recibidos: <strong>{pesos(accountDetail.account.paid_clp)}</strong></span>
          <span>Pendiente: <strong>{accountDetail.account.balance_clp===null?'Sin tasa UF':pesos(accountDetail.account.balance_clp)}</strong>{accountDetail.account.uf_balance&&' · '+accountDetail.account.uf_balance.remaining_uf+' UF'}</span>
          <span>A favor del cliente: <strong>{pesos(accountDetail.account.refund_due_clp??0)}</strong></span>
        </div>
        {accountDetail.account.installment_plan&&<section className="formstack"><h4>Calendario de cuotas</h4><p>Pago inicial aplicado: <strong>{pesos(accountDetail.account.installment_plan.initial_payment_clp)}</strong>{Number(accountDetail.account.installment_plan.advance_applied_clp)>0&&<> · Anticipo previo: {pesos(accountDetail.account.installment_plan.advance_applied_clp)} · Nuevo abono: {pesos(accountDetail.account.installment_plan.new_initial_payment_clp)}</>} · Vencido: <strong>{pesos(accountDetail.account.installment_plan.overdue_clp)}</strong></p><p className="helper">Los abonos posteriores se aplican primero a las cuotas más antiguas; los ajustes reducen las últimas. No se crea otra cuenta por cobrar.</p><div className="table-wrap"><table><thead><tr><th>Cuota</th><th>Fecha</th><th>Original</th><th>Ajustes</th><th>Abonado</th><th>Saldo</th><th>Estado</th></tr></thead><tbody>{accountDetail.account.installment_plan.rows.map(r=><tr key={r.number}><td>{r.number}</td><td>{r.due_on}</td><td>{pesos(r.amount_clp)}</td><td>{pesos(r.adjusted_clp)}</td><td>{pesos(r.paid_clp)}</td><td>{pesos(r.balance_clp)}</td><td>{({voided:'Anulada',adjusted:'Ajustada',paid:'Pagada',overdue:'Vencida',partial:'Parcial',pending:'Pendiente'})[r.status]}</td></tr>)}</tbody></table></div></section>}
        {accountDetail.account.status==='voided'&&<p className="warning-box">Esta venta a crédito fue anulada. Su saldo por cobrar es cero. Los abonos previos pueden requerir reembolso.</p>}
        {accountDetail.account.status==='active'&&Number(accountDetail.account.balance_clp)>0&&<form className="formstack" onSubmit={submitPayment}>
          <h4>Registrar dinero efectivamente recibido</h4>
          <label>Abono ($ CLP)<input type="number" min="1" max={accountDetail.account.balance_clp} step="1" required disabled={locked} value={amount} onChange={e=>setAmount(e.target.value)}/></label>
          <label>Medio recibido<select value={method} disabled={locked} onChange={e=>setMethod(e.target.value)}>
            {Object.entries(methodNames).map(([key,label])=><option value={key} key={key}>{label}</option>)}
          </select></label>
          <label>{method==='transferencia'?'Número de operación (obligatorio)':'Referencia o comprobante (opcional)'}<input required={method==='transferencia'} maxLength={120} disabled={locked} value={reference} onChange={e=>setReference(e.target.value)}/></label>
          <button className="primary wide" disabled={locked}>{busy?'Guardando…':'Confirmar abono recibido'}</button>
        </form>}
        {pending&&<div className="warning-box" role="alert">
          <strong>Abono con resultado sin confirmar</strong>
          <p>No registres otro pago hasta revisar el historial. Si es el mismo intento, puedes reintentarlo sin duplicarlo.</p>
          <button type="button" className="primary" disabled={busy} onClick={()=>void savePayment(pending)}>Reintentar el mismo abono</button>
          <button type="button" className="ghost" disabled={busy} onClick={()=>{
            if(window.confirm('Descarta este intento SOLO si comprobaste que NO fue registrado en el historial.')){
              sessionStorage.removeItem(pendingKey);setPending(null);
            }
          }}>Descartar tras verificar</button>
        </div>}
        {accountDetail.account.adjusted_clp===undefined?
          <p className="warning-box">Para activar devoluciones y anulaciones de crédito, primero instala la actualización de la API en cPanel. Los abonos existentes siguen funcionando.</p>:
          <CreditOperationsPanel key={activeAccount} account={accountDetail.account} request={request} notify={notify} onChange={async()=>{await refresh();await inspect(activeAccount);await onChange();}}/>}
        <h4>Historial de abonos</h4>
        {accountDetail.payments.length?
          <div className="credit-payments">{accountDetail.payments.map(p=><div key={p.id}>
            <strong>{pesos(p.amount_clp)}</strong><span>{methodNames[p.method]||p.method} · {dateChile(p.created_at)}</span>
            <small>{p.reference||'Sin referencia'} · {p.received_by_email}</small>
          </div>)}</div>:
          <p className="muted">Todavía no se han registrado pagos.</p>}
      </div>
    </div>}
  </div>;
}
