import {SectionNav,SectionNavItem} from './SectionNav.jsx';
import React,{useEffect,useState} from 'react';
import {pesos,qtyFormat} from './api.js';
import './product-life.css';
import ProductPriceHistory from './ProductPriceHistory.jsx';
const tabs=[['prices','Precios históricos'],['movements','Movimientos'],['receipts','Compras y recepciones'],['sales','Ventas'],['documents','Documentos de venta'],['test_documents','DTE de prueba']];
const date=v=>v?String(v).replace('T',' ').slice(0,19):'Sin registro';
const docType=v=>({33:'Factura electrónica',34:'Factura exenta',39:'Boleta electrónica',41:'Boleta exenta',52:'Guía de despacho',56:'Nota de débito',61:'Nota de crédito'}[v]||v||'Sin documento');
const movement=v=>({receipt:'Recepción',sale:'Venta',return:'Devolución',adjustment:'Ajuste',transfer:'Traslado',initial:'Stock inicial',void:'Anulación'}[v]||v);
export default function ProductLife({product,request,onBack,backLabel='Volver a inventario'}){
 const [tab,setTab]=useState('movements'),[data,setData]=useState(null),[rows,setRows]=useState([]),[error,setError]=useState(''),[busy,setBusy]=useState(true),[cursor,setCursor]=useState(null);
 useEffect(()=>{let current=true;setBusy(true);setError('');setRows([]);setCursor(null);
 if(tab==='prices'){setBusy(false);return()=>{current=false;};}
 request('/inventory/products/'+product.id+'/life?tab='+tab).then(r=>{if(current){setData(r);setRows(r.rows||[]);setCursor(tab==='documents'?r.next_page:r.next_before_id);}}).catch(e=>{if(current)setError(e.message);}).finally(()=>{if(current)setBusy(false);});return()=>{current=false;};},[product.id,tab,request]);
 async function more(){if(!cursor||busy)return;setBusy(true);setError('');try{const r=await request('/inventory/products/'+product.id+'/life?tab='+tab+'&'+(tab==='documents'?'page':'before_id')+'='+cursor);setRows(a=>[...a,...(r.rows||[])]);setCursor(tab==='documents'?r.next_page:r.next_before_id);}catch(e){setError(e.message);}finally{setBusy(false);}}
 const p=data?.product;
 const columns=tab==='movements'?['Fecha','Movimiento','Cantidad','Saldo','Referencia']:tab==='receipts'?['Fecha recepción','Proveedor / bodega','Documento de compra','Cantidad','Costo unitario']:tab==='sales'?['Fecha','Venta / cliente','Estado','Cantidad','Precio unitario']:['Fecha','Documento','Folio','Venta','Estado'];
 function cells(r){
 if(tab==='movements')return [date(r.created_at),movement(r.movement_type),qtyFormat(r.delta_qty),qtyFormat(r.balance_after),[r.sale_id?'Venta #'+r.sale_id:'',r.reason,r.actor_email].filter(Boolean).join(' · ')];
 if(tab==='receipts')return [date(r.received_at),(r.supplier_name||'Sin proveedor')+' · '+(r.warehouse_name||'Sin bodega'),(r.xml_folio?docType(r.xml_dte_type)+' #'+r.xml_folio+' · XML guardado':(r.document_type||'Sin documento')+' '+(r.document_number||''))+' · Recepción #'+r.receipt_id,qtyFormat(r.quantity),pesos(r.unit_cost_clp)];
 if(tab==='sales')return [date(r.created_at),'#'+r.sale_id+' · '+(r.client_name_snapshot||'Sin cliente identificado'),({completed:'Registrada',voided:'Anulada'}[r.status]||r.status),qtyFormat(r.quantity),pesos(r.unit_price_clp)];
 if(tab==='test_documents')return [date(r.issue_on),docType(r.document_type)+' · PRUEBA',r.folio||'Sin folio','Venta #'+r.sale_id,r.status==='provider_confirmed'?'Confirmado en desarrollo':r.status==='reserved'?'Reservado':'Incierto'];
 return [date(r.record_on),docType(r.document_type),r.folio||'Sin folio','Venta #'+r.sale_id,r.emission_status+' · SII: '+r.sii_status];
 }
 return <div className="product-life-page"><div className="section-intro"><div><p className="eyebrow">INVENTARIO / HOJA DE VIDA</p><h2>{product.name}</h2><p className="muted">SKU: {product.sku||'Sin SKU'} · Código: {product.barcode||'Sin código'}</p></div>{onBack&&<button type="button" className="ghost" onClick={onBack}>← {backLabel}</button>}</div>
 {p&&<section className="panel pad product-life-summary"><div><small className="sub">Alta en catálogo</small><strong>{date(p.created_at)}</strong><small className="sub">{data.creation?.origin||'Origen no registrado'}{data.creation?.actor_email?' · '+data.creation.actor_email:''}</small></div><div><small className="sub">Primera recepción registrada</small><strong>{date(data.first_receipt?.received_at)}</strong></div><div><small className="sub">Última venta registrada</small><strong>{date(data.last_sale?.created_at)}</strong><small className="sub">{data.last_sale?.status||''}</small></div><div><small className="sub">Último movimiento con saldo cero</small><strong>{date(data.last_zero?.created_at)}</strong><small className="sub">{data.last_zero?movement(data.last_zero.movement_type):''}</small></div><div><small className="sub">Stock actual de la empresa</small><strong>{qtyFormat(p.stock_qty)} {p.sale_unit}</strong></div></section>}
 <section className="panel pad product-life-history"><SectionNav label="Secciones de la hoja de vida">{tabs.map(([k,l])=><SectionNavItem key={k} active={tab===k} disabled={busy} onClick={()=>setTab(k)}>{l}</SectionNavItem>)}</SectionNav>
 {tab==='test_documents'&&<p className="helper">Documentos OpenFactura de desarrollo asociados a ventas de este producto. Una nota parcial puede corresponder a otros productos de la venta; no implica devolución de inventario ni reembolso.</p>}
 {tab==='documents'&&<p className="helper">Documentos vinculados a ventas que incluyen este producto; las notas de crédito, débito o guías pueden corresponder solo a otros artículos de la misma venta. Un borrador no acredita emisión.</p>}
 {tab==='movements'&&<p className="helper">Saldo registrado en cada movimiento. El saldo cero histórico no significa necesariamente que el producto siga agotado.</p>}
 {tab==='prices'?<ProductPriceHistory product={product} request={request}/>:<>
 {error&&<p role="alert" className="warning-box">{error}</p>}
 {busy&&!rows.length?<p>Cargando historial…</p>:<div className="table-wrap"><table><thead><tr>{columns.map(c=><th key={c}>{c}</th>)}</tr></thead><tbody>{rows.map((r,i)=><tr key={(r.origin||tab)+'-'+r.id+'-'+i}>{cells(r).map((c,j)=><td key={j}>{c}</td>)}</tr>)}</tbody></table>{!rows.length&&!error&&<p className="helper">No existen registros disponibles.</p>}</div>}
 {cursor&&<button type="button" className="ghost" disabled={busy} onClick={more}>{busy?'Cargando…':'Cargar más registros'}</button>}
 </>}
 </section><p className="helper">La información histórica depende de los registros existentes. La trazabilidad de cada número de serie se consulta en el módulo Trazabilidad.</p>
 </div>;
}
