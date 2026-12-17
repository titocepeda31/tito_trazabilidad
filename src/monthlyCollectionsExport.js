/**
 * Exporta exactamente el informe consultado; no recalcula la UF ni pide un
 * informe nuevo. Los nombres/motivos son texto XLSX, nunca fórmulas.
 */
function whole(v,label){
 if(v===null||v===undefined||v==='')throw new Error('Falta importe: '+label);
 const n=Number(v);if(!Number.isSafeInteger(n)||Math.abs(n)>999999999999999)throw new Error('Importe fuera de rango Excel: '+label);return n;
}
function decimal(v,places,label){
 if(v===null||v===undefined||v==='')return null;
 const s=String(v);if(!new RegExp('^[0-9]+(?:\\.[0-9]{1,'+places+'})?$').test(s))throw new Error('Valor decimal inválido: '+label);
 // Excel guarda hasta 15 cifras significativas. No truncar una cantidad UF.
 if(s.replace('.','').replace(/^0+/,'').length>15)throw new Error('Valor UF excede precisión de Excel: '+label);
 const n=Number(s);if(!Number.isFinite(n))throw new Error('Valor inválido: '+label);return n;
}
const text=v=>String(v??'');
const CLP='#,##0;[Red]-#,##0;0',UF='#,##0.000000',RATE='#,##0.00';
const headers={summary:['Concepto','Importe CLP'],portfolio:['Concepto','Inicio','Corte'],clients:['ID cliente','Cliente','Deuda fija CLP','Saldo UF','Equivalente UF CLP','Venc. anteriores CLP','Vence en el mes CLP','Futuro CLP','Sin fecha CLP','Total CLP'],audit:['Dato','Valor']};
export function buildMonthlyExport({report,closure,businessId}){
 const month=report?.period?.month;
 if(!/^20\d{2}-(0[1-9]|1[0-2])$/.test(month||'')||!report.opening_portfolio||!report.closing_portfolio||!Array.isArray(report.clients)||!report.buckets)throw new Error('Informe mensual incompleto; consulta nuevamente.');
 if(!Number.isSafeInteger(Number(businessId))||Number(businessId)<1)throw new Error('No se confirmó la empresa del informe; actualiza la API.');
 const selected=closure?.selected_id==null?null:closure?.history?.find(h=>String(h.id)===String(closure.selected_id));
 if(closure?.selected_id!=null&&(!selected||!/^[a-f0-9]{64}$/i.test(selected.report_sha256||'')))throw new Error('No se confirmó la versión guardada.');
 const state=selected?'Versión guardada '+selected.revision+(selected.reopened_at?' (reabierta)':''):report.period.provisional?'Mes en curso / provisional':'Consulta retrospectiva / sin cierre';
 const summary=[
 ['Ventas originales registradas (incluye anuladas)',report.sales_original_clp],['Cobros inmediatos declarados',report.immediate_declared_clp],['Cobros de crédito y depósitos bancarios recibidos',report.credit_receipts_clp],...(report.bank_transfer_received_clp!=null?[['De lo anterior: depósitos bancarios múltiples',report.bank_transfer_received_clp]]:[]),['Cobros de crédito fijo y depósitos',report.fixed_credit_receipts_clp],['Abonos de crédito UF (CLP efectivo)',report.indexed_credit_receipts_clp],['Anticipos recibidos',report.advance_receipts_clp],['Reembolsos confirmados',-whole(report.refunds_confirmed_clp,'reembolsos')],['Cobros netos registrados',report.net_declared_clp],['Saldo por cobrar equivalente al corte',report.receivables_at_cutoff_clp],['Vencimientos anteriores',report.buckets.overdue_previous_clp],['Vence en el mes',report.buckets.due_this_month_clp],['Vencimientos futuros',report.buckets.future_clp],['Sin fecha de vencimiento',report.buckets.undated_clp]
 ].map(([label,v])=>[label,whole(v,label)]);
 const p=[report.opening_portfolio,report.closing_portfolio];
 const portfolio=[
 ['Deuda fija CLP',...p.map(v=>whole(v.fixed_clp,'deuda fija'))],
 ['Saldo reajustable UF',...p.map(v=>decimal(v.indexed_uf,6,'saldo UF'))],
 ['Equivalente UF CLP',...p.map(v=>whole(v.indexed_clp,'equivalente UF'))],
 ['Total equivalente CLP',...p.map(v=>whole(v.total_clp,'total cartera'))],
 ['Fecha de valorización',...p.map(v=>text(v.valuation_date))],
 ['Tasa UF CLP',...p.map(v=>decimal(v.clp_per_uf,2,'tasa UF'))],
 ['ID de tasa UF',...p.map(v=>text(v.uf_rate_id))]
 ];
 const clients=report.clients.map(c=>[text(c.client_id),text(c.name),whole(c.fixed_clp,'deuda fija cliente'),decimal(c.indexed_uf,6,'saldo UF cliente'),whole(c.indexed_clp,'equivalente UF cliente'),whole(c.overdue_previous_clp,'vencimientos anteriores'),whole(c.due_this_month_clp,'vencimientos del mes'),whole(c.future_clp,'vencimientos futuros'),whole(c.undated_clp,'sin fecha'),whole(c.total_clp,'saldo cliente')]);
 const audit=[['Empresa ID',text(businessId)],['Mes',month],['Estado de consulta',state],['Corte exclusivo (Chile)',text(report.period.cutoff_local)],['ID del cierre',text(selected?.id)],['Versión',text(selected?.revision)],['Huella SHA-256 del JSON almacenado',text(selected?.report_sha256)],['Fecha de cierre (registro API)',text(selected?.created_at)],['Responsable (identificación de usuario)',text(selected?.closed_by_email||selected?.closed_by)],['Motivo de cierre',text(selected?.close_reason)],['Fecha de reapertura (registro API)',text(selected?.reopened_at)],['Responsable de reapertura',text(selected?.reopened_by_email||selected?.reopened_by)],['Motivo de reapertura',text(selected?.reopen_reason)],['Alcance','Informe operativo; no es libro tributario, conciliación bancaria ni flujo de caja completo.'],['Ventas','Ventas originales por fecha de registro, incluidas anuladas.'],['Cobros','Los cobros son declarados; no se duplican anticipos aplicados ni depósitos bancarios distribuidos entre ventas.'],['UF','Tasas y saldos al corte de la consulta o versión guardada, no UF actual.'],['Identidad','Nombres y vencimientos corresponden al informe consultado; los correos de responsables proceden del historial actual.'],['Detalle','Cartera agregada por cliente; no incluye el diario individual de ventas, DTE, pagos ni asientos contables.'],['Confidencialidad','Información financiera interna; compartir solo con personas autorizadas.']];
 const methods=Array.isArray(report.payment_methods)?report.payment_methods.map(m=>[text(m.method),...['immediate_clp','credit_clp','advances_clp','receipts_clp','refund_direct_clp','refund_credit_clp','refund_advances_clp','refunds_clp','net_clp'].map(k=>whole(m[k],k))]):null;
 audit.push(['Medios de pago',methods?'Desglose declarado incluido; no conciliado con cartola.':'No disponible en esta versión; no se recalculó.']);
 return {methods,filename:'Tito-cobranza-empresa-'+businessId+'-'+month+(selected?'-v'+selected.revision:'-consulta')+'.xlsx',summary,portfolio,clients,audit};
}
export async function saveMonthlyCollectionsExcel(data){
 const r=buildMonthlyExport(data);const pkg=await import('exceljs');const ExcelJS=pkg.default||pkg;
 const book=new ExcelJS.Workbook();book.creator='Tito Trazabilidad';book.created=new Date();
 function sheet(name,heading,rows,widths){
   const s=book.addWorksheet(name,{views:[{state:'frozen',ySplit:1}]});
   s.columns=widths.map(width=>({width}));s.addRow(heading);
   const h=s.getRow(1);h.height=25;h.font={name:'Calibri',bold:true,color:{argb:'FFFFFFFF'}};h.fill={type:'pattern',pattern:'solid',fgColor:{argb:'FF116C5D'}};h.alignment={vertical:'middle',wrapText:true};
   for(const row of rows)s.addRow(row);
   return s;
 }
 const summary=sheet('Resumen',headers.summary,r.summary,[56,25]);summary.getColumn(2).numFmt=CLP;
 const portfolio=sheet('Cartera inicio y corte',headers.portfolio,r.portfolio,[38,25,25]);
 for(let i=2;i<=8;i++){const fmt=i===3?UF:i===7?RATE:i<=5?CLP:'@';for(let j=2;j<=3;j++)portfolio.getCell(i,j).numFmt=fmt;}
 const clients=sheet('Clientes al corte',headers.clients,r.clients,[15,42,23,21,23,23,23,23,23,23]);
 clients.getColumn(1).numFmt='@';clients.getColumn(2).numFmt='@';for(let i=3;i<=10;i++)clients.getColumn(i).numFmt=i===4?UF:CLP;
 clients.autoFilter={from:{row:1,column:1},to:{row:1,column:10}};
 if(r.methods){const methods=sheet('Medios de pago',['Medio','Ventas inmediatas CLP','Abonos CLP','Anticipos CLP','Cobros brutos CLP','Reembolsos directos CLP','Reembolsos crédito CLP','Reembolsos anticipos CLP','Reembolsos totales CLP','Neto CLP'],r.methods,[22,25,22,22,24,26,26,27,26,22]);for(let i=2;i<=10;i++)methods.getColumn(i).numFmt=CLP;}
 const audit=sheet('Identificación y alcance',headers.audit,r.audit,[42,110]);audit.getColumn(2).alignment={wrapText:true,vertical:'top'};for(let i=2;i<=audit.rowCount;i++)audit.getRow(i).height=30;
 const buffer=await book.xlsx.writeBuffer();const url=URL.createObjectURL(new Blob([buffer],{type:'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'}));const a=document.createElement('a');a.href=url;a.download=r.filename;document.body.appendChild(a);try{a.click();}finally{a.remove();window.setTimeout(()=>URL.revokeObjectURL(url),10000);}
}
