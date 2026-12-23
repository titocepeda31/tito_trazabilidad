import React,{useEffect,useRef,useState} from 'react';
import {newId,pesos} from './api.js';
import DteSaleTest from './DteSaleTest.jsx';
import DteCreditNotes from './DteCreditNotes.jsx';
export default function DteReturnCredit({request,target,onClose,onOpenDte}){
 const [data,setData]=useState(null),[error,setError]=useState(''),[loading,setLoading]=useState(true),[revision,setRevision]=useState(0);
 const [testBusy,setTestBusy]=useState(false),[testError,setTestError]=useState('');
 const testLock=useRef(false);
 async function emitTest(){
  if(data?.manual_test_allowed===false||testLock.current||!data?.test_enabled||data.test_note||data.test_original?.status!=='provider_confirmed')return;
  testLock.current=true;setTestBusy(true);setTestError('');
  try{
   const original=data.test_original;
   if(!original.xml_sha256){const xml=await request('/dte/sale-test/'+original.id+'/files/xml',{method:'POST',body:{}});if(xml.environment!=='development'||xml.production_enabled!==false||String(xml.folio)!==String(original.folio)||Number(xml.document_type)!==Number(original.document_type)||xml.kind!=='xml')throw Error('XML de prueba no reconocido.');}
   const root='/sales/'+data.sale_id+'/dte-test',op={document_type:61,quantities:[],return_id:Number(target.id)};
   const p=await request(root+'/preview',{method:'POST',body:op});
   if(p.environment!=='development'||p.production_enabled!==false||!p.enabled||Number(p.sale_id)!==Number(data.sale_id)||Number(p.document_type)!==61||Number(p.payload?.dte?.Encabezado?.Totales?.MntTotal)!==Number(data.source.amount_clp)||!(/^[a-f0-9]{64}$/.test(p.sha256)))throw Error('La nota no coincide con la devolución.');
   if(!window.confirm('¿Emitir nota de crédito de prueba por '+pesos(data.source.amount_clp)+' para la devolución #'+target.id+'? No es un documento oficial ni repite el reembolso.'))return;
   const res=await request(root+'/emit',{method:'POST',body:{...op,request_id:newId(),sha256:p.sha256,confirmed_test_only:true}});
   if(!res.ok||res.environment!=='development'||res.production_enabled!==false)throw Error('Resultado no reconocido. Consulta antes de reemitir.');
   if(res.status!=='provider_confirmed')setTestError('Resultado pendiente de confirmar. No reemitas.');
  }catch(e){setTestError(e.message||'No se pudo confirmar la nota. Revisa el estado antes de reintentar.');}
  finally{testLock.current=false;setTestBusy(false);setRevision(v=>v+1);}
 }
 useEffect(()=>{let active=true;setLoading(true);setError('');setData(null);
 request('/dte/return-credit/'+target.kind+'/'+target.id).then(r=>{if(!active)return;if(r.source_kind!==target.kind||String(r.source_id)!==String(target.id)||String(r.sale_id)!==String(target.saleId))throw Error('El contexto no coincide con la devolución.');setData(r);}).catch(e=>{if(active)setError(e.message||'No se pudo consultar el documento.');}).finally(()=>{if(active)setLoading(false);});
 return()=>{active=false;};},[target.kind,target.id,target.saleId,revision]);
 return <section className="panel pad formstack">
 <div className="inline-actions"><h3>Nota de crédito · {target.kind==='customer_return'?'Devolución':'Ajuste'} #{target.id}</h3><button type="button" className="ghost" disabled={testBusy} onClick={onClose}>Cerrar</button></div>
 {target.automaticResult&&<p role="status" className="warning-box">{target.automaticResult.message}{target.automaticResult.folio?' Folio '+target.automaticResult.folio:''}</p>}
 {loading&&<p role="status">Consultando documento original…</p>}{error&&<p role="alert" className="warning-box">{error}</p>}
 {!loading&&<button type="button" className="ghost" disabled={testBusy} onClick={()=>setRevision(v=>v+1)}>Actualizar contexto</button>}
 {data&&<><p>Venta #{data.sale_id} · {pesos(data.source.amount_clp)} · {data.source.reason}</p>
 {!data.eligible?<p className="warning-box">Esta operación no corresponde a una devolución con importe tributario elegible.</p>:!data.original&&data.test_original?<div className="formstack">
 <strong>Nota de crédito de desarrollo</strong>
 <p>Original de prueba: {Number(data.test_original.document_type)===33?'Factura':'Boleta'} · Folio {data.test_original.folio||'Pendiente'}. Importe a acreditar: {pesos(data.source.amount_clp)}.</p>
 <p className="helper">Se utilizan las líneas de la devolución registrada. No vuelve a modificar stock, caja ni reembolso. Documento no oficial.</p>
 {testError&&<p role="alert" className="warning-box">{testError}</p>}
 {data.test_note?<><p className="warning-box">{data.test_note.matches_return?(data.test_note.status==='provider_confirmed'?'Nota de crédito de prueba confirmada · Folio '+data.test_note.folio:'Nota de crédito pendiente de verificar. No reemitir.'):'Existe una nota que requiere revisión.'}</p>{data.test_note.matches_return&&<DteSaleTest returnId={target.kind==='customer_return'?Number(target.id):null} key={data.sale_id+'-'+data.test_note.id} request={request} saleId={data.sale_id} readOnly/>}</>:data.manual_test_allowed===false?<p>Consulta el resultado automático; no reemitir manualmente.</p>:<button type="button" className="primary" disabled={testBusy||!data.test_enabled||data.test_original.status!=='provider_confirmed'} onClick={emitTest}>{testBusy?'Procesando…':'Emitir nota de crédito de prueba'}</button>}
 </div>:!data.original?<><p className="warning-box">{data.attempt?'Existe un intento comercial sin original conciliado. Resuelve ese intento antes de preparar la nota.':'No hay factura o boleta original registrada. Vincula el documento que corresponda antes de preparar la nota.'}</p><button type="button" className="ghost" onClick={()=>onOpenDte(data.sale_id)}>Ver documentos de la venta</button></>:<>
 <p>Documento original: tipo {data.original.document_type} · Folio {data.original.folio} · {data.original.issue_on}</p>
 <DteCreditNotes key={data.original.id+'-'+target.kind+'-'+target.id} request={request} originalId={data.original.id} sourceFilter={{kind:target.kind,id:target.id}}/>
 </>}</>}
 <p className="helper">No modifica la devolución, el reembolso, las existencias ni la cuenta por cobrar. Emisión oficial todavía deshabilitada.</p>
 </section>;
}
