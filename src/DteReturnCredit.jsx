import React,{useEffect,useState} from 'react';
import {pesos} from './api.js';
import DteCreditNotes from './DteCreditNotes.jsx';
export default function DteReturnCredit({request,target,onClose,onOpenDte}){
 const [data,setData]=useState(null),[error,setError]=useState(''),[loading,setLoading]=useState(true),[revision,setRevision]=useState(0);
 useEffect(()=>{let active=true;setLoading(true);setError('');setData(null);
 request('/dte/return-credit/'+target.kind+'/'+target.id).then(r=>{if(!active)return;if(r.source_kind!==target.kind||String(r.source_id)!==String(target.id)||String(r.sale_id)!==String(target.saleId))throw Error('El contexto no coincide con la devolución.');setData(r);}).catch(e=>{if(active)setError(e.message||'No se pudo consultar el documento.');}).finally(()=>{if(active)setLoading(false);});
 return()=>{active=false;};},[target.kind,target.id,target.saleId,revision]);
 return <section className="panel pad formstack">
 <div className="inline-actions"><h3>Nota de crédito · {target.kind==='customer_return'?'Devolución':'Ajuste'} #{target.id}</h3><button type="button" className="ghost" onClick={onClose}>Cerrar</button></div>
 {loading&&<p role="status">Consultando documento original…</p>}{error&&<p role="alert" className="warning-box">{error}</p>}
 {!loading&&<button type="button" className="ghost" onClick={()=>setRevision(v=>v+1)}>Actualizar contexto</button>}
 {data&&<><p>Venta #{data.sale_id} · {pesos(data.source.amount_clp)} · {data.source.reason}</p>
 {!data.eligible?<p className="warning-box">Esta operación no corresponde a una devolución con importe tributario elegible.</p>:!data.original?<><p className="warning-box">{data.attempt?'Existe un intento comercial sin original conciliado. Resuelve ese intento antes de preparar la nota.':'No hay factura o boleta original registrada. Vincula el documento que corresponda antes de preparar la nota.'}</p><button type="button" className="ghost" onClick={()=>onOpenDte(data.sale_id)}>Ver documentos de la venta</button></>:<>
 <p>Documento original: tipo {data.original.document_type} · Folio {data.original.folio} · {data.original.issue_on}</p>
 <DteCreditNotes key={data.original.id+'-'+target.kind+'-'+target.id} request={request} originalId={data.original.id} sourceFilter={{kind:target.kind,id:target.id}}/>
 </>}</>}
 <p className="helper">No modifica la devolución, el reembolso, las existencias ni la cuenta por cobrar. Emisión oficial todavía deshabilitada.</p>
 </section>;
}
