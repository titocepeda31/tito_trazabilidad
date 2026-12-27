import React,{useEffect,useRef,useState} from 'react';
import {newId,pesos} from './api.js';
import DteCommercialRecovery from './DteCommercialRecovery.jsx';
import DteSaleTest from './DteSaleTest.jsx';
const types={33:'Factura electrónica',34:'Factura exenta',39:'Boleta electrónica',41:'Boleta exenta'};
export default function DteSaleIssue({request,saleId,onOpen,onConfig,onCard,onRegistry}){
 const [data,setData]=useState(null),[type,setType]=useState(''),[busy,setBusy]=useState(false),[error,setError]=useState(''),[review,setReview]=useState(null),[confirmed,setConfirmed]=useState(false),[evidence,setEvidence]=useState(''),[prepared,setPrepared]=useState(null);
 const running=useRef(false),pendingDraft=useRef(null),pendingReview=useRef(null),pendingEmission=useRef(null);
 async function load(){
  const d=await request('/sales/'+saleId+'/dte-preparation');
  if(String(d.sale.id)!==String(saleId)||typeof d.production_emission_enabled!=='boolean')throw Error('Contexto de venta no confirmado.');
  setData(d);setType(String(d.draft?.document_type||d.card?.document_type|| (d.sale.credit_account_id?'33':'')));
  return d;
 }
 async function run(fn){if(running.current)return;running.current=true;setBusy(true);setError('');try{await fn();}catch(e){setError(e.message||'No se pudo completar la preparación.');}finally{running.current=false;setBusy(false);}}
 useEffect(()=>{run(load);},[saleId]);
 async function calculate(){
  setReview(null);setPrepared(null);setConfirmed(false);setEvidence('');
  let id=data.draft?.id;
  if(!id){
   const op=pendingDraft.current||{request_id:newId(),sale_id:Number(saleId),document_type:Number(type),config_id:data.config_id};pendingDraft.current=op;
   let r;try{r=await request('/dte/documents',{method:'POST',body:op});}catch(e){if(e.status>=400&&e.status<500&&![408,429].includes(e.status))pendingDraft.current=null;throw e;}
   if(!r.ok||!r.document_id)throw Error('No se confirmó el borrador. Revisa o reintenta la misma solicitud.');
   pendingDraft.current=null;id=r.document_id;await load();
  }
  const r=await request('/dte/documents/'+id+'/tax/preview',{method:'POST',body:{}});
  if(String(r.sale_id)!==String(saleId)||String(r.document_id)!==String(id))throw Error('Revisión no corresponde a la venta.');
  setReview(r);
 }
 async function prepare(){
  if(!review||review.calculation.status!=='reconciled'||!confirmed||!evidence.trim())return;
  const id=review.document_id;
  const op=pendingReview.current||{request_id:newId(),preview_hash:review.preview_hash,evidence_reference:evidence.trim(),confirmed:true};pendingReview.current=op;
  let r;try{r=await request('/dte/documents/'+id+'/tax/review',{method:'POST',body:op});}catch(e){if(e.status>=400&&e.status<500&&![408,429].includes(e.status))pendingReview.current=null;throw e;}
  if(!r.ok)throw Error('No se confirmó la revisión. Reintenta la misma solicitud.');
  pendingReview.current=null;
  const p=await request('/dte/documents/'+id+'/provider-preview',{method:'POST',body:{}});
  if(p.environment!=='local_preview'||p.transmission_enabled!==false||String(p.document_id)!==String(id)||!p.payload_sha256)throw Error('Solicitud no confirmada.');
  setPrepared(p);setConfirmed(false);
 }
 async function emit(){
  if(!prepared||!data.production_emission_enabled||data.emission_attempt)return;
  if(!pendingEmission.current){if(!window.confirm('¿Emitir oficialmente este documento por '+pesos(prepared.payload.dte.Encabezado.Totales.MntTotal)+'? Verifica que no exista otro DTE.'))return;pendingEmission.current={request_id:newId(),payload_sha256:prepared.payload_sha256,confirmed:true};}
  try{const r=await request('/dte/documents/'+prepared.document_id+'/emit',{method:'POST',body:pendingEmission.current});if(!r.ok||!r.attempt)throw Error('Resultado no confirmado. Consulta el intento, no emitas nuevamente.');pendingEmission.current=null;await load();}catch(e){await load().catch(()=>{});throw e;}
 }
 async function reconcile(){const a=data.emission_attempt;if(!a||a.status!=='provider_confirmed')return;const r=await request('/dte/commercial-attempts/'+a.id+'/reconcile',{method:'POST',body:{}});if(!r.ok||!r.original_id)throw Error('No se confirmó la conciliación. No emitas otro documento.');await load();}
 const attempt=data?.emission_attempt;
 const eligible=data&&!attempt&&data.sale.status==='completed'&&data.config_id&&!data.original&&(data.sale.payment_method!=='tarjeta'||data.card?.document_route==='tito');
 return <section className="panel pad formstack">
 <details className="dte-sale-development"><summary>Documento de desarrollo de esta venta</summary><p className="helper">Consulta de prueba. Las notas de crédito operativas se preparan desde una devolución confirmada.</p><DteSaleTest key={saleId} request={request} saleId={saleId} readOnly/></details>
 <h3>Facturar venta #{saleId}</h3><p>Selecciona el documento de esta venta. Los productos, cantidades y precios se toman del registro original.</p>
 {error&&<p role="alert" className="warning-box">{error}</p>}
 {busy&&<p role="status">Revisando datos tributarios…</p>}
 {!data&&!busy&&<button type="button" className="ghost" onClick={()=>run(load)}>Recargar venta</button>}
 {data&&<>
 <p><strong>{data.sale.client_name_snapshot||'Consumidor final'}</strong> · {data.sale.client_rut_snapshot||'Sin RUT'} · {pesos(data.sale.total_clp)} · {data.sale.payment_method}</p>
 {attempt&&!data.original&&<div className="receipt-item"><strong>Intento comercial #{attempt.id}</strong><p>{({reserved:'Envío reservado · consultar antes de continuar',provider_confirmed:'Folio confirmado por proveedor · pendiente cotejo',uncertain:'Resultado incierto · no reemitir',rejected_review:'Rechazo de validación · requiere revisión'})[attempt.status]||attempt.status}{attempt.folio?' · Folio '+attempt.folio:''}{attempt.provider_code?' · '+attempt.provider_code:''}</p><button type="button" className="ghost" disabled={busy} onClick={()=>run(load)}>Actualizar intento</button>{attempt.status==='provider_confirmed'&&<button type="button" className="primary" disabled={busy} onClick={()=>run(reconcile)}>Conciliar documento y vincular a venta</button>}<button type="button" className="ghost" disabled={busy} onClick={onRegistry} >Ver registro tributario</button>{attempt.status!=='provider_confirmed'&&<DteCommercialRecovery key={attempt.id} request={request} attempt={attempt} onRecovered={load}/>}</div>}
 {data.guide&&<div className="receipt-item"><strong>Guía de despacho asociada</strong><p>{data.guide.folio?'Folio '+data.guide.folio:'Sin folio confirmado'} · {data.guide.issue_on}</p><p>{data.guide.reconciliation?'XML conciliado. La factura incorporará automáticamente su referencia.':'Primero recupera y concilia la guía. No emitir otra.'}</p></div>}
 {data.original?<div className="receipt-item"><strong>{types[data.original.document_type]} · Folio {data.original.folio}</strong><p>Ya existe un original registrado. No emitir otro.</p><button type="button" className="ghost" onClick={onRegistry}>Ver documentos de la venta</button></div>:<>
 {data.sale.status!=='completed'&&<p className="warning-box">Venta no vigente. No se prepara otro documento.</p>}
 {!data.config_id&&<><p>Falta configuración tributaria.</p><button type="button" className="ghost" onClick={onConfig}>Configurar emisor</button></>}
 {data.sale.payment_method==='tarjeta'&&!data.card&&<><p>Registra primero el comprobante de tarjeta y su ruta tributaria.</p><button type="button" className="ghost" onClick={onCard}>Registrar comprobante</button></>}
 {data.card&&data.card.document_route!=='tito'&&<p className="warning-box">Documento externo o voucher válido como boleta. No preparar duplicado. {data.card.external_folio?'Folio '+data.card.external_folio:''}</p>}
 {eligible&&<>
 <label>Tipo de documento<select value={type} disabled={busy||!!data.draft||!!pendingDraft.current} onChange={e=>setType(e.target.value)}><option value="">Selecciona</option>{Object.entries(types).filter(([id])=>(!data.sale.credit_account_id||['33','34'].includes(id))&&(!data.guide||['33','34'].includes(id))&&(!data.card||String(data.card.document_type)===id)).map(([id,label])=><option key={id} value={id}>{id} · {label}</option>)}</select></label>
 {data.draft&&<p>Borrador existente #{data.draft.id}. Se reutiliza, no se duplica.</p>}
 <div className="inline-actions"><button type="button" className="primary" disabled={busy||!type||!!pendingReview.current} onClick={()=>run(calculate)}>Calcular impuestos y preparar</button>{data.draft&&<button type="button" className="ghost" disabled={busy} onClick={()=>onOpen(data.draft.id)}>Ver borrador completo</button>}</div>
 {review&&<section className="receipt-item formstack"><h4>Revisión de importes</h4><p>Neto: {pesos(review.calculation.net_clp)} · IVA: {pesos(review.calculation.vat_clp)} · Exento: {pesos(review.calculation.exempt_clp)}</p><strong>Total: {pesos(review.calculation.total_clp)}</strong>
 {review.calculation.issues?.map((issue,i)=><p key={i} className="warning-box">{String(issue)}</p>)}
 <div className="table-wrap"><table><thead><tr><th>Producto</th><th>Clasificación</th><th>Total</th></tr></thead><tbody>{review.lines.map(l=><tr key={l.sale_item_id}><td>{l.product_name}</td><td>{l.treatment}</td><td>{pesos(l.commercial_clp)}</td></tr>)}</tbody></table></div>
 {review.calculation.status==='reconciled'&&!prepared&&<><label>Referencia de revisión<input value={evidence} maxLength={250} disabled={busy||!!pendingReview.current} onChange={e=>setEvidence(e.target.value)} placeholder="Respaldo de revisión tributaria"/></label><label><input type="checkbox" checked={confirmed} disabled={busy||!!pendingReview.current} onChange={e=>setConfirmed(e.target.checked)}/> Confirmo clasificación y montos; no existe otro documento para esta venta.</label><button type="button" className="primary" disabled={busy||!confirmed||!evidence.trim()} onClick={()=>run(prepare)}>Guardar revisión y preparar solicitud</button></>}
 {review.calculation.status!=='reconciled'&&<p>Corrige las observaciones antes de continuar.</p>}
 </section>}
 {prepared&&<div className="receipt-item"><strong>Solicitud preparada · sin emisión</strong><p>Revisión #{prepared.review_id}. Total {pesos(prepared.payload.dte.Encabezado.Totales.MntTotal)}. Todavía no tiene folio oficial.</p>{prepared.guide_reference&&<p>Referencia automática DTE 52 · Folio {prepared.guide_reference.folio} · {prepared.guide_reference.issue_on}</p>}<button type="button" className="ghost" onClick={()=>onOpen(prepared.document_id)}>Abrir detalle</button><button type="button" className="primary" disabled={busy||!data.production_emission_enabled||!!pendingEmission.current} onClick={()=>run(emit)}>Emitir documento oficial</button>{pendingEmission.current&&<button type="button" className="ghost" disabled={busy} onClick={()=>run(load)}>Consultar resultado</button>}</div>}
 </>}
 </>}
 </>}
 {data&&!data.emission_registry_ready&&<p className="helper">Instala SQL 061 para disponer del registro de intentos.</p>}{!data?.production_emission_enabled&&<p className="warning-box">Emisión oficial deshabilitada en esta versión. La preparación no envía documentos a OpenFactura.</p>}
 </section>;
}
