// Runs only after the commercial response has confirmed an existing operation.
// No commercial writes, polling, retries or official emission endpoints.
export async function emitDevelopmentDocument(request,{saleId,documentType,returnId=null,requestId}){
 try{
  if(!Number.isSafeInteger(saleId)||saleId<1||![33,39,61].includes(documentType)||!requestId||((documentType===61)!==(Number.isSafeInteger(returnId)&&returnId>0)))throw Error('Origen de desarrollo no válido.');
  if(documentType===61){
   const c=await request('/dte/return-credit/customer_return/'+returnId);
   if(Number(c.sale_id)!==saleId||Number(c.source_id)!==returnId||c.source_kind!=='customer_return'||c.production_emission_enabled!==false)throw Error('La devolución no coincide con el contexto.');
   const a=c.test_original;
   if(c.eligible&&!c.original&&!c.attempt&&!c.test_note&&a?.status==='provider_confirmed'&&!a.xml_sha256){
    const x=await request('/dte/sale-test/'+a.id+'/files/xml',{method:'POST',body:{}});
    if(x.environment!=='development'||x.production_enabled!==false||x.kind!=='xml'||Number(x.document_type)!==Number(a.document_type)||String(x.folio)!==String(a.folio))throw Error('No se confirmó el XML del original de prueba.');
   }
  }
  const r=await request('/sales/'+saleId+'/dte-test/auto',{method:'POST',body:{document_type:documentType,...(returnId?{return_id:returnId}:{}),request_id:requestId,confirmed_test_only:true}});
  if(!r.ok||r.environment!=='development'||r.production_enabled!==false||!['reserved','uncertain','provider_confirmed'].includes(r.status))throw Error('Resultado tributario no reconocido. Consulta el registro; no reenviar.');
  return {status:r.status,folio:r.folio??null,message:r.status==='provider_confirmed'?'Documento de desarrollo confirmado.':'Resultado tributario pendiente de verificar. No reenviar.'};
 }catch(e){return {status:'blocked_or_unknown',folio:null,message:(e.message||'No se confirmó la emisión de desarrollo.')+' La operación comercial permanece registrada. Consulta el estado antes de continuar.'};}
}
