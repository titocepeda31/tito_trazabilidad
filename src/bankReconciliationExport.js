const txt=v=>String(v??'');
const money=(v,label='importe')=>{
 if(v==null||v==='')throw Error('Falta '+label);
 const n=Number(v);if(!Number.isSafeInteger(n)||n<0||n>999999999999999)throw Error('Importe inválido: '+label);return n;
};
const kinds={sale_refund_line:'Componente de reembolso',sale_payment_line:'Componente de venta',sale:'Venta',credit_payment:'Abono',advance_receipt:'Anticipo',advance_refund:'Reembolso anticipo',credit_refund:'Reembolso crédito',customer_refund:'Reembolso venta'};
const direction=v=>{if(!['in','out'].includes(v))throw Error('Sentido inválido.');return v==='in'?'Ingreso':'Salida';};
const sum=(rows,fn)=>{const v=rows.reduce((acc,r)=>acc+fn(r),0);if(!Number.isSafeInteger(v)||Math.abs(v)>999999999999999)throw Error('Total fuera de precisión de Excel.');return v;};
const current=r=>r.active_slot!=null;
const sourceKey=r=>r.kind+':'+r.id;
const sourceLine=r=>r.source_kind+':'+r.source_id;
const monthOf=d=>txt(d).slice(0,7);
export function buildBankReconciliationExport(data){
 if(!data?.enabled||!data.card_enabled||!/^20\d{2}-(0[1-9]|1[0-2])$/.test(data.month||'')||!Number.isSafeInteger(Number(data.business_id))||Number(data.business_id)<1||!data.consulted_at||!Array.isArray(data.sources)||!Array.isArray(data.entries)||!Array.isArray(data.matches)||!Array.isArray(data.card_settlements))throw Error('Consulta completa requerida. Actualiza la API y verifica SQL 047/048.');
 const month=data.month, sources=data.sources,entries=data.entries,matches=data.matches,groups=data.card_settlements;
 const occupiedSources=new Map(),occupiedBanks=new Map(),issues=[];
 const add=(map,key,id)=>{if(map.has(key))throw Error('Ocupación duplicada: '+key);map.set(key,id);};
 for(const m of matches){
   if(!current(m))continue;
   add(occupiedSources,sourceLine(m),String(m.id));add(occupiedBanks,String(m.bank_entry_id),String(m.id));
   const gross=money(m.source_amount_clp),fee=money(m.fee_clp),net=money(m.bank_amount_clp);
   if(gross-fee!==net)issues.push(['Individual',txt(m.id),'Diferencia registrada',gross-fee-net,txt(m.booked_on)]);
 }
 for(const g of groups){
   if(!Array.isArray(g.lines)||g.lines.length<2)throw Error('Liquidación sin detalle.');
   const gross=money(g.gross_clp),fee=money(g.fee_clp),net=money(g.net_clp),lineTotal=sum(g.lines,l=>money(l.amount_clp));
   if(current(g)){
     const id='card:'+g.id;add(occupiedBanks,String(g.bank_entry_id),id);
     for(const l of g.lines){if(!current(l))throw Error('Línea inactiva en liquidación vigente.');add(occupiedSources,sourceLine(l),id);}
     if(gross-fee!==net||gross!==lineTotal)issues.push(['Agrupada',txt(g.id),'Importes de liquidación inconsistentes',gross-fee-net,txt(g.booked_on)]);
   }
 }
 for(const s of sources){const actual=occupiedSources.get(sourceKey(s))??'';if(txt(s.match_id)!==actual)throw Error('Estado de origen inconsistente; vuelve a consultar.');}
 for(const b of entries){const actual=occupiedBanks.get(txt(b.id))??'';if(txt(b.match_id)!==actual)throw Error('Estado de cartola inconsistente; vuelve a consultar.');if(monthOf(b.booked_on)!==month)throw Error('Cartola fuera del período.');}
 const byBank=new Map(entries.map(b=>[txt(b.id),b]));
 const bankMatches=matches.filter(m=>current(m)&&monthOf(m.booked_on)===month);
 const bankGroups=groups.filter(g=>current(g)&&monthOf(g.booked_on)===month);
 for(const m of bankMatches){const b=byBank.get(txt(m.bank_entry_id));if(!b||money(b.amount_clp)!==money(m.bank_amount_clp)||b.direction!==m.source_direction)throw Error('Cartola individual inconsistente.');}
 for(const g of bankGroups){const b=byBank.get(txt(g.bank_entry_id));if(!b||money(b.amount_clp)!==money(g.net_clp)||b.direction!=='in')throw Error('Cartola agrupada inconsistente.');}
 const bankStats=dir=>{
   const rows=entries.filter(b=>b.direction===dir),linked=rows.filter(b=>b.match_id!=null),pending=rows.filter(b=>b.match_id==null);
   return {total:sum(rows,b=>money(b.amount_clp)),linked:sum(linked,b=>money(b.amount_clp)),pending:sum(pending,b=>money(b.amount_clp)),count:rows.length,linkedCount:linked.length,pendingCount:pending.length};
 };
 const income=bankStats('in'),out=bankStats('out');
 const fees=sum(bankMatches,m=>money(m.fee_clp))+sum(bankGroups,g=>money(g.fee_clp));
 if(!Number.isSafeInteger(fees)||fees>999999999999999)throw Error('Comisiones fuera de rango.');
 const pending=sources.filter(s=>s.match_id==null);
 const pendingStats=(m,dir)=>sum(pending.filter(s=>monthOf(s.date)===m&&s.direction===dir),s=>money(s.amount_clp));
 const months=[...new Set([month,...sources.map(s=>monthOf(s.date))])].sort();
 const sourceSummary=months.map(m=>({month:m,incoming:pendingStats(m,'in'),outgoing:pendingStats(m,'out'),count:pending.filter(s=>monthOf(s.date)===m).length}));
 const summary=[
 ['Ingresos cartola registrada',income.total],['Ingresos identificados (conciliados vigentes)',income.linked],['Ingresos de cartola sin identificar',income.pending],
 ['Salidas cartola registrada',out.total],['Salidas identificadas (conciliadas vigentes)',out.linked],['Salidas de cartola sin identificar',out.pending],
 ['Neto de movimientos de cartola registrados',income.total-out.total],['Comisiones comprobadas de depósitos del mes',fees],
 ['Conciliaciones individuales vigentes del mes',bankMatches.length],['Liquidaciones agrupadas vigentes del mes',bankGroups.length],['Movimientos de cartola sin identificar (cantidad)',income.pendingCount+out.pendingCount],
 ['Movimientos Tito pendientes del alcance (cantidad)',pending.length],['Inconsistencias de importes de vínculos vigentes (cantidad)',issues.length]
 ];
 const sheets={
 summary,
 sourceSummary:sourceSummary.map(r=>[r.month,r.incoming,r.outgoing,r.count]),
 bank:entries.map(b=>[txt(b.id),txt(b.booked_on),txt(b.account_label),txt(b.bank_reference),direction(b.direction),money(b.amount_clp),b.match_id==null?'Sin identificar':'Conciliado',txt(b.match_id),txt(b.note)]),
 pending:pending.map(s=>[txt(s.date),kinds[s.kind]||txt(s.kind),txt(s.id),txt(s.instrument||s.method),direction(s.direction),money(s.amount_clp),txt(s.reference),txt(s.source_status)]),
 individual:matches.map(m=>[txt(m.id),current(m)?'Vigente':'Desvinculada',monthOf(m.booked_on)===month?'Cartola del mes':'Otro mes de cartola',kinds[m.source_kind]||txt(m.source_kind),txt(m.source_id),txt(m.source_on),txt(m.booked_on),txt(m.account_label),txt(m.bank_reference),txt(m.source_method),direction(m.source_direction),money(m.source_amount_clp),money(m.fee_clp),money(m.bank_amount_clp),txt(m.created_by),txt(m.created_at),txt(m.reason),txt(m.reversed_by),txt(m.reversed_at),txt(m.reverse_reason)]),
 grouped:groups.map(g=>[txt(g.id),current(g)?'Vigente':'Desvinculada',txt(g.period_month),txt(g.booked_on),txt(g.account_label),txt(g.bank_reference),txt(g.provider_reference),g.lines.length,money(g.gross_clp),money(g.fee_clp),money(g.net_clp),txt(g.created_by),txt(g.created_at),txt(g.reason),txt(g.reversed_by),txt(g.reversed_at),txt(g.reverse_reason)]),
 lines:groups.flatMap(g=>g.lines.map(l=>[txt(g.id),current(g)?'Vigente':'Desvinculada',txt(g.period_month),kinds[l.source_kind]||txt(l.source_kind),txt(l.source_id),txt(l.source_on),money(l.amount_clp)])),
 issues,
 notes:[['Empresa ID',txt(data.business_id)],['Mes de cartola',month],['Orígenes desde',txt(data.source_from_day)],['Consulta (hora Chile)',txt(data.consulted_at)],['Estado','Consulta actual, no cierre congelado. Puede cambiar por conciliaciones y reversas posteriores.'],['Alcance','Transferencias y tarjetas registradas en Tito; no es la cartola bancaria completa.'],['Pendientes','Movimientos sin vínculo vigente al consultar. Se separan por mes de origen y sentido; no son necesariamente deudas de clientes.'],['Totales','Solo cartola del mes. Historial puede incluir vínculos de otros meses; no sumarlos otra vez.'],['Comisiones','Comprobadas en vínculos vigentes de depósitos del mes; no se distribuyen arbitrariamente por venta.'],['Diferencias','Solo inconsistencias detectadas en vínculos guardados. Una diferencia rechazada no genera vínculo; revisar pendientes.'],['Confidencialidad','Información interna. No constituye asiento contable, confirmación automática del banco ni saldo bancario.']]
 };
 return {filename:'Tito-conciliacion-empresa-'+data.business_id+'-'+month+(data.include_previous?'-con-anterior':'')+'.xlsx',sheets,income,out,fees,pendingCount:pending.length,sourceSummary,issueCount:issues.length};
}
export async function saveBankReconciliationExcel(data){
 const r=buildBankReconciliationExport(data);const pkg=await import('exceljs');const ExcelJS=pkg.default||pkg;
 const book=new ExcelJS.Workbook();book.creator='Tito Trazabilidad';book.created=new Date();
 function sheet(name,headers,rows,numeric=[],widths=[]){
   const s=book.addWorksheet(name,{views:[{state:'frozen',ySplit:1}]});
   s.columns=headers.map((h,i)=>({width:widths[i]||Math.max(18,Math.min(36,h.length+4)),numFmt:numeric.includes(i+1)?'#,##0;[Red]-#,##0;0':'@'}));
   s.addRow(headers);const h=s.getRow(1);h.height=30;h.font={bold:true,color:{argb:'FFFFFFFF'}};h.fill={type:'pattern',pattern:'solid',fgColor:{argb:'FF116C5D'}};h.alignment={vertical:'middle',wrapText:true};
   for(const row of rows)s.addRow(row);
   if(rows.length)s.autoFilter={from:{row:1,column:1},to:{row:1,column:headers.length}};
   return s;
 }
 const s=r.sheets;
 sheet('Resumen',['Concepto','Valor CLP o cantidad'],s.summary,[2],[67,26]);
 sheet('Pendientes por mes',['Mes origen','Ingresos CLP','Salidas CLP','Cantidad'],s.sourceSummary,[2,3,4]);
 sheet('Cartola del mes',['ID','Fecha','Cuenta','Referencia','Sentido','Importe CLP','Estado','Vínculo','Observación'],s.bank,[6],[15,16,30,30,16,20,20,20,45]);
 sheet('Tito pendientes',['Fecha','Origen','ID','Medio','Sentido','Importe CLP','Referencia','Estado origen'],s.pending,[6]);
 sheet('Individuales',['ID','Estado','Alcance','Origen','ID origen','Fecha origen','Fecha banco','Cuenta','Referencia banco','Medio','Sentido','Bruto CLP','Comisión CLP','Banco CLP','Responsable ID','Registrado','Motivo','Reversa usuario ID','Reversa fecha','Reversa motivo'],s.individual,[12,13,14]);
 sheet('Liquidaciones',['ID','Estado','Mes cartola','Fecha banco','Cuenta','Referencia banco','Referencia operador','Cantidad cobros','Bruto CLP','Comisión CLP','Neto CLP','Responsable ID','Registrado','Motivo','Reversa usuario ID','Reversa fecha','Reversa motivo'],s.grouped,[8,9,10,11]);
 sheet('Detalle liquidaciones',['ID liquidación','Estado','Mes cartola','Origen','ID origen','Fecha origen','Importe CLP'],s.lines,[7]);
 sheet('Inconsistencias',['Tipo','ID','Detalle','Diferencia CLP','Fecha banco'],s.issues,[4]);
 const audit=sheet('Alcance',['Dato','Valor'],s.notes,[],[32,115]);audit.getColumn(2).alignment={wrapText:true,vertical:'top'};for(let i=2;i<=audit.rowCount;i++)audit.getRow(i).height=33;
 const buffer=await book.xlsx.writeBuffer();const url=URL.createObjectURL(new Blob([buffer],{type:'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'}));const a=document.createElement('a');a.href=url;a.download=r.filename;document.body.appendChild(a);try{a.click();}finally{a.remove();window.setTimeout(()=>URL.revokeObjectURL(url),10000);}
}
