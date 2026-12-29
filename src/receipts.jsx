import {legacyMeasurementUnits} from './measurementUnits.js';
import {SectionNav,SectionNavItem} from './SectionNav.jsx';
import React, {useEffect,useMemo,useRef,useState} from 'react';
import {newId,pesos,qtyFormat} from './api.js';

import ReceiptXmlImport,{CompactSerialInput} from './ReceiptXmlImport.jsx';
import ReceiptSupplierPicker from './ReceiptSupplierPicker.jsx';
import {filterReceiptHistory,filterReceiptDates,historySupplierOptions,receiptDateRangeValid} from './receiptHistoryFilters.js';

import {TAX_TREATMENTS,receiptCostPreview} from './receiptCosts.js';
import './receipt-costs.css';

const unitMoney=value=>new Intl.NumberFormat('es-CL',{style:'currency',currency:'CLP',maximumFractionDigits:2}).format(value);
function CostBreakdown({cost,unit=false}){
  if(!cost)return null;
  return <dl className="receipt-cost-breakdown">
    <div><dt>Base sin IVA</dt><dd>{pesos(cost.base_clp)}</dd></div>
    <div><dt>IVA</dt><dd>{pesos(cost.vat_clp)}</dd></div>
    <div><dt>Total bruto</dt><dd className="receipt-cost-total">{pesos(cost.gross_clp)}</dd></div>
    {unit&&<div><dt>IVA unitario (aprox.)</dt><dd>{unitMoney(Number(cost.vat_clp)/Number(cost.quantity))}</dd></div>}
    {unit&&<div><dt>Bruto unitario (aprox.)</dt><dd>{unitMoney(Number(cost.gross_clp)/Number(cost.quantity))}</dd></div>}
    <div><dt>Costo de adquisición según tratamiento</dt><dd>{cost.effective_cost_clp==null?'Por determinar':pesos(cost.effective_cost_clp)}</dd></div>
    {unit&&<div><dt>Margen referencial (venta neta − costo)</dt><dd>{cost.reference_margin_clp==null?'Base o recuperación no confirmada':pesos(cost.reference_margin_clp)+' · '+Number(cost.reference_margin_percent).toLocaleString('es-CL')+'%'}</dd>{cost.sale_net_clp!=null&&<small>Venta neta referencial: {pesos(cost.sale_net_clp)}</small>}</div>}
  </dl>;
}
const storageKey='tito_pending_receipt';
const localDate=()=>new Date().toLocaleDateString('sv-SE',{timeZone:'America/Santiago'});

