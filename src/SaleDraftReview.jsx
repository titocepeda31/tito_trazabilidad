import React,{useEffect,useRef,useState} from 'react';
import {pesos,qtyFormat} from './api.js';
import QuoteVatSummary from './QuoteVatSummary.jsx';
import {salePaymentLabel} from './saleDraft.js';
import {completePaymentReferences,mixedMethods} from './mixedPayments.js';
import {quoteVatBreakdown,quoteVatNote} from './quoteVat.js';
export default function SaleDraftReview({businessName,customer,warehouse,payment,documentLabel,rows,total,reference=false,ufLabel,creditLabel,discount,source,onBack,onConfirm,confirmLabel='Confirmar venta',disabled=false,modal=false,paymentCollection=null}){
  const [printing,setPrinting]=useState(false),[error,setError]=useState('');
  const [collecting,setCollecting]=useState(false);
  const [references,setReferences]=useState(()=>paymentCollection?.lines.map(l=>l.reference||'')||[]);
  const completed=paymentCollection?completePaymentReferences(paymentCollection,references):null;
  const dialogRef=useRef(null);
  useEffect(()=>{
    if(!modal)return;
    const dialog=dialogRef.current;
    if(!dialog)return;
    const opener=document.activeElement;
    dialog.showModal();
    return()=>{
      if(dialog.open)dialog.close();
      if(opener instanceof HTMLElement&&opener.isConnected&&document.activeElement===document.body)opener.focus();
    };
  },[modal]);
  async function download(){
    if(printing)return;setPrinting(true);setError('');
    try{
      const {jsPDF}=await import('jspdf');const doc=new jsPDF({unit:'mm',format:'a4'});let y=18;
      function write(raw,size=10){
        doc.setFontSize(size);for(const line of doc.splitTextToSize(String(raw??''),178)){
          if(y>278){doc.addPage();y=18;}doc.text(line,16,y);y+=size*.48+2;
        }
      }
      write('BORRADOR DE VENTA',17);write('SIN VALIDEZ TRIBUTARIA - NO ES BOLETA NI FACTURA',10);
      write(businessName||'');if(source)write(source);write('Cliente: '+(customer?.name||'Consumidor final')+' '+(customer?.rut||''));
      write('Bodega: '+(warehouse||'')+' | Pago: '+salePaymentLabel(payment));write('Documento previsto: '+documentLabel);
      if(creditLabel)write(creditLabel);
      if(paymentCollection?.mixed)for(const line of paymentCollection.lines)write((mixedMethods[line.method]||line.method)+': '+pesos(line.amount_clp));
      for(const r of rows){write(r.name+' | '+qtyFormat(r.quantity)+' '+(r.unit||'')+' x '+pesos(r.unit_price_clp)+' = '+pesos(r.subtotal_clp));if(r.serials?.length)write('Series: '+r.serials.join(', '),9);}
      const b=quoteVatBreakdown(total,rows);if(b){write('Neto'+(b.estimated?' estimado':'')+': '+pesos(b.net));write('IVA'+(b.estimated?' estimado':' incluido')+': '+pesos(b.vat));write(quoteVatNote(b),9);}
      if(discount>0)write('Descuento incluido en total: '+pesos(discount));
      write('TOTAL'+(reference?' CLP REFERENCIAL':'')+': '+pesos(total),14);if(ufLabel)write(ufLabel);
      write('No registra venta, pago, salida de inventario ni documento tributario. Sujeto a confirmación.',9);
      doc.save('borrador-venta-sin-validez-tributaria.pdf');
    }catch(e){setError('No se pudo preparar el PDF: '+e.message);}finally{setPrinting(false);}
  }
  const content=<section className={modal?"sale-draft-content formstack":"panel pad formstack"} aria-label="Borrador de venta">
    {modal?<div className="sale-draft-heading"><h3>Borrador de venta · sin validez tributaria</h3><button type="button" className="ghost close" aria-label="Cerrar borrador" disabled={disabled} onClick={onBack}>×</button></div>:<h3>Borrador de venta · sin validez tributaria</h3>}
    <p className="helper">Revisión para el cliente. Sin folio, sin cobro ni descuento de stock hasta confirmar.</p>
    {source&&<p>{source}</p>}<p><strong>Cliente:</strong> {customer?.name||'Consumidor final'} {customer?.rut||''}</p>
    <p><strong>Bodega:</strong> {warehouse||'Bodega seleccionada'} · <strong>Pago:</strong> {salePaymentLabel(payment)}</p>
    <p><strong>Documento previsto:</strong> {documentLabel}</p>{creditLabel&&<p>{creditLabel}</p>}
    <div className="table-wrap"><table style={{minWidth:0}}><thead><tr><th>Producto</th><th>Cantidad</th><th>Precio final</th><th>Subtotal final</th></tr></thead><tbody>{rows.map(r=><tr key={r.id}><td>{r.name}{r.serials?.length>0&&<small className="sub">Series: {r.serials.join(', ')}</small>}</td><td>{qtyFormat(r.quantity)} {r.unit}</td><td>{pesos(r.unit_price_clp)}</td><td>{pesos(r.subtotal_clp)}</td></tr>)}</tbody></table></div>
    {discount>0&&<p>Descuento incluido: {pesos(discount)}</p>}
    <QuoteVatSummary total={total} lines={rows} reference={reference}/>{ufLabel&&<p>{ufLabel}</p>}
    {collecting&&paymentCollection&&<section className="panel pad formstack" aria-label="Registrar cobro"><h4>Registrar cobro</h4><p className="helper">Recibe los importes indicados y registra las referencias reales. El sistema no ejecuta cobros bancarios ni registra la venta hasta confirmar.</p>{paymentCollection.lines.map((line,i)=><div key={i}><strong>{mixedMethods[line.method]||line.method} · {pesos(line.amount_clp)}</strong>{line.method!=='efectivo'&&<label>Referencia {paymentCollection.required?'(obligatoria)':'(opcional)'}<input aria-label={'Referencia de cobro '+(i+1)} value={references[i]||''} maxLength={120} disabled={disabled} onChange={e=>{const value=e.target.value;setReferences(old=>old.map((r,j)=>i===j?value:r));}}/></label>}</div>)}{!completed&&<p role="status" className="helper">Completa las referencias válidas requeridas, sin repetir transferencias.</p>}</section>}
    {error&&<p role="alert">{error}</p>}
    <div className={modal?"inline-actions sale-draft-actions":"inline-actions"}><button type="button" className="ghost" disabled={disabled||printing} onClick={download}>{printing?'Preparando…':'Descargar borrador PDF'}</button><button type="button" className="ghost" disabled={disabled} onClick={onBack}>Volver a editar</button>{paymentCollection&&!collecting?<button type="button" className="primary" disabled={disabled} onClick={()=>setCollecting(true)}>Continuar al cobro</button>:<button type="button" className="primary" disabled={disabled||Boolean(paymentCollection&&!completed)} onClick={paymentCollection?()=>{if(completed)onConfirm(references);}:onConfirm}>{confirmLabel}</button>}</div>
  </section>;
  if(!modal)return content;
  return <dialog ref={dialogRef} className="sale-draft-modal" aria-label="Confirmar venta" onCancel={e=>{e.preventDefault();if(!disabled)onBack();}}>{content}</dialog>;
}
