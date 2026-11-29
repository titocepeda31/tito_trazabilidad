import React,{useRef,useState} from 'react';
import {readSheet} from 'read-excel-file/browser';
import {csvParse,guessSeparator} from './import-utils.js';
import {bankColumns,bankSuggest,normalizeBankRows} from './bankStatementImport.js';
import {newId,pesos} from './api.js';
export default function BankStatementImport({month,request,onSaved,disabled=false}){
 const [matrix,setMatrix]=useState([]),[header,setHeader]=useState(0),[mapping,setMapping]=useState({}),[mode,setMode]=useState('signed'),[account,setAccount]=useState(''),[filename,setFilename]=useState(''),[separator,setSeparator]=useState('auto'),[encoding,setEncoding]=useState('utf-8'),[busy,setBusy]=useState(false),[error,setError]=useState(''),[review,setReview]=useState(null),[result,setResult]=useState(null),[issues,setIssues]=useState([]);
 const working=useRef(false),pending=useRef(null);const locked=disabled||busy||Boolean(pending.current);
 const active=bankColumns.filter(([k])=>mode==='signed'?!['deposit','withdrawal'].includes(k):k!=='amount');
 const mapped=active.map(([k])=>mapping[k]).filter(n=>n>=0);
 const valid=account.trim()&&mapping.date>=0&&mapping.reference>=0&&(mode==='signed'?mapping.amount>=0:mapping.deposit>=0&&mapping.withdrawal>=0)&&new Set(mapped).size===mapped.length;
 function reset(){setReview(null);setIssues([]);setResult(null);setError('');}
 function changeHeader(i,rows=matrix){setHeader(i);setMapping(bankSuggest(rows[i]||[]));reset();}
 async function load(e){
  const file=e.target.files?.[0];e.target.value='';if(!file||locked)return;
  setBusy(true);reset();setMatrix([]);setFilename(file.name);
  try{
   if(file.size>5*1024*1024)throw Error('Máximo 5 MB.');
   let rows;
   if(/\.xlsx$/i.test(file.name))rows=await readSheet(file);
   else if(/\.csv$/i.test(file.name)){const text=new TextDecoder(encoding,{fatal:encoding==='utf-8'}).decode(await file.arrayBuffer()).replace(/^\uFEFF/,'');rows=csvParse(text,separator==='auto'?guessSeparator(text):separator);}
   else throw Error('Usa Excel .xlsx o CSV.');
   if(rows.length<2||rows.length>10000||rows.some(r=>r.length>100))throw Error('Archivo vacío o fuera del límite de 10000 filas / 100 columnas.');
   setMatrix(rows);changeHeader(0,rows);
  }catch(e){setError(e.message);}finally{setBusy(false);}
 }
 async function preview(){
   if(working.current||!valid)return;working.current=true;setBusy(true);reset();
   try{const clean=normalizeBankRows(matrix,header,mapping,mode,month,newId);setIssues(clean.errors);if(clean.errors.length)return;
     const body={month,account_label:account.trim(),rows:clean.rows};const r=await request('/reports/bank-reconciliation/import/preview',{method:'POST',body});setReview({...r,body});
   }catch(e){setError(e.message);}finally{working.current=false;setBusy(false);}
 }
 async function save(){
   if(working.current)return;let body=pending.current;
   if(!body){if(!review||review.counts.conflict||!review.counts.new)return;if(!window.confirm('Importar '+review.counts.new+' movimientos nuevos y omitir '+review.counts.existing+' existentes. No se conciliarán pagos. ¿Confirmas?'))return;body={...review.body,preview_hash:review.preview_hash};pending.current=body;}
   working.current=true;setBusy(true);setError('');
   try{const r=await request('/reports/bank-reconciliation/import/commit',{method:'POST',body});if(!r.ok)throw Error('Respuesta no confirmada');pending.current=null;setResult(r);setReview(null);setMatrix([]);try{await onSaved?.();}catch(e){setError('Importación confirmada; actualiza la conciliación. '+e.message);}}
   catch(e){if(e.status>=400&&e.status<500&&![408,429].includes(e.status)){pending.current=null;setReview(null);}setError(pending.current?'Resultado incierto. Reintenta este mismo lote sin modificar datos. Si recargas, vuelve a consultar e importar el mismo archivo.':e.message);}
   finally{working.current=false;setBusy(false);}
 }
 function template(){const a=document.createElement('a');const url=URL.createObjectURL(new Blob(['\uFEFFFecha;Referencia;Monto;Descripción\n'],{type:'text/csv;charset=utf-8'}));a.href=url;a.download='plantilla-cartola.csv';a.click();window.setTimeout(()=>URL.revokeObjectURL(url),1000);}
 return <details className="panel pad"><summary><strong>Importar cartola Excel / CSV</strong></summary><div className="formstack">
 <p className="helper">1. Indica el mismo alias de cuenta que usas normalmente. 2. Selecciona el archivo (primera hoja Excel). 3. Elige la fila de encabezado y las columnas. 4. Revisa y confirma. Solo movimientos de {month}; máximo 500 por lote. No incluyas números de cuenta completos, contraseñas ni datos innecesarios. Los encabezados y columnas se revisan antes de guardar. Conserva las referencias como texto (incluidos ceros iniciales).</p>
 <button type="button" className="ghost" onClick={template}>Descargar plantilla CSV</button><label>Alias de cuenta<input maxLength={80} disabled={locked} value={account} onChange={e=>{setAccount(e.target.value);reset();}}/></label><label>Separador CSV<select disabled={locked} value={separator} onChange={e=>{setSeparator(e.target.value);setMatrix([]);reset();}}><option value="auto">Automático</option><option value=";">Punto y coma</option><option value=",">Coma</option><option value={'\t'}>Tabulación</option></select></label><label>Codificación CSV<select disabled={locked} value={encoding} onChange={e=>{setEncoding(e.target.value);setMatrix([]);reset();}}><option value="utf-8">UTF-8</option><option value="windows-1252">Windows / ANSI</option></select></label>
 <label>Archivo<input type="file" accept=".xlsx,.csv" disabled={locked} onChange={load}/></label>{filename&&<p>{filename}</p>}{error&&<p role="alert" className="warning-box">{error}</p>}{result&&<p role="status">{result.created} nuevos · {result.skipped} omitidos.</p>}{pending.current&&<button type="button" className="primary" disabled={busy} onClick={save}>Reintentar mismo lote</button>}
 {matrix.length>0&&<><label>Fila que contiene los encabezados<select disabled={locked} value={header} onChange={e=>changeHeader(Number(e.target.value))}>{matrix.slice(0,Math.min(matrix.length-1,50)).map((r,i)=><option key={i} value={i}>Fila {i+1} · {r.slice(0,4).map(v=>String(v??'')).join(' / ')}</option>)}</select></label><label>Formato de montos<select disabled={locked} value={mode} onChange={e=>{setMode(e.target.value);reset();}}><option value="signed">Una columna (+ ingreso, − salida)</option><option value="split">Dos columnas (abono / cargo)</option></select></label>
 <div className="mapping-grid">{active.map(([k,l])=><label key={k}>{l}<select disabled={locked} value={mapping[k]??-1} onChange={e=>{setMapping(old=>({...old,[k]:Number(e.target.value)}));reset();}}><option value={-1}>No incluir</option>{matrix[header].map((v,i)=><option key={i} value={i}>Col. {i+1} · {String(v??'')}</option>)}</select></label>)}</div><p className="helper">Fechas DD/MM/AAAA o AAAA-MM-DD. Montos CLP enteros, puntos de miles opcionales. Abono y cargo no pueden coexistir en una fila. Si el banco trae saldos iniciales o finales, retíralos del archivo.</p><button type="button" className="ghost" disabled={locked||!valid} onClick={preview}>Revisar movimientos</button>{issues.map((x,i)=><p role="alert" className="warning-box" key={i}>Fila {x.line||'—'}: {x.message}</p>)}
 {review&&<><p>{review.counts.new} nuevos · {review.counts.existing} existentes · {review.counts.conflict} conflictos</p><div className="table-wrap"><table><thead><tr><th>Fila</th><th>Fecha</th><th>Referencia</th><th>Sentido</th><th>Monto</th><th>Revisión</th></tr></thead><tbody>{review.rows.map(r=><tr key={r.line}><td>{r.line}</td><td>{r.booked_on}</td><td>{r.bank_reference}</td><td>{r.direction==='in'?'Ingreso':'Salida'}</td><td>{pesos(r.amount_clp)}</td><td>{r.message}</td></tr>)}</tbody></table></div><button type="button" className="primary" disabled={locked||review.counts.conflict>0||!review.counts.new} onClick={save}>Confirmar importación</button></>}</>}
 </div></details>;
}
