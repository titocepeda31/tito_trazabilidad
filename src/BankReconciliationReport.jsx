import React,{useMemo,useState} from 'react';
import {pesos} from './api.js';
import {buildBankReconciliationExport,saveBankReconciliationExcel} from './bankReconciliationExport.js';
export default function BankReconciliationReport({data,disabled}){
 const [busy,setBusy]=useState(false),[error,setError]=useState('');
 const review=useMemo(()=>{try{return {r:buildBankReconciliationExport(data)};}catch(e){return {error:e.message};}},[data]);
 async function download(){if(busy||disabled||!review.r)return;setBusy(true);setError('');try{await saveBankReconciliationExcel(data);}catch(e){setError(e.message);}finally{setBusy(false);}}
 if(review.error)return <p className="helper">Informe de conciliación no disponible: {review.error}</p>;
 const r=review.r;
 return <section className="panel pad formstack"><h4>Informe de conciliación y pendientes</h4><p className="helper">Estado consultado: {data.consulted_at}. No es un cierre congelado. Totales de cartola del mes; pendientes por fecha original. No equivale al saldo bancario.</p>
 <div className="table-wrap"><table><thead><tr><th>Cartola del mes</th><th>Registrado</th><th>Conciliado</th><th>Sin identificar</th></tr></thead><tbody>{[['Ingresos',r.income],['Salidas',r.out]].map(([l,v])=><tr key={l}><th>{l}</th><td>{pesos(v.total)}</td><td>{pesos(v.linked)}</td><td>{pesos(v.pending)}</td></tr>)}</tbody></table></div><p>Comisiones comprobadas: <strong>{pesos(r.fees)}</strong></p>
 <div className="table-wrap"><table><thead><tr><th>Mes origen Tito</th><th>Ingresos pendientes</th><th>Salidas pendientes</th><th>Cantidad</th></tr></thead><tbody>{r.sourceSummary.map(s=><tr key={s.month}><td>{s.month}</td><td>{pesos(s.incoming)}</td><td>{pesos(s.outgoing)}</td><td>{s.count}</td></tr>)}</tbody></table></div>
 {r.issueCount>0&&<p role="alert" className="warning-box">{r.issueCount} inconsistencias de importes en vínculos vigentes. Revisa el Excel.</p>}<button type="button" className="ghost" disabled={disabled||busy} onClick={download}>{busy?'Preparando Excel…':'Descargar Excel de conciliación'}</button>{error&&<p role="alert" className="warning-box">{error}</p>}</section>;
}
