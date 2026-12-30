import RoleQuoteForm from './RoleQuoteForm.jsx';
import QuoteMailPanel from './QuoteMailPanel.jsx';
import React,{useEffect,useMemo,useState} from 'react';
import {newId,pesos,qtyFormat} from './api.js';
import {openQuoteEmail,shareQuotePdf} from './quoteShare.js';
import {quoteUF,quoteTotalLabel,quoteLineLabel,quoteReferenceLabel} from './quoteCurrency.js';
import QuoteVatSummary from './QuoteVatSummary.jsx';
import QuotePrint from './QuotePrint.jsx';
import {netUnitFromGross,grossUnitFromNet} from './quoteVat.js';
import QuoteClientPicker from './QuoteClientPicker.jsx';
import QuoteConversionPanel from './QuoteConversionPanel.jsx';
import QuoteFollowupsPanel from './QuoteFollowupsPanel.jsx';
import QuoteAdvancesPanel from './QuoteAdvancesPanel.jsx';
import {SectionNav,SectionNavItem} from './SectionNav.jsx';
import './quote-module.css';

import {defaultQuoteDate as defaultDate,quoteDateInChile} from './quoteDates.js';
const storage='tito_pending_quote';
const statusNames={draft:'Borrador',sent:'Enviada',accepted:'Aceptada',rejected:'Rechazada',expired:'Vencida',reserved:'Reservada',reservation_expired:'Reserva vencida',partial_closed:'Cerrada parcialmente',converted:'Convertida'};
const statusOf=q=>q.effective_status||q.status;
const quoteExpired=q=>['draft','sent','accepted'].includes(q.status)&&Boolean(q.valid_until)&&q.valid_until<quoteDateInChile();
const displayStatus=q=>quoteExpired(q)?'expired':statusOf(q);
const editCandidate=q=>Boolean(q&&!q.converted_sale_id&&['draft','sent','accepted','rejected'].includes(q.status));
const canReopenQuote=data=>Boolean(data&&editCandidate(data.quote)&&data.quote.status!=='draft'&&!data.reservation&&!data.dispatches?.length&&data.advances&&Number(data.advances.received_clp)===0&&Number(data.advances.refunded_clp)===0&&Number(data.advances.applied_clp)===0);
function QuoteState({quote}){const status=displayStatus(quote);return <span className={'quote-state quote-state-'+status}>{statusNames[status]||quote.status}</span>;}
const editQuantity=value=>/^\d+(?:\.\d{1,3})?$/.test(String(value))?String(Number(value)):String(value);
const eventNames={email_queued:'Correo registrado',created:'Creada',reopened:'Reabierta para revisión',edited:'Borrador editado',sent:'Envío registrado',accepted:'Aceptación registrada',rejected:'Rechazo registrado',converted:'Convertida en venta',reserved:'Reserva registrada',reservation_cancelled:'Reserva cancelada',partial_dispatch:'Despacho parcial',reservation_expired:'Reserva vencida cerrada',reservation_date_changed:'Fecha límite modificada'};
export default function QuotesPanel({products,request,notify,onSale,businessName,initialQuote=null,staffMode=false,onOpenCash,operationScope='',onBackToAgenda,onOpenAgenda}){
  const [quotes,setQuotes]=useState([]),[nextBefore,setNextBefore]=useState(null);
  const listSequence=React.useRef(0);
  const [commercialSettings,setCommercialSettings]=useState(null),[commercialEnabled,setCommercialEnabled]=useState(false),[operationUnit,setOperationUnit]=useState('CLP'),[review,setReview]=useState(null),[reviewError,setReviewError]=useState(''),[reviewing,setReviewing]=useState(false);
  const [customer,setCustomer]=useState(null);
  const [screen,setScreen]=useState(()=>{if(staffMode)return 'list';try{return JSON.parse(sessionStorage.getItem(storage)||'null')?'new':'list';}catch{return 'list';}});
  const [quoteQuery,setQuoteQuery]=useState('');
  const [statusFilter,setStatusFilter]=useState('all');
  const [detailTab,setDetailTab]=useState('document');
  const [detailFromAgenda,setDetailFromAgenda]=useState(false);
  const [editing,setEditing]=useState(null);
  const [statusNote,setStatusNote]=useState('');
  const [reopenOpen,setReopenOpen]=useState(false),[reopenReason,setReopenReason]=useState('');
  const reopenDialog=React.useRef(null),reopenInFlight=React.useRef(false);
  useEffect(()=>{if(reopenOpen&&reopenDialog.current&&!reopenDialog.current.open)reopenDialog.current.showModal();},[reopenOpen]);
  const [cancelReason,setCancelReason]=useState('');
  const [expiryDate,setExpiryDate]=useState(''),[expiryReason,setExpiryReason]=useState('');
  const [contact,setContact]=useState('');
  const [valid,setValid]=useState(defaultDate);
  const [notes,setNotes]=useState('');
  const [search,setSearch]=useState('');
  const [items,setItems]=useState([]);
  const [selected,setSelected]=useState(null);
  const mailDetail=React.useRef(null);
  mailDetail.current={screen,id:selected?.quote.id,tab:detailTab};
  const [busy,setBusy]=useState(false);
  const [loading,setLoading]=useState(false);
  const [saleLocationId,setSaleLocationId]=useState(null);
  const [saleLocations,setSaleLocations]=useState([]);
  const [recipientEmail,setRecipientEmail]=useState('');
  const [sharing,setSharing]=useState(false);
  const [pending,setPending]=useState(()=>{try{return JSON.parse(sessionStorage.getItem(storage)||'null');}catch{return null;}});
  const locked=busy||Boolean(pending)||reviewing;
  const mixed=Boolean(editing?.commercial)||(!editing&&commercialEnabled&&(operationUnit==='UF'||items.some(i=>i.original_unit==='UF')));
  const discounts=items.filter(i=>String(i.commercialDiscount??'').trim()!=='').map(i=>{const raw=String(i.commercialDiscount).trim().replace(',','.');return {product_id:i.product_id,basis_points:/^[0-9]{1,2}(?:\.[0-9]{1,2})?$/.test(raw)?Math.round(Number(raw)*100):NaN,reason:String(i.commercialDiscountReason??'').trim()};}).filter(d=>d.basis_points!==0);
  const discountInvalid=discounts.some(d=>!Number.isInteger(d.basis_points)||d.basis_points<1||d.basis_points>9999||!d.reason||d.reason.length>120);
  const units=Number(commercialSettings?.allow_both)===1?['CLP','UF']:[commercialSettings?.default_unit||'CLP'];
  useEffect(()=>{let active=true;request('/currency/settings').then(r=>{if(active){setCommercialSettings(r.settings);setCommercialEnabled(r.quote_commercial_enabled===true);setOperationUnit(r.quote_commercial_enabled?r.settings.default_unit:'CLP');}}).catch(()=>{});return()=>{active=false;};},[request]);
  useEffect(()=>{setReview(null);setReviewError('');},[items,operationUnit,editing]);
  const found=useMemo(()=>products.filter(p=>!p.uf_sale_blocked||(commercialEnabled&&(!editing||editing.commercial))).filter(p=>[p.name,p.sku,p.barcode].some(v=>String(v??'').toLocaleLowerCase('es-CL').includes(search.toLocaleLowerCase('es-CL')))).filter(p=>!items.some(i=>i.product_id===Number(p.id))).slice(0,10),[products,search,items,commercialEnabled,editing]);
  const taxLines=items.map(i=>({tax_treatment:i.tax_treatment,subtotal_clp:Math.round(Number(i.quantity)*Number(i.unit_price_clp))}));
  const total=taxLines.reduce((n,i)=>n+i.subtotal_clp,0);
  async function refresh(before=null){const sequence=++listSequence.current;setLoading(true);try{const params=new URLSearchParams({... (quoteQuery.trim()?{q:quoteQuery.trim()}:{}),...(statusFilter!=='all'?{status:statusFilter}:{}),...(before?{before}: {})});const d=await request('/quotes'+(params.size?'?'+params:''));if(sequence===listSequence.current){setQuotes(old=>before?[...old,...d.quotes]:d.quotes||[]);setNextBefore(d.next_before||null);}}catch(e){if(sequence===listSequence.current)notify(e.message,'error');}finally{if(sequence===listSequence.current)setLoading(false);}}
  useEffect(()=>{const timer=setTimeout(()=>{void refresh();},200);return()=>clearTimeout(timer);},[quoteQuery,statusFilter]);
  useEffect(()=>{request('/account/sales-location').then(d=>{setSaleLocationId(Number(d.warehouse_id));setSaleLocations(d.locations||[]);}).catch(e=>notify('No fue posible cargar sucursales para cotizar: '+e.message,'error'));},[]);
  useEffect(()=>{if(initialQuote){if(pending)notify('Hay una cotización pendiente de confirmación. Resuélvela antes de abrir otra.','error');else void view(initialQuote);}},[]);
  function add(p){if(locked)return;setItems(old=>[...old,{product_id:Number(p.id),name:p.name,unit:p.sale_unit,original_unit:p.price_unit||'CLP',original_final_amount:p.commercial_price?.final_amount||p.price_clp,list_price_clp:Number(p.price_clp),quantity:'1',unit_price_clp:String(p.price_clp),tax_treatment:p.commercial_price?.tax_treatment,discount_reason:''}]);setSearch('');}
  function edit(id,field,value){setItems(old=>old.map(i=>i.product_id===id?{...i,[field]:value}:i));}
  function editNet(id,value){setItems(old=>old.map(i=>{if(i.product_id!==id)return i;const gross=grossUnitFromNet(value,i.tax_treatment);return {...i,unit_price_clp:gross===null?'':String(gross)};}));}
  async function reviewCommercial(){
    if(locked||!items.length||discountInvalid)return;setReview(null);setReviewError('');setReviewing(true);
    try{const r=await request('/quotes/commercial-preview',{method:'POST',body:{operation_unit:operationUnit,items:items.map(i=>({product_id:i.product_id,quantity:Number(i.quantity)})),...(discounts.length?{discounts}:{})}});setReview(r);}catch(e){setReviewError(e.message);}finally{setReviewing(false);}
  }
  async function save(body){
    setBusy(true);
    try{
      const isEdit=Boolean(body.quote_id);
      const {quote_id,...payload}=body;
      const result=await request(isEdit?'/quotes/'+quote_id+'/edit':'/quotes',{method:'POST',body:payload});
      sessionStorage.removeItem(storage);setPending(null);
      notify(result.already_recorded?'Cambio ya registrado, no se duplicó.':isEdit?'Borrador actualizado.':'Cotización #'+result.quote_id+' registrada. No se descontó stock.','success');
      setEditing(null);setCustomer(null);setContact('');setNotes('');setValid(defaultDate());setItems([]);setSearch('');
      await refresh();await view(result.quote_id);
    }catch(e){
      if(e.status>=400&&e.status<500&&![408,429].includes(e.status)){sessionStorage.removeItem(storage);setPending(null);notify('Cotización no registrada: '+e.message,'error');}
      else notify('No se pudo confirmar: '+e.message+'. Reintenta el mismo registro para evitar duplicados.','error');
    }
    finally{setBusy(false);}
  }
  function submit(e){
    e.preventDefault();if(locked)return;
    if(!customer?.id){notify('Selecciona un cliente registrado.','error');return;}
    if(!valid||valid<quoteDateInChile()){notify('La vigencia no puede ser anterior a hoy.','error');return;}
    if(items.length===0){notify('Agrega productos.','error');return;}
    const lines=[];
    for(const i of items){
      const qty=Number(i.quantity),price=Number(i.unit_price_clp);
      if(!Number.isFinite(qty)||qty<=0||qty>1000000000||(i.unit==='unidad'&&!Number.isInteger(qty))||Math.abs(qty*1000-Math.round(qty*1000))>0.00001){notify('Revisa la cantidad de '+i.name,'error');return;}
      if(mixed){lines.push({product_id:i.product_id,quantity:qty});continue;}
      if(i.unit_price_clp===''||!Number.isInteger(price)||price<0||price>i.list_price_clp||(i.list_price_clp>0&&price===0)){notify('Precio no válido en '+i.name,'error');return;}
      if(price<i.list_price_clp&&!i.discount_reason.trim()){notify('Indica el motivo del descuento de '+i.name,'error');return;}
      lines.push({product_id:i.product_id,quantity:qty,unit_price_clp:price,discount_reason:price<i.list_price_clp?i.discount_reason.trim():null});
    }
    if(mixed&&(!review||discountInvalid)){notify('Revisa los importes comerciales antes de guardar.','error');return;}
    const body={request_id:newId(),...(editing?{quote_id:editing.id,revision:editing.revision}:{}),client_id:Number(customer.id),customer_contact:contact.trim()||null,valid_until:valid,notes:notes.trim()||null,items:lines,...(mixed?{commercial:{operation_unit:operationUnit,reference_date:review.commercial.reference_date,expected:review.expected,...(discounts.length?{discounts}:{})}}:{})};
    sessionStorage.setItem(storage,JSON.stringify(body));setPending(body);save(body);
  }
  async function view(id,tab='document',editIntent=false){
    setBusy(true);try{
      const data=await request('/quotes/'+id);
      setSelected(data);setReopenOpen(false);setStatusNote('');setCancelReason('');setExpiryDate(data.reservation?.expires_on||'');setExpiryReason('');setDetailTab(tab);setScreen('detail');
      const contact=String(data.quote.customer_email||data.quote.customer_contact||'').trim();
      setRecipientEmail(/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(contact)?contact:'');
      if(editIntent)beginEditing(data);
      return data;
    }catch(e){notify(e.message,'error');return null;}finally{setBusy(false);}
  }
  async function refreshAfterMail(id){
    // An asynchronous send must not reopen another quote or restore an old tab.
    const current=mailDetail.current;
    if(current.screen==='detail'&&current.id===id)await view(id,current.tab);
  }
  async function conversionDone(id){
    await refresh();await view(id,'operations');await onSale?.();
  }
  async function sharePdf(){
    if(!selected)return;
    setSharing(true);
    try{
      const result=await shareQuotePdf(selected,businessName);
      if(result==='downloaded')notify('PDF descargado. Adjunta el archivo al correo antes de enviarlo.','info');
      else if(result==='shared')notify('Confirma el destinatario y el envío en la aplicación de correo.','info');
    }catch(e){notify('No se pudo preparar el PDF: '+e.message,'error');}
    finally{setSharing(false);}
  }
  function prepareEmail(){
    if(!selected)return;
    if(recipientEmail.trim()&&!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(recipientEmail.trim())){notify('Corrige el correo del destinatario.','error');return;}
    openQuoteEmail(selected,businessName,recipientEmail);
  }
  function openNew(){setEditing(null);setSelected(null);setValid(defaultDate());setOperationUnit(commercialEnabled?commercialSettings?.default_unit||'CLP':'CLP');setReview(null);setScreen('new');}
  function openEdit(){
    if(!selected||staffMode||locked||sharing)return;
    beginEditing(selected);
  }
  function beginEditing(data){
    if(staffMode||pending||sharing)return;
    if(data.quote.status==='draft'&&editCandidate(data.quote)){fillEditor(data);return;}
    if(!canReopenQuote(data)){notify('No se puede editar esta cotización: verifica su estado, anticipos, reservas, despachos o ventas.','error');return;}
    setReopenReason('');setReopenOpen(true);
  }
  function fillEditor(data){
    const q=data.quote;setEditing({id:Number(q.id),revision:Number(q.revision),commercial:Boolean(q.commercial)});setOperationUnit(q.commercial?.operation_unit||'CLP');setReview(null);
    setCustomer(q.client_id?{id:Number(q.client_id),name:q.customer_name,rut:q.customer_rut}:null);
    setContact(q.customer_contact||'');setValid(defaultDate());setNotes(q.notes||'');setSearch('');
    setItems(data.items.map(i=>({product_id:Number(i.product_id),name:i.product_name_snapshot,unit:i.sale_unit,original_unit:q.commercial?.lines?.find(x=>Number(x.product_id)===Number(i.product_id))?.original_unit||'CLP',original_final_amount:q.commercial?.lines?.find(x=>Number(x.product_id)===Number(i.product_id))?.original_final_amount||i.list_price_clp,list_price_clp:Number(i.list_price_clp),quantity:editQuantity(i.quantity),unit_price_clp:String(i.unit_price_clp),tax_treatment:i.tax_treatment,discount_reason:i.discount_reason||'',commercialDiscount:q.commercial?.lines?.find(x=>Number(x.product_id)===Number(i.product_id))?.discount_basis_points?String(q.commercial.lines.find(x=>Number(x.product_id)===Number(i.product_id)).discount_basis_points/100):'',commercialDiscountReason:i.discount_reason||''})));
    setScreen('new');
  }
  async function changeStatus(to,{reason=statusNote,directEdit=false}={}){
    if(!selected||staffMode||locked||sharing||reopenInFlight.current)return;
    if(to==='draft'&&!canReopenQuote(selected))return;
    if(to==='rejected'&&!reason.trim()){notify('Indica el motivo del rechazo.','error');return;}
    if(to==='draft'&&(reason.trim().length<3||reason.trim().length>500)){notify('Indica el motivo de la reapertura.','error');return;}
    const descriptions={draft:'¿Reabrir la cotización? Se conservará el historial, pero deberá enviarse y aprobarse nuevamente antes de vender.',sent:'¿Confirmas que la cotización se envió efectivamente al cliente?',accepted:'¿Confirmas que el cliente aceptó estas condiciones?',rejected:'¿Confirmas el rechazo de esta cotización?'};
    if(!directEdit&&!window.confirm(descriptions[to]))return;
    const id=selected.quote.id;reopenInFlight.current=true;setBusy(true);
    try{
      await request('/quotes/'+id+'/status',{method:'POST',body:{request_id:newId(),revision:Number(selected.quote.revision),status:to,note:reason.trim()||null}});
      notify(to==='draft'?'Cotización reabierta. Edita el borrador y solicita nueva aprobación.':'Estado actualizado.','success');await refresh();const data=await view(id,detailTab);
      if(directEdit&&data?.quote.status==='draft'&&editCandidate(data.quote))fillEditor(data);
    }catch(e){notify('No se pudo confirmar el cambio: '+e.message+'. Se recargará el estado actual.','error');await refresh();await view(id,detailTab);}
    finally{reopenInFlight.current=false;setBusy(false);}
  }
  async function cancelReservation(expired=false){
    if(busy||selected?.reservation?.status!=='pending'||(!expired&&cancelReason.trim().length<3))return;
    if(!window.confirm(expired?'¿Registrar cierre de la reserva vencida?':'¿Cancelar reserva #'+selected.reservation.id+' y liberar las cantidades comprometidas?'))return;
    const id=selected.quote.id;setBusy(true);
    try{await request('/quotes/'+id+'/cancel-reservation',{method:'POST',body:{request_id:newId(),revision:Number(selected.quote.revision),reservation_id:Number(selected.reservation.id),reason:expired?'Cierre por vencimiento de la fecha límite':cancelReason.trim()}});notify(expired?'Cierre de reserva vencida registrado.':'Reserva cancelada; stock comprometido liberado.','success');await conversionDone(id);}
    catch(e){notify('No se pudo confirmar: '+e.message,'error');await refresh();await view(id,detailTab);}
    finally{setBusy(false);}
  }
  async function changeExpiry(){
    if(busy||!expiryDate||expiryReason.trim().length<3||selected?.reservation?.effective_status!=='pending')return;
    if(!window.confirm('¿Modificar la fecha límite de la reserva?'))return;
    const id=selected.quote.id;setBusy(true);
    try{await request('/quotes/'+id+'/reservation-expiry',{method:'POST',body:{request_id:newId(),revision:Number(selected.quote.revision),reservation_id:Number(selected.reservation.id),expires_on:expiryDate,reason:expiryReason.trim()}});notify('Fecha límite actualizada.','success');await refresh();await view(id,detailTab);}
    catch(e){notify(e.message,'error');await refresh();await view(id,detailTab);}finally{setBusy(false);}
  }
  function backFromNew(){
    if(locked)return;
    if((customer||items.length||contact||notes)&&!window.confirm('¿Salir sin guardar esta cotización?'))return;
    setEditing(null);setCustomer(null);setContact('');setNotes('');setItems([]);setSearch('');setValid(defaultDate());setScreen(selected?'detail':'list');
  }
  const shown=quotes.filter(q=>(statusFilter==='all'||displayStatus(q)===statusFilter)&&[q.id,q.customer_name,q.customer_rut,statusNames[displayStatus(q)]].some(v=>String(v??'').toLocaleLowerCase('es-CL').includes(quoteQuery.trim().toLocaleLowerCase('es-CL'))));
  const hasSerial=Boolean(selected?.items.some(i=>Number(i.serial_control)===1));
  const isExpired=Boolean(selected&&quoteExpired(selected.quote));
  const canReopen=canReopenQuote(selected);
  const canReserve=Boolean(selected?.items.length&&selected.items.every(i=>{const n=Number(i.quantity),controlled=Number(i.serial_control)===1;return Number.isFinite(n)&&n>0&&n<=1000000000&&Math.abs(n*1000-Math.round(n*1000))<=0.00001&&(i.sale_unit!=='unidad'||Number.isInteger(n))&&(!controlled||(i.sale_unit==='unidad'&&n<=500));}));
  if(staffMode&&screen==='new')return <div className="quotes-page quote-module"><button type="button" className="text-button" onClick={()=>setScreen('list')}>← Volver a cotizaciones</button><RoleQuoteForm request={request} onSaved={async r=>{await refresh();await view(r.quote_id);}}/></div>;
  if(['convert','reserve','dispatch'].includes(screen)&&selected)return <QuoteConversionPanel operationScope={operationScope} staffMode={staffMode} onOpenCash={onOpenCash} key={screen+'-'+selected.quote.id} mode={screen==='reserve'?'reserve':screen==='dispatch'?'dispatch':'sale'} data={selected} request={request} notify={notify} locations={saleLocations} initialLocation={saleLocationId} onBack={()=>setScreen('detail')} onDone={()=>conversionDone(selected.quote.id)} onCheck={()=>view(selected.quote.id)}/>;
  if(screen==='advances'&&selected)return <QuoteAdvancesPanel key={selected.quote.id} data={selected} request={request} notify={notify} onBack={()=>view(selected.quote.id,'advances')}/>;
  if(screen==='followups'||screen==='quote-followups')return <QuoteFollowupsPanel key={screen==='quote-followups'?selected.quote.id:'agenda'} quote={screen==='quote-followups'?selected.quote:null} request={request} notify={notify} onBack={()=>setScreen(screen==='quote-followups'?'detail':'list')} onQuote={id=>{setDetailFromAgenda(true);return view(id);}}/>;
  return <div className="quotes-page quote-module">
    {screen==='list'&&<div className="section-intro"><div><p className="eyebrow">VENTAS</p><h2>Cotizaciones</h2><p className="muted">Presupuesta sin descontar ni reservar existencias.</p></div><div className="inline-actions"><button type="button" className="primary" disabled={busy} onClick={openNew}>+ Nueva cotización</button></div></div>}
    {screen==='new'&&<><div className="section-intro"><div><button type="button" className="text-button" disabled={locked} onClick={backFromNew}>← Volver a cotizaciones</button><h2>{editing?'Editar borrador #'+editing.id:'Nueva cotización'}</h2><p className="muted">Selecciona un cliente y los productos a cotizar.</p></div></div><section className="panel pad quote-form">
      <div className="panel-heading"><div><h3>{editing?'Modificar datos del borrador':'Datos de cotización'}</h3><p>Los presupuestos no son documentos tributarios del SII.</p></div></div>
      {pending&&<div className="receipt-alert"><strong>Envío pendiente de confirmar</strong><p>Verifica el historial o reintenta exactamente el mismo registro antes de crear otro.</p><div className="receipt-buttons"><button type="button" className="primary" disabled={busy} onClick={()=>save(pending)}>Reintentar el mismo registro</button><button type="button" className="ghost" disabled={busy} onClick={()=>{if(window.confirm('¿Comprobaste que no está registrada antes de descartar el envío?')){sessionStorage.removeItem(storage);setPending(null);}}}>Descartar tras verificar</button></div></div>}
      <form className="quote-editor" onSubmit={submit}>
        <section className="quote-editor-section quote-editor-client"><h3 className="quote-form-heading">Cliente y condiciones</h3><div className="quote-form-fields">
          <QuoteClientPicker request={request} value={customer} onChange={c=>{setCustomer(c);setContact('');}} disabled={locked}/>
          <label>Contacto (opcional)<input maxLength="120" disabled={locked} value={contact} onChange={e=>setContact(e.target.value)} placeholder="Teléfono o correo"/></label>
          <label>Válida hasta<input required type="date" min={quoteDateInChile()} disabled={locked} value={valid} onChange={e=>setValid(e.target.value)}/><small className="helper">{editing?'Se propone renovar por 7 días desde hoy; puedes ajustar la fecha antes de guardar.':'Vigencia sugerida: 7 días desde hoy.'}</small></label>
          {commercialEnabled&&<label>Unidad de la cotización<select disabled={locked||Boolean(editing)} value={operationUnit} onChange={e=>setOperationUnit(e.target.value)}>{[...new Set([...units,operationUnit])].map(u=><option key={u} value={u}>{u==='UF'?'Unidad de Fomento (UF)':'Pesos chilenos (CLP)'}</option>)}</select></label>}
          {mixed&&<p className="warning-box">Se registrarán el precio original de cada producto y la tasa UF de hoy. El importe principal queda acordado en {operationUnit}; el otro es referencial. Descuentos comerciales por línea disponibles para administradores; anticipos tras aceptación, reservas comerciales pendientes. La conversión íntegra al contado requiere SQL 042. {editing?'Revisar importes vuelve a calcular el borrador; se conserva la versión previa.':''}</p>}
          <label className="quote-wide-field">Observaciones<input maxLength="500" disabled={locked} value={notes} onChange={e=>setNotes(e.target.value)} placeholder="Plazo, condiciones..."/></label>
        </div></section>
        <section className="quote-editor-section quote-editor-products"><h3 className="quote-form-heading">Productos y precios</h3><div className="receipt-product-picker">
          <label>Agregar producto<input disabled={locked} value={search} onChange={e=>setSearch(e.target.value)} type="search" placeholder="Nombre, SKU o código de barras" onKeyDown={e=>{if(e.key==='Enter')e.preventDefault();}}/></label>
          {search.trim()&&<div className="receipt-search-results">{found.map(p=><button type="button" className="receipt-search-item" key={p.id} disabled={locked} onClick={()=>add(p)}><strong>{p.name}</strong><span>Lista: {p.price_unit==='UF'&&p.commercial_price?quoteUF(p.commercial_price.final_amount):pesos(p.price_clp)} · Stock total {qtyFormat(p.stock_qty)}</span><b>+ Agregar</b></button>)}{!found.length&&<p className="muted">No hay productos con ese criterio.</p>}</div>}
        </div>
        {items.length===0?<div className="receipt-empty">Agrega al menos un producto.</div>:<div className="receipt-items">{items.map(i=><div key={i.product_id} className="receipt-item"><div className="receipt-item-title"><strong>{i.name}</strong><button type="button" className="ghost mini quote-remove" disabled={locked} onClick={()=>setItems(a=>a.filter(x=>x.product_id!==i.product_id))}>Quitar</button></div><div className="receipt-item-values"><label>Cantidad ({i.unit})<input type="number" required min={i.unit==='unidad'?'1':'0.001'} step={i.unit==='unidad'?'1':'0.001'} disabled={locked} value={i.quantity} onChange={e=>edit(i.product_id,'quantity',e.target.value)}/></label>{mixed?<div><small>Precio original</small><strong style={{display:'block'}}>{i.original_unit==='UF'?quoteUF(i.original_final_amount):pesos(i.original_final_amount??i.list_price_clp)}</strong></div>:<><label>Precio neto ($){!i.tax_treatment?' estimado':''}<input type="number" required min="0" step="1" disabled={locked} value={netUnitFromGross(i.unit_price_clp,i.tax_treatment)??''} onChange={e=>editNet(i.product_id,e.target.value)}/><small className="helper">{['exempt','non_taxable'].includes(i.tax_treatment)?'Exento / no afecto':i.tax_treatment==='vat19'?'Afecto a IVA 19%':'IVA 19% supuesto; verifica afectación.'}</small></label><label>Precio final ($)<input type="number" required min="0" max={i.list_price_clp} step="1" disabled={locked} value={i.unit_price_clp} onChange={e=>edit(i.product_id,'unit_price_clp',e.target.value)}/></label><div className="receipt-line-total"><small>Subtotal</small><strong>{pesos(Number(i.quantity)*Number(i.unit_price_clp))}</strong></div></>}</div>{mixed&&<div className="formstack"><label>Descuento comercial (%)<input type="text" inputMode="decimal" placeholder="0" disabled={locked} value={i.commercialDiscount??''} onChange={e=>edit(i.product_id,'commercialDiscount',e.target.value)}/></label>{String(i.commercialDiscount??'').trim()!==''&&Number(String(i.commercialDiscount).replace(',','.'))!==0&&<label>Motivo de la rebaja (obligatorio)<input required maxLength={120} disabled={locked} value={i.commercialDiscountReason??''} onChange={e=>edit(i.product_id,'commercialDiscountReason',e.target.value)}/></label>}</div>}{!mixed&&Number(i.unit_price_clp)<i.list_price_clp&&<label>Motivo del precio especial (obligatorio)<input required maxLength="120" disabled={locked} value={i.discount_reason} onChange={e=>edit(i.product_id,'discount_reason',e.target.value)}/></label>}</div>)}</div>}
        </section><section className="quote-editor-section quote-editor-total"><h3 className="quote-form-heading">Totales y confirmación</h3>{mixed?<><button type="button" className="ghost" disabled={locked||!items.length||discountInvalid} onClick={reviewCommercial}>{reviewing?'Calculando…':'Revisar importes CLP / UF'}</button>{discountInvalid&&<p role="alert" className="error-inline">Indica un porcentaje válido (0,01 a 99,99) y un motivo por rebaja.</p>}{reviewError&&<p role="alert" className="error-inline">{reviewError}</p>}{review&&<div className="panel pad"><h3>Importes revisados</h3><p className="helper">{quoteReferenceLabel({commercial:review.commercial,total_clp:review.commercial.total_clp})}</p><div className="table-wrap"><table style={{minWidth:0}}><thead><tr><th>Producto</th><th>CLP</th><th>UF</th></tr></thead><tbody>{review.commercial.lines.map(i=><tr key={i.product_id}><td>{i.product_name_snapshot}{i.discount_basis_points&&<small className="sub">Descuento {i.discount_basis_points/100}%</small>}</td><td>{pesos(i.subtotal_clp)}</td><td>{quoteUF(i.subtotal_uf)}</td></tr>)}</tbody></table></div><div className="receipt-total"><span>Total acordado</span><strong>{quoteTotalLabel({commercial:review.commercial,total_clp:review.commercial.total_clp})}</strong></div><QuoteVatSummary total={review.commercial.total_clp} lines={review.commercial.lines} reference={review.commercial.operation_unit==='UF'}/></div>}</>:<QuoteVatSummary total={total} lines={taxLines}/>}
        {!locked&&(!customer||!items.length||(mixed&&(!review||discountInvalid)))&&<p className="helper">{!customer?'Selecciona un cliente registrado.':!items.length?'Agrega al menos un producto.':'Revisa los importes y motivos de descuento antes de guardar.'}</p>}<button className="primary wide" disabled={locked||!customer||items.length===0||(mixed&&(!review||discountInvalid))} type="submit">{busy?'Guardando…':editing?'Guardar cambios':'Guardar borrador'}</button></section>
      </form>
    </section></>}
    {screen==='list'&&<SectionNav label="Módulo de cotizaciones"><SectionNavItem active disabled={busy} onClick={()=>setScreen('list')}>Cotizaciones</SectionNavItem>{!staffMode&&<SectionNavItem disabled={busy} onClick={()=>onOpenAgenda?onOpenAgenda():setScreen('followups')}>Agenda comercial</SectionNavItem>}</SectionNav>}
    {screen==='list'&&<section className="panel quote-list-panel"><div className="panel-heading pad"><div><h3>Cotizaciones del negocio</h3><p>Historial del negocio</p></div><button type="button" className="ghost" disabled={loading} onClick={()=>refresh()}>↻ Actualizar</button></div><div className="toolbar compact-filters"><input type="search" aria-label="Buscar cotizaciones" placeholder="N.º, cliente o RUT" value={quoteQuery} onChange={e=>setQuoteQuery(e.target.value)}/><label>Estado<select value={statusFilter} onChange={e=>setStatusFilter(e.target.value)}><option value="all">Todos</option>{Object.entries(statusNames).map(([k,v])=><option key={k} value={k}>{v}</option>)}</select></label></div><div className="table-wrap quote-list-table"><table><thead><tr><th>N.º</th><th>Cliente</th><th>Creación</th><th>Validez</th><th>Estado</th><th>Total</th><th></th></tr></thead><tbody>{shown.map(q=><tr key={q.id}><td data-label="N.º">#{q.id}</td><td data-label="Cliente">{q.customer_name}<small className="sub">{q.customer_rut||(!q.client_id?'Histórica · sin vínculo':'')}</small></td><td data-label="Creación">{String(q.created_at).slice(0,16)}</td><td data-label="Validez">{q.valid_until}</td><td data-label="Estado"><QuoteState quote={q}/></td><td data-label="Total">{quoteTotalLabel(q)}{q.commercial&&<small className="sub">{q.commercial.operation_unit==='UF'?'Ref. '+pesos(q.total_clp):'CLP'}</small>}</td><td><div className="quote-list-actions"><button type="button" className="ghost mini" disabled={busy} onClick={()=>view(q.id)}>Ver</button>{!staffMode&&editCandidate(q)&&<button type="button" className="ghost mini" disabled={locked||sharing} onClick={()=>view(q.id,'document',true)}>Editar cotización</button>}</div></td></tr>)}</tbody></table>{!shown.length&&!loading&&<p className="receipt-no-data">No se encontraron cotizaciones.</p>}</div>{nextBefore&&<button type="button" className="ghost" disabled={loading} onClick={()=>refresh(nextBefore)}>Cargar más cotizaciones</button>}</section>}
    {screen==='detail'&&selected&&<section className="panel pad quote-detail quote-workspace">
      <div className="quote-detail-actions"><div><button className="text-button" type="button" disabled={busy} onClick={()=>{if(onBackToAgenda){onBackToAgenda();return;}setSelected(null);setScreen(detailFromAgenda?'followups':'list');setDetailFromAgenda(false);}}>← Volver a {onBackToAgenda||detailFromAgenda?'agenda comercial':'cotizaciones'}</button><h2>Cotización #{selected.quote.id}</h2><p className="helper">{selected.quote.customer_name} · {isExpired?'Venció el':'Vigente hasta'} {selected.quote.valid_until}</p></div><div className="quote-detail-kpis"><QuoteState quote={selected.quote}/><strong>{quoteTotalLabel(selected.quote)}</strong>{!staffMode&&((selected.quote.status==='draft'&&editCandidate(selected.quote))||canReopen)&&<button type="button" className="ghost quote-edit-action" disabled={locked||sharing} onClick={openEdit}>Editar cotización</button>}</div></div>
      {isExpired&&<section className="quote-expiry-warning formstack" aria-labelledby="quote-expiry-title"><div role="alert"><h3 id="quote-expiry-title">Cotización vencida</h3><p>Venció el {selected.quote.valid_until}. No puede enviarse, aceptarse ni convertirse en venta hasta renovar su vigencia y obtener una nueva aceptación.</p></div>
        {!staffMode&&selected.quote.status==='draft'?<><p>La cotización ya está en borrador. Edita y guarda una nueva fecha de vigencia.</p><button type="button" className="primary" disabled={busy||sharing} onClick={openEdit}>Renovar vigencia</button></>:!staffMode&&canReopen?<><label>Motivo de reapertura (obligatorio)<textarea rows={2} maxLength={500} value={statusNote} disabled={busy||sharing} onChange={e=>setStatusNote(e.target.value)}/></label><button type="button" className="primary" disabled={busy||sharing||statusNote.trim().length<3} onClick={()=>changeStatus('draft')}>Reabrir para editar</button><p>Conserva el historial y deja sin efecto la aprobación anterior. Luego podrás renovar la fecha.</p></>:<p>No se puede reabrir desde este flujo si hay anticipos, reservas, despachos o ventas, o si no se dispone de sus datos de control.</p>}
      </section>}
      {!selected.quote.client_id&&<p className="warning-box">Cotización histórica sin cliente vinculado. No se asigna automáticamente.</p>}
      <SectionNav label="Secciones de cotización">{[['document','Detalle'],['workflow','Envío y aceptación'],['advances','Anticipos'],['operations','Venta y reservas'],['history','Historial']].filter(([id])=>!staffMode||!['workflow','advances'].includes(id)).map(([id,label])=><SectionNavItem key={id} active={detailTab===id} disabled={busy||sharing} onClick={()=>setDetailTab(id)}>{label}</SectionNavItem>)}{!staffMode&&selected.quote.client_id&&selected.quote.status!=='draft'&&<SectionNavItem disabled={busy||sharing} onClick={()=>setScreen('quote-followups')}>Seguimiento</SectionNavItem>}</SectionNav>
      <div className="quote-print-view" hidden={detailTab!=='document'}><QuotePrint data={selected} businessName={businessName}/></div>
      {!staffMode&&<div className="quote-direct-mail" hidden={!['document','workflow'].includes(detailTab)}><QuoteMailPanel quote={selected.quote} request={request} notify={notify} onDone={()=>refreshAfterMail(selected.quote.id)}/></div>}
      {detailTab==='workflow'&&<div className="quote-section-stack quote-workflow-grid quote-workflow-actions">
      <section className="panel pad formstack quote-sharing"><h3>Compartir PDF o correo manual</h3>
        <label>Correo del cliente (opcional)<input type="email" placeholder="cliente@empresa.cl" value={recipientEmail} onChange={e=>setRecipientEmail(e.target.value)}/></label>
        <button type="button" className="ghost" disabled={sharing} onClick={sharePdf}>{sharing?'Preparando PDF…':'Compartir PDF por correo / WhatsApp'}</button>
        <button type="button" className="ghost" onClick={prepareEmail}>Preparar correo con detalle</button>
        <button type="button" className="ghost" onClick={()=>window.print()}>Imprimir / guardar PDF</button>
        <p className="helper">Compartir PDF abre el menú del teléfono: selecciona Gmail u otra app y confirma el envío. «Preparar correo» incluye el detalle como texto, sin adjuntar PDF automáticamente.</p>
      </section>

      <section className="panel pad formstack">
        <h3>Registro manual y edición</h3><p className="helper">Borrador → Enviada → Aceptada o Rechazada. Para corregir una cotización enviada, aprobada o rechazada, reábrela como borrador y solicita una nueva aprobación. Se conserva el historial.</p>
        <p className="helper">Creada por {selected.quote.created_by_email||'—'} · Revisión {selected.quote.revision}</p>
        {!isExpired&&statusOf(selected.quote)==='draft'&&<button type="button" className="ghost" disabled={busy} onClick={openEdit}>Editar borrador</button>}
        {!isExpired&&['draft','sent'].includes(statusOf(selected.quote))&&<><label>Observación / motivo (obligatorio para rechazar o reabrir)<textarea rows={3} maxLength={500} disabled={busy} value={statusNote} onChange={e=>setStatusNote(e.target.value)}/></label>
        {statusOf(selected.quote)==='draft'?<button type="button" className="primary" disabled={busy||!selected.quote.client_id} onClick={()=>changeStatus('sent')}>Registrar envío al cliente</button>:<div className="inline-actions"><button type="button" className="primary" disabled={busy} onClick={()=>changeStatus('accepted')}>Registrar aceptación del cliente</button><button type="button" className="ghost" disabled={busy||!statusNote.trim()} onClick={()=>changeStatus('rejected')}>Registrar rechazo del cliente</button></div>}
        {statusOf(selected.quote)==='sent'&&!statusNote.trim()&&<p className="helper">Para registrar el rechazo debes indicar un motivo.</p>}{statusOf(selected.quote)==='draft'&&!selected.quote.client_id&&<p className="warning-box">Vinculación de cliente requerida para registrar el envío.</p>}
        <p className="helper">Usa el registro manual solo si el envío o respuesta se realizaron fuera del sistema. La aceptación debe provenir del cliente; para rechazar o reabrir indica el motivo.</p></>}
        {!isExpired&&canReopen&&<div className="formstack"><h4>Corregir cotización</h4>{!['draft','sent'].includes(statusOf(selected.quote))&&<label>Motivo de reapertura (obligatorio)<textarea rows={2} maxLength={500} disabled={busy} value={statusNote} onChange={e=>setStatusNote(e.target.value)}/></label>}<p className="helper">La aprobación anterior pierde vigencia. No se permite reabrir si existen anticipos, reservas, despachos o ventas.</p><button type="button" className="ghost" disabled={busy||statusNote.trim().length<3} onClick={()=>changeStatus('draft')}>Reabrir para editar</button></div>}
      </section></div>}
      {detailTab==='advances'&&<div className="quote-section-stack"><section className="panel pad formstack"><h3>Anticipos de esta cotización</h3>{selected.advances&&selected.quote.client_id?<><div className="quote-money-summary"><div><small>Recibido</small><strong>{pesos(selected.advances.received_clp||0)}</strong></div><div><small>Aplicado</small><strong>{pesos(selected.advances.applied_clp||0)}</strong></div><div><small>Devuelto</small><strong>{pesos(selected.advances.refunded_clp||0)}</strong></div><div className="quote-money-available"><small>Disponible</small><strong>{pesos(selected.advances.available_clp||0)}</strong></div></div><button type="button" className="primary" disabled={busy} onClick={()=>setScreen('advances')}>Gestionar anticipos</button></>:<p className="helper">Anticipos no disponibles para esta cotización.</p>}</section></div>}
      {detailTab==='operations'&&<div className="quote-section-stack"><section className="panel pad formstack"><h3>Estado comercial</h3><p className="helper">{statusOf(selected.quote)==='accepted'?'Cotización aceptada por el cliente. Revisa los datos antes de preparar la venta.':statusOf(selected.quote)==='reserved'?'La reserva mantiene comprometido el saldo pendiente.':statusOf(selected.quote)==='converted'?'La cotización ya se convirtió en venta.':'La venta o reserva requiere aceptación del cliente y vigencia.'}</p></section>
      {!staffMode&&selected.quote.commercial&&<section className="panel pad formstack"><h3>Liquidación comercial</h3>{selected.quote.commercial_sale?<><p>Venta #{selected.quote.commercial_sale.sale_id} · {selected.quote.commercial_sale.settlement_date}</p><p>Total registrado: <strong>{pesos(selected.quote.commercial_sale.total_clp)}</strong></p>{selected.quote.commercial_sale.clp_per_uf&&<p>UF aplicada: ${Number(selected.quote.commercial_sale.clp_per_uf).toLocaleString('es-CL',{minimumFractionDigits:2,maximumFractionDigits:2})}</p>}</>:statusOf(selected.quote)==='accepted'&&selected.quote.commercial_settlement_enabled?<><p>Venta completa al contado o a crédito. Conserva la unidad acordada y revisa el total en pesos antes de confirmar.</p><button type="button" className="primary" disabled={busy||!saleLocationId||!selected.quote.client_id} onClick={()=>setScreen('convert')}>Preparar venta</button></>:<p className="helper">Requiere cotización aceptada y SQL 042 instalado.</p>}<p className="helper">Los anticipos CLP pueden aplicarse a la venta; los anticipos UF permiten revisar la conciliación y el saldo al día, pero la confirmación de venta sigue pendiente. Reservas y despachos parciales pendientes.</p></section>}{staffMode&&selected.quote.commercial&&<p className="warning-box">Esta liquidación comercial requiere administrador.</p>}{!selected.quote.commercial&&statusOf(selected.quote)==='accepted'&&<section className="panel pad formstack"><h3>Convertir en venta</h3><p>{hasSerial?'Identifica las series de cada equipo que entregarás.':'Verifica bodega, pago y disponibilidad.'} Los precios y cantidades se conservan según la cotización.</p><button type="button" className="primary" disabled={busy||!saleLocationId||!selected.quote.client_id} onClick={()=>setScreen('convert')}>Preparar venta</button>{!staffMode&&(canReserve?<button type="button" className="ghost" disabled={busy||!saleLocationId||!selected.quote.client_id} onClick={()=>setScreen('reserve')}>Reservar para entrega posterior</button>:<p className="helper">Revisa cantidades y unidad de venta. Los equipos serializados admiten hasta 500 unidades por línea.</p>)}{!saleLocationId&&<p className="helper">No se pudo determinar una ubicación de venta.</p>}</section>}
      {selected.reservation&&<section className="panel pad formstack"><h3>Reserva #{selected.reservation.id}</h3><p>{selected.reservation.warehouse_name} · {({pending:'Pendiente de despacho',cancelled:'Cancelada',expired:'Vencida',dispatched:'Despachada'})[selected.reservation.effective_status||selected.reservation.status]||selected.reservation.status}</p><p>Fecha límite: {selected.reservation.expires_on||'Sin fecha (histórica)'}</p>{selected.reservation.note&&<p>{selected.reservation.note}</p>}{selected.reservation.cancel_reason&&<p>Motivo de cancelación: {selected.reservation.cancel_reason}</p>}{selected.reservation.sale_id&&!selected.dispatches?.length&&<p>Venta #{selected.reservation.sale_id}</p>}{selected.reservation.items?.length>0&&<div className="table-wrap"><table><thead><tr><th>Producto</th><th>Reservado original</th><th>Entregado</th><th>{['cancelled','expired'].includes(selected.reservation.effective_status||selected.reservation.status)?'Saldo liberado':'Pendiente'}</th></tr></thead><tbody>{selected.reservation.items.map(i=><tr key={i.product_id}><td>{selected.items.find(p=>Number(p.product_id)===Number(i.product_id))?.product_name_snapshot||'Producto #'+i.product_id}</td><td>{qtyFormat(i.quantity)}</td><td>{qtyFormat(i.dispatched_quantity)}</td><td>{qtyFormat(i.remaining_quantity)}</td></tr>)}</tbody></table></div>}{selected.dispatches?.length>0&&<><h4>Ventas de los despachos</h4>{selected.dispatches.map(d=><p key={d.id}>Venta #{d.sale_id} · {pesos(d.total_clp)} {d.credit_account_id?'· Cuenta por cobrar #'+d.credit_account_id:''} · {String(d.created_at).slice(0,16)} {d.sale_status==='voided'?'· Anulada':''}</p>)}</>}
      {!staffMode&&statusOf(selected.quote)==='reserved'&&selected.reservation.status==='pending'&&<><p className="helper">El precio acordado se conserva. Solo las entregas confirmadas generan venta y salida física; el saldo pendiente continúa reservado.</p><button type="button" className="primary" disabled={busy} onClick={()=>setScreen('dispatch')}>Preparar entrega parcial o total</button><label>Motivo de cancelación (obligatorio)<input maxLength={250} value={cancelReason} disabled={busy} onChange={e=>setCancelReason(e.target.value)}/></label><button type="button" className="ghost" disabled={busy||cancelReason.trim().length<3} onClick={()=>cancelReservation(false)}>Cancelar saldo pendiente</button><h4>Modificar fecha límite</h4><label>Nueva fecha<input type="date" min={new Date().toLocaleDateString('sv-SE',{timeZone:'America/Santiago'})} value={expiryDate} disabled={busy} onChange={e=>setExpiryDate(e.target.value)}/></label><label>Motivo (obligatorio)<input maxLength={250} value={expiryReason} disabled={busy} onChange={e=>setExpiryReason(e.target.value)}/></label><button type="button" className="ghost" disabled={busy||!expiryDate||expiryReason.trim().length<3||expiryDate===selected.reservation.expires_on} onClick={changeExpiry}>Guardar fecha límite</button></>}{!staffMode&&selected.reservation.effective_status==='expired'&&selected.reservation.status==='pending'&&<><p className="warning-box">El saldo pendiente ya está libre. No se puede despachar ni reactivar esta reserva; las ventas anteriores se conservan.</p><button type="button" className="ghost" disabled={busy} onClick={()=>cancelReservation(true)}>Registrar cierre por vencimiento</button></>}</section>}</div>}
      {detailTab==='history'&&<section className="panel pad formstack quote-section-stack">
        <h3>Historial de cambios</h3>
        {!(selected.events||[]).length&&<p className="helper">Sin eventos registrados desde la incorporación del historial.</p>}
        {(selected.events||[]).map(e=><details key={e.id}><summary><strong>{eventNames[e.event_type]||e.event_type}</strong> · {String(e.created_at).slice(0,16)}</summary><p>{e.details?.source==='customer_link'?'Cliente · enlace de respuesta':e.actor_email} {e.note?'· '+e.note:''}</p>{['reserved','reservation_cancelled','reservation_expired','reservation_date_changed'].includes(e.event_type)&&e.details&&<p>Reserva #{e.details.reservation_id}{e.details.expires_on?' · Hasta '+e.details.expires_on:''}{e.event_type==='reservation_date_changed'?' · '+(e.details.before||'Sin fecha')+' → '+e.details.after:''}</p>}{['converted','partial_dispatch'].includes(e.event_type)&&e.details&&<><p>{e.details.reservation_id?'Reserva #'+e.details.reservation_id+' → ':''}Venta #{e.details.sale_id} · {pesos(e.details.total_clp)}{e.details.credit_account_id?' · Cuenta por cobrar #'+e.details.credit_account_id+' · Compromiso '+e.details.due_date+' · Abono inicial '+pesos(e.details.initial_payment_clp)+' · Anticipo aplicado '+pesos(e.details.advance_applied_clp||0):''}</p>{Object.entries(e.details.serial_items||{}).map(([pid,numbers])=><p key={pid}>{selected.items.find(i=>String(i.product_id)===pid)?.product_name_snapshot||'Producto #'+pid}: {numbers.join(', ')}</p>)}</>}{e.event_type==='edited'&&e.details&&<><p>Total anterior: {pesos(e.details.before?.total_clp)} → {pesos(e.details.after?.total_clp)}</p><p>Productos antes: {(e.details.items_before||[]).map(i=>i.product_name_snapshot+' × '+qtyFormat(i.quantity)+' · '+pesos(i.unit_price_clp)).join('; ')}</p><p>Productos después: {(e.details.items_after||[]).map(i=>i.product_name_snapshot+' × '+qtyFormat(i.quantity)+' · '+pesos(i.unit_price_clp)).join('; ')}</p></>}</details>)}
      </section>}
    </section>}
    {reopenOpen&&<dialog className="quote-reopen-dialog" ref={reopenDialog} aria-labelledby="quote-reopen-title" onCancel={e=>{e.preventDefault();if(!reopenInFlight.current)setReopenOpen(false);}}>
      <form className="formstack" onSubmit={e=>{e.preventDefault();void changeStatus('draft',{reason:reopenReason,directEdit:true});}}>
        <h3 id="quote-reopen-title">Editar cotización #{selected?.quote.id}</h3>
        <p>La cotización se reabrirá como borrador para permitir su edición. Una vez modificada, deberá enviarse nuevamente al cliente para su aprobación antes de concretar la venta. El historial se conservará.</p>
        <label>Motivo de reapertura (obligatorio)<textarea required autoFocus minLength={3} maxLength={500} rows={3} value={reopenReason} disabled={busy} onChange={e=>setReopenReason(e.target.value)}/></label>
        <div className="inline-actions"><button type="button" className="ghost" disabled={busy} onClick={()=>setReopenOpen(false)}>Cancelar</button><button type="submit" className="primary" disabled={busy||reopenReason.trim().length<3||reopenReason.trim().length>500}>Reabrir y editar</button></div>
      </form>
    </dialog>}
  </div>;
}

