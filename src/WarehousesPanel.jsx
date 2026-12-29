import {SectionNav,SectionNavItem} from './SectionNav.jsx';
import React,{useEffect,useMemo,useRef,useState} from 'react';
import './warehouse-views.css';
import {newId,qtyFormat} from './api.js';
import PackOpeningPanel from './PackOpeningPanel.jsx';
import {paginateRows} from './warehousePagination.js';

const pendingKey='tito_pending_transfer';

function WarehousePagination({scope,pagination,pageSize,onChangePage,onChangeSize}){
  return <div className="warehouse-pagination" role="group" aria-label={'Paginación de '+scope}>
    <span className="warehouse-pagination-total" aria-live="polite">Mostrando <strong>{pagination.first}–{pagination.last}</strong> de <strong>{pagination.total}</strong></span>
    <div className="warehouse-pagination-actions">
      <label className="warehouse-page-size">Filas por página
        <select aria-label={'Filas por página en '+scope} value={pageSize} onChange={e=>onChangeSize(Number(e.target.value))}>
          {[10,20,50].map(n=><option key={n} value={n}>{n}</option>)}
        </select>
      </label>
      <div className="warehouse-page-controls">
        <button type="button" className="ghost mini" disabled={pagination.page<=1} onClick={()=>onChangePage(pagination.page-1)}>← Anterior</button>
        <span aria-live="polite">Página <strong>{pagination.page}</strong> de {pagination.pages}</span>
        <button type="button" className="ghost mini" disabled={pagination.page>=pagination.pages} onClick={()=>onChangePage(pagination.page+1)}>Siguiente →</button>
      </div>
    </div>
  </div>;
}
export default function WarehousesPanel({request,notify,onChange}){
  const [warehouses,setWarehouses]=useState([]);
  const [openingContext,setOpeningContext]=useState(null);
  const [stocks,setStocks]=useState([]);
  const [transfers,setTransfers]=useState([]);
  const [stockFilter,setStockFilter]=useState('');
  const [transferFilter,setTransferFilter]=useState('');
  const [stockPage,setStockPage]=useState(1);
  const [transferPage,setTransferPage]=useState(1);
  const [stockPageSize,setStockPageSize]=useState(10);
  const [transferPageSize,setTransferPageSize]=useState(10);
  const [selected,setSelected]=useState(null);
  const [tab,setTab]=useState('warehouses');
  const [screen,setScreen]=useState('list');
  const heading=useRef(null);
  const [source,setSource]=useState('');
  const [target,setTarget]=useState('');
  const [note,setNote]=useState('');
  const [search,setSearch]=useState('');
  const [items,setItems]=useState([]);
  const [busy,setBusy]=useState(false);
  const [creating,setCreating]=useState(false);
  const [locationName,setLocationName]=useState('');
  const [locationType,setLocationType]=useState('storage');
  const [editing,setEditing]=useState(null);
  const [editName,setEditName]=useState('');
  const [editSales,setEditSales]=useState(false);
  const [renaming,setRenaming]=useState(false);
  const [pending,setPending]=useState(()=>{try{return JSON.parse(sessionStorage.getItem(pendingKey)||'null');}catch{return null;}});
  const locked=busy||renaming||Boolean(pending);
  const currentView=editing?'edit':selected?'detail':screen;
  useEffect(()=>{heading.current?.focus({preventScroll:true});},[currentView,tab]);
  function returnToList(){setSelected(null);setEditing(null);setScreen('list');}
  function openTransfer(){setTab('transfers');setScreen('transfer');}
  function leaveTransfer(){if(busy)return;if(!pending&&(items.length||note.trim())&&!window.confirm('¿Volver sin guardar este traslado?'))return;if(!pending){setItems([]);setNote('');setSearch('');}returnToList();}
  const from=warehouses.find(w=>String(w.id)===source);
  const to=warehouses.find(w=>String(w.id)===target);
  const qtyAt=(p,w)=>Number(p.locations?.[String(w?.id)]??(w?.code==='local'?p.local_qty:w?.code==='bodega'?p.bodega_qty:0));
  const stockFor=p=>Math.max(0,Number(p.available_locations?.[String(from?.id)]??(qtyAt(p,from)-Number(p.reserved_locations?.[String(from?.id)]??0))));
  const found=useMemo(()=>stocks.filter(p=>String(p.name+' '+(p.sku||'')).toLocaleLowerCase('es-CL').includes(search.toLocaleLowerCase('es-CL'))).filter(p=>!items.some(i=>i.product_id===Number(p.product_id))).slice(0,10),[stocks,search,items]);
  const filteredStocks=useMemo(()=>{
    const query=stockFilter.trim().toLocaleLowerCase('es-CL');
    return query?stocks.filter(p=>[p.name,p.sku,p.product_id].some(v=>String(v??'').toLocaleLowerCase('es-CL').includes(query))):stocks;
  },[stocks,stockFilter]);
  const filteredTransfers=useMemo(()=>{
    const query=transferFilter.trim().toLocaleLowerCase('es-CL');
    return query?transfers.filter(t=>[t.id,t.note,t.source_name,t.target_name,t.actor_email,t.created_at].some(v=>String(v??'').toLocaleLowerCase('es-CL').includes(query))):transfers;
  },[transfers,transferFilter]);
  const visibleStocks=paginateRows(filteredStocks,stockPage,stockPageSize);
  const visibleTransfers=paginateRows(filteredTransfers,transferPage,transferPageSize);
  async function load(){
    setBusy(true);
    try{
      const [w,p,t]=await Promise.all([request('/warehouses'),request('/warehouses/stock'),request('/warehouse-transfers')]);
      setOpeningContext(w.pack_opening_available?w.pack_opening_business_id:null);
      setWarehouses(w.warehouses||[]);setStocks(p.stocks||[]);setTransfers(t.transfers||[]);
      setSource(old=>old||String(w.warehouses.find(x=>x.code==='bodega')?.id||''));
      setTarget(old=>old||String(w.warehouses.find(x=>x.code==='local')?.id||''));
    }catch(e){notify(e.message,'error');}
    finally{setBusy(false);}
  }
  useEffect(()=>{load();},[]);
  async function view(id){
    setBusy(true);
    try{setSelected(await request('/warehouse-transfers/'+id));}
    catch(e){notify(e.message,'error');}
    finally{setBusy(false);}
  }
  async function lookupSerials(pid,wid,q=''){
    setItems(a=>a.map(i=>i.product_id===pid?{...i,serialLoading:true,serialError:''}:i));
    try{const r=await request('/serials/available?product_id='+pid+'&warehouse_id='+encodeURIComponent(wid)+'&q='+encodeURIComponent(q));
      setItems(a=>a.map(i=>i.product_id===pid&&i.serialWarehouse===wid?{...i,available:r.units||[],serialMore:r.more,serialLoading:false}:i));
    }catch(e){setItems(a=>a.map(i=>i.product_id===pid&&i.serialWarehouse===wid?{...i,serialError:e.message,serialLoading:false}:i));}
  }
  function add(p){if(locked)return;const id=Number(p.product_id),controlled=Number(p.serial_control)===1;
    setItems(a=>[...a,{product_id:id,product:p,quantity:controlled?'0':'1',serials:[],available:[],serialWarehouse:source,serialSearch:'',serialLoading:controlled}]);setSearch('');if(controlled)void lookupSerials(id,source);}
  function toggleSerial(id,number,checked){setItems(a=>a.map(i=>{if(i.product_id!==id)return i;const serials=checked?[...new Set([...i.serials,number])]:i.serials.filter(s=>s!==number);return {...i,serials,quantity:String(serials.length)};}));}
  function searchSerial(id,value){setItems(a=>a.map(i=>i.product_id===id?{...i,serialSearch:value}:i));}
  function change(id,q){setItems(a=>a.map(i=>i.product_id===id?{...i,quantity:q}:i));}
  async function send(body){
    setBusy(true);
    try{
      const result=await request('/warehouse-transfers',{method:'POST',body});
      sessionStorage.removeItem(pendingKey);setPending(null);
      notify(result.already_recorded?'Traslado ya registrado, sin duplicar cantidades.':'Traslado #'+result.transfer_id+' realizado. El stock total no cambia.','success');
      setItems([]);setNote('');setSearch('');setTab('transfers');setScreen('list');
      await load();await onChange?.();
    }catch(e){notify('No se pudo confirmar el traslado. '+e.message+'. Revisa el historial antes de volver a intentarlo.','error');}
    finally{setBusy(false);}
  }
  async function createLocation(e){
    e.preventDefault();
    if(locked||creating)return;
    if(locationName.trim().length<2){notify('Indica el nombre de la ubicación de inventario.','error');return;}
    if(!window.confirm('Crear '+locationName.trim()+' con stock inicial en cero?'))return;
    setCreating(true);
    try{
      await request('/warehouses',{method:'POST',body:{name:locationName.trim(),type:locationType}});
      setLocationName('');setLocationType('storage');
      notify('Bodega creada correctamente.','success');setScreen('list');setTab('warehouses');
      await load();await onChange?.();
    }catch(err){notify('No se pudo crear la ubicación: '+err.message,'error');}
    finally{setCreating(false);}
  }
  async function renameLocation(e){
    e.preventDefault();
    if(locked||creating||!editing)return;
    const name=editName.trim();
    if(name.length<2){notify('Indica un nombre de al menos 2 caracteres.','error');return;}
    if(name===editing.name&&editSales===(Number(editing.is_sales_location)===1)){setEditing(null);return;}
    if(editSales!==(Number(editing.is_sales_location)===1)&&!window.confirm(editSales?'¿Habilitar ventas en esta ubicación? Aún necesitarás configurar cajas y usuarios.':'¿Dejar esta ubicación exclusivamente para almacenamiento?'))return;
    setRenaming(true);
    try{
      await request('/warehouses/'+editing.id+'/configuration',{method:'POST',body:{name,sales_enabled:editSales,expected_name:editing.name,expected_sales_enabled:Number(editing.is_sales_location)===1}});
      setEditing(null);setTab('warehouses');
      notify('Configuración actualizada.','success');
      await load();
      await onChange?.();
    }catch(err){notify(err.message,'error');}
    finally{setRenaming(false);}
  }
  function submit(e){
    e.preventDefault();if(locked)return;
    if(!from||!to||source===target){notify('Selecciona ubicaciones diferentes.','error');return;}
    if(note.trim().length<3){notify('Escribe el motivo del traslado.','error');return;}
    if(!items.length){notify('Agrega al menos un producto.','error');return;}
    const lines=[];
    for(const item of items){
      const qty=Number(item.quantity);
      if(!Number.isFinite(qty)||qty<=0||qty>1000000000||(item.product.sale_unit==='unidad'&&!Number.isInteger(qty))||Math.abs(qty*1000-Math.round(qty*1000))>0.00001||qty>stockFor(item.product)+0.00001){
        notify('Cantidad mayor que las existencias en origen para '+item.product.name,'error');return;
      }
      const controlled=Number(item.product.serial_control)===1;
      if(controlled&&(item.serials.length!==qty||qty>500)){notify('Selecciona hasta 500 series por producto.','error');return;}
      lines.push({product_id:item.product_id,quantity:qty,...(controlled?{serial_numbers:item.serials}:{})});
    }
    const body={request_id:newId(),source_warehouse_id:Number(source),target_warehouse_id:Number(target),note:note.trim(),items:lines};
    if(!window.confirm('Trasladar '+lines.length+' producto(s) de '+from.name+' a '+to.name+' sin modificar el stock total?'))return;
    sessionStorage.setItem(pendingKey,JSON.stringify(body));setPending(body);send(body);
  }
  if(editing)return <div className="warehouses-page"><button className="ghost mini" disabled={renaming} onClick={()=>setEditing(null)}>← Volver a bodegas</button><div className="section-intro" style={{marginTop:18}}><div><p className="eyebrow">INVENTARIO FÍSICO</p><h2 ref={heading} tabIndex={-1}>Configurar bodega</h2><p className="muted">{editing.name}</p></div></div><section className="panel pad"><form className="formstack" onSubmit={renameLocation} style={{maxWidth:560}}><label>Nombre<input value={editName} maxLength={120} minLength={2} required disabled={renaming} onChange={e=>setEditName(e.target.value)}/></label><label>Tipo de operación<select value={editSales?'sales':'storage'} disabled={renaming} onChange={e=>setEditSales(e.target.value==='sales')}><option value="storage">Solo almacenamiento</option><option value="sales">Almacenamiento y ventas</option></select></label><p className="helper">{editSales?'Permite configurar cajas y asignar vendedores. No crea cajas automáticamente.':'Permite recibir, almacenar y trasladar productos, pero no registrar ventas desde esta ubicación.'}</p><div className="inline-actions"><button className="primary" disabled={locked||creating}>{renaming?'Guardando…':'Guardar cambios'}</button><button type="button" className="ghost" disabled={renaming} onClick={()=>setEditing(null)}>Cancelar</button></div></form></section></div>;

  if(selected)return <div className="warehouses-page"><div className="warehouse-subpage-head"><button type="button" className="ghost mini" disabled={busy||creating||renaming} onClick={returnToList}>← Volver</button><div className="section-intro"><div><p className="eyebrow">BODEGAS</p><h2 ref={heading} tabIndex={-1}>Traslado #{selected.transfer.id}</h2></div></div></div><section className="panel pad warehouse-detail"><p><strong>Trayecto:</strong> {selected.transfer.source_name} → {selected.transfer.target_name}</p><p><strong>Motivo:</strong> {selected.transfer.note}</p><p><strong>Registró:</strong> {selected.transfer.actor_email}</p><div className="table-wrap"><table><thead><tr><th>Producto</th><th>Cantidad</th><th>Antes origen</th><th>Después origen</th><th>Antes destino</th><th>Después destino</th></tr></thead><tbody>{selected.items.map(i=><tr key={i.product_id}><td>{i.name}{i.serial_numbers?.length>0&&<small className="sub">Series: {i.serial_numbers.join(', ')}</small>}</td><td>{qtyFormat(i.quantity)}</td><td>{qtyFormat(i.source_before)}</td><td>{qtyFormat(i.source_after)}</td><td>{qtyFormat(i.target_before)}</td><td>{qtyFormat(i.target_after)}</td></tr>)}</tbody></table></div></section></div>;
  if(screen==='create')return <div className="warehouses-page"><div className="warehouse-subpage-head"><button type="button" className="ghost mini" disabled={busy||creating||renaming} onClick={returnToList}>← Volver</button><div className="section-intro"><div><p className="eyebrow">BODEGAS</p><h2 ref={heading} tabIndex={-1}>Nueva bodega</h2></div></div></div>    <section className="panel pad">
      <form className="formstack" onSubmit={createLocation}>
        <label>Nombre de la bodega<input value={locationName} maxLength="120" required disabled={locked||creating} onChange={e=>setLocationName(e.target.value)} placeholder="Ej. Bodega central"/></label>
        <label>Tipo de operación<select value={locationType} disabled={locked||creating} onChange={e=>setLocationType(e.target.value)}><option value="storage">Solo almacenamiento</option><option value="sales">Almacenamiento y ventas</option></select></label>
        <button className="primary" type="submit" disabled={locked||creating}>{creating?'Creando…':'Crear bodega'}</button>
      </form>
    </section>
</div>;
  if(screen==='transfer')return <div className="warehouses-page"><div className="warehouse-subpage-head"><button type="button" className="ghost mini" disabled={busy||creating||renaming} onClick={leaveTransfer}>← Volver</button><div className="section-intro"><div><p className="eyebrow">BODEGAS</p><h2 ref={heading} tabIndex={-1}>Nuevo traslado</h2></div>{pending&&<button type="button" className="ghost" disabled={busy} onClick={returnToList}>Ver historial</button>}</div></div>    <section className="panel pad warehouse-transfer">
      {pending&&<div className="receipt-alert"><strong>Traslado por confirmar</strong><p>Revisa el historial antes de descartarlo. Puedes volver a intentar el traslado sin duplicarlo.</p><div className="receipt-buttons"><button type="button" className="primary" disabled={busy} onClick={()=>send(pending)}>Reintentar traslado</button><button type="button" className="ghost" disabled={busy} onClick={()=>{if(window.confirm('¿Verificaste que el traslado no está registrado?')){sessionStorage.removeItem(pendingKey);setPending(null);}}}>Descartar tras verificar</button></div></div>}
      <form className="formstack" onSubmit={submit}>
        <div className="receipt-fields">
          <label>Desde<select required value={source} disabled={locked} onChange={e=>{setSource(e.target.value);setItems([]);}}>{warehouses.map(w=><option key={w.id} value={w.id}>{w.name}</option>)}</select></label>
          <label>Hacia<select required value={target} disabled={locked} onChange={e=>setTarget(e.target.value)}>{warehouses.map(w=><option key={w.id} value={w.id}>{w.name}</option>)}</select></label>
        </div>
        <label>Motivo del traslado<input required maxLength="250" disabled={locked} value={note} onChange={e=>setNote(e.target.value)} placeholder="Ej. Reposición de estantería local"/></label>
        <div className="receipt-product-picker"><label>Buscar producto<input type="search" disabled={locked} value={search} onChange={e=>setSearch(e.target.value)} placeholder="Nombre o SKU"/></label>{search.trim()&&<div className="receipt-search-results">{found.map(p=><button type="button" className="receipt-search-item" key={p.product_id} disabled={locked||stockFor(p)<=0} onClick={()=>add(p)}><strong>{p.name}</strong><span>Origen: {qtyFormat(stockFor(p))} {p.sale_unit}; total: {qtyFormat(p.total_qty)}</span><b>+ Agregar</b></button>)}{found.length===0&&<p className="muted">No encontramos ese producto.</p>}</div>}</div>
        {items.length===0?<div className="receipt-empty">Busca productos para este traslado.</div>:<div className="receipt-items">{items.map(i=><div className="receipt-item" key={i.product_id}><div className="receipt-item-title"><strong>{i.product.name}</strong><button type="button" className="ghost mini" disabled={locked} onClick={()=>setItems(a=>a.filter(x=>x.product_id!==i.product_id))}>Quitar</button></div><p className="muted">Disponibles en {from?.name}: {qtyFormat(stockFor(i.product))} {i.product.sale_unit}</p>{Number(i.product.serial_control)===1?<div><strong>Series seleccionadas: {i.serials.length}</strong><p className="helper">Selecciona las unidades físicas disponibles en origen. La cantidad se calcula automáticamente.</p><div className="field-row"><input value={i.serialSearch} maxLength={120} disabled={locked||i.serialLoading} placeholder="Buscar número de serie" onChange={e=>searchSerial(i.product_id,e.target.value)}/><button type="button" className="ghost" disabled={locked||i.serialLoading} onClick={()=>lookupSerials(i.product_id,i.serialWarehouse,i.serialSearch)}>Buscar</button></div>{i.serialError&&<p role="alert">{i.serialError}</p>}{i.serialLoading?<p>Cargando series…</p>:<div style={{maxHeight:220,overflowY:'auto'}}>{i.available.map(s=><label className="role-check" key={s.id}><input type="checkbox" disabled={locked||(!i.serials.includes(s.serial_number)&&i.serials.length>=500)} checked={i.serials.includes(s.serial_number)} onChange={e=>toggleSerial(i.product_id,s.serial_number,e.target.checked)}/>{s.serial_number}</label>)}{!i.available.length&&<p className="muted">Sin series disponibles.</p>}</div>}{i.serialMore&&<p className="helper">Busca por número de serie para ver más resultados.</p>}{i.serials.filter(n=>!i.available.some(s=>s.serial_number===n)).map(n=><button type="button" key={n} className="ghost mini" disabled={locked} onClick={()=>toggleSerial(i.product_id,n,false)}>{n} ×</button>)}</div>:<label>Cantidad a trasladar<input type="number" required min={i.product.sale_unit==='unidad'?'1':'0.001'} max={stockFor(i.product)} step={i.product.sale_unit==='unidad'?'1':'0.001'} disabled={locked} value={i.quantity} onChange={e=>change(i.product_id,e.target.value)}/></label>}</div>)}</div>}
        <button className="primary wide" type="submit" disabled={locked||!items.length||!warehouses.length}>Confirmar traslado</button>
      </form>
    </section>
</div>;
  return <div className="warehouses-page">
    <div className="section-intro"><div><p className="eyebrow">INVENTARIO</p><h2 ref={heading} tabIndex={-1}>Bodegas</h2></div>{tab==='warehouses'&&<button type="button" className="primary" disabled={locked||creating} onClick={()=>{setLocationName('');setLocationType('storage');setScreen('create');}}>+ Nueva bodega</button>}</div>
    <SectionNav label="Secciones de bodegas">{[['warehouses','Bodegas'],['stock','Existencias'],['transfers','Traslados'],...(openingContext? [['opening','Abrir caja']]:[])].map(([key,label])=><SectionNavItem key={key} active={tab===key} disabled={busy} onClick={()=>setTab(key)}>{label}</SectionNavItem>)}</SectionNav>
    {tab==='opening'&&openingContext&&<PackOpeningPanel request={request} notify={notify} warehouses={warehouses} stocks={stocks} businessId={openingContext} onChange={()=>{load();onChange?.();}}/>}
    {pending&&<div className="receipt-alert warehouse-pending"><strong>Hay un traslado por confirmar.</strong><button type="button" className="ghost mini" disabled={busy} onClick={openTransfer}>Revisar traslado</button></div>}
    {tab==='warehouses'&&<section className="panel warehouse-section warehouse-list-section">
      <div className="panel-heading warehouse-section-heading"><div><h3>Listado de bodegas</h3></div></div>
      <div className="table-wrap warehouse-table-wrap">
        <table><thead><tr><th>Bodega</th><th>Tipo de operación</th><th>Productos con existencias</th><th>Estado</th><th>Acciones</th></tr></thead>
          <tbody>{warehouses.map(w=><tr key={w.id}><td><strong>{w.name}</strong></td><td>{Number(w.is_sales_location)===1?'Almacenamiento y ventas':'Solo almacenamiento'}</td><td>{stocks.filter(p=>qtyAt(p,w)>0).length}</td><td>{Number(w.is_active)===1?'Activa':'Inactiva'}</td><td><button type="button" className="ghost mini" disabled={locked||creating} aria-label={'Configurar '+w.name} onClick={()=>{setEditing(w);setEditName(w.name);setEditSales(Number(w.is_sales_location)===1);}}>Configurar</button></td></tr>)}</tbody>
        </table>
        {!warehouses.length&&<div className="warehouse-empty">{busy?'Cargando bodegas…':'Aún no hay bodegas registradas.'}</div>}
      </div>
      <footer className="warehouse-pagination"><span className="warehouse-pagination-total">{warehouses.length} {warehouses.length===1?'bodega':'bodegas'}</span></footer>
    </section>}
    {tab==='stock'&&<>    <section className="panel warehouse-section warehouse-stock-section">
      <div className="panel-heading warehouse-section-heading">
        <div><h3>Existencias por bodega</h3></div>
      </div>
      <div className="warehouse-table-toolbar">
        <label>Buscar producto
          <input type="search" placeholder="Nombre, SKU o número de producto…" value={stockFilter} onChange={e=>{setStockFilter(e.target.value);setStockPage(1);}}/>
        </label>
        <button type="button" className="ghost" disabled={busy} onClick={load}>↻ Actualizar existencias</button>
      </div>
      <div className="table-wrap warehouse-table-wrap">
        <table><thead><tr><th>Producto</th>{warehouses.map(w=><th key={w.id}>{w.name}</th>)}<th>Total empresa</th></tr></thead>
          <tbody>{visibleStocks.rows.map(p=><tr key={p.product_id}><td><strong>{p.name}</strong><small className="sub">{p.sku||'Sin SKU'}</small></td>{warehouses.map(w=><td key={w.id}>{qtyFormat(qtyAt(p,w))} {p.sale_unit}</td>)}<td><strong>{qtyFormat(p.total_qty)} {p.sale_unit}</strong></td></tr>)}</tbody>
        </table>
        {visibleStocks.total===0&&<div className="warehouse-empty">{stockFilter?'No hay productos que coincidan con esa búsqueda.':'Todavía no hay productos registrados.'}</div>}
      </div>
      <WarehousePagination scope="existencias por ubicación" pagination={visibleStocks} pageSize={stockPageSize} onChangePage={setStockPage} onChangeSize={n=>{setStockPageSize(n);setStockPage(1);}}/>
      {stocks.length>=3000&&<p className="warehouse-data-limit">Se muestran los primeros 3.000 productos.</p>}
    </section>
</>}
    {tab==='transfers'&&<>    <section className="panel warehouse-section warehouse-transfers-section">
      <div className="panel-heading warehouse-section-heading">
        <div><h3>Historial de traslados</h3></div><button type="button" className="primary" disabled={busy} onClick={openTransfer}>{pending?'Continuar traslado':'+ Nuevo traslado'}</button>
      </div>
      <div className="warehouse-table-toolbar">
        <label>Buscar traslado
          <input type="search" placeholder="N.º, origen, destino, motivo o responsable…" value={transferFilter} onChange={e=>{setTransferFilter(e.target.value);setTransferPage(1);}}/>
        </label>
        <button type="button" className="ghost" disabled={busy} onClick={load}>↻ Actualizar traslados</button>
      </div>
      <div className="table-wrap warehouse-table-wrap warehouse-transfer-table">
        <table><thead><tr><th>#</th><th>Fecha</th><th>Origen → Destino</th><th>Motivo</th><th>Responsable</th><th></th></tr></thead>
          <tbody>{visibleTransfers.rows.map(t=><tr key={t.id}><td><strong>#{t.id}</strong></td><td>{t.created_at}</td><td>{t.source_name} → {t.target_name}</td><td>{t.note}</td><td>{t.actor_email}</td><td><button type="button" className="ghost mini" disabled={busy} onClick={()=>view(t.id)}>Ver detalle</button></td></tr>)}</tbody>
        </table>
        {visibleTransfers.total===0&&<div className="warehouse-empty">{transferFilter?'No hay traslados que coincidan con esa búsqueda.':'Aún no hay traslados registrados.'}</div>}
      </div>
      <WarehousePagination scope="historial de traslados" pagination={visibleTransfers} pageSize={transferPageSize} onChangePage={setTransferPage} onChangeSize={n=>{setTransferPageSize(n);setTransferPage(1);}}/>
      {transfers.length>=100&&<p className="warehouse-data-limit">Se muestran los últimos 100 traslados.</p>}
    </section>
</>}
  </div>;
}
