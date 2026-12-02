import React,{useState} from 'react';
import {newId,pesos} from './api.js';
const unitNames={UN:'unidad',UND:'unidad',UNIDAD:'unidad',U:'unidad',KG:'kg',KILO:'kg',KILOGRAMO:'kg',LT:'litro',L:'litro',LITRO:'litro'};
const unitOf=l=>unitNames[String(l.unit||'').trim().toUpperCase()]||null;
function toBase64(buffer){const bytes=new Uint8Array(buffer);let binary='';for(let i=0;i<bytes.length;i+=8192)binary+=String.fromCharCode(...bytes.subarray(i,i+8192));return btoa(binary);}
export default function ReceiptXmlImport({request,products,onApply,disabled}){
 const [preview,setPreview]=useState(null),[raw,setRaw]=useState(null),[rows,setRows]=useState([]),[error,setError]=useState(''),[busy,setBusy]=useState(false);
 const d=preview?.document;
 async function load(file){
  if(!file||disabled||busy)return;setBusy(true);setError('');setPreview(null);setRaw(null);setRows([]);
  try{if(file.size<1||file.size>524288)throw Error('Selecciona un XML de hasta 512 KiB.');const b=toBase64(await file.arrayBuffer());const p=await request('/receipts/xml/preview',{method:'POST',body:{xml_base64:b}});if(!p.document||!Array.isArray(p.document.items))throw Error('Vista previa inválida.');setRaw(b);setPreview(p);setRows(p.document.items.map(l=>({choice:l.suggested_id?String(l.suggested_id):'',price:'',nonSerial:false,confirmed:false})));}catch(e){setError(e.message);}finally{setBusy(false);}
 }
 function change(i,patch){setRows(old=>old.map((r,j)=>j===i?{...r,...patch}:r));}
 function apply(){
  try{setError('');if(!d||d.blockers.length||!preview.supplier_id)throw Error('Resuelve los bloqueos del documento.');const used=new Set(),newNames=new Set();const lines=d.items.map((l,i)=>{
   const r=rows[i],unit=unitOf(l);if(!unit)throw Error('Unidad XML no compatible en línea '+l.line+'.');
   if(!r.choice||!r.confirmed)throw Error('Confirma la identificación de todas las líneas.');
   const common={quantity:String(l.quantity),unit_cost_clp:String(l.unit_cost_clp),serialText:''};
   if(r.choice==='new'){
    const name=l.name.trim(),key=name.toLocaleLowerCase('es-CL'),price=Number(r.price);
    if(!r.nonSerial||r.price===''||!Number.isInteger(price)||price<0||price>1000000000||name.length>120||newNames.has(key)||products.some(p=>p.name.trim().toLocaleLowerCase('es-CL')===key))throw Error('Revisa el precio, nombre o control de serie del producto nuevo en línea '+l.line+'.');
    newNames.add(key);
    return {...common,line_key:'xml-new-'+newId(),new_product:{name,sku:null,barcode:null,price_clp:price,sale_unit:unit}};
   }
   const p=products.find(x=>String(x.id)===r.choice);
   if(!p||p.sale_unit!==unit||used.has(p.id))throw Error('Producto repetido, inexistente o unidad incompatible en línea '+l.line+'.');
   used.add(p.id);return {...common,line_key:'xml-existing-'+p.id,product_id:Number(p.id),product:p};
  });onApply({supplierId:preview.supplier_id,folio:d.folio,raw,document:d,lines});setPreview(null);setRaw(null);setRows([]);
  }catch(e){setError(e.message);}
 }
 return <section className="panel pad formstack"><div><h3>Importar factura XML</h3><p className="muted">Carga una factura 33/34 del SII o de tu proveedor. Solo prepara la recepción, no cambia stock.</p></div>
 <label>Archivo XML<input type="file" accept=".xml,text/xml,application/xml" disabled={disabled||busy} onChange={e=>{const f=e.target.files?.[0];e.target.value='';void load(f);}}/></label>
 {busy&&<p>Analizando documento…</p>}{error&&<p role="alert" className="warning-box">{error}</p>}
 {d&&<><div><strong>Factura {d.type} · Folio {d.folio}</strong><p>{d.supplier_name} · {d.issuer} · {d.issue_on}</p><p>Receptor: {d.recipient} · Neto/exento: {pesos(d.net+d.exempt)} · IVA: {pesos(d.vat)} · Total: {pesos(d.total)}</p><p className="helper">Lectura de datos; no certifica firma ni aceptación del SII.</p></div>
 {d.blockers.map((b,i)=><p key={i} className="warning-box">{b}</p>)}
 {d.items.map((l,i)=>{const r=rows[i];const candidates=new Set(l.candidates||[]);const ordered=[...products].sort((a,b)=>Number(candidates.has(Number(b.id)))-Number(candidates.has(Number(a.id))));return <div key={l.line} className="receipt-item formstack"><strong>{l.line}. {l.name}</strong><small>{l.codes.map(c=>c.type+': '+c.value).join(' · ')||'Sin código'} · {l.quantity||'Sin cantidad'} {l.unit||'Sin unidad'} · Costo neto {l.unit_cost_clp===null?'Revisión':pesos(l.unit_cost_clp)} · Subtotal {pesos(l.amount)}</small><p className="helper">{l.suggested_id?'Equivalencia aprendida':candidates.size?'Posible coincidencia: confirma':'Sin coincidencia exacta: busca o crea'}</p><label>Producto del catálogo<select disabled={disabled||busy} value={r.choice} onChange={e=>change(i,{choice:e.target.value,confirmed:false,nonSerial:false})}><option value="">Seleccionar</option>{ordered.map(p=><option key={p.id} value={p.id}>{candidates.has(Number(p.id))?'★ ':''}{p.name} · {p.sku||p.barcode||'Sin código'}</option>)}<option value="new">Crear producto no serializado</option></select></label>{r.choice==='new'&&<><label>Precio de venta CLP (no costo)<input type="number" min="0" max="1000000000" step="1" value={r.price} disabled={disabled||busy} onChange={e=>change(i,{price:e.target.value,confirmed:false})}/></label><label style={{display:'flex'}}><input type="checkbox" checked={r.nonSerial} disabled={disabled||busy} onChange={e=>change(i,{nonSerial:e.target.checked,confirmed:false})}/> Confirmo que este producto no requiere número de serie. Si lo requiere, créalo y activa series antes de importar.</label></>}<label style={{display:'flex'}}><input type="checkbox" checked={r.confirmed} disabled={disabled||busy||!r.choice} onChange={e=>change(i,{confirmed:e.target.checked})}/> Confirmo esta identificación y unidad de medida.</label></div>;})}
 <button type="button" className="primary" disabled={disabled||busy||d.blockers.length>0} onClick={apply}>Preparar recepción completa</button></>}
 </section>;
}
