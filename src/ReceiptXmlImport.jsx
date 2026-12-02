import React,{useId,useState} from 'react';
import {newId,pesos} from './api.js';
const unitNames={UN:'unidad',UND:'unidad',UNIDAD:'unidad',U:'unidad',KG:'kg',KILO:'kg',KILOGRAMO:'kg',LT:'litro',L:'litro',LITRO:'litro'};
const unitOf=l=>unitNames[String(l.unit||'').trim().toUpperCase()]||null;
function toBase64(buffer){const bytes=new Uint8Array(buffer);let binary='';for(let i=0;i<bytes.length;i+=8192)binary+=String.fromCharCode(...bytes.subarray(i,i+8192));return btoa(binary);}
function ProductChoice({line,products,value,onChange,disabled}){
 const [open,setOpen]=useState(false),[query,setQuery]=useState(''),[active,setActive]=useState(0);
 const id=useId(),normalize=v=>String(v??'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
 const p=products.find(p=>String(p.id)===value),label=value==='new'?'Crear producto nuevo':p?p.name+' · '+(p.sku||p.barcode||'Sin código'):'';
 const matches=new Set(line.candidates||[]);
 const options=[{id:'new',label:'Crear producto nuevo'},...products.filter(p=>[p.name,p.sku,p.barcode].some(v=>normalize(v).includes(normalize(query.trim())))).sort((a,b)=>Number(matches.has(Number(b.id)))-Number(matches.has(Number(a.id)))).slice(0,40).map(p=>({id:String(p.id),label:p.name+' · '+(p.sku||p.barcode||'Sin código'),suggested:matches.has(Number(p.id))}))];
 function select(v){onChange(v);setOpen(false);setQuery('');setActive(0);}
 return <div style={{position:'relative',minWidth:240}} onBlur={e=>{if(!e.currentTarget.contains(e.relatedTarget)){setOpen(false);setQuery('');}}}>
 <input role="combobox" aria-label={'Identificar línea '+line.line} aria-autocomplete="list" aria-expanded={open} aria-controls={id} aria-activedescendant={open?id+'-'+Math.min(active,options.length-1):undefined} autoComplete="off" placeholder="Buscar nombre, SKU o código" disabled={disabled} value={open?query:label} onFocus={()=>{setOpen(true);setQuery('');setActive(0);}} onClick={()=>{if(!open){setOpen(true);setQuery('');setActive(0);}}} onChange={e=>{setOpen(true);setQuery(e.target.value);setActive(0);}} onKeyDown={e=>{if(e.key==='Escape'){setOpen(false);setQuery('');}else if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();if(!open){setOpen(true);setActive(0);}else setActive(n=>Math.max(0,Math.min(options.length-1,n+(e.key==='ArrowDown'?1:-1))));}else if(e.key==='Enter'&&open){e.preventDefault();select(options[Math.min(active,options.length-1)].id);}}}/>
 {open&&<div role="listbox" id={id} style={{marginTop:4,background:'#fff',border:'1px solid #d9e1e5',borderRadius:8,boxShadow:'0 8px 20px #0002',maxHeight:240,overflowY:'auto'}}>{options.map((o,i)=><div key={o.id} id={id+'-'+i} role="option" aria-selected={o.id===value} onMouseDown={e=>e.preventDefault()} onClick={()=>select(o.id)} onMouseEnter={()=>setActive(i)} style={{padding:'9px 12px',cursor:'pointer',color:'#17323b',background:i===active?'#e5f5ef':'#fff',borderBottom:'1px solid #edf1f2'}}>{o.suggested?'★ ':''}{o.label}</div>)}</div>}
 </div>;
}
export default function ReceiptXmlImport({request,products,onApply,onSupplierCreated,disabled}){
 const [preview,setPreview]=useState(null),[raw,setRaw]=useState(null),[rows,setRows]=useState([]),[error,setError]=useState(''),[busy,setBusy]=useState(false);
 const d=preview?.document;
 const defaults=l=>({choice:l.suggested_id?String(l.suggested_id):(l.candidates||[]).length?'':'new',price:'',sku:'',barcode:'',name:l.name,series:''});
 async function createSupplier(){if(disabled||busy||!raw||!preview?.can_create_supplier)return;if(!window.confirm('¿Agregar '+d.supplier_name+' (RUT '+d.issuer+') al catálogo de proveedores?'))return;setBusy(true);setError('');try{await request('/receipts/xml/supplier',{method:'POST',body:{xml_base64:raw,confirmed:true}});await onSupplierCreated?.();const p=await request('/receipts/xml/preview',{method:'POST',body:{xml_base64:raw}});setPreview(p);setRows(old=>p.document.items.map((l,i)=>old[i]?{...old[i],choice:l.suggested_id?String(l.suggested_id):old[i].choice}:defaults(l)));}catch(e){setError(e.message);}finally{setBusy(false);}}
 const norm=v=>String(v??'').trim().toLocaleLowerCase('es-CL');
 async function load(file){
  if(!file||disabled||busy)return;setBusy(true);setError('');setPreview(null);setRaw(null);setRows([]);
  try{if(file.size<1||file.size>524288)throw Error('Selecciona un XML de hasta 512 KiB.');const b=toBase64(await file.arrayBuffer());const p=await request('/receipts/xml/preview',{method:'POST',body:{xml_base64:b}});if(!p.document||!Array.isArray(p.document.items))throw Error('Vista previa inválida.');setRaw(b);setPreview(p);setRows(p.document.items.map(defaults));}catch(e){setError(e.message);}finally{setBusy(false);}
 }
 function change(i,patch){setRows(old=>old.map((r,j)=>j===i?{...r,...patch}:r));}
 function chooseProduct(i,value){change(i,{choice:value||'new'});}
 function apply(){
  try{setError('');if(!d||d.blockers.length||!preview.supplier_id)throw Error('Resuelve los bloqueos del documento.');const used=new Set(),newNames=new Set(),newCodes=new Set();const lines=d.items.map((l,i)=>{
   const r=rows[i],unit=unitOf(l);if(!unit)throw Error('Unidad XML no compatible en línea '+l.line+'.');
   if(!r.choice)throw Error('Selecciona un producto o Crear producto nuevo en cada línea.');
   const common={quantity:String(l.quantity),unit_cost_clp:String(l.unit_cost_clp),serialText:''};
   if(r.choice==='new'){
    const name=r.name.trim(),key=norm(name),price=Number(r.price),sku=r.sku.trim()||null,barcode=r.barcode.trim()||null;
    if(!name||r.series!=='none'||r.price===''||!Number.isInteger(price)||price<0||price>1000000000||name.length>120||newNames.has(key)||products.some(p=>p.name.trim().toLocaleLowerCase('es-CL')===key))throw Error('Revisa el precio, nombre o control de serie del producto nuevo en línea '+l.line+'.');
    for(const code of [sku,barcode].filter(Boolean)){const k=norm(code);if(code.length>50||newCodes.has(k)||products.some(p=>norm(p.sku)===k||norm(p.barcode)===k))throw Error('Código repetido o inválido en línea '+l.line+': '+code);newCodes.add(k);}
    newNames.add(key);
    return {...common,line_key:'xml-new-'+newId(),new_product:{name,sku,barcode,price_clp:price,sale_unit:unit}};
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
 {preview.can_create_supplier&&<div className="receipt-item"><strong>Proveedor no registrado</strong><p>¿Deseas agregar {d.supplier_name} · {d.issuer} al catálogo?{d.supplier_address?' Dirección: '+d.supplier_address:''}</p><button type="button" className="primary" disabled={disabled||busy} onClick={createSupplier}>Agregar proveedor y continuar</button></div>}
 <h3>Identificar productos de la factura</h3>
 <p className="helper">Busca por nombre, SKU o código de barras. Elige un producto existente o Crear producto nuevo. La selección determina la tabla inferior; los datos se guardan al confirmar la recepción.</p>
 <div className="table-wrap"><table><thead><tr><th>Producto XML / código proveedor</th><th>Cantidad</th><th>Costo neto</th><th>Identificación</th></tr></thead><tbody>{d.items.map((l,i)=>{const r=rows[i];const candidates=new Set(l.candidates||[]);const ordered=[...products].sort((a,b)=>Number(candidates.has(Number(b.id)))-Number(candidates.has(Number(a.id))));return <tr key={l.line}><td><strong>{l.line}. {l.name}</strong><small className="sub">{l.codes.map(c=>c.type+': '+c.value).join(' · ')||'Sin código'}</small><small className="sub">{l.suggested_id?'Equivalencia aprendida':candidates.size?'Posible coincidencia':'Sin coincidencia exacta'}</small></td><td>{l.quantity||'—'} {l.unit||'—'}</td><td>{l.unit_cost_clp===null?'Revisión':pesos(l.unit_cost_clp)}</td><td><ProductChoice line={l} products={ordered} value={r.choice} disabled={disabled||busy} onChange={v=>chooseProduct(i,v)}/></td></tr>;})}</tbody></table></div>
 {rows.some(r=>r.choice==='new')&&<><h3>Productos nuevos ({rows.filter(r=>r.choice==='new').length})</h3><p className="helper">El SKU es opcional: se genera automáticamente si lo dejas vacío. El código de proveedor se guarda por separado. Define el precio de venta sin cambiar el costo de compra. Si requiere serie, créalo primero con control de serie y vuelve a importar.</p><div className="table-wrap"><table style={{minWidth:900}}><thead><tr><th>Nombre</th><th>Código proveedor</th><th>SKU interno</th><th>Código de barras</th><th>Precio venta CLP</th><th>Control de serie</th></tr></thead><tbody>{d.items.map((l,i)=>{const r=rows[i];if(r.choice!=='new')return null;return <tr key={l.line}><td><input aria-label={'Nombre línea '+l.line} maxLength={120} value={r.name} disabled={disabled||busy} onChange={e=>change(i,{name:e.target.value})}/></td><td>{l.codes.map(c=>c.value).join(' · ')||'—'}</td><td><input aria-label={'SKU línea '+l.line} placeholder="Automático" maxLength={50} value={r.sku} disabled={disabled||busy} onChange={e=>change(i,{sku:e.target.value})}/></td><td><input aria-label={'Código barras línea '+l.line} maxLength={50} value={r.barcode} disabled={disabled||busy} onChange={e=>change(i,{barcode:e.target.value})}/></td><td><input aria-label={'Precio venta línea '+l.line} type="number" min="0" max="1000000000" step="1" value={r.price} disabled={disabled||busy} onChange={e=>change(i,{price:e.target.value})}/></td><td><select aria-label={'Control de serie línea '+l.line} disabled={disabled||busy} value={r.series} onChange={e=>change(i,{series:e.target.value})}><option value="">Seleccionar</option><option value="none">Sin serie</option><option value="required">Requiere serie</option></select>{r.series==='required'&&<small className="sub">Crea el producto con control de serie antes de recepcionar.</small>}</td></tr>;})}</tbody></table></div></>}

 <button type="button" className="primary" disabled={disabled||busy||d.blockers.length>0} onClick={apply}>Preparar recepción completa</button></>}
 </section>;
}
