import React,{useEffect,useRef,useState} from 'react';
import {newId,pesos} from './api.js';
const blank={client_id:'',bank_reference:'',amount_clp:'',transferred_on:''};
export default function CreditBankTransfersPanel({request,notify}){
  const [data,setData]=useState(null),[accounts,setAccounts]=useState([]),[form,setForm]=useState(blank),[page,setPage]=useState(1);
  const [busy,setBusy]=useState(false),[loading,setLoading]=useState(true),[error,setError]=useState(''),[pending,setPending]=useState(null);
  const [target,setTarget]=useState(null),[amounts,setAmounts]=useState({}),[preview,setPreview]=useState(null);
  const seq=useRef(0),operationLock=useRef(false);
  async function load(){
    const v=++seq.current;setLoading(true);setError('');
    try{const d=await request('/credit/transfers?page='+page);if(v!==seq.current)return;setData(d);
      if(d.ready){const a=await request('/credit/accounts');if(v===seq.current)setAccounts((a.accounts||[]).filter(x=>x.status==='active'&&x.credit_mode!=='UF_INDEXED'&&Number(x.balance_clp)>0));}}
    catch(e){if(v===seq.current){setData(null);setError(e.message);}}
    finally{if(v===seq.current)setLoading(false);}
  }
  useEffect(()=>{void load();return()=>{++seq.current}},[page]);
  const clients=[...new Map(accounts.map(a=>[String(a.client_id),a.client_name])).entries()];
  const selected=target?accounts.filter(a=>String(a.client_id)===String(target.client_id)):[];
  const locked=busy||loading||!!pending;
  function update(k,v){setForm(f=>({...f,[k]:v}));}
  async function send(body){
    if(operationLock.current)return;operationLock.current=true;setBusy(true);setError('');
    try{await request('/credit/transfers',{method:'POST',body});setPending(null);setForm(blank);setTarget(null);setPreview(null);setAmounts({});notify('Comprobante registrado. No se han abonado ventas.','success');await load();}
    catch(e){setError(e.message);if(e.status>=400&&e.status<500&&![408,429].includes(e.status))setPending(null);else setPending(body);}
    finally{operationLock.current=false;setBusy(false);}
  }
  function register(e){e.preventDefault();if(locked||!data?.ready||operationLock.current)return;
    const amount=Number(form.amount_clp),client=Number(form.client_id);
    if(!Number.isSafeInteger(amount)||amount<1||!Number.isSafeInteger(client)||client<1)return;
    if(!window.confirm('¿Registrar comprobante? No se confirma dinero ni se reduce ninguna deuda.'))return;
    const body={...form,amount_clp:amount,client_id:client,request_id:newId()};setPending(body);void send(body);
  }
  function select(t){setTarget(t);setAmounts({});setPreview(null);setError('');}
  async function simulate(e){e.preventDefault();if(locked||!target||operationLock.current)return;
    const allocations=Object.entries(amounts).filter(([,v])=>v!=='').map(([id,v])=>({account_id:Number(id),amount_clp:Number(v)}));
    if(!allocations.length||allocations.some(a=>!Number.isSafeInteger(a.amount_clp)||a.amount_clp<1)){setError('Ingresa montos enteros positivos.');return;}
    operationLock.current=true;setBusy(true);setError('');setPreview(null);
    try{setPreview(await request('/credit/transfers/'+target.id+'/preview',{method:'POST',body:{allocations}}));}
    catch(e){setError(e.message);}finally{operationLock.current=false;setBusy(false);}
  }
  return <section className="panel pad formstack">
    <div className="panel-heading"><div><h3>Transferencias de clientes</h3><p>Registro preliminar y simulación de distribución. No confirma ingresos ni abonos.</p></div><button type="button" className="ghost" disabled={locked} onClick={()=>void load()}>Actualizar</button></div>
    {error&&<p className="warning-box">{error}</p>}
    {loading&&<p>Cargando transferencias…</p>}
    {data&&!data.ready&&<p className="warning-box">Falta instalar SQL 100 en pruebas.</p>}
    {pending&&!busy&&<div className="warning-box"><p>Resultado incierto. Reintenta la misma operación antes de registrar otra.</p><button type="button" className="primary" onClick={()=>void send(pending)}>Reintentar</button></div>}
    {data?.ready&&<>
      <form className="formstack" onSubmit={register}><h4>Registrar comprobante</h4>
        <label>Cliente<select required disabled={locked} value={form.client_id} onChange={e=>update('client_id',e.target.value)}><option value="">Seleccionar</option>{clients.map(([id,name])=><option value={id} key={id}>{name}</option>)}</select></label>
        <p className="helper">Clientes de las últimas 200 cuentas a crédito, con saldo CLP pendiente.</p>
        <div className="returns-choice-grid">
          <label>Referencia bancaria<input required maxLength={100} pattern="[A-Za-z0-9._-]+" disabled={locked} value={form.bank_reference} onChange={e=>update('bank_reference',e.target.value)}/></label>
          <label>Monto CLP<input required type="number" min="1" max="1000000000000" step="1" disabled={locked} value={form.amount_clp} onChange={e=>update('amount_clp',e.target.value)}/></label>
          <label>Fecha de transferencia<input required type="date" disabled={locked} value={form.transferred_on} onChange={e=>update('transferred_on',e.target.value)}/></label>
        </div><button className="primary" disabled={locked}>Registrar</button>
      </form>
      <h4>Comprobantes registrados</h4>
      <div className="table-wrap"><table><thead><tr><th>Referencia</th><th>Cliente</th><th>Fecha</th><th>Monto</th><th>Estado</th><th>Acción</th></tr></thead><tbody>{data.transfers.map(t=><tr key={t.id}><td>{t.bank_reference}</td><td>{t.client_name}</td><td>{t.transferred_on}</td><td>{pesos(t.amount_clp)}</td><td>Sin confirmar</td><td><button type="button" className="ghost mini" disabled={locked} onClick={()=>select(t)}>Simular distribución</button></td></tr>)}</tbody></table></div>
      {!data.transfers.length&&<p>No hay comprobantes registrados.</p>}
      <div className="role-nav"><button type="button" className="ghost" disabled={locked||page===1} onClick={()=>setPage(p=>p-1)}>Anterior</button><span>Página {page} · {data.total} comprobantes</span><button type="button" className="ghost" disabled={locked||page*50>=data.total} onClick={()=>setPage(p=>p+1)}>Siguiente</button></div>
      {target&&<form className="formstack" onSubmit={simulate}><h4>Distribuir {pesos(target.amount_clp)} · {target.bank_reference}</h4><p>Vista previa para {target.client_name}. No se guarda ni se contabiliza.</p>
        {!selected.length&&<p>No hay cuentas elegibles en las últimas 200.</p>}
        <div className="table-wrap"><table><thead><tr><th>Venta</th><th>Saldo</th><th>Abono propuesto CLP</th></tr></thead><tbody>{selected.map(a=><tr key={a.id}><td>#{a.sale_id}</td><td>{pesos(a.balance_clp)}</td><td><input aria-label={'Abono venta '+a.sale_id} type="number" min="1" max={a.balance_clp} step="1" disabled={locked} value={amounts[a.id]||''} onChange={e=>{setAmounts(old=>({...old,[a.id]:e.target.value}));setPreview(null)}}/></td></tr>)}</tbody></table></div>
        <button className="primary" disabled={locked||!selected.length}>Validar distribución</button><button type="button" className="ghost" disabled={busy} onClick={()=>{setTarget(null);setPreview(null)}}>Cerrar</button>
        {preview?.preview_only&&<section><h4>Simulación validada</h4><p>Total propuesto: {pesos(preview.allocated_clp)} · Sin asignar: {pesos(preview.remaining_clp)}</p><div className="table-wrap"><table><thead><tr><th>Venta</th><th>Abono</th><th>Saldo simulado</th></tr></thead><tbody>{preview.allocations.map(a=><tr key={a.account_id}><td>#{a.sale_id}</td><td>{pesos(a.amount_clp)}</td><td>{pesos(a.balance_after_clp)}</td></tr>)}</tbody></table></div><p className="helper">No hay cambios monetarios. La confirmación y aplicación están pendientes de la siguiente fase.</p></section>}
      </form>}
    </>}
  </section>
}
