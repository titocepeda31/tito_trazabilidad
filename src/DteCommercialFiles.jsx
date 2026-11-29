import React,{useRef,useState} from 'react';

async function readFile(request,type,folio,rut,kind){
 const q=new URLSearchParams({type:String(type),folio:String(folio)});
 const r=await request('/dte/provider/files/'+kind+'?'+q.toString());
 if(r.environment!=='production'||r.source!=='openfactura'||String(r.document_type)!==String(type)||String(r.folio)!==String(folio)||r.issuer_rut!==rut||!r.xml_identity_checked||r.production_emission_enabled!==false||r.file_kind!==kind||r.filename!=='DTE_'+rut+'_'+type+'_'+folio+'.'+kind||!Number.isInteger(r.byte_size)||r.byte_size<1||r.byte_size>2097152||typeof r.base64!=='string'||r.base64.length>2796204||!/^[a-f0-9]{64}$/.test(r.sha256))throw Error('Archivo o identidad no reconocidos.');
 const bytes=Uint8Array.from(atob(r.base64),c=>c.charCodeAt(0));
 if(bytes.length!==r.byte_size)throw Error('Tamaño de archivo inconsistente.');
 if(!globalThis.crypto?.subtle)throw Error('Se requiere HTTPS para verificar el archivo.');
 const hash=Array.from(new Uint8Array(await crypto.subtle.digest('SHA-256',bytes)),b=>b.toString(16).padStart(2,'0')).join('');
 if(hash!==r.sha256)throw Error('Huella de archivo inconsistente.');
 if(kind==='pdf'&&!/^%PDF-[12]\.[0-9]/.test(new TextDecoder().decode(bytes.subarray(0,8))))throw Error('PDF no reconocido.');
 return {bytes,filename:r.filename};
}
function save(file){
 const url=URL.createObjectURL(new Blob([file.bytes],{type:'application/octet-stream'}));
 const a=document.createElement('a');
 try{a.href=url;a.download=file.filename;document.body.appendChild(a);a.click();}
 finally{a.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);}
}
export default function DteCommercialFiles({request,result}){
 const [busy,setBusy]=useState(false),[error,setError]=useState(''),[preview,setPreview]=useState(null);
 const running=useRef(false);
 async function run(kind,view=false){
  if(running.current)return;running.current=true;setBusy(true);setError('');
  try{
   const file=await readFile(request,result.document_type,result.folio,result.issuer_rut,kind);
   if(view){const Viewer=(await import('./DtePdfViewer.jsx')).default;setPreview({...file,Viewer});}
   else save(file);
  }catch(e){setError(e.message||'No se pudo recuperar el archivo.');}
  finally{running.current=false;setBusy(false);}
 }
 const Viewer=preview?.Viewer;
 return <div className="formstack">
 <h4>Archivos del documento</h4>
 <p className="helper">Recupera los originales de OpenFactura. El XML se coteja por emisor, tipo y folio; no se valida su firma ni se certifica aceptación SII. El PDF es la representación del proveedor.</p>
 <div className="inline-actions"><button type="button" className="primary" disabled={busy||!!preview} onClick={()=>run('pdf',true)}>Visualizar PDF</button><button type="button" className="ghost" disabled={busy} onClick={()=>run('pdf')}>Descargar PDF</button><button type="button" className="ghost" disabled={busy} onClick={()=>run('xml')}>Descargar XML</button></div>
 {busy&&<p role="status">Recuperando documento…</p>}{error&&<p role="alert" className="warning-box">{error}</p>}
 {Viewer&&<Viewer bytes={preview.bytes} filename={preview.filename} environment="production" onClose={()=>setPreview(null)} onDownload={()=>save(preview)}/>}
 <p className="helper">Para imprimir, abre el PDF original descargado. Los archivos se consultan bajo demanda; aún no se archivan en Tito.</p>
 </div>;
}
