import {legacyMeasurementUnits} from './measurementUnits.js';
import React,{useEffect,useRef,useState} from 'react';
import CommercialPriceFields,{commercialPayload} from './CommercialPriceFields.jsx';
import {catalogBreakdown,commercialBreakdown,formatCommercial,formatCost,acquisitionMargin,marginLabel,acquisitionDate} from './productCatalog.js';
import ProductPriceHistory from './ProductPriceHistory.jsx';
function CommercialSummary({product,breakdown}){
 const a=product?.latest_acquisition,b=breakdown,m=acquisitionMargin(product||{},b);
 return <section className="commercial-summary" aria-label="Resumen comercial">
 <h4>Resumen comercial unitario</h4><dl>
 <div><dt>Costo neto de adquisición</dt><dd>{formatCost(a?.unit_base_clp)}</dd></div>
 <div><dt>Costo efectivo · última recepción</dt><dd>{formatCost(a?.unit_effective_clp)}</dd></div>
 <div><dt>Venta neta</dt><dd>{formatCommercial(b?.net,b?.unit)}</dd></div>
 <div><dt>IVA de venta</dt><dd>{formatCommercial(b?.vat,b?.unit)}</dd></div>
 <div><dt>Venta final</dt><dd>{formatCommercial(b?.final,b?.unit)}</dd></div>
 <div><dt>Margen referencial</dt><dd className="catalog-margin" data-negative={m<0}>{marginLabel(m)}</dd></div>
 </dl><p className="helper">{a?'Recepción #'+a.receipt_id+' · '+acquisitionDate(a):product&&!Object.hasOwn(product,'latest_acquisition')?'Costo no disponible en API.':'Sin costo registrado.'} El margen compara el último costo efectivo con el precio neto de venta en CLP; no es utilidad realizada.</p>
 {a&&a.unit_effective_clp==null&&<p className="helper">Costo efectivo no confirmado en la última recepción.</p>}
 {b?.net==null&&<p className="helper">Neto no confirmado; no se calcula margen.</p>}
 </section>;
}
export default function ProductEditor({product,request,onSaved,onBack,onLife,notify,backLabel='Volver a productos'}){
 const [unitOptions,setUnitOptions]=useState(legacyMeasurementUnits);
 useEffect(()=>{let active=true;if(!product)request('/products/units').then(r=>{if(active&&Array.isArray(r.units))setUnitOptions(r.units);}).catch(()=>{});return()=>{active=false;};},[request,product]);
 const [settings,setSettings]=useState(null),[settingsError,setSettingsError]=useState(''),[ready,setReady]=useState(false),[saving,setSaving]=useState(false),[uncertain,setUncertain]=useState(false),[revision,setRevision]=useState(0);const lock=useRef(false),lastSaved=useRef(null);const isNew=!product;const [legacyPrice,setLegacyPrice]=useState(String(product?.price_clp??''));
 useEffect(()=>{let active=true;request('/currency/settings').then(r=>{if(active)setSettings({...r.settings,commercial_enabled:r.catalog_commercial_enabled===true});}).catch(e=>{if(active)setSettingsError(e.message);}).finally(()=>{if(active)setReady(true);});return()=>{active=false;};},[request]);
 const blocked=!ready||(!settings?.commercial_enabled&&(product?.uf_sale_blocked||product?.price_unit==='UF'));
 async function save(e){e.preventDefault();if(lock.current||blocked||uncertain)return;const f=new FormData(e.currentTarget);const body={name:String(f.get('name')||'').trim(),sku:String(f.get('sku')||'').trim()||null,barcode:String(f.get('barcode')||'').trim()||null,generate_missing_sku:f.get('auto_sku')==='on',...commercialPayload(f)};
 if(!body.sku&&!body.barcode&&!body.generate_missing_sku){notify('Debes ingresar un SKU o código de barras.','error');return;}
 const fingerprint=JSON.stringify(body);if(lastSaved.current===fingerprint)return;
 lock.current=true;setSaving(true);let confirmed=false;
 try{if(isNew){body.stock_qty=0;body.sale_unit=String(f.get('unit'));}const r=await request(isNew?'/products':'/products/'+product.id+'/update',{method:'POST',body});confirmed=true;lastSaved.current=fingerprint;notify(isNew?'Producto creado sin existencias.':'Producto actualizado; cambio registrado en auditoría.','success');setRevision(n=>n+1);await onSaved(r.product_id||r.id||product?.id);}
 catch(err){if(confirmed){notify('Guardado confirmado; no se pudo actualizar la vista. Vuelve al catálogo antes de editar nuevamente.','error');setUncertain(true);}else if(!err.status||err.status>=500||err.status===408){setUncertain(true);notify('Resultado sin confirmar. Revisa el catálogo y el historial antes de volver a guardar; no se reenviará automáticamente.','error');}else notify(err.message,'error');}
 finally{lock.current=false;setSaving(false);}}
 return <div className="product-editor-page"><div className="section-intro"><div><p className="eyebrow">PRODUCTOS / PRECIOS</p><h2>{isNew?'Crear producto':product.name}</h2><p className="muted">Catálogo comercial único de la empresa, independiente de las bodegas.</p></div><div className="inline-actions"><button className="ghost" type="button" disabled={saving} onClick={onBack}>← {backLabel}</button>{product&&<button type="button" className="ghost" disabled={saving} onClick={onLife}>Hoja de vida</button>}</div></div>
 <div className="product-editor-grid"><section className="panel pad"><h3>{isNew?'Datos del producto':'Editar producto'}</h3><form className="formstack" onSubmit={save}><fieldset disabled={saving||uncertain}><label>Nombre<input name="name" required maxLength="120" defaultValue={product?.name||''}/></label><div className="field-row"><label>SKU<input name="sku" maxLength="50" defaultValue={product?.sku||''}/></label><label>Código de barras<input name="barcode" maxLength="50" defaultValue={product?.barcode||''}/></label></div>{!product?.sku&&<label className="product-auto-sku"><input type="checkbox" name="auto_sku"/> Asignar SKU interno si queda vacío</label>}
 {!ready?<p role="status">Consultando configuración comercial…</p>:settings?.commercial_enabled?<CommercialPriceFields product={product} settings={settings} renderSummary={draft=><CommercialSummary product={product} breakdown={commercialBreakdown(draft)}/>}/>:blocked?<p role="alert">Actualiza el backend para editar precios UF.</p>:<label>Precio de lista (CLP)<input name="price" type="number" min="0" max="1000000000" step="1" value={legacyPrice} onChange={e=>setLegacyPrice(e.target.value)} required/></label>}
 {ready&&!settings?.commercial_enabled&&product&&<CommercialSummary product={product} breakdown={legacyPrice!==''&&Number(legacyPrice)===Number(product.price_clp)?catalogBreakdown(product):{unit:'CLP',final:legacyPrice===''?null:Number(legacyPrice),net:null,vat:null}}/>}
 {settingsError&&<p className="warning-box">{settingsError} · Solo se conserva la edición CLP compatible con la API anterior.</p>}{isNew&&<label>Unidad<select name="unit">{unitOptions.map(u=><option key={u.code} value={u.code}>{u.label}</option>)}</select></label>}
 <p className="helper">{isNew?'El producto se crea con stock cero. Registra existencias desde Inventario o Recepción de mercadería.':'Este formulario no modifica existencias. Las ventas y cotizaciones anteriores conservan sus precios.'}</p>{uncertain&&<p role="alert" className="warning-box">Resultado pendiente de revisión. Vuelve al catálogo y comprueba el historial antes de iniciar otra edición.</p>}<button className="primary" disabled={saving||blocked||uncertain}>{saving?'Guardando…':isNew?'Crear producto':'Guardar cambios'}</button></fieldset></form></section>
 {product&&<ProductPriceHistory product={product} request={request} revision={revision}/>}</div></div>;
}
