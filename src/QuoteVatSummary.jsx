import React from 'react';
import {pesos} from './api.js';
import {quoteVatBreakdown,quoteVatNote} from './quoteVat.js';
export default function QuoteVatSummary({total,lines=[],reference=false}){
  const b=quoteVatBreakdown(total,lines);
  if(!b)return <p className="helper">Desglose no disponible hasta revisar los importes.</p>;
  return <div className="formstack" style={{gap:5}}>
    {reference&&<small className="helper">Equivalencia referencial en CLP</small>}
    <div className="receipt-total"><span>Neto {b.estimated?'estimado':''}</span><strong>{pesos(b.net)}</strong></div>
    <div className="receipt-total"><span>IVA {b.estimated?'estimado':'incluido'}</span><strong>{pesos(b.vat)}</strong></div>
    <div className="receipt-total"><span>Total final</span><strong>{pesos(b.total)}</strong></div>
    <small className="helper">{quoteVatNote(b)}</small>
  </div>;
}