export default function ReceiptsPanel({products,request,onChange,notify}){
 const [unitOptions,setUnitOptions]=useState(legacyMeasurementUnits);
 useEffect(()=>{let active=true;request('/products/units').then(r=>{if(active&&Array.isArray(r.units))setUnitOptions(r.units);}).catch(()=>{});return()=>{active=false;};},[request]);

  const [supplier,setSupplier]=useState('');
  const [warehouses,setWarehouses]=useState([]),[warehouseId,setWarehouseId]=useState(''),[warehouseError,setWarehouseError]=useState('');
  const [suppliers,setSuppliers]=useState([]),[supplierError,setSupplierError]=useState(''),[costSupplier,setCostSupplier]=useState(''),[costProduct,setCostProduct]=useState(''),[costs,setCosts]=useState(null),[costError,setCostError]=useState(''),[costBusy,setCostBusy]=useState(false);
  const [docType,setDocType]=useState('factura');
  const [docNumber,setDocNumber]=useState('');
  const [date,setDate]=useState(localDate);
  const [search,setSearch]=useState('');
  const [showNew,setShowNew]=useState(false);
  const [lines,setLines]=useState([]);
  const [xml,setXml]=useState(null);
  const [mode,setMode]=useState('manual');
  const [review,setReview]=useState(null);
  const sending=useRef(false);
  const [receipts,setReceipts]=useState([]);const [costReady,setCostReady]=useState(null);
  const [selected,setSelected]=useState(null);
  const [section,setSection]=useState('new');
  const [historyFilters,setHistoryFilters]=useState({from:'',to:'',supplier:'',warehouse:'',document:''});
  const [historyReset,setHistoryReset]=useState(0);
  const [costFrom,setCostFrom]=useState(''),[costTo,setCostTo]=useState('');
  const detailTitle=useRef(null),returnButton=useRef(null),returnTarget=useRef(null);
  const historySuppliers=useMemo(()=>historySupplierOptions(receipts),[receipts]);
  const historyWarehouses=useMemo(()=>[...new Map(receipts.map(r=>[String(r.warehouse_id??'legacy'),r.warehouse_name||'Sin registro histórico'])).entries()],[receipts]);
  const historyRows=useMemo(()=>filterReceiptHistory(receipts,historyFilters),[receipts,historyFilters]);
  const costRows=useMemo(()=>filterReceiptDates(costs||[],costFrom,costTo),[costs,costFrom,costTo]);
  function setHistoryFilter(key,value){setHistoryFilters(old=>({...old,[key]:value}));}
  function resetHistory(){setHistoryFilters({from:'',to:'',supplier:'',warehouse:'',document:''});setHistoryReset(n=>n+1);}
  useEffect(()=>{if(selected){detailTitle.current?.focus();detailTitle.current?.scrollIntoView({block:'start'});}else if(returnTarget.current){const target=returnTarget.current;returnTarget.current=null;section==='history'&&target.isConnected?target.focus():returnButton.current?.focus();}},[selected,section]);
  const [busy,setBusy]=useState(false);
  const [loading,setLoading]=useState(false);
  const [pending,setPending]=useState(()=>{
    try{return JSON.parse(sessionStorage.getItem(storageKey)||'null');}catch{return null;}
  });
  const locked=busy||Boolean(pending);
  const modeLocked=locked||Boolean(review)||Boolean(xml)||lines.length>0;
  function chooseMode(next){if(modeLocked)return;setMode(next);if(next==='manual')setDocType('factura');}

  const results=useMemo(()=>products.filter(p=>[p.name,p.sku,p.barcode].some(v=>String(v??'').toLowerCase().includes(search.toLowerCase()))).filter(p=>!lines.some(l=>!l.new_product&&l.product_id===Number(p.id))).slice(0,8),[products,search,lines]);
  const breakdown=useMemo(()=>receiptCostPreview(lines,xml?.document),[lines,xml]);
  const total=breakdown.base_clp;

  async function load(){
    setLoading(true);
    try {const data=await request('/receipts');setReceipts(data.receipts||[]);setCostReady(data.cost_breakdown_ready===true);}
    catch(error){notify(error.message,'error');}
    finally{setLoading(false);}
  }
  async function loadSuppliers(){setSupplierError('');try{const d=await request('/receipts/suppliers');setSuppliers(d.suppliers||[]);}catch(e){setSupplierError(e.message);}}
  async function loadWarehouses(){setWarehouseError('');try{const d=await request('/warehouses');const active=(d.warehouses||[]).filter(w=>Number(w.is_active)===1);setWarehouses(active);setWarehouseId(old=>active.some(w=>String(w.id)===old)?old:'');}catch(e){setWarehouseError(e.message);}}
  useEffect(()=>{load();void loadSuppliers();void loadWarehouses();},[]);
  async function loadCosts(e){e.preventDefault();if(costBusy||!costSupplier)return;setCostBusy(true);setCostError('');setCosts(null);
    try{const d=await request('/receipts/supplier-costs?supplier_id='+encodeURIComponent(costSupplier)+(costProduct?'&product_id='+encodeURIComponent(costProduct):''));setCosts(d.costs||[]);}
    catch(e){setCostError(e.message);}finally{setCostBusy(false);}}


  function add(p){
    if(locked)return;
    if(lines.length>=80){notify('Máximo 80 productos por recepción.','error');return;}
    setLines(a=>[...a,{line_key:'existing-'+p.id,product_id:Number(p.id),product:p,quantity:'1',unit_cost_clp:'',serialText:''}]);
    setSearch('');
  }
  function addNew(e){
    e.preventDefault();
    if(locked)return;
    if(lines.length>=80){notify('Máximo 80 productos por recepción.','error');return;}
    const f=new FormData(e.currentTarget);
    const name=String(f.get('name')||'').trim();
    const sku=String(f.get('sku')||'').trim()||null;
    const barcode=String(f.get('barcode')||'').trim()||null;
    const price=Number(f.get('price_clp'));
    const unit=String(f.get('sale_unit')||'unidad');
    const serialControl=f.get('serial_control')==='on';if(serialControl&&unit!=='unidad'){notify('El control por serie requiere unidad.','error');return;}
    if(!name||name.length>120||!Number.isInteger(price)||price<0||price>1000000000){notify('Revisa el nombre y precio del producto.','error');return;}
    if(products.some(p=>p.name.trim().toLocaleLowerCase('es-CL')===name.toLocaleLowerCase('es-CL'))||
       lines.some(l=>l.new_product?.name.toLocaleLowerCase('es-CL')===name.toLocaleLowerCase('es-CL'))){
      notify('Ya existe un producto con ese nombre. Búscalo y selecciónalo para evitar duplicados.','error');return;
    }
    if((sku||barcode)&&([...products,...lines.filter(l=>l.new_product).map(l=>l.new_product)].some(p=>
       (sku&&p.sku===sku)||(barcode&&p.barcode===barcode)))){
      notify('Ya existe un producto con el mismo SKU o código de barras.','error');return;
    }
    setLines(a=>[...a,{line_key:'new-'+newId(),new_product:{name,sku,barcode,price_clp:price,sale_unit:unit,...(serialControl?{serial_control:true}:{})},quantity:'1',unit_cost_clp:''}]);
    setShowNew(false);setSearch('');
    notify('Producto nuevo agregado a esta recepción. Se creará al confirmar el ingreso.','info');
  }
  function change(id,key,value){setLines(a=>a.map(l=>l.line_key===id?{...l,[key]:value}:l));}
  function remove(id){setLines(a=>a.filter(l=>l.line_key!==id));}

  async function send(body){
    if(sending.current)return;sending.current=true;setBusy(true);
    try{
      const result=await request('/receipts',{method:'POST',body});
      sessionStorage.removeItem(storageKey);setPending(null);
      notify(result.already_recorded?'La recepción ya estaba registrada; no se duplicó el stock.':'Recepción #'+result.receipt_id+' registrada. Stock actualizado.'+(result.new_products_created?' '+result.new_products_created+' producto(s) nuevo(s) creados.':''),'success');
      setLines([]);setXml(null);setReview(null);setSupplier('');setWarehouseId('');setDocNumber('');setDocType('factura');setSearch('');setMode('manual');
      await Promise.all([load(),onChange()]);
    }catch(error){
      notify('No se pudo confirmar el resultado: '+error.message+'. Reintenta exactamente el mismo envío o verifica el historial antes de descartarlo.','error');
    }finally{sending.current=false;setBusy(false);}
  }
  function submit(e){
    e.preventDefault();
    if(locked||review)return;
    if(costReady!==true){notify('El desglose de costos aún no está disponible. Verifica la instalación de la migración.','error');return;}
    if(!breakdown.complete){notify('Completa los costos y el tratamiento de IVA de todos los productos.','error');return;}
    if(!lines.length){notify('Agrega al menos un producto.','error');return;}
    const s=Number(supplier);
    if(!s||!suppliers.some(p=>Number(p.id)===s)){setSupplierError('Selecciona un proveedor activo del catálogo.');return;}
    const destination=Number(warehouseId);if(!destination||!warehouses.some(w=>Number(w.id)===destination)){setWarehouseError('Selecciona la bodega de destino.');return;}
    const doc=docNumber.trim();
    if(docType==='sin_documento'&&doc){notify('Selecciona un tipo de documento.','error');return;}
    if(docType!=='sin_documento'&&!doc){notify('Indica el número de documento.','error');return;}
    const items=[];
    for(const line of lines){
      const qty=Number(line.quantity),cost=Number(line.unit_cost_clp);
      const unit=line.new_product?.sale_unit||line.product.sale_unit;
      const fractional=unit!=='unidad';
      if(!Number.isFinite(qty)||qty<=0||qty>1000000000||(!fractional&&!Number.isInteger(qty))||Math.abs(qty*1000-Math.round(qty*1000))>0.00001){
        notify('Revisa la cantidad de '+(line.new_product?.name||line.product.name)+'.','error');return;
      }
      if(line.unit_cost_clp===''||!Number.isInteger(cost)||cost<0||cost>1000000000){
        notify('Revisa el costo unitario de '+(line.new_product?.name||line.product.name)+'.','error');return;
      }
      const serials=String(line.serialText||'').split(/\r?\n/).map(s=>s.trim().toUpperCase()).filter(Boolean);
      const controlled=line.new_product?line.new_product.serial_control===true:Number(line.product.serial_control)===1;
      if(controlled&&(serials.length!==qty||serials.length>500||new Set(serials).size!==serials.length||serials.some(v=>Array.from(v).length>120||/[\p{Cc}\p{Cf}]/u.test(v)))){notify('Ingresa una serie distinta por unidad de '+(line.new_product?.name||line.product.name)+' (máximo 500).','error');return;}
      items.push({
        ...(line.new_product?{new_product:line.new_product}:{product_id:line.product_id}),
        quantity:qty,unit_cost_clp:cost,...(!xml?{tax_treatment:line.tax_treatment}:{}),...(controlled?{serial_numbers:serials}:{})
      });
    }
    const body={request_id:newId(),supplier_id:s,warehouse_id:destination,document_type:docType,document_number:doc||null,received_at:date,items,...(xml?{xml_base64:xml.raw}:{})};
    setReview({body,total,breakdown,rows:lines.map(l=>({key:l.line_key,name:(l.new_product||l.product).name,quantity:l.quantity,cost:l.unit_cost_clp,serials:String(l.serialText||'').split(/\r?\n/).filter(v=>v.trim()).length,isNew:Boolean(l.new_product)})),supplier:suppliers.find(p=>Number(p.id)===s)?.name,warehouse:warehouses.find(w=>Number(w.id)===destination)?.name});
  }
  function confirmReview(){
    if(locked||sending.current||!review)return;
    const body=review.body;
    try{sessionStorage.setItem(storageKey,JSON.stringify(body));}catch{notify('No se pudo guardar el intento local. Libera espacio o recarga antes de enviar.','error');return;}
    setPending(body);setReview(null);void send(body);
  }

  async function view(id,trigger){
    setBusy(true);
    try{const data=await request('/receipts/'+id);returnTarget.current=trigger;setSelected(data);}
    catch(error){notify(error.message,'error');}
    finally{setBusy(false);}
  }
  function discard(){
    if(!window.confirm('Solo descarta el intento después de comprobar que no se registró la recepción. ¿Descartar y habilitar un nuevo registro?'))return;
    sessionStorage.removeItem(storageKey);setPending(null);
  }

  return <div className="receipts-page">
    <div className="section-intro"><div><p className="eyebrow">INVENTARIO</p><h2>Mercadería</h2><p className="muted">Registra ingresos de mercadería y consulta recepciones y costos de adquisición.</p></div></div>
    <SectionNav label="Secciones de mercadería">
      {[['new','Nueva recepción'],['history','Historial de recepciones'],['costs','Costos por proveedor']].map(([key,label])=><SectionNavItem key={key} ref={key===section?returnButton:null} active={key===section} disabled={busy||showNew} onClick={()=>{setSelected(null);setSection(key);}}>{label}</SectionNavItem>)}
    </SectionNav>
    {pending&&section!=='new'&&<div className="receipt-alert"><strong>Recepción pendiente de confirmación.</strong> <button type="button" className="ghost mini" disabled={busy} onClick={()=>{setSelected(null);setSection('new');}}>Volver al registro pendiente</button></div>}
    <div className="receipt-view" hidden={section!=='new'||Boolean(selected)}>
    <section className="panel pad formstack"><h3>¿Cómo deseas ingresar la mercadería?</h3><div className="inline-actions" role="group" aria-label="Modalidad de recepción"><button type="button" className={mode==='manual'?'primary':'ghost'} disabled={modeLocked} aria-pressed={mode==='manual'} onClick={()=>chooseMode('manual')}>Ingreso manual</button><button type="button" className={mode==='xml'?'primary':'ghost'} disabled={modeLocked} aria-pressed={mode==='xml'} onClick={()=>chooseMode('xml')}>Importar XML</button><button type="button" className={mode==='sync'?'primary':'ghost'} disabled={modeLocked} aria-pressed={mode==='sync'} onClick={()=>chooseMode('sync')}>Sincronizar proveedor</button></div><p className="helper">{mode==='manual'?'Ingresa el proveedor, documento y productos recibidos.':mode==='xml'?'Importa el archivo y vincula sus líneas al inventario.':'Integración pendiente de identificar el proveedor y su API. Mientras tanto puedes obtener el XML y cargarlo directamente.'}</p>{mode==='sync'&&<button type="button" className="ghost" disabled={modeLocked} onClick={()=>chooseMode('xml')}>Usar archivo XML</button>}</section>
    {mode==='xml'&&!xml&&<ReceiptXmlImport request={request} products={products} onSupplierCreated={loadSuppliers} disabled={locked||lines.length>0} onApply={v=>{if(locked||lines.length)return;setXml(v);setSupplier(String(v.supplierId));setDocType('factura');setDocNumber(v.folio);setLines(v.lines);}}/>}
    {xml&&<section className="panel pad"><strong>Factura XML #{xml.folio} preparada · {xml.document.supplier_name}</strong><p className="helper">Cantidades y costos netos de la factura están bloqueados. Confirma recepción física completa o cancela este borrador. No admite recepción parcial.</p><button type="button" className="ghost" disabled={locked||Boolean(review)} onClick={()=>{setXml(null);setLines([]);setSupplier('');setDocType('sin_documento');setDocNumber('');}}>Cancelar borrador XML</button></section>}
    {(mode==='manual'||xml||pending)&&<section className="panel pad receipt-form">
      <div className="panel-heading"><div><h3>Nueva recepción</h3><p>El precio de venta del catálogo no cambiará.</p>{costReady===false&&<p role="alert">Falta instalar la migración de desglose de costos. No se pueden crear nuevas recepciones desde esta pantalla todavía.</p>}</div></div>
      {pending&&<div className="receipt-alert"><strong>Recepción pendiente de confirmación</strong><p>No crees otra recepción hasta verificar el resultado en el historial. Puedes reintentar con el mismo identificador; el servidor evita duplicar el stock.</p><div className="receipt-buttons"><button className="primary" disabled={busy} type="button" onClick={()=>send(pending)}>{busy?'Verificando…':'Reintentar mismo registro'}</button><button className="ghost" disabled={busy} onClick={discard}>Descartar tras verificar</button></div></div>}
      <form className="formstack" onSubmit={submit}><fieldset disabled={Boolean(review)} style={{border:0,padding:0,margin:0,minWidth:0,display:'contents'}}>
        <div className="receipt-fields">
          <ReceiptSupplierPicker suppliers={suppliers} value={supplier} required disabled={locked||!!xml||Boolean(review)} error={supplierError} fallbackLabel={xml?.document?.supplier_name} onChange={value=>{setSupplier(value);setSupplierError('');}}/>
          {!suppliers.length&&<p className="helper">Crea un proveedor activo en Fabricantes y proveedores. <button type="button" className="ghost mini" onClick={loadSuppliers} disabled={locked}>Actualizar proveedores</button></p>}
          <label>Bodega de destino<select required value={warehouseId} disabled={locked} aria-invalid={Boolean(warehouseError)} onChange={e=>{setWarehouseId(e.target.value);setWarehouseError('');}}><option value="">Seleccionar bodega</option>{warehouses.map(w=><option key={w.id} value={w.id}>{w.name}</option>)}</select>{warehouseError&&<small className="role-field-error" role="alert">{warehouseError}</small>}</label>
          {!warehouses.length&&<p className="helper">No hay ubicaciones activas disponibles. <button type="button" className="ghost mini" disabled={locked} onClick={loadWarehouses}>Actualizar bodegas</button></p>}
          <label>Fecha de recepción<input type="date" required value={date} disabled={locked} onChange={e=>setDate(e.target.value)}/></label>
          <label>Documento<select value={docType} disabled={locked||!!xml} onChange={e=>{setDocType(e.target.value);setDocNumber('');}}><option value="sin_documento">Sin documento</option><option value="factura">Factura</option><option value="guia">Guía de despacho</option><option value="boleta">Boleta</option></select></label>
          {docType!=='sin_documento'&&<label>Número de documento<input required maxLength={80} value={docNumber} disabled={locked||!!xml} onChange={e=>setDocNumber(e.target.value)} placeholder="Ej. 15234"/></label>}
        </div>
        {!xml&&<div className="receipt-product-picker">
          <div className="receipt-picker-heading"><label>Buscar producto<input type="search" value={search} disabled={locked} onChange={e=>setSearch(e.target.value)} placeholder="Nombre, SKU o código de barras…"/></label><button type="button" className="ghost receipt-new-button" disabled={locked} onClick={()=>setShowNew(true)}>+ Producto nuevo</button></div>
          {search.trim()&&<div className="receipt-search-results">{results.map(p=><button type="button" key={p.id} className="receipt-search-item" disabled={locked} onClick={()=>add(p)}><strong>{p.name}</strong><span>{p.sku||p.barcode||'Sin código'} · {qtyFormat(p.stock_qty)} {p.sale_unit} en stock</span><b>+ Agregar</b></button>)}{results.length===0&&<p className="muted">No hay productos disponibles con ese criterio.</p>}</div>}
          <p className="helper">Si el producto ya existe, selecciónalo. Si no está registrado, pulsa «+ Producto nuevo» para incorporarlo a esta misma recepción.</p>
        </div>}
        {lines.length===0?<div className="receipt-empty">Aún no hay productos agregados.</div>:<div className="receipt-items">
          {lines.map(l=>{
            const np=l.new_product;
            const product=np||l.product;
            const unit=product.sale_unit;
            return <div className="receipt-item" key={l.line_key}>
            <div className="receipt-item-title"><div><strong>{product.name}</strong>{np&&<span className="receipt-new-label">Nuevo</span>}<small>{product.sku||product.barcode||(np?'SKU interno automático':'Sin código')} · Stock actual {np?'0':qtyFormat(l.product.stock_qty)} {unit}</small><small>Precio de venta {np?'propuesto':'vigente'} de referencia: {pesos(product.price_clp)}{!np?' (no se modifica)':''}</small></div><button className="ghost mini" type="button" disabled={locked||!!xml} onClick={()=>remove(l.line_key)}>Quitar</button></div>
            <div className="receipt-item-values">
              <label>Cantidad ({unit})<input type="number" required min={unit==='unidad'?'1':'0.001'} step={unit==='unidad'?'1':'0.001'} max="1000000000" value={l.quantity} disabled={locked||!!xml} onChange={e=>change(l.line_key,'quantity',e.target.value)}/></label>
              <label>Costo unitario sin IVA (CLP){xml?' · XML':''}<input type="number" required min="0" step="1" max="1000000000" placeholder="0" value={l.unit_cost_clp} disabled={locked||!!xml} onChange={e=>change(l.line_key,'unit_cost_clp',e.target.value)}/></label>
              {!xml&&<label>Tratamiento de IVA<select required value={l.tax_treatment||''} disabled={locked} onChange={e=>change(l.line_key,'tax_treatment',e.target.value)}><option value="">Seleccionar tratamiento</option>{Object.entries(TAX_TREATMENTS).map(([key,label])=><option key={key} value={key}>{label}</option>)}</select></label>}
              {xml&&<p className="helper">{TAX_TREATMENTS[breakdown.rows.get(l.line_key)?.tax_treatment]||'Tratamiento XML por verificar'}</p>}
              {(np?np.serial_control===true:Number(l.product.serial_control)===1)&&(xml?<div style={{maxWidth:260}}><small className="sub">Números de serie</small><CompactSerialInput quantity={l.quantity} value={l.serialText} disabled={locked} onChange={v=>change(l.line_key,'serialText',v)}/></div>:<label>Números de serie (uno por línea)<textarea rows={4} value={l.serialText||''} disabled={locked} onChange={e=>change(l.line_key,'serialText',e.target.value)} placeholder="SERIE-001"/><small className="helper">Debe coincidir con la cantidad recibida. Las unidades ingresarán a la bodega seleccionada.</small></label>)}
              <div className="receipt-line-total"><small>Subtotal sin IVA</small><strong>{pesos(Math.round(Number(l.quantity)*Number(l.unit_cost_clp)))}</strong></div>
            </div>
            <CostBreakdown cost={breakdown.rows.get(l.line_key)} unit/>
          </div>;
          })}
        </div>}
        {breakdown.complete&&<CostBreakdown cost={breakdown}/>}
        <p className="helper">Ingresa el costo sin IVA después de descuentos por línea. IVA de 19% redondeado sobre la base afecta del documento y distribuido entre líneas. El tratamiento recuperable requiere respaldo; XML no confirma recuperabilidad. No se calcula margen si las bases de venta y compra no son comparables. Esta pantalla no emite documentos ante el SII.</p>
        <button type="submit" className="primary wide" disabled={locked||!lines.length}>{busy?'Registrando…':`Revisar recepción de ${lines.length} producto(s)`}</button>
      </fieldset></form>
    </section>}
    {review&&<section className="panel pad formstack"><h3>Revisar recepción antes de confirmar</h3><p className="helper">No se ha actualizado el inventario. Confirma que recibiste físicamente todas las cantidades.</p><p><strong>Proveedor:</strong> {review.supplier} · <strong>Bodega:</strong> {review.warehouse}</p><p>{review.body.document_type} {review.body.document_number||''} · Fecha de recepción: {review.body.received_at}</p><div className="table-wrap"><table><thead><tr><th>Producto</th><th>Cantidad</th><th>Costo unitario sin IVA</th><th>Series</th><th>Base</th><th>IVA</th><th>Bruto</th></tr></thead><tbody>{review.rows.map(r=><tr key={r.key}><td>{r.name}{r.isNew&&<small className="sub">Nuevo producto</small>}</td><td>{qtyFormat(r.quantity)}</td><td>{pesos(r.cost)}</td><td>{r.serials||'—'}{review.body.items[review.rows.indexOf(r)]?.serial_numbers?.length>0&&<small className="sub">{review.body.items[review.rows.indexOf(r)].serial_numbers.join(', ')}</small>}</td><td>{pesos(review.breakdown.rows.get(r.key).base_clp)}</td><td>{pesos(review.breakdown.rows.get(r.key).vat_clp)}</td><td>{pesos(review.breakdown.rows.get(r.key).gross_clp)}</td></tr>)}</tbody></table></div><CostBreakdown cost={review.breakdown}/><div className="inline-actions"><button type="button" className="ghost" disabled={locked} onClick={()=>setReview(null)}>Volver a editar</button><button type="button" className="primary" disabled={locked} onClick={confirmReview}>Confirmar ingreso y actualizar stock</button></div></section>}
    </div>
    <div className="receipt-view" hidden={section!=='history'||Boolean(selected)}>
    <section className="panel receipt-history-panel"><div className="panel-heading pad"><div><h3>Historial de recepciones</h3><p>Filtros sobre las últimas 100 recepciones disponibles.</p></div><button type="button" className="ghost" onClick={load} disabled={loading}>↻ Actualizar</button></div>
      <div className="receipt-history-filters">
        <label>Desde<input type="date" value={historyFilters.from} onChange={e=>setHistoryFilter('from',e.target.value)}/></label>
        <label>Hasta<input type="date" value={historyFilters.to} onChange={e=>setHistoryFilter('to',e.target.value)}/></label>
        <ReceiptSupplierPicker key={historyReset} suppliers={historySuppliers} value={historyFilters.supplier} label="Proveedor" onChange={value=>setHistoryFilter('supplier',value)}/>
        <label>Bodega<select value={historyFilters.warehouse} onChange={e=>setHistoryFilter('warehouse',e.target.value)}><option value="">Todas las bodegas</option>{historyWarehouses.map(([id,name])=><option key={id} value={id}>{name}</option>)}</select></label>
        <label>Documento / recepción<input type="search" value={historyFilters.document} placeholder="Buscar folio o # recepción" onChange={e=>setHistoryFilter('document',e.target.value)}/></label>
        <button type="button" className="ghost filter-reset" onClick={resetHistory}>Limpiar filtros</button>
      </div>
      {!receiptDateRangeValid(historyFilters.from,historyFilters.to)&&<p className="receipt-filter-note warning-box" role="alert">La fecha desde no puede ser posterior a hasta.</p>}
      <p className="receipt-filter-note helper" role="status">{loading?'Cargando recepciones…':historyRows.length+' de '+receipts.length+' recepciones cargadas'}</p>
      <div className="table-wrap"><table><thead><tr><th>#</th><th>Fecha recepción</th><th>Proveedor</th><th>Bodega de ingreso</th><th>Documento</th><th>Productos</th><th>Total bruto / costo histórico</th><th></th></tr></thead><tbody>{historyRows.map(r=><tr key={r.id}><td><strong>#{r.id}</strong></td><td>{r.received_at}</td><td>{r.supplier_name}<small className="sub">{r.supplier_id?'Proveedor vinculado':'Registro heredado'}</small></td><td>{r.warehouse_name||'Sin registro histórico'}</td><td>{r.document_type==='sin_documento'?'Sin documento':r.document_type+' '+(r.document_number||'')}</td><td>{r.item_count}</td><td><strong>{pesos(r.cost_breakdown?.gross_clp??r.total_cost_clp)}</strong>{!r.cost_breakdown&&<small className="sub">Sin desglose histórico</small>}</td><td><button type="button" className="ghost mini" disabled={busy} onClick={e=>view(r.id,e.currentTarget)}>Ver</button></td></tr>)}</tbody></table>{!loading&&!historyRows.length&&<p className="muted receipt-no-data">{receipts.length?'No hay recepciones con estos filtros.':'No hay recepciones cargadas.'}</p>}</div>
    </section>
    </div>
    <div className="receipt-view" hidden={section!=='costs'||Boolean(selected)}>
    <section className="panel pad receipt-history-panel"><h3>Historial de costos por proveedor</h3><p className="muted">Compras confirmadas con proveedor identificado; los costos provienen de las líneas originales de recepción (CLP).</p>
      <form className="compact-filters" onSubmit={loadCosts}><ReceiptSupplierPicker suppliers={suppliers} value={costSupplier} required disabled={costBusy} onChange={value=>{setCostSupplier(value);setCosts(null);setCostError('');}}/><label>Producto (opcional)<select value={costProduct} disabled={costBusy} onChange={e=>{setCostProduct(e.target.value);setCosts(null);}}><option value="">Todos los productos</option>{products.map(p=><option key={p.id} value={p.id}>{p.name} · {p.sku||'Sin SKU'}</option>)}</select></label><button className="ghost" disabled={costBusy||!costSupplier}>{costBusy?'Consultando…':'Consultar costos'}</button></form>
      <div className="receipt-cost-date-filter"><label>Desde<input type="date" value={costFrom} onChange={e=>setCostFrom(e.target.value)}/></label><label>Hasta<input type="date" value={costTo} onChange={e=>setCostTo(e.target.value)}/></label></div>
      {!suppliers.length&&<p className="helper">No hay proveedores activos cargados. <button type="button" className="ghost mini" disabled={costBusy} onClick={loadSuppliers}>Actualizar proveedores</button></p>}
      <p className="helper">Fechas aplicadas sobre hasta 100 líneas de costo devueltas por la consulta.</p>
      {!receiptDateRangeValid(costFrom,costTo)&&<p role="alert" className="warning-box">La fecha desde no puede ser posterior a hasta.</p>}
      {costError&&<p className="role-error" role="alert">{costError}</p>}
      {costs&&<div className="table-wrap"><table><thead><tr><th>Fecha</th><th>Recepción</th><th>Producto</th><th>Cantidad</th><th>Unitario registrado</th><th>Base / costo histórico</th><th>IVA</th><th>Bruto</th><th>Costo adquisición</th></tr></thead><tbody>{costRows.map(c=><tr key={c.line_id}><td>{c.received_at}</td><td>#{c.receipt_id}</td><td>{c.product_name_snapshot}</td><td>{qtyFormat(c.quantity)}</td><td>{pesos(c.unit_cost_clp)}</td><td>{pesos(c.line_total_clp)}{!c.cost_breakdown&&<small className="sub">Sin desglose histórico</small>}</td><td>{c.cost_breakdown?pesos(c.cost_breakdown.vat_clp):"—"}</td><td>{c.cost_breakdown?pesos(c.cost_breakdown.gross_clp):"—"}</td><td>{c.cost_breakdown?.effective_cost_clp!=null?pesos(c.cost_breakdown.effective_cost_clp):"Por determinar"}</td></tr>)}</tbody></table>{!costRows.length&&<p className="muted">No hay compras vinculadas para este filtro.</p>}</div>}
    </section>
    </div>
    {showNew&&<div className="modal-backdrop" onMouseDown={e=>{if(e.target===e.currentTarget)setShowNew(false);}}><div className="modal" role="dialog" aria-modal="true" aria-label="Agregar producto nuevo"><div className="modal-head"><h3>Nuevo producto para esta recepción</h3><button type="button" className="ghost close" onClick={()=>setShowNew(false)} aria-label="Cerrar">×</button></div>
      <form className="formstack" onSubmit={addNew}>
        <label>Nombre del producto<input name="name" required maxLength="120" defaultValue={search} placeholder="Ej. Tornillo 2 pulgadas"/></label>
        <div className="field-row"><label>SKU (opcional)<input name="sku" maxLength="50" placeholder="Código interno"/></label><label>Código de barras (opcional)<input name="barcode" maxLength="50" placeholder="Código del fabricante"/></label></div>
        <div className="field-row"><label>Precio de venta (CLP)<input type="number" name="price_clp" required min="0" max="1000000000" step="1" placeholder="2500"/></label><label>Unidad<select name="sale_unit" defaultValue="unidad">{unitOptions.map(u=><option key={u.code} value={u.code}>{u.label}</option>)}</select></label></div>
        <label className="receipt-serial-checkbox"><input type="checkbox" name="serial_control"/> Controlar por número de serie (solo unidad)</label>
        <p className="helper">El producto se crea cuando confirmes la recepción. Su cantidad y costo se ingresan en el listado junto con los demás productos. Si no tiene código, se genera un SKU interno.</p>
        <button type="submit" className="primary wide" disabled={locked}>Agregar a la recepción</button>
      </form>
    </div></div>}
    {selected&&<section className="panel pad receipt-detail-page" aria-labelledby="receipt-detail-title"><button type="button" className="ghost receipt-back" onClick={()=>setSelected(null)}>← Volver al historial</button><h3 id="receipt-detail-title" ref={detailTitle} tabIndex={-1}>Recepción #{selected.receipt.id}</h3>
      {selected.xml_source&&<p className="helper">Origen XML · DTE {selected.xml_source.document_type} · Folio {selected.xml_source.folio} · Emisor {selected.xml_source.issuer_rut}</p>}<div className="receipt-detail-meta"><p><strong>Proveedor:</strong> {selected.receipt.supplier_name}{selected.receipt.supplier_tax_id?' · '+selected.receipt.supplier_tax_id:''} <small>({selected.receipt.supplier_id?'Vinculado':'Registro heredado'})</small></p><p><strong>Bodega de ingreso:</strong> {selected.receipt.warehouse_name||'Sin registro histórico'}</p><p><strong>Fecha:</strong> {selected.receipt.received_at}</p><p><strong>Documento:</strong> {selected.receipt.document_type==='sin_documento'?'Sin documento':selected.receipt.document_type+' '+selected.receipt.document_number}</p><p><strong>Registró:</strong> {selected.receipt.entered_by_email}</p></div>
      <div className="receipt-detail-items">{selected.items.map(i=><article className="receipt-item" key={i.id}><strong>{i.product_name_snapshot}</strong>{i.sku&&<small className="sub">SKU: {i.sku}</small>}{i.serial_numbers?.length>0&&<p className="receipt-detail-series"><strong>Series:</strong> {i.serial_numbers.join(', ')}</p>}
      <dl className="receipt-detail-values"><div><dt>Cantidad</dt><dd>{qtyFormat(i.quantity)}</dd></div><div><dt>{i.cost_breakdown?"Costo unitario sin IVA":"Costo unitario registrado"}</dt><dd>{pesos(i.unit_cost_clp)}</dd></div><div><dt>Subtotal</dt><dd>{pesos(i.line_total_clp)}</dd></div><div><dt>Stock antes</dt><dd>{qtyFormat(i.stock_before)}</dd></div><div><dt>Stock después</dt><dd>{qtyFormat(i.stock_after)}</dd></div></dl>
      {i.cost_breakdown?<><p className="helper">{TAX_TREATMENTS[i.cost_breakdown.tax_treatment]} · Precio catálogo al recibir: {pesos(i.cost_breakdown.catalog_price_clp)}</p><CostBreakdown cost={i.cost_breakdown} unit/></>:<p className="helper">Sin desglose tributario histórico.</p>}
      </article>)}</div>
      {selected.receipt.cost_breakdown?<CostBreakdown cost={selected.receipt.cost_breakdown}/>:<div className="receipt-total"><span>Total registrado (sin desglose histórico)</span><strong>{pesos(selected.receipt.total_cost_clp)}</strong></div>}
    </section>}
  </div>;
}
