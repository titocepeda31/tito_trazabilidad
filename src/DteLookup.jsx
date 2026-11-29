import React,{useRef,useState} from 'react';
import DteCommercialFiles from './DteCommercialFiles.jsx';
import DteCommercialMail from './DteCommercialMail.jsx';
const types={33:'Factura electrónica',34:'Factura exenta',39:'Boleta electrónica',41:'Boleta exenta',52:'Guía de despacho',56:'Nota de débito',61:'Nota de crédito'};
const statusLabels={accepted:'Aceptado',pending:'Pendiente de respuesta SII',rejected:'Rechazado',accepted_with_observations:'Aceptado con reparo'};
const errors={not_found:'OpenFactura no encontró el folio en este ambiente.',unauthorized:'OpenFactura no autorizó la consulta.',rate_limited:'Límite de consultas del proveedor. Intenta más tarde.',unreachable:'No se pudo establecer comunicación con OpenFactura.',unexpected_response:'Respuesta no reconocida. No se confirma el estado.',identity_mismatch:'La respuesta no coincide con el folio solicitado.',provider_error:'No se pudo consultar el documento.'};
export default function DteLookup({request,environment='production',initialType='33',initialFolio=''}){
 const [type,setType]=useState(String(initialType)),[folio,setFolio]=useState(String(initialFolio||'')),[busy,setBusy]=useState(false),[error,setError]=useState(''),[result,setResult]=useState(null);
 const running=useRef(false);
 const dev=environment==='development';
 async function lookup(e){
  e.preventDefault();if(running.current)return;
  running.current=true;setBusy(true);setError('');setResult(null);
  try{
   const params=new URLSearchParams({type,folio});
   const r=await request((dev?'/dte/sandbox/lookup':'/dte/provider/lookup')+'?'+params.toString());
   if(r.environment!==environment||r.source!=='openfactura'||String(r.document_type)!==type||String(r.folio)!==folio||r.production_emission_enabled!==false)throw Error('La consulta no corresponde al ambiente o documento solicitado.');
   setResult(r);
  }catch(e){setError(e.message||'No se pudo consultar el proveedor.');}
  finally{running.current=false;setBusy(false);}
 }
 return <section className="panel pad formstack">
 <h3>Consultar folio en OpenFactura</h3>
 <p className={dev?'warning-box':'helper'}>{dev?'Ambiente de desarrollo: solo folios de pruebas confirmadas de esta empresa.':'Ambiente comercial: consulta directa de documentos del emisor autorizado, aunque no estén registrados en Tito.'} No crea documentos ni modifica operaciones.</p>
 <form className="formstack" onSubmit={lookup}>
 <label>Tipo de documento<select value={type} disabled={busy} onChange={e=>{setType(e.target.value);setResult(null);setError('');}}>{Object.entries(types).map(([code,label])=><option key={code} value={code}>{code} · {label}</option>)}</select></label>
 <label>Folio<input required inputMode="numeric" pattern="[1-9][0-9]{0,9}" maxLength={10} value={folio} disabled={busy} onChange={e=>{setFolio(e.target.value);setResult(null);setError('');}}/></label>
 <button type="submit" className="primary" disabled={busy||!folio}>{busy?'Consultando proveedor…':'Consultar documento'}</button>
 </form>
 {error&&<p role="alert" className="warning-box">{error}</p>}
 {result&&<div className="receipt-item" role="status"><strong>{types[result.document_type]} · Folio {result.folio}</strong><p>Emisor: {result.issuer_rut} · {dev?'Desarrollo':'Comercial'}</p>
 {result.result==='found'?<><p><strong>Estado informado por OpenFactura: {statusLabels[result.sii_status]||'No reconocido'}</strong></p><p>{dev?'Resultado de prueba; no acredita emisión tributaria real.':'Consulta del proveedor, independiente del estado comercial de la venta.'}</p></>:<p className="warning-box">{errors[result.result]||'No se pudo confirmar el documento.'}</p>}
 {!dev&&['found','unexpected_response'].includes(result.result)&&<DteCommercialFiles key={result.document_type+'-'+result.folio+'-'+result.checked_at} request={request} result={result}/>}
 {!dev&&['found','unexpected_response'].includes(result.result)&&<DteCommercialMail key={'mail-'+result.document_type+'-'+result.folio+'-'+result.checked_at} request={request} result={result}/>}
 <small>Consulta: {new Date(result.checked_at).toLocaleString('es-CL',{timeZone:'America/Santiago'})}{result.http_status?' · HTTP '+result.http_status:''}</small>
 </div>}
 </section>;
}
