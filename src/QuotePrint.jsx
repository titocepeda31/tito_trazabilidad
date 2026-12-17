import React from 'react';
import {qtyFormat} from './api.js';
import {quoteLineLabel,quoteTotalLabel,quoteReferenceLabel} from './quoteCurrency.js';
import {quotePresentationModel} from './quotePresentation.js';
import QuoteVatSummary from './QuoteVatSummary.jsx';
import './quote-print.css';
export default function QuotePrint({data,businessName}){
 const {quote}=data,m=quotePresentationModel(data,businessName);
 return <article className="quote-print quote-document">
 <header className="quote-document-head"><div>{m.logo&&<img className="quote-document-logo" src={m.logo} alt={'Logo de '+m.name}/>}<h2>{m.name}</h2>{m.legal&&m.legal!==m.name&&<p>{m.legal}</p>}{m.rut&&<p>RUT {m.rut}</p>}{m.address&&<p>{m.address}</p>}{m.contact&&<p>{m.contact}</p>}</div><div className="quote-document-number"><h1>Cotización #{quote.id}</h1><p>Emisión: {String(quote.created_at).slice(0,10)}</p><p><strong>Válida hasta: {quote.valid_until}</strong></p>{m.revision&&<p>Revisión {m.revision}</p>}{m.status&&<p>Estado: {m.status}</p>}</div></header>
 <section className="quote-document-customer"><div><small>CLIENTE</small><strong>{quote.customer_name}</strong>{quote.customer_rut&&<p>RUT {quote.customer_rut}</p>}{quote.customer_contact&&<p>Contacto: {quote.customer_contact}</p>}</div>{m.seller&&<div><small>VENDEDOR RESPONSABLE</small><p>{m.seller}</p></div>}</section>
 <table><thead><tr><th>Producto</th><th>Cantidad</th><th>Precio unitario</th><th>Subtotal</th></tr></thead><tbody>{m.rows.map(i=><tr key={i.id}><td>{i.product_name_snapshot}{i.discountLabel&&<small className="sub">Descuento incluido: {i.discountLabel}</small>}</td><td>{qtyFormat(i.quantity)} {i.sale_unit}</td><td>{quoteLineLabel(quote,i)}</td><td>{quoteLineLabel(quote,i,true)}</td></tr>)}</tbody></table>
 <div className="quote-document-totals"><QuoteVatSummary total={quote.total_clp} lines={quote.commercial?.lines||data.items} reference={quote.commercial?.operation_unit==='UF'}/>{quote.commercial?.operation_unit==='UF'&&<div className="receipt-total"><span>Total acordado en UF</span><strong>{quoteTotalLabel(quote)}</strong></div>}{quote.commercial&&<p className="helper">{quoteReferenceLabel(quote)}</p>}</div>
 {quote.notes&&<section className="quote-document-section"><h3>Observaciones</h3><p>{quote.notes}</p></section>}
 {m.bankLines.length>0&&<section className="quote-document-section"><h3>Datos de transferencia</h3>{m.bankLines.map(line=><p key={line}>{line}</p>)}</section>}
 {m.conditions&&<section className="quote-document-section"><h3>Condiciones comerciales</h3><p>{m.conditions}</p></section>}
 <footer className="quote-document-footer">{m.terms}</footer></article>;
}
