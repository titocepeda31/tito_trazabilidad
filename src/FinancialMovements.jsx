import React,{useEffect,useRef,useState} from 'react';
import {pesos} from './api.js';
import {financialPeriodLabels,movementPath,validateMovementWindow,movementDate} from './financialMovements.js';
import {saleHistoryDocument} from './saleHistory.js';
import './financial-movements.css';

const kinds={all:'Todos los movimientos',sale:'Venta vigente',voided_sale:'Venta anulada',sale_return:'Devolución asociada',immediate:'Cobro inmediato',credit_payment:'Abono / pie de crédito',bank_transfer:'Transferencia recibida',advance:'Anticipo recibido',refund:'Reembolso confirmado'};
const methods={all:'Todos los medios',efectivo:'Efectivo',transferencia:'Transferencia',tarjeta:'Tarjeta',debito:'Débito',tarjeta_credito:'Tarjeta de crédito',cheque:'Cheque cobrado',credito:'Crédito',mixto:'Mixto',otro:'Otro',sin_identificar:'Sin identificar'};
const initial={q:'',kind:'all',method:'all',page:1};
function moneyDelta(value){return Number(value)===0?'—':pesos(value);}
export default function FinancialMovements({request,summary}){
  const [draft,setDraft]=useState('');
  const [criteria,setCriteria]=useState(initial);
  const [data,setData]=useState(null);
  const [loading,setLoading]=useState(true);
  const [error,setError]=useState('');
  const [retry,setRetry]=useState(0);
  const requestRef=useRef(request);requestRef.current=request;
  const seq=useRef(0);
  useEffect(()=>{
    const id=++seq.current;
    setLoading(true);setData(null);setError('');
    (async()=>{
      try{
        const result=await requestRef.current(movementPath({period:summary.scope,...criteria}));
        if(id===seq.current)setData(validateMovementWindow(result,summary));
      }catch(e){
        if(id===seq.current)setError(e?.status===404?'El backend aún no tiene el detalle de movimientos.':e.message||'No se pudieron consultar los movimientos.');
      }finally{if(id===seq.current)setLoading(false);}
    })();
    return ()=>{seq.current++;};
  },[summary,criteria,retry]);
  function apply(next){
    seq.current++;setData(null);setLoading(true);setError('');setCriteria(next);
  }
  function search(e){e.preventDefault();apply({...criteria,q:draft.trim(),page:1});}
  const page=data?.page??criteria.page;
  return <section className="finance-movement-panel pad" aria-label="Movimientos financieros">
    <div className="finance-movement-heading"><div><h4>Movimientos por cliente</h4><p className="muted">{financialPeriodLabels[summary.scope]} · ventas y dinero recibido se muestran por separado.</p></div></div>
    <form className="finance-movement-filters" onSubmit={search}>
      <label>Buscar cliente, RUT, folio o referencia<input type="search" maxLength={120} value={draft} onChange={e=>setDraft(e.target.value)} placeholder="Nombre, RUT, folio, referencia…"/></label>
      <label>Tipo<select value={criteria.kind} onChange={e=>apply({...criteria,kind:e.target.value,page:1})}>{Object.entries(kinds).map(([key,label])=><option key={key} value={key}>{label}</option>)}</select></label>
      <label>Medio de pago<select value={criteria.method} onChange={e=>apply({...criteria,method:e.target.value,page:1})}>{Object.entries(methods).map(([key,label])=><option key={key} value={key}>{label}</option>)}</select></label>
      <div className="finance-movement-actions"><button className="primary" type="submit">Buscar</button><button type="button" className="ghost" onClick={()=>{setDraft('');apply({...initial});}}>Limpiar</button></div>
    </form>
    {loading&&<p aria-live="polite" className="helper">Consultando movimientos…</p>}
    {error&&<div className="finance-error" role="alert">{error} <button type="button" className="ghost mini" onClick={()=>{setError('');setLoading(true);setRetry(n=>n+1);}}>Reintentar</button></div>}
    {data&&!loading&&<>
      <div className="finance-movement-totals" aria-live="polite">
        <span>Movimientos encontrados<strong>{data.totals.count}</strong></span><span>Variación de ventas<strong>{pesos(data.totals.sales_clp)}</strong></span><span>Cobros netos<strong>{pesos(data.totals.cash_clp)}</strong></span>
      </div>
      {data.movements.length?<div className="table-wrap finance-movement-scroll"><table>
        <thead><tr><th>Fecha</th><th>Cliente</th><th>Movimiento / referencia</th><th>Medio</th><th>Importe</th><th>Efecto venta</th><th>Efecto cobro</th><th>Operador</th></tr></thead>
        <tbody>{data.movements.map(row=><tr key={row.kind+':'+row.source_id+':'+(row.detail??'')}>
          <td>{movementDate(row)}{row.kind==='sale_return'&&<small>Fecha de devolución</small>}</td>
          <td><strong>{row.client_name||'Sin cliente identificado'}</strong>{row.client_rut&&<small>{row.client_rut}</small>}</td>
          <td><strong>{kinds[row.kind]||row.kind}</strong>
            {row.sale_id!=null&&<small>Venta #{row.sale_id}{row.sale_document?' · '+saleHistoryDocument(row):''}</small>}
            {row.quote_id!=null&&<small>Cotización #{row.quote_id}</small>}
            {row.reference&&<small>Ref. {row.reference}</small>}
            {row.related_sale_ids&&<small>Ventas vinculadas: {row.related_sale_ids}</small>}
            {row.detail&&<small>{row.detail}</small>}
          </td>
          <td>{methods[row.display_method]||'Sin identificar'}</td>
          <td>{pesos(row.amount_clp)}</td>
          <td>{moneyDelta(row.sales_delta_clp)}</td>
          <td>{moneyDelta(row.cash_delta_clp)}</td>
          <td>{row.operator||'—'}</td>
        </tr>)}</tbody>
      </table></div>:<p className="helper">No hay movimientos para estos filtros.</p>}
      <div className="finance-movement-pages"><button type="button" className="ghost mini" disabled={page<=1} onClick={()=>apply({...criteria,page:page-1})}>Anterior</button><span>Página {page} de {Math.max(1,Math.ceil(data.totals.count/data.page_size))}</span><button type="button" className="ghost mini" disabled={!data.has_next} onClick={()=>apply({...criteria,page:page+1})}>Siguiente</button></div>
      <p className="helper">Los depósitos múltiples se muestran una sola vez, en su fecha bancaria. Una aplicación de anticipo no es un nuevo cobro. Los totales de esta tabla corresponden a la búsqueda completa, no solo a esta página. Las devoluciones asociadas se incluyen según la fecha de la venta original.</p>
    </>}
  </section>;
}
