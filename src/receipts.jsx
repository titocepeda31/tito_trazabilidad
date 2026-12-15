import React, {useEffect,useMemo,useRef,useState} from 'react';
import {newId,pesos,qtyFormat} from './api.js';

import ReceiptXmlImport,{CompactSerialInput} from './ReceiptXmlImport.jsx';

const storageKey='tito_pending_receipt';
const localDate=()=>new Date().toLocaleDateString('sv-SE',{timeZone:'America/Santiago'});

export default function ReceiptsPanel({products,request,onChange,notify}){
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
  const [receipts,setReceipts]=useState([]);
  const [selected,setSelected]=useState(null);
  const [busy,setBusy]=useState(false);
  const [loading,setLoading]=useState(false);
  const [pending,setPending]=useState(()=>{
    try{return JSON.parse(sessionStorage.getItem(storageKey)||'null');}catch{return null;}
  });
  const locked=busy||Boolean(pending);
  const modeLocked=locked||Boolean(review)||Boolean(xml)||lines.length>0;
  function chooseMode(next){if(modeLocked)return;setMode(next);if(next==='manual')setDocType('factura');}

  const results=useMemo(()=>products.filter(p=>[p.name,p.sku,p.barcode].some(v=>String(v??'').toLowerCase().includes(search.toLowerCase()))).filter(p=>!lines.some(l=>!l.new_product&&l.product_id===Number(p.id))).slice(0,8),[products,search,lines]);
  const total=lines.reduce((s,l)=>s+Math.round(Number(l.quantity)*Number(l.unit_cost_clp)),0);

  async function load(){
    setLoading(true);
    try {const data=await request('/receipts');setReceipts(data.receipts||[]);}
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
        quantity:qty,unit_cost_clp:cost,...(controlled?{serial_numbers:serials}:{})
      });
    }
    const body={request_id:newId(),supplier_id:s,warehouse_id:destination,document_type:docType,document_number:doc||null,received_at:date,items,...(xml?{xml_base64:xml.raw}:{})};
    setReview({body,total,rows:lines.map(l=>({key:l.line_key,name:(l.new_product||l.product).name,quantity:l.quantity,cost:l.unit_cost_clp,serials:String(l.serialText||'').split(/\r?\n/).filter(v=>v.trim()).length,isNew:Boolean(l.new_product)})),supplier:suppliers.find(p=>Number(p.id)===s)?.name,warehouse:warehouses.find(w=>Number(w.id)===destination)?.name});
  }
  function confirmReview(){
    if(locked||sending.current||!review)return;
    const body=review.body;
    try{sessionStorage.setItem(storageKey,JSON.stringify(body));}catch{notify('No se pudo guardar el intento local. Libera espacio o recarga antes de enviar.','error');return;}
    setPending(body);setReview(null);void send(body);
  }

  async function view(id){
    setBusy(true);
    try{const data=await request('/receipts/'+id);setSelected(data);}
    catch(error){notify(error.message,'error');}
    finally{setBusy(false);}
  }
  function discard(){
    if(!window.confirm('Solo descarta el intento después de comprobar que no se registró la recepción. ¿Descartar y habilitar un nuevo registro?'))return;
    sessionStorage.removeItem(storageKey);setPending(null);
  }

  return <div className="receipts-page">
    <div className="section-intro"><div><p className="eyebrow">INVENTARIO</p><h2>Ingreso de mercadería</h2><p className="muted">Recibe productos, registra costos y suma cantidades al stock existente.</p></div></div>
    <section className="panel pad formstack"><h3>¿Cómo deseas ingresar la mercadería?</h3><div className="inline-actions" role="group" aria-label="Modalidad de recepción"><button type="button" className={mode==='manual'?'primary':'ghost'} disabled={modeLocked} aria-pressed={mode==='manual'} onClick={()=>chooseMode('manual')}>Ingreso manual</button><button type="button" className={mode==='xml'?'primary':'ghost'} disabled={modeLocked} aria-pressed={mode==='xml'} onClick={()=>chooseMode('xml')}>Importar XML</button><button type="button" className={mode==='sync'?'primary':'ghost'} disabled={modeLocked} aria-pressed={mode==='sync'} onClick={()=>chooseMode('sync')}>Sincronizar proveedor</button></div><p className="helper">{mode==='manual'?'Ingresa el proveedor, documento y productos recibidos.':mode==='xml'?'Importa el archivo y vincula sus líneas al inventario.':'Integración pendiente de identificar el proveedor y su API. Mientras tanto puedes obtener el XML y cargarlo directamente.'}</p>{mode==='sync'&&<button type="button" className="ghost" disabled={modeLocked} onClick={()=>chooseMode('xml')}>Usar archivo XML</button>}</section>
    {mode==='xml'&&!xml&&<ReceiptXmlImport request={request} products={products} onSupplierCreated={loadSuppliers} disabled={locked||lines.length>0} onApply={v=>{if(locked||lines.length)return;setXml(v);setSupplier(String(v.supplierId));setDocType('factura');setDocNumber(v.folio);setLines(v.lines);}}/>}
    {xml&&<section className="panel pad"><strong>Factura XML #{xml.folio} preparada · {xml.document.supplier_name}</strong><p className="helper">Cantidades y costos netos de la factura están bloqueados. Confirma recepción física completa o cancela este borrador. No admite recepción parcial.</p><button type="button" className="ghost" disabled={locked||Boolean(review)} onClick={()=>{setXml(null);setLines([]);setSupplier('');setDocType('sin_documento');setDocNumber('');}}>Cancelar borrador XML</button></section>}
    {(mode==='manual'||xml||pending)&&<section className="panel pad receipt-form">
      <div className="panel-heading"><div><h3>Nueva recepción</h3><p>El precio de venta del catálogo no cambiará.</p></div></div>
      {pending&&<div className="receipt-alert"><strong>Recepción pendiente de confirmación</strong><p>No crees otra recepción hasta verificar el resultado en el historial. Puedes reintentar con el mismo identificador; el servidor evita duplicar el stock.</p><div className="receipt-buttons"><button className="primary" disabled={busy} type="button" onClick={()=>send(pending)}>{busy?'Verificando…':'Reintentar mismo registro'}</button><button className="ghost" disabled={busy} onClick={discard}>Descartar tras verificar</button></div></div>}
      <form className="formstack" onSubmit={submit}><fieldset disabled={Boolean(review)} style={{border:0,padding:0,margin:0,minWidth:0,display:'contents'}}>
        <div className="receipt-fields">
          <label>Proveedor<select required value={supplier} disabled={locked||!!xml} aria-invalid={Boolean(supplierError)} onChange={e=>{setSupplier(e.target.value);setSupplierError('');}}><option value="">Seleccionar proveedor</option>{suppliers.map(s=><option key={s.id} value={s.id}>{s.name}{s.tax_id?' · '+s.tax_id:''}</option>)}</select>{supplierError&&<small className="role-field-error" role="alert">{supplierError}</small>}</label>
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
            <div className="receipt-item-title"><div><strong>{product.name}</strong>{np&&<span className="receipt-new-label">Nuevo</span>}<small>{product.sku||product.barcode||(np?'SKU interno automático':'Sin código')} · Stock actual {np?'0':qtyFormat(l.product.stock_qty)} {unit}</small>{np&&<small>Precio de venta: {pesos(product.price_clp)}</small>}</div><button className="ghost mini" type="button" disabled={locked||!!xml} onClick={()=>remove(l.line_key)}>Quitar</button></div>
            <div className="receipt-item-values">
              <label>Cantidad ({unit})<input type="number" required min={unit==='unidad'?'1':'0.001'} step={unit==='unidad'?'1':'0.001'} max="1000000000" value={l.quantity} disabled={locked||!!xml} onChange={e=>change(l.line_key,'quantity',e.target.value)}/></label>
              <label>Costo unitario (CLP){xml?' neto XML':''}<input type="number" required min="0" step="1" max="1000000000" placeholder="0" value={l.unit_cost_clp} disabled={locked||!!xml} onChange={e=>change(l.line_key,'unit_cost_clp',e.target.value)}/></label>
              {(np?np.serial_control===true:Number(l.product.serial_control)===1)&&(xml?<div style={{maxWidth:260}}><small className="sub">Números de serie</small><CompactSerialInput quantity={l.quantity} value={l.serialText} disabled={locked} onChange={v=>change(l.line_key,'serialText',v)}/></div>:<label>Números de serie (uno por línea)<textarea rows={4} value={l.serialText||''} disabled={locked} onChange={e=>change(l.line_key,'serialText',e.target.value)} placeholder="SERIE-001"/><small className="helper">Debe coincidir con la cantidad recibida. Las unidades ingresarán a la bodega seleccionada.</small></label>)}
              <div className="receipt-line-total"><small>Subtotal</small><strong>{pesos(Number(l.quantity)*Number(l.unit_cost_clp))}</strong></div>
            </div>
          </div>;
          })}
        </div>}
        <div className="receipt-total"><span>Total costo de recepción</span><strong>{pesos(total)}</strong></div>
        <p className="helper">Los costos son datos internos. En ingreso manual verifica la base del costo con el documento; no se guarda un desglose tributario manual. Esta pantalla no emite documentos ante el SII.</p>
        <button type="submit" className="primary wide" disabled={locked||!lines.length}>{busy?'Registrando…':`Revisar recepción de ${lines.length} producto(s)`}</button>
      </fieldset></form>
    </section>}
    {review&&<section className="panel pad formstack"><h3>Revisar recepción antes de confirmar</h3><p className="helper">No se ha actualizado el inventario. Confirma que recibiste físicamente todas las cantidades.</p><p><strong>Proveedor:</strong> {review.supplier} · <strong>Bodega:</strong> {review.warehouse}</p><p>{review.body.document_type} {review.body.document_number||''} · Fecha de recepción: {review.body.received_at}</p><div className="table-wrap"><table><thead><tr><th>Producto</th><th>Cantidad</th><th>Costo unitario</th><th>Series</th><th>Subtotal</th></tr></thead><tbody>{review.rows.map(r=><tr key={r.key}><td>{r.name}{r.isNew&&<small className="sub">Nuevo producto</small>}</td><td>{qtyFormat(r.quantity)}</td><td>{pesos(r.cost)}</td><td>{r.serials||'—'}{review.body.items[review.rows.indexOf(r)]?.serial_numbers?.length>0&&<small className="sub">{review.body.items[review.rows.indexOf(r)].serial_numbers.join(', ')}</small>}</td><td>{pesos(Math.round(Number(r.quantity)*Number(r.cost)))}</td></tr>)}</tbody></table></div><div className="receipt-total"><span>Costo de recepción</span><strong>{pesos(review.total)}</strong></div><div className="inline-actions"><button type="button" className="ghost" disabled={locked} onClick={()=>setReview(null)}>Volver a editar</button><button type="button" className="primary" disabled={locked} onClick={confirmReview}>Confirmar ingreso y actualizar stock</button></div></section>}
    <section className="panel"><div className="panel-heading pad"><div><h3>Últimas recepciones</h3><p>Historial de ingresos realizados.</p></div><button className="ghost" onClick={load} disabled={loading}>↻ Actualizar</button></div>
      <div className="table-wrap"><table><thead><tr><th>#</th><th>Fecha recepción</th><th>Proveedor</th><th>Bodega de ingreso</th><th>Documento</th><th>Productos</th><th>Costo total</th><th></th></tr></thead><tbody>{receipts.map(r=><tr key={r.id}><td><strong>#{r.id}</strong></td><td>{r.received_at}</td><td>{r.supplier_name}<small className="sub">{r.supplier_id?'Proveedor vinculado':'Registro heredado'}</small></td><td>{r.warehouse_name||'Sin registro histórico'}</td><td>{r.document_type==='sin_documento'?'Sin documento':r.document_type+' '+(r.document_number||'')}</td><td>{r.item_count}</td><td><strong>{pesos(r.total_cost_clp)}</strong></td><td><button type="button" className="ghost mini" disabled={busy} onClick={()=>view(r.id)}>Ver</button></td></tr>)}</tbody></table>{!loading&&!receipts.length&&<p className="muted receipt-no-data">No hay recepciones registradas.</p>}</div>
    </section>
    <section className="panel pad"><h3>Historial de costos por proveedor</h3><p className="muted">Compras confirmadas con proveedor identificado; los costos provienen de las líneas originales de recepción (CLP).</p>
      <form className="formstack" onSubmit={loadCosts}><label>Proveedor<select value={costSupplier} disabled={costBusy} onChange={e=>{setCostSupplier(e.target.value);setCosts(null);}}><option value="">Seleccionar</option>{suppliers.map(s=><option key={s.id} value={s.id}>{s.name}</option>)}</select></label><label>Producto (opcional)<select value={costProduct} disabled={costBusy} onChange={e=>{setCostProduct(e.target.value);setCosts(null);}}><option value="">Todos los productos</option>{products.map(p=><option key={p.id} value={p.id}>{p.name} · {p.sku||'Sin SKU'}</option>)}</select></label><button className="ghost" disabled={costBusy||!costSupplier}>{costBusy?'Consultando…':'Consultar costos'}</button></form>
      {costError&&<p className="role-error" role="alert">{costError}</p>}
      {costs&&<div className="table-wrap"><table><thead><tr><th>Fecha</th><th>Recepción</th><th>Producto</th><th>Cantidad</th><th>Costo unitario</th><th>Total</th></tr></thead><tbody>{costs.map(c=><tr key={c.line_id}><td>{c.received_at}</td><td>#{c.receipt_id}</td><td>{c.product_name_snapshot}</td><td>{qtyFormat(c.quantity)}</td><td>{pesos(c.unit_cost_clp)}</td><td>{pesos(c.line_total_clp)}</td></tr>)}</tbody></table>{!costs.length&&<p className="muted">No hay compras vinculadas para este filtro.</p>}</div>}
    </section>
    {showNew&&<div className="modal-backdrop" onMouseDown={e=>{if(e.target===e.currentTarget)setShowNew(false);}}><div className="modal" role="dialog" aria-modal="true" aria-label="Agregar producto nuevo"><div className="modal-head"><h3>Nuevo producto para esta recepción</h3><button type="button" className="ghost close" onClick={()=>setShowNew(false)} aria-label="Cerrar">×</button></div>
      <form className="formstack" onSubmit={addNew}>
        <label>Nombre del producto<input name="name" required maxLength="120" defaultValue={search} placeholder="Ej. Tornillo 2 pulgadas"/></label>
        <div className="field-row"><label>SKU (opcional)<input name="sku" maxLength="50" placeholder="Código interno"/></label><label>Código de barras (opcional)<input name="barcode" maxLength="50" placeholder="Código del fabricante"/></label></div>
        <div className="field-row"><label>Precio de venta (CLP)<input type="number" name="price_clp" required min="0" max="1000000000" step="1" placeholder="2500"/></label><label>Unidad<select name="sale_unit" defaultValue="unidad"><option value="unidad">Unidad</option><option value="kg">Kg</option><option value="litro">Litro</option></select></label></div>
        <label><input type="checkbox" name="serial_control"/> Controlar por número de serie (solo unidad)</label>
        <p className="helper">El producto se crea cuando confirmes la recepción. Su cantidad y costo se ingresan en el listado junto con los demás productos. Si no tiene código, se genera un SKU interno.</p>
        <button type="submit" className="primary wide" disabled={locked}>Agregar a la recepción</button>
      </form>
    </div></div>}
    {selected&&<div className="modal-backdrop" onMouseDown={e=>{if(e.target===e.currentTarget)setSelected(null);}}><div className="modal" role="dialog" aria-modal="true" aria-label="Detalle de recepción"><div className="modal-head"><h3>Recepción #{selected.receipt.id}</h3><button type="button" className="ghost close" onClick={()=>setSelected(null)} aria-label="Cerrar">×</button></div>
      {selected.xml_source&&<p className="helper">Origen XML · DTE {selected.xml_source.document_type} · Folio {selected.xml_source.folio} · Emisor {selected.xml_source.issuer_rut}</p>}<div className="receipt-detail-meta"><p><strong>Proveedor:</strong> {selected.receipt.supplier_name}{selected.receipt.supplier_tax_id?' · '+selected.receipt.supplier_tax_id:''} <small>({selected.receipt.supplier_id?'Vinculado':'Registro heredado'})</small></p><p><strong>Bodega de ingreso:</strong> {selected.receipt.warehouse_name||'Sin registro histórico'}</p><p><strong>Fecha:</strong> {selected.receipt.received_at}</p><p><strong>Documento:</strong> {selected.receipt.document_type==='sin_documento'?'Sin documento':selected.receipt.document_type+' '+selected.receipt.document_number}</p><p><strong>Registró:</strong> {selected.receipt.entered_by_email}</p></div>
      <div className="table-wrap"><table><thead><tr><th>Producto</th><th>Cantidad</th><th>Costo</th><th>Stock antes</th><th>Stock después</th></tr></thead><tbody>{selected.items.map(i=><tr key={i.id}><td><strong>{i.product_name_snapshot}</strong><small className="sub">{i.sku||''}</small>{i.serial_numbers?.length>0&&<small className="sub">Series: {i.serial_numbers.join(', ')}</small>}</td><td>{qtyFormat(i.quantity)}</td><td>{pesos(i.unit_cost_clp)}</td><td>{qtyFormat(i.stock_before)}</td><td>{qtyFormat(i.stock_after)}</td></tr>)}</tbody></table></div>
      <div className="receipt-total"><span>Total registrado</span><strong>{pesos(selected.receipt.total_cost_clp)}</strong></div>
    </div></div>}
  </div>;
}
