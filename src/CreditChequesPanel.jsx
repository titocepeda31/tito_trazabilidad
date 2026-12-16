import React,{useEffect,useRef,useState} from 'react';
import {newId,pesos} from './api.js';
const labels={received:'Recibido',deposited:'Depositado',collected:'Cobrado',rejected:'Rechazado',cancelled:'Anulado',overdue:'Vencido'};
const blank={account_id:'',bank_name:'',cheque_number:'',amount_clp:'',cheque_on:'',expected_collection_on:''};
const key='tito_pending_cheque_v1';
export default function CreditChequesPanel({request,notify}){
  const [data,setData]=useState(null),[accounts,setAccounts]=useState([]),[form,setForm]=useState(blank);
  const [query,setQuery]=useState(''),[filter,setFilter]=useState('all'),[page,setPage]=useState(1);
  const [busy,setBusy]=useState(false),[loading,setLoading]=useState(true),[error,setError]=useState('');
  const [target,setTarget]=useState(null),[transition,setTransition]=useState(''),[reference,setReference]=useState(''),[reason,setReason]=useState(''),[confirmed,setConfirmed]=useState(false);
  const [history,setHistory]=useState(null),[pending,setPending]=useState(()=>{try{return JSON.parse(sessionStorage.getItem(key)||'null')}catch{return null}});
  const version=useRef(0),historyVersion=useRef(0);
  async function refresh(){
    const v=++version.current;setLoading(true);setError('');
    try{const result=await request('/credit/cheques?page='+page+'&status='+encodeURIComponent(filter)+'&q='+encodeURIComponent(query.trim()));if(v!==version.current)return;setData(result);if(result.ready){const a=await request('/credit/accounts');if(v===version.current)setAccounts((a.accounts||[]).filter(x=>x.status==='active'&&x.credit_mode!=='UF_INDEXED'&&Number(x.balance_clp)>0));}}
    catch(e){if(v===version.current){setData(null);setError(e.message);}}finally{if(v===version.current)setLoading(false);}
  }
  useEffect(()=>{void refresh();return()=>{++version.current}},[page,filter,query]);
  const locked=busy||!!pending||loading;
  function update(k,v){setForm(f=>({...f,[k]:v}));}
  async function send(operation){
    setBusy(true);
    try{
      const result=await request(operation.path,{method:'POST',body:operation.body});
      sessionStorage.removeItem(key);setPending(null);setForm(blank);setTarget(null);setHistory(null);
      notify(operation.body.status==='collected'?(result.already_recorded?'Cobro ya registrado.':'Cobro registrado y aplicado a la deuda.'):'Documento actualizado. No se registró un cobro.','success');await refresh();
    }catch(e){if(e.status>=400&&e.status<500&&![408,429].includes(e.status)){sessionStorage.removeItem(key);setPending(null);notify(e.message,'error');}else notify('Resultado incierto. Reintenta la misma operación antes de registrar otra.','error');}finally{setBusy(false);}
  }
  function schedule(path,body){const operation={path,body};sessionStorage.setItem(key,JSON.stringify(operation));setPending(operation);void send(operation);}
  function receive(e){e.preventDefault();if(locked||!data?.ready)return;const amount=Number(form.amount_clp),id=Number(form.account_id);if(!Number.isSafeInteger(amount)||amount<=0||!Number.isSafeInteger(id)||id<=0)return; if(!window.confirm('¿Confirmar recepción del cheque? No se reduce la deuda ni aumenta el efectivo.'))return;schedule('/credit/cheques',{...form,account_id:id,amount_clp:amount,request_id:newId()});}
  function choose(row){setTarget(row);setTransition(row.status==='received'?'deposited':'rejected');setReference('');setReason('');setConfirmed(false);}
  function change(e){e.preventDefault();if(locked||!target)return;if(transition==='collected'&&(!data?.collection_ready||!confirmed||!reference.trim()))return;if(!window.confirm(transition==='collected'?'¿Confirmas que el banco YA abonó el cheque completo? Se registrará un único abono.':'¿Registrar el nuevo estado del documento?'))return;schedule('/credit/cheques/'+target.id+'/status',{request_id:newId(),status:transition,reference:reference.trim()||null,reason:reason.trim()||null,...(transition==='collected'?{collection_confirmed:true}:{})});}
  async function showHistory(row){const v=++historyVersion.current;setHistory({id:row.id,events:null});try{const r=await request('/credit/cheques/'+row.id+'/events');if(v===historyVersion.current)setHistory({id:row.id,events:r.events});}catch(e){if(v===historyVersion.current)setHistory({id:row.id,error:e.message});}}
  return <section className="panel pad formstack">
    <div className="panel-heading"><div><h3>Cheques de clientes</h3><p>Documentos que respaldan ventas a crédito. No representan dinero disponible hasta confirmar el cobro.</p></div><button type="button" className="ghost" disabled={busy||loading} onClick={()=>void refresh()}>Actualizar</button></div>
    {error&&<p className="warning-box">{error}</p>}{data&&!data.ready&&<p className="warning-box">Falta instalar SQL 098 para gestionar cheques.</p>}{loading&&<p>Cargando documentos…</p>}{data?.ready&&!data.collection_ready&&<p className="helper">Para confirmar cobros falta SQL 099.</p>}
    {pending&&<div className="warning-box"><strong>Operación pendiente de confirmar</strong><p>Verifica el historial y reintenta el mismo identificador. No ingreses otro cheque mientras tanto.</p><button className="primary" disabled={busy} onClick={()=>void send(pending)}>Reintentar operación</button></div>}
    {data?.ready&&<>
    <form className="formstack" onSubmit={receive}><h4>Registrar cheque recibido</h4>
      <label>Venta a crédito<select value={form.account_id} required disabled={locked} onChange={e=>update('account_id',e.target.value)}><option value="">Seleccionar cuenta</option>{accounts.map(a=><option key={a.id} value={a.id}>Venta #{a.sale_id} · {a.client_name} · saldo {pesos(a.balance_clp)}</option>)}</select></label><small>Últimas 200 cuentas; el servidor verifica saldo y documentos ya registrados.</small>
      <div className="returns-choice-grid"><label>Banco<input required maxLength={80} value={form.bank_name} disabled={locked} onChange={e=>update('bank_name',e.target.value)}/></label><label>Número de cheque<input required maxLength={60} pattern="[0-9A-Za-z-]+" value={form.cheque_number} disabled={locked} onChange={e=>update('cheque_number',e.target.value)}/></label><label>Monto CLP<input type="number" min="1" step="1" required value={form.amount_clp} disabled={locked} onChange={e=>update('amount_clp',e.target.value)}/></label><label>Fecha del cheque<input type="date" required value={form.cheque_on} disabled={locked} onChange={e=>update('cheque_on',e.target.value)}/></label><label>Fecha prevista de cobro<input type="date" required value={form.expected_collection_on} disabled={locked} onChange={e=>update('expected_collection_on',e.target.value)}/></label></div>
      <button className="primary" disabled={locked}>Registrar recepción</button>
    </form>
    <h4>Seguimiento de documentos</h4>
    <div className="returns-choice-grid"><label>Buscar cliente, cheque o número de venta<input value={query} onChange={e=>{setQuery(e.target.value);setPage(1)}}/></label><label>Estado<select value={filter} onChange={e=>{setFilter(e.target.value);setPage(1)}}><option value="all">Todos</option>{Object.entries(labels).map(([k,v])=><option key={k} value={k}>{v}</option>)}</select></label></div>
    <div className="table-wrap"><table><thead><tr><th>Cheque / banco</th><th>Cliente / venta</th><th>Monto</th><th>Fecha cheque</th><th>Cobro previsto</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>{data.cheques.map(r=><tr key={r.id}><td>{r.cheque_number}<small className="sub">{r.bank_name}</small></td><td>{r.client_name}<small className="sub">Venta #{r.sale_id}</small></td><td>{pesos(r.amount_clp)}</td><td>{r.cheque_on}</td><td>{r.expected_collection_on}</td><td>{labels[r.status]}{['received','deposited'].includes(r.status)&&r.expected_collection_on<data.today?' · Vencido':''}{r.account_status!=='active'?' · Cuenta no vigente':''}</td><td>{['received','deposited'].includes(r.status)&&<button type="button" className="ghost mini" disabled={locked} onClick={()=>choose(r)}>Estado</button>}<button type="button" className="ghost mini" onClick={()=>void showHistory(r)}>Historial</button></td></tr>)}</tbody></table></div>
    {!data.cheques.length&&<p>No hay documentos para este filtro.</p>}
    <div className="role-nav"><button type="button" className="ghost" disabled={page<=1||loading} onClick={()=>setPage(p=>p-1)}>Anterior</button><span>Página {page} · {data.total} documentos</span><button type="button" className="ghost" disabled={page*50>=data.total||loading} onClick={()=>setPage(p=>p+1)}>Siguiente</button></div>
    {target&&<form className="formstack" onSubmit={change}><h4>Actualizar cheque #{target.cheque_number}</h4><label>Nuevo estado<select value={transition} disabled={locked} onChange={e=>{setTransition(e.target.value);setConfirmed(false)}}>{(target.status==='received'?['deposited','rejected','cancelled']:(data.collection_ready?['collected','rejected']:['rejected'])).map(s=><option key={s} value={s}>{labels[s]}</option>)}</select></label><label>Referencia<input required={['deposited','collected'].includes(transition)} maxLength={120} value={reference} disabled={locked} onChange={e=>setReference(e.target.value)}/></label><label>Motivo<textarea required={['rejected','cancelled'].includes(transition)} minLength={['rejected','cancelled'].includes(transition)?5:0} maxLength={250} value={reason} disabled={locked} onChange={e=>setReason(e.target.value)}/></label>{transition==='collected'&&<label className="credit-toggle"><input type="checkbox" checked={confirmed} disabled={locked} onChange={e=>setConfirmed(e.target.checked)}/> Confirmo que el banco abonó efectivamente {pesos(target.amount_clp)}. No es un ingreso de efectivo en gaveta.</label>}<button className="primary" disabled={locked||(transition==='collected'&&(!confirmed||!reference.trim()))}>Guardar estado</button><button type="button" className="ghost" disabled={busy} onClick={()=>setTarget(null)}>Cerrar</button></form>}
    {history&&<section className="formstack"><h4>Historial de cheque #{history.id}</h4>{history.error&&<p>{history.error}</p>}{history.events===null&&!history.error&&<p>Cargando…</p>}{history.events?.map(e=><p key={e.id}>{e.created_at} · {labels[e.new_status]} · {e.actor} {e.reference||''} {e.reason||''}</p>)}<button type="button" className="ghost" onClick={()=>{++historyVersion.current;setHistory(null)}}>Cerrar historial</button></section>}
    </>}
  </section>
}
