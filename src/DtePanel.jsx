import React,{useEffect,useRef,useState} from 'react';
import {newId,pesos} from './api.js';
import {TaxProductsPanel,DteTaxReview} from './DteTaxPanel.jsx';
import DteProviderPreview from './DteProviderPreview.jsx';
import DteCardPolicyPanel from './DteCardPolicyPanel.jsx';
import DteRegistry from './DteRegistry.jsx';
import DteSalesReview from './DteSalesReview.jsx';
import DteLookup from './DteLookup.jsx';
import DteSaleIssue from './DteSaleIssue.jsx';
import DteSaleTest from './DteSaleTest.jsx';
import DtePdfViewer from './DtePdfViewer.jsx';
import DteSandboxPanel from './DteSandboxPanel.jsx';
import DteLab from './DteLab.jsx';
import DteAttemptReviews from './DteAttemptReviews.jsx';
import DteDispatchGuides from './DteDispatchGuides.jsx';
import DteOriginalPanel,{DteOriginalRegister} from './DteOriginalPanel.jsx';
const types={33:'Factura electrónica',34:'Factura no afecta o exenta',39:'Boleta electrónica',41:'Boleta no afecta o exenta'};
const probeLabels={not_configured:'Clave de desarrollo no configurada en servidor',curl_unavailable:'Extensión cURL no disponible',invalid_server_configuration:'Configuración inválida',unreachable:'Sin conexión con el ambiente de desarrollo',provider_error:'Proveedor rechazó la consulta',unexpected_response:'Respuesta no reconocida',connected:'Conexión de desarrollo confirmada'};
function DevelopmentDocuments({request,initialSale}){
 const [type,setType]=useState(''),[sale,setSale]=useState(String(initialSale||'')),[folio,setFolio]=useState(''),[result,setResult]=useState(null),[error,setError]=useState(''),[busy,setBusy]=useState(false),[selected,setSelected]=useState(null);
 const version=useRef(0),detailRef=useRef(null),fileLock=useRef(false);
 const [fileBusy,setFileBusy]=useState(null),[pdf,setPdf]=useState(null);
 async function verifiedTestFile(row,kind){
  const r=await request('/dte/sale-test/'+row.id+'/files/'+kind,{method:'POST',body:{}});
  if(r.environment!=='development'||r.production_enabled!==false||String(r.folio)!==String(row.folio)||Number(r.document_type)!==Number(row.document_type)||r.kind!==kind||typeof r.base64!=='string'||r.base64.length>2796204||!Number.isInteger(r.byte_size)||r.byte_size<1||r.byte_size>2097152||!/^[a-f0-9]{64}$/.test(r.sha256))throw Error('Archivo no reconocido.');
  const bytes=Uint8Array.from(atob(r.base64),c=>c.charCodeAt(0));
  if(bytes.length!==r.byte_size||!globalThis.crypto?.subtle)throw Error('No se puede comprobar el archivo.');
  const digest=Array.from(new Uint8Array(await crypto.subtle.digest('SHA-256',bytes)),b=>b.toString(16).padStart(2,'0')).join('');
  if(digest!==r.sha256)throw Error('Huella de archivo no coincide.');
  if(kind==='pdf'&&!/^%PDF-[12]\.[0-9]/.test(new TextDecoder().decode(bytes.subarray(0,8))))throw Error('PDF no reconocido.');
  return bytes;
 }
 function downloadPdf(doc){const url=URL.createObjectURL(new Blob([doc.bytes],{type:'application/pdf'}));const link=document.createElement('a');link.href=url;link.download=doc.filename;link.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}
 async function openFile(row,mode){
  if(fileLock.current||busy||row.status!=='provider_confirmed'||!row.folio)return;
  fileLock.current=true;const generation=version.current;setFileBusy({id:row.id,mode});setError('');setSelected(null);if(mode==='view')setPdf(null);
  try{
   if(!row.xml_sha256)await verifiedTestFile(row,'xml');
   const bytes=await verifiedTestFile(row,'pdf');
   if(generation!==version.current)return;
   const doc={bytes,filename:'PRUEBA_NO_TRIBUTARIA_VENTA_'+row.sale_id+'_'+row.document_type+'_'+row.folio+'.pdf'};
   if(mode==='view')setPdf(doc);else downloadPdf(doc);
  }catch(e){if(generation===version.current)setError('No se pudo recuperar el PDF del folio '+row.folio+': '+e.message);}
  finally{fileLock.current=false;if(generation===version.current)setFileBusy(null);}
 }

 async function load(page=1,filters={type,sale,folio}){
  if(fileLock.current)return;
  const id=++version.current;setBusy(true);setError('');setSelected(null);setPdf(null);setResult(null);
  try{const query=new URLSearchParams({page:String(page)});if(filters.type)query.set('document_type',filters.type);if(filters.sale)query.set('sale_id',filters.sale.trim());if(filters.folio)query.set('folio',filters.folio.trim());const data=await request('/dte/sale-test?'+query.toString());if(data.environment!=='development'||data.production_enabled!==false||!Array.isArray(data.rows))throw Error('Registro de desarrollo no reconocido.');if(id===version.current)setResult({...data,filters});}
  catch(e){if(id===version.current)setError(e.status===404?'Actualiza el backend de cPanel para habilitar el listado de pruebas.':e.message);}
  finally{if(id===version.current)setBusy(false);}
 }
 useEffect(()=>{void load();return()=>{version.current++;};},[]);
 useEffect(()=>{if(selected)detailRef.current?.scrollIntoView({block:'start'});},[selected]);
 const testTypes={33:'Factura',39:'Boleta',61:'Nota de crédito'};
 return <section className="panel pad formstack">
  <div><h3>Documentos de desarrollo</h3><p className="helper">Facturas, boletas y notas de crédito de prueba asociadas a ventas. No son documentos oficiales del SII.</p></div>
  <form onSubmit={e=>{e.preventDefault();void load(1);}} style={{display:'flex',flexWrap:'wrap',gap:10,alignItems:'end'}}>
   <label>Tipo<select value={type} onChange={e=>setType(e.target.value)}><option value="">Todos</option><option value="33">Facturas</option><option value="39">Boletas</option><option value="61">Notas de crédito</option></select></label>
   <label>Venta #<input inputMode="numeric" pattern="[0-9]*" value={sale} onChange={e=>setSale(e.target.value)} placeholder="Todas"/></label>
   <label>Folio<input inputMode="numeric" pattern="[0-9]*" value={folio} onChange={e=>setFolio(e.target.value)} placeholder="Todos"/></label>
   <button className="primary" disabled={busy||!!fileBusy}>Buscar</button><button type="button" className="ghost" disabled={busy||!!fileBusy} onClick={()=>{setType('');setSale('');setFolio('');void load(1,{type:'',sale:'',folio:''});}}>Limpiar</button>
  </form>
  {busy&&<p role="status">Cargando documentos…</p>}{error&&<p role="alert" className="warning-box">{error}</p>}
  {result&&!result.ready&&<p className="warning-box">Falta instalar la migración 080.</p>}
  {result?.ready&&<><div className="table-wrap"><table><thead><tr><th>Documento</th><th>Folio de prueba</th><th>Fecha</th><th>Venta</th><th>Estado</th><th>Acción</th></tr></thead><tbody>{result.rows.map(row=><tr key={row.id}><td>{testTypes[row.document_type]||row.document_type}</td><td>{row.folio||'—'}</td><td>{row.issue_on}</td><td>#{row.sale_id}</td><td>{row.status==='provider_confirmed'?'Confirmado por proveedor':row.status==='reserved'?'Reservado · no reenviar':'Pendiente de verificar'}</td><td>{row.status==='provider_confirmed'&&row.folio?<div className="inline-actions" style={{flexWrap:'wrap',gap:6}}><button type="button" className="primary mini" disabled={busy||!!fileBusy} onClick={()=>openFile(row,'view')}>{fileBusy?.id===row.id&&fileBusy.mode==='view'?'Abriendo…':'Ver PDF'}</button><button type="button" className="ghost mini" disabled={busy||!!fileBusy} onClick={()=>openFile(row,'download')}>{fileBusy?.id===row.id&&fileBusy.mode==='download'?'Descargando…':'Descargar PDF'}</button></div>:<button type="button" className="ghost mini" disabled={busy||!!fileBusy} onClick={()=>{setPdf(null);setSelected(row);}}>Ver estado</button>}</td></tr>)}</tbody></table></div>{!result.rows.length&&<p>No hay documentos de prueba para estos filtros.</p>}<div className="inline-actions"><button className="ghost mini" disabled={busy||!!fileBusy||result.page<=1} onClick={()=>load(result.page-1,result.filters)}>Anterior</button><span>Página {result.page}</span><button className="ghost mini" disabled={busy||!!fileBusy||!result.more} onClick={()=>load(result.page+1,result.filters)}>Siguiente</button></div></>}
  {pdf&&<div><DtePdfViewer key={pdf.filename} bytes={pdf.bytes} filename={pdf.filename} onClose={()=>setPdf(null)} onDownload={()=>downloadPdf(pdf)} environment="development"/></div>}
  {selected&&<div ref={detailRef} style={{scrollMarginTop:20}}><div className="inline-actions"><strong>Documentos de prueba · Venta #{selected.sale_id}</strong><button className="ghost mini" onClick={()=>setSelected(null)}>Cerrar detalle</button></div><DteSaleTest key={selected.sale_id} request={request} saleId={selected.sale_id} readOnly/></div>}
 </section>;
}
export default function DtePanel({request,notify,onNavigate,initialSale='',initialIssue=false}){
 const [config,setConfig]=useState(null),[profile,setProfile]=useState({}),[screen,setScreen]=useState(initialIssue?(initialSale?'saleIssue':'salesReview'):'registry'),[target,setTarget]=useState(null),[form,setForm]=useState({business_activity:'',activity_code:'',commune:'',price_basis:'unknown',evidence_reference:''}),[sale,setSale]=useState(String(initialSale||'')),[type,setType]=useState('33'),[selected,setSelected]=useState(null),[rows,setRows]=useState([]),[page,setPage]=useState(1),[more,setMore]=useState(false),[filter,setFilter]=useState(''),[busy,setBusy]=useState(false),[error,setError]=useState(''),[uncertain,setUncertain]=useState(false),[probe,setProbe]=useState(null),[keyReady,setKeyReady]=useState(false),[reason,setReason]=useState('');
 const pending=useRef(null),sending=useRef(false),locked=busy||uncertain;
 async function loadConfig(){const d=await request('/dte/config');setProfile(d.profile||{});setConfig(d.config);setKeyReady(d.sandbox_key_configured);const c=d.config;setForm({business_activity:c?.issuer.business_activity||'',activity_code:c?.issuer.activity_code||'',commune:c?.issuer.commune||'',price_basis:c?.price_basis||'unknown',evidence_reference:c?.evidence_reference||''});}
 async function list(p=1,q=filter){const d=await request('/dte/documents?page='+p+(q?'&sale_id='+encodeURIComponent(q):''));setRows(d.rows||[]);setPage(p);setMore(Boolean(d.more));setScreen('list');}
 async function read(fn){setBusy(true);setError('');try{await fn();}catch(e){setError(e.message);}finally{setBusy(false);}}
 useEffect(()=>{read(loadConfig);},[]);
 async function view(id){const d=await request('/dte/documents/'+id);setSelected(d.document);setReason('');setScreen('detail');}
 async function command(op){if(sending.current)return;const active=pending.current||op;if(!active)return;pending.current=active;sending.current=true;setBusy(true);setError('');try{const d=await request(active.path,{method:'POST',body:active.body});if(!d.ok)throw Error('Resultado no confirmado');pending.current=null;setUncertain(false);notify('Registro actualizado.','success');if(active.kind==='config')await loadConfig();else if(active.kind==='create')await view(d.document_id);else await view(active.id);}catch(e){const unknown=!(e.status>=400&&e.status<500&&![408,429].includes(e.status));if(!unknown)pending.current=null;setUncertain(unknown);setError(unknown?'Resultado incierto; reintenta la misma solicitud.':e.message);}finally{sending.current=false;setBusy(false);}}
 const change=(k,v)=>setForm(old=>({...old,[k]:v}));
 function openLookup(row=null){setTarget(row);setScreen('lookup');}
 function openRegistry(row){if(row.origin==='sale_draft'&&['reserved','uncertain','provider_confirmed','rejected_review'].includes(row.emission_status)){setTarget(row);setScreen('saleIssue');return;}if(row.origin==='sale_draft'){read(()=>view(row.target_id));return;}setTarget(row);setScreen(row.origin==='guide_draft'?'guides':'originals');}
 const s=selected?.snapshot;
 return <div className="formstack"><div className="section-intro" style={{marginBottom:0}}><div><h2>Documentos tributarios</h2><p className="helper">Consulta documentos, borradores y pruebas por separado. Emisión oficial desde Tito deshabilitada.</p></div></div>
 {error&&<p className="warning-box" role="alert">{error}</p>}{uncertain&&<button className="primary" disabled={busy} onClick={()=>command()}>Reintentar misma solicitud</button>}
 <nav aria-label="Funciones tributarias" className="panel" style={{padding:12,display:'grid',gap:10}}>
 <div className="inline-actions" style={{flexWrap:'wrap'}}>
 {initialSale&&<button type="button" className={screen==='saleIssue'?'primary':'ghost'} disabled={locked} onClick={()=>{setTarget(null);setScreen('saleIssue');}}>Facturar venta #{initialSale}</button>}
 <button className={screen==='salesReview'?'primary':'ghost'} disabled={locked} onClick={()=>{setTarget(null);setScreen('salesReview');}}>Ventas por revisar</button>
 <button className={screen==='registry'?'primary':'ghost'} disabled={locked} onClick={()=>{setTarget(null);setScreen('registry');}}>Documentos comerciales</button>
 <button className={screen==='development'?'primary':'ghost'} disabled={locked} onClick={()=>{setTarget(null);setScreen('development');}}>Documentos de desarrollo</button>
 <button className={['list','new','detail'].includes(screen)?'primary':'ghost'} disabled={locked} onClick={()=>read(()=>list(1))}>Borradores</button>
 <button className={screen==='guides'?'primary':'ghost'} disabled={locked} onClick={()=>{setTarget(null);setScreen('guides');}}>Guías de despacho</button>
 </div>
 <details open={['originals','new','lookup','reviews','sandbox','config','card','tax'].includes(screen)||undefined}><summary style={{cursor:'pointer',fontWeight:700}}>Administración y configuración tributaria</summary><div className="inline-actions" style={{flexWrap:'wrap',paddingTop:10}}>
 <button className={screen==='originals'?'primary':'ghost'} disabled={locked} onClick={()=>{setTarget(null);setScreen('originals');}}>Originales registrados</button>
 <button className={screen==='new'?'primary':'ghost'} disabled={locked||!config} onClick={()=>setScreen('new')}>Nuevo borrador</button>
 <button className={screen==='lookup'?'primary':'ghost'} disabled={locked} onClick={()=>openLookup()}>Consultar en OpenFactura</button>
 <button className={screen==='reviews'?'primary':'ghost'} disabled={locked} onClick={()=>setScreen('reviews')}>Revisión de emisiones</button>
 <button className={screen==='sandbox'?'primary':'ghost'} disabled={locked} onClick={()=>setScreen('sandbox')}>Laboratorio de pruebas DTE</button>
 <button className={screen==='config'?'primary':'ghost'} disabled={locked} onClick={()=>read(async()=>{await loadConfig();setScreen('config');})}>Configuración tributaria</button>
 <button className={screen==='card'?'primary':'ghost'} disabled={locked} onClick={()=>setScreen('card')}>Pagos con tarjeta</button>
 <button className={screen==='tax'?'primary':'ghost'} disabled={locked} onClick={()=>setScreen('tax')}>Impuestos por producto</button>
 </div></details></nav>
 {screen==='development'&&<DevelopmentDocuments request={request} initialSale={initialSale}/>}

 {screen==='saleIssue'&&(target?.sale_id||initialSale)&&<DteSaleIssue key={target?.sale_id||initialSale} request={request} saleId={target?.sale_id||initialSale} onOpen={id=>read(()=>view(id))} onConfig={()=>read(async()=>{await loadConfig();setScreen('config');})} onCard={()=>setScreen('card')} onRegistry={()=>setScreen('registry')}/>}
 {screen==='salesReview'&&<DteSalesReview request={request} onOpen={saleId=>{setTarget({sale_id:saleId});setScreen('saleIssue');}}/>}
 {screen==='registry'&&<DteRegistry request={request} onOpen={openRegistry} onLookup={openLookup} initialSale={target?.sale_id||initialSale}/>}
 {screen==='lookup'&&<DteLookup key={target?.origin+'-'+target?.id} request={request} initialType={target?.document_type||'33'} initialFolio={target?.folio||''}/>}
 {screen==='originals'&&<DteOriginalPanel key={target?.target_id||'all'} request={request} initialOriginal={target?.target_id} initialSale={target?.sale_id}/>}
 {screen==='guides'&&<DteDispatchGuides key={target?.target_id||'all'} request={request} initialDispatch={target?.target_id} initialSale={target?.sale_id} initialSaleStatus={target?.sale_status}/>}
 {screen==='reviews'&&<DteAttemptReviews request={request}/>}
 {screen==='sandbox'&&<><DteLab request={request}/><details><summary>Pruebas anteriores (DTE 33)</summary><DteSandboxPanel request={request}/></details><DteLookup request={request} environment="development"/></>}
 {screen==='card'&&<DteCardPolicyPanel request={request} notify={notify}/>}
 {screen==='tax'&&<TaxProductsPanel request={request} notify={notify}/>}
 {screen==='config'&&<section className="panel pad formstack"><h3>Emisor y configuración</h3><p>{profile.legal_name||'Razón social pendiente'} · {profile.tax_id||'RUT pendiente'} · {profile.address||'Dirección pendiente'} · {profile.city||'Ciudad pendiente'}</p><button className="ghost" disabled={locked} onClick={()=>onNavigate('organizacion')}>Editar ficha empresa</button><form className="formstack" onSubmit={e=>{e.preventDefault();command({kind:'config',path:'/dte/config',body:{...form,request_id:newId(),expected_config_id:config?Number(config.id):null}});}}><label>Giro emisor<input required maxLength={80} value={form.business_activity} disabled={locked} onChange={e=>change('business_activity',e.target.value)}/></label><label>Código actividad SII<input required pattern="[0-9]{6}" maxLength={6} value={form.activity_code} disabled={locked} onChange={e=>change('activity_code',e.target.value)}/></label><label>Comuna emisor<input required maxLength={20} value={form.commune} disabled={locked} onChange={e=>change('commune',e.target.value)}/></label><label>Base de precios a confirmar<select value={form.price_basis} disabled={locked} onChange={e=>change('price_basis',e.target.value)}><option value="unknown">No confirmada</option><option value="gross">Precios incluyen impuestos</option><option value="net">Precios netos</option></select></label><label>Referencia / evidencia tributaria<input required maxLength={250} value={form.evidence_reference} disabled={locked} onChange={e=>change('evidence_reference',e.target.value)}/></label><button className="primary" disabled={locked}>Guardar nueva versión</button></form><h3>OpenFactura · desarrollo</h3><p>{keyReady?'Clave de desarrollo configurada en servidor.':'Falta configurar la clave de desarrollo en el servidor.'} No ingreses claves en el navegador.</p><button className="ghost" disabled={locked||!keyReady} onClick={()=>read(async()=>setProbe(await request('/dte/sandbox/check',{method:'POST',body:{}})))}>Comprobar conexión de desarrollo</button>{probe&&<p>{probeLabels[probe.status]||probe.status}{probe.sandbox_rut?' · RUT sandbox: '+probe.sandbox_rut:''}{probe.http_status?' · HTTP '+probe.http_status:''}</p>}<p className="helper">El contribuyente de desarrollo puede diferir de la empresa real. Esta consulta no emite documentos ni certifica autorización.</p></section>}
 {screen==='new'&&<section className="panel pad formstack"><h3>Preparar desde venta existente</h3><form className="formstack" onSubmit={e=>{e.preventDefault();command({kind:'create',path:'/dte/documents',body:{request_id:newId(),sale_id:Number(sale),document_type:Number(type),config_id:Number(config.id)}});}}><label>Número interno de venta<input required type="number" min="1" step="1" value={sale} disabled={locked} onChange={e=>setSale(e.target.value)}/></label><label>Tipo de documento<select value={type} disabled={locked} onChange={e=>setType(e.target.value)}><option value="33">33 · Factura</option><option value="34">34 · Factura no afecta o exenta</option><option value="39">39 · Boleta</option><option value="41">41 · Boleta no afecta o exenta</option></select></label><p>Se conserva un snapshot de venta y emisor/receptor. La factura requiere identidad histórica y datos tributarios completos. Si la venta se pagó con tarjeta, registra primero el comprobante en Pagos con tarjeta. Verificar que no exista documento emitido fuera del sistema. El total es comercial; impuestos pendientes de conciliación.</p><button className="primary" disabled={locked||!config}>Crear borrador interno</button></form></section>}
 {screen==='list'&&<section className="panel pad formstack"><h3>Registro interno</h3>{!config&&<p>Configura el emisor antes de crear un borrador.</p>}<form className="origin-search" onSubmit={e=>{e.preventDefault();read(()=>list(1));}}><input type="number" min="1" value={filter} onChange={e=>setFilter(e.target.value)} placeholder="Filtrar venta #"/><button className="ghost" disabled={locked}>Buscar</button></form>{rows.map(r=><div className="receipt-item" key={r.id}><strong>Borrador #{r.id} · {types[r.document_type]||r.document_type}</strong><p>Venta #{r.sale_id} · {pesos(r.commercial_total_clp)} · {r.status==='draft'?'Activo':'Descartado'}{r.sale_status!=='completed'?' · Venta no vigente':''}</p><button className="ghost" disabled={locked} onClick={()=>read(()=>view(r.id))}>Ver borrador</button></div>)}{!rows.length&&<p>Sin borradores registrados.</p>}<div className="inline-actions"><button className="ghost" disabled={locked||page<=1} onClick={()=>read(()=>list(page-1))}>Anterior</button><span>Página {page}</span><button className="ghost" disabled={locked||!more} onClick={()=>read(()=>list(page+1))}>Siguiente</button></div></section>}
 {screen==='detail'&&s&&<section className="panel pad formstack"><h3>Borrador interno #{selected.id} · {types[selected.document_type]}</h3><p>Venta #{selected.sale_id} · {selected.status==='draft'?'Activo':'Descartado'} · {selected.original?'Original declarado, folio '+selected.original.folio:'Sin folio SII'}</p>{selected.sale_status!=='completed'&&<p className="warning-box">Venta no vigente. Revisar antes de cualquier procesamiento futuro.</p>}<p>Emisor: {s.issuer.legal_name} · {s.issuer.rut}</p><p>Receptor: {s.recipient?s.recipient.name+' · '+(s.recipient.rut||'Sin RUT'):'Consumidor sin receptor identificado'}</p><div className="table-wrap"><table><thead><tr><th>Producto</th><th>Cantidad</th><th>Total comercial</th></tr></thead><tbody>{s.lines.map(l=><tr key={l.sale_item_id}><td>{l.product_name}</td><td>{l.quantity}</td><td>{pesos(l.subtotal_clp)}</td></tr>)}</tbody></table></div><strong>Total comercial: {pesos(s.commercial_total_clp)}</strong>{s.payment?.credit_reference&&<section className="panel pad"><h4>Factura a crédito</h4><p>Cuenta por cobrar #{s.payment.credit_reference.account_id} · Vencimiento {s.payment.credit_reference.due_date}</p><p>Importe original: {pesos(s.payment.credit_reference.original_total_clp)} · Crédito fijo CLP. Estado íntegramente pendiente al preparar; no crea otra deuda. Los abonos posteriores se registran en cobranza.</p></section>}{s.commercial_reference&&<section className="panel pad"><h4>Liquidación comercial histórica</h4><p>Operación {s.commercial_reference.operation_unit} · {s.commercial_reference.settlement_date}</p>{s.commercial_reference.operation_unit==='UF'&&<p>Acuerdo original: {s.commercial_reference.agreed_total_uf} UF · Tasa histórica: {s.commercial_reference.clp_per_uf} CLP/UF</p>}<p>Importe de venta registrado: {pesos(s.commercial_reference.total_clp)}. No se aplica UF actual ni se ajustan abonos. Revisión de impuestos y detalle fiscal pendientes.</p></section>}{s.card_evidence&&<p>Pago tarjeta registrado: {s.card_evidence.terminal_alias} · Operación {s.card_evidence.operation_reference} · Configuración #{s.card_evidence.policy_id}</p>}<p>No es documento tributario ni comprobante de pago.</p><DteTaxReview key={selected.id} request={request} notify={notify} documentId={selected.id} active={selected.status==='draft'&&selected.sale_status==='completed'&&!selected.original}/><DteProviderPreview key={'provider-'+selected.id} request={request} documentId={selected.id} documentType={selected.document_type} active={selected.status==='draft'&&selected.sale_status==='completed'&&!locked&&!selected.original}/><DteOriginalRegister key={'original-'+selected.id} request={request} notify={notify} document={selected} onRegistered={()=>view(selected.id)}/>{selected.status==='draft'&&!selected.original?<form className="formstack" onSubmit={e=>{e.preventDefault();if(window.confirm('¿Descartar solo el borrador? La venta no cambia.'))command({kind:'discard',id:selected.id,path:'/dte/documents/'+selected.id+'/discard',body:{reason:reason.trim()}});}}><label>Motivo de descarte<input required maxLength={500} value={reason} disabled={locked} onChange={e=>setReason(e.target.value)}/></label><button className="ghost" disabled={locked}>Descartar borrador</button></form>:selected.status==='discarded'?<p>Motivo: {selected.discard_reason}</p>:null}</section>}
 </div>;
}
