import React,{useEffect,useRef,useState} from 'react';
import {pesos,newId} from './api.js';
import {saleDocumentLabel} from './collections.js';

export default function CreditBankTransfersPanel({request}){
  const [data,setData]=useState(null),[accounts,setAccounts]=useState([]),[page,setPage]=useState(1),[pendingOnly,setPendingOnly]=useState(false);
  const [client,setClient]=useState(''),[total,setTotal]=useState(''),[amounts,setAmounts]=useState({}),[target,setTarget]=useState(null),[preview,setPreview]=useState(null);
  const [history,setHistory]=useState(null);
  const [loading,setLoading]=useState(true),[busy,setBusy]=useState(false),[error,setError]=useState('');
  const seq=useRef(0),operation=useRef(0),pendingAllocation=useRef(null);
  const [uncertain,setUncertain]=useState(false);
  const [bankMonth,setBankMonth]=useState(''),[bankEntries,setBankEntries]=useState([]),[bankEntryId,setBankEntryId]=useState(''),[bankConfirmed,setBankConfirmed]=useState(false),[registrationUncertain,setRegistrationUncertain]=useState(false);
  const pendingReceipt=useRef(null),pendingReversal=useRef(null);
  const [reversalPending,setReversalPending]=useState(false);
  async function load(){
    const v=++seq.current;setLoading(true);setError('');++operation.current;setBusy(false);setPreview(null);setTarget(null);setAmounts({});setHistory(null);
    try{
      const [d,a]=await Promise.all([request('/credit/bank-transfers?page='+page+'&pending='+(pendingOnly?'1':'0')),request('/credit/accounts')]);
      if(v!==seq.current)return;
      setData(d);setAccounts((a.accounts||[]).filter(x=>x.status==='active'&&x.credit_mode!=='UF_INDEXED'&&Number(x.balance_clp)>0));
    }catch(e){if(v===seq.current){setData(null);setAccounts([]);setError(e.message);}}
    finally{if(v===seq.current)setLoading(false);}
  }
  useEffect(()=>{void load();return()=>{++seq.current;++operation.current}},[page,pendingOnly]);
  const clients=[...new Map(accounts.map(a=>[String(a.client_id),a.client_name])).entries()];
  const selected=accounts.filter(a=>String(a.client_id)===String(client));
  const locked=loading||busy;
  const bankEntry=bankEntries.find(a=>String(a.id)===bankEntryId);
  const receiptLocked=locked||uncertain||registrationUncertain||reversalPending;
  function reset(){setAmounts({});setPreview(null);}
  async function showHistory(t){
    if(locked)return;
    const v=++operation.current;setBusy(true);setError('');setHistory(null);
    try{const h=await request('/credit/bank-transfers/'+Number(t.id));if(v===operation.current)setHistory(h);}
    catch(e){if(v===operation.current)setError(e.message);}
    finally{if(v===operation.current)setBusy(false);}
  }
  async function reverseAllocation(a){
    if(locked||uncertain||registrationUncertain||!data?.enabled||!history||a.reversed_at)return;
    const transferId=Number(history.transfer.id),allocationId=Number(a.id);
    let op=pendingReversal.current;
    if(op&&(op.transferId!==transferId||op.allocationId!==allocationId)){setError('Primero confirma la reversa pendiente.');return;}
    if(!op){
      const reason=window.prompt('Motivo de reversa de esta imputación. Se recuperará el saldo de la transferencia; no se devuelve dinero al banco.');
      if(reason===null)return;
      if(reason.trim().length<3||reason.trim().length>250){setError('Indica un motivo de 3 a 250 caracteres.');return;}
      op={transferId,allocationId,body:{request_id:newId(),reason:reason.trim()}};pendingReversal.current=op;
    }
    setBusy(true);setError('');
    try{
      await request('/credit/bank-transfers/'+op.transferId+'/allocations/'+op.allocationId+'/reverse',{method:'POST',body:op.body});
      pendingReversal.current=null;setReversalPending(false);await load();
    }catch(e){
      if(e.status>=400&&e.status<500&&![408,429].includes(e.status)){pendingReversal.current=null;setReversalPending(false);setError(e.message);}
      else{setReversalPending(true);setError('Resultado incierto. Reintenta la misma reversa sin cambiar sus datos. '+e.message);}
    }finally{setBusy(false);}
  }
  function choose(t){setTarget(t);setClient(String(t.client_id));setTotal(String(t.amount_clp));reset();}
  function clear(){setTarget(null);setClient('');setTotal('');reset();}
  async function simulate(e){
    e.preventDefault();if(locked)return;
    const amount=Number(total),clientId=Number(client);
    const items=Object.entries(amounts).filter(([,v])=>v!=='').map(([id,v])=>({account_id:Number(id),amount_clp:Number(v)}));
    if(!Number.isSafeInteger(amount)||amount<1||!Number.isSafeInteger(clientId)||clientId<1||!items.length||items.some(a=>!Number.isSafeInteger(a.amount_clp)||a.amount_clp<1)){setError('Selecciona cliente y montos enteros positivos.');return;}
    const v=++operation.current;setBusy(true);setError('');setPreview(null);
    try{const p=await request('/credit/bank-transfers/preview',{method:'POST',body:{client_id:clientId,amount_clp:amount,items,...(target?{transfer_id:Number(target.id)}:{})}});if(v===operation.current)setPreview(p);}
    catch(e){if(v===operation.current)setError(e.message);}
    finally{if(v===operation.current)setBusy(false);}
  }
  async function loadBankEntries(){
    if(receiptLocked||!data?.enabled||!/^\d{4}-\d{2}$/.test(bankMonth))return;
    const v=++operation.current;setBusy(true);setError('');setBankEntries([]);setBankEntryId('');setBankConfirmed(false);
    try{const b=await request('/reports/bank-reconciliation?month='+encodeURIComponent(bankMonth));if(v===operation.current)setBankEntries((b.entries||[]).filter(x=>x.direction==='in'&&!x.match_id&&!x.reserved_transfer_id));}
    catch(e){if(v===operation.current)setError(e.message);}
    finally{if(v===operation.current)setBusy(false);}
  }
  async function registerReceipt(){
    if(locked||uncertain||!data?.enabled||!client||!bankEntry||!bankConfirmed)return;
    const body={client_id:Number(client),bank_entry_id:Number(bankEntry.id),bank_account_key:bankEntry.bank_account_key||'',bank_reference:String(bankEntry.bank_reference).trim().toUpperCase(),amount_clp:Number(bankEntry.amount_clp),received_on:bankEntry.booked_on,bank_confirmed:true};
    if(!/^[A-Z0-9._:-]{1,80}$/.test(body.bank_account_key)||! /^[A-Z0-9._:-]{1,120}$/.test(body.bank_reference)){setError('La cuenta bancaria no está configurada o la referencia no es compatible. No se registró.');return;}
    const key=JSON.stringify(body);
    if(pendingReceipt.current&&pendingReceipt.current.key!==key){setError('Hay un registro pendiente de confirmar. Reintenta los mismos datos.');return;}
    if(!pendingReceipt.current)pendingReceipt.current={key,id:newId()};
    const v=++operation.current;setBusy(true);setError('');
    try{await request('/credit/bank-transfers',{method:'POST',body:{...body,request_id:pendingReceipt.current.id}});pendingReceipt.current=null;setRegistrationUncertain(false);if(v===operation.current){setBankEntries([]);setBankEntryId('');setBankConfirmed(false);await load();}}
    catch(e){if(v===operation.current){setRegistrationUncertain(true);setError('No se pudo confirmar el registro. Reintenta los mismos datos. '+e.message);}}
    finally{if(v===operation.current)setBusy(false);}
  }
  async function applyPreview(){
    if(locked||registrationUncertain||!data?.enabled||!target||!preview?.preview_only)return;
    const items=preview.allocations.map(a=>({account_id:Number(a.account_id),amount_clp:Number(a.amount_clp)}));
    const key=JSON.stringify([Number(target.id),items]);
    if(pendingAllocation.current&&pendingAllocation.current.key!==key){setError('Hay una aplicación sin confirmar. Consulta su historial antes de continuar.');return;}
    if(!pendingAllocation.current)pendingAllocation.current={key,id:newId()};
    const v=++operation.current;setBusy(true);setError('');
    try{
      await request('/credit/bank-transfers/'+Number(target.id)+'/allocations',{method:'POST',body:{request_id:pendingAllocation.current.id,items}});
      pendingAllocation.current=null;setUncertain(false);
      if(v===operation.current)await load();
    }catch(e){if(v===operation.current){setUncertain(true);setError('No se pudo confirmar la aplicación. Reintenta la misma solicitud para evitar duplicados. '+e.message);}}
    finally{if(v===operation.current)setBusy(false);}
  }
  return <section className="panel pad formstack credit-document-panel">
    <div className="panel-heading"><div><h3>Transferencias bancarias</h3><p>Simula cómo aplicar un depósito a varias ventas del mismo cliente.</p></div><button type="button" className="ghost" disabled={receiptLocked} onClick={()=>void load()}>Actualizar</button></div>
    {!data?.enabled?<p className="warning-box">Modo de revisión: registro y aplicación de dinero deshabilitados. La simulación no modifica deudas, caja ni conciliación.</p>:<p className="helper">Valida primero la distribución de una transferencia registrada; después confirma los abonos.</p>}
    {error&&<p className="warning-box">{error}</p>}{loading&&<p>Cargando…</p>}
    {data&&!data.ready&&<p className="helper">SQL 100 aún no instalada. Puedes simular con cuentas existentes.</p>}
    {data&&<><h4 className="credit-document-section-title">Simular distribución</h4><form className="formstack credit-document-form" onSubmit={simulate}>
      {target&&<p>Transferencia {target.bank_reference} · disponible {pesos(target.remaining_clp)} <button type="button" className="ghost mini" disabled={locked||uncertain} onClick={clear}>Nueva simulación</button></p>}
      <div className="credit-document-grid">
        <label>Cliente<select required disabled={locked||registrationUncertain||!!target} value={client} onChange={e=>{setClient(e.target.value);reset();}}><option value="">Seleccionar</option>{clients.map(([id,name])=><option key={id} value={id}>{name}</option>)}{target&&!clients.some(([id])=>id===client)&&<option value={client}>{target.client_name}</option>}</select></label>
        <label>Monto del depósito CLP<input required type="number" min="1" max="1000000000000" step="1" disabled={locked||!!target} value={total} onChange={e=>{setTotal(e.target.value);setPreview(null);}}/></label>
      </div>
      <p className="helper">Se muestran las últimas 200 cuentas a crédito con saldo. La API vuelve a validar cada cuenta y el monto.</p>
      <div className="table-wrap"><table><thead><tr><th>Documento / venta</th><th>Saldo</th><th>Abono propuesto CLP</th></tr></thead><tbody>{selected.map(a=><tr key={a.id}><td><strong>{saleDocumentLabel(a)}</strong><small className="sub">Venta #{a.sale_id}</small></td><td>{pesos(a.balance_clp)}</td><td><input aria-label={'Abono venta '+a.sale_id} type="number" min="1" max={a.balance_clp} step="1" disabled={locked||uncertain} value={amounts[a.id]||''} onChange={e=>{setAmounts(old=>({...old,[a.id]:e.target.value}));setPreview(null);}}/></td></tr>)}</tbody></table></div>
      {!selected.length&&<p>Selecciona un cliente con cuentas vigentes.</p>}
      <button className="primary" disabled={locked||uncertain||registrationUncertain||!selected.length}>Validar distribución</button>
      {preview?.preview_only&&<section><h4>Simulación validada</h4><p>Abonos propuestos: {pesos(preview.applied_clp)} · Saldo sin asignar: {pesos(preview.remaining_clp)}</p><div className="table-wrap"><table><thead><tr><th>Documento / venta</th><th>Abono</th><th>Saldo simulado</th></tr></thead><tbody>{preview.allocations.map(a=><tr key={a.account_id}><td><strong>{saleDocumentLabel(a)}</strong><small className="sub">Venta #{a.sale_id}</small></td><td>{pesos(a.amount_clp)}</td><td>{pesos(a.balance_after_clp)}</td></tr>)}</tbody></table></div><p>Sin contabilizar.</p>{target&&data.enabled&&<button type="button" className="primary" disabled={locked} onClick={()=>void applyPreview()}>{uncertain?'Reintentar la misma aplicación':'Confirmar y aplicar abonos'}</button>}</section>}
    </form></>}
    {data?.ready&&data.enabled&&!target&&<section className="panel pad formstack"><h4>Registrar depósito confirmado</h4><p>Selecciona primero el cliente en el formulario anterior. Usa únicamente una entrada de cartola no conciliada ni reservada.</p><label>Mes de cartola<input type="month" value={bankMonth} disabled={receiptLocked} onChange={e=>{setBankMonth(e.target.value);setBankEntries([]);setBankEntryId('');setBankConfirmed(false);}}/></label><button type="button" className="ghost" disabled={receiptLocked||!bankMonth} onClick={()=>void loadBankEntries()}>Consultar cartola</button><label>Depósito<select value={bankEntryId} disabled={receiptLocked} onChange={e=>{setBankEntryId(e.target.value);setBankConfirmed(false);}}><option value="">Seleccionar</option>{bankEntries.map(b=><option key={b.id} value={String(b.id)}>{b.booked_on} · {b.account_label} · {b.bank_reference} · {pesos(b.amount_clp)}{!b.bank_account_key?' · Cuenta sin configurar':''}</option>)}</select></label>{bankEntry&&<label className="credit-document-check"><input type="checkbox" checked={bankConfirmed} disabled={receiptLocked} onChange={e=>setBankConfirmed(e.target.checked)}/> Confirmo que el depósito fue recibido y corresponde al cliente seleccionado.</label>}<button type="button" className="primary" disabled={locked||uncertain||!client||!bankEntry||!bankConfirmed} onClick={()=>void registerReceipt()}>{registrationUncertain?'Reintentar el mismo registro':'Registrar depósito'}</button></section>}
    {data?.ready&&<><h4 className="credit-document-section-title">Transferencias registradas</h4>{data.summary&&<p className="credit-transfer-summary">Recibido: <strong>{pesos(data.summary.received_clp)}</strong> · Aplicado: <strong>{pesos(data.summary.applied_clp)}</strong> · Sin asignar: <strong>{pesos(data.summary.remaining_clp)}</strong> ({data.summary.pending_count} transferencias)</p>}<label className="credit-document-check"><input type="checkbox" checked={pendingOnly} disabled={receiptLocked} onChange={e=>{setPage(1);setPendingOnly(e.target.checked);}}/> Solo transferencias con saldo disponible</label><p className="helper">Totales de toda la empresa, no solo de esta página. El saldo disponible no representa un nuevo ingreso ni efectivo de caja.</p><div className="table-wrap"><table><thead><tr><th>Referencia</th><th>Cliente</th><th>Fecha</th><th>Monto</th><th>Aplicado</th><th>Disponible</th><th>Acción</th></tr></thead><tbody>{data.transfers.map(t=><tr key={t.id}><td>{t.bank_reference}</td><td>{t.client_name}</td><td>{t.received_on}</td><td>{pesos(t.amount_clp)}</td><td>{pesos(t.applied_clp)}</td><td>{pesos(t.remaining_clp)}</td><td><button className="ghost mini" type="button" disabled={receiptLocked||Number(t.remaining_clp)<=0} onClick={()=>choose(t)}>Simular</button> <button className="ghost mini" type="button" disabled={receiptLocked} onClick={()=>void showHistory(t)}>Historial</button></td></tr>)}</tbody></table></div>
    {history&&<section className="panel pad formstack"><div className="panel-heading"><h4>Historial · {history.transfer.bank_reference}</h4><button type="button" className="ghost mini" disabled={reversalPending||busy} onClick={()=>setHistory(null)}>Cerrar</button></div><p>{history.transfer.client_name} · {history.transfer.received_on}</p><p>Monto: {pesos(history.transfer.amount_clp)} · Aplicado: {pesos(history.transfer.applied_clp)} · Sin asignar: {pesos(history.transfer.remaining_clp)}</p><div className="table-wrap"><table><thead><tr><th>Documento / venta</th><th>Abono</th><th>Lote</th><th>Fecha</th><th>Estado / acción</th></tr></thead><tbody>{history.allocations.map(a=><tr key={a.id}><td><strong>{saleDocumentLabel(a)}</strong><small className="sub">Venta #{a.sale_id}</small></td><td>{pesos(a.amount_clp)}</td><td>#{a.batch_id}</td><td>{a.created_at}</td><td>{a.reversed_at?<><strong>Revertida</strong><p>{a.reversed_at} · {a.reverse_reason}</p></>:<>{'Vigente'} {data.enabled&&<button type="button" className="ghost mini" disabled={locked||uncertain||registrationUncertain||(reversalPending&&pendingReversal.current?.allocationId!==Number(a.id))} onClick={()=>void reverseAllocation(a)}>{reversalPending?'Reintentar reversa':'Revertir imputación'}</button>}</>}</td></tr>)}</tbody></table></div>{!history.allocations.length&&<p>Sin abonos registrados.</p>}</section>}
    {!data.transfers.length&&<p>{pendingOnly?'No hay transferencias con saldo disponible.':'No hay transferencias registradas.'}</p>}<div className="role-nav"><button type="button" className="ghost" disabled={receiptLocked||page===1} onClick={()=>setPage(p=>p-1)}>Anterior</button><span>Página {page} · {data.total} registros</span><button type="button" className="ghost" disabled={receiptLocked||page*50>=data.total} onClick={()=>setPage(p=>p+1)}>Siguiente</button></div></>}
  </section>;
}
