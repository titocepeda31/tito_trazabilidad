import React,{useEffect,useId,useRef,useState} from 'react';
import './quote-module.css';
const labelOf=c=>c.name+(c.rut?' · '+c.rut:'');
export default function QuoteClientPicker({request,value,onChange,disabled=false}){
 const uid=useId(),listId=uid+'-list',inputId=uid+'-input';
 const [query,setQuery]=useState(''),[rows,setRows]=useState([]),[busy,setBusy]=useState(false),[error,setError]=useState(''),[more,setMore]=useState(false),[open,setOpen]=useState(false),[active,setActive]=useState(-1);
 const sequence=useRef(0),input=useRef(null);
 useEffect(()=>{
   if(!open||disabled)return;
   const n=++sequence.current;setBusy(true);setError('');setRows([]);setMore(false);setActive(-1);
   const timer=setTimeout(async()=>{try{const r=await request('/quotes/clients?q='+encodeURIComponent(query.trim()));if(n!==sequence.current)return;setRows(r.clients||[]);setMore(Boolean(r.more));}
   catch(e){if(n===sequence.current)setError(e.message);}
   finally{if(n===sequence.current)setBusy(false);}},250);
   return()=>{clearTimeout(timer);sequence.current++;};
 },[query,open,disabled]);
 function choose(c){onChange(c);setQuery('');setOpen(false);setActive(-1);}
 function key(e){
   if(e.key==='Escape'){e.preventDefault();setOpen(false);setActive(-1);return;}
   if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();setOpen(true);setActive(i=>rows.length?e.key==='ArrowDown'?Math.min(i+1,rows.length-1):i<0?rows.length-1:Math.max(0,i-1):-1);return;}
   if(e.key==='Enter'&&open){e.preventDefault();if(active>=0&&rows[active])choose(rows[active]);}
 }
 return <div className="quote-client-picker" onBlur={e=>{if(!e.currentTarget.contains(e.relatedTarget))setOpen(false);}}>
  <label htmlFor={inputId}>Cliente registrado (obligatorio)</label>
  <div className="quote-combo-field"><input ref={input} id={inputId} role="combobox" aria-autocomplete="list" aria-expanded={open&&!disabled} aria-controls={listId} aria-activedescendant={open&&active>=0?uid+'-opt-'+active:undefined} autoComplete="off" value={value?labelOf(value):query} maxLength={150} disabled={disabled} placeholder="Escribe nombre o RUT" onFocus={()=>{if(!value)setOpen(true);}} onChange={e=>{if(value)onChange(null);setQuery(e.target.value);setOpen(true);}} onKeyDown={key}/>{value&&<button type="button" className="ghost mini" disabled={disabled} onClick={()=>{onChange(null);setQuery('');setOpen(true);input.current.focus();}}>Cambiar</button>}</div>
  {open&&!disabled&&<div className="quote-combo-results"><div role="listbox" id={listId} aria-label="Clientes encontrados">{rows.map((c,i)=><button type="button" role="option" aria-selected={active===i} tabIndex={-1} id={uid+'-opt-'+i} key={c.id} className="quote-combo-option" onMouseDown={e=>e.preventDefault()} onClick={()=>choose(c)}><strong>{c.name}</strong>{c.rut&&<small>{c.rut}</small>}</button>)}</div>{busy?<p role="status">Buscando…</p>:error?<p role="alert" className="warning-box">{error}</p>:!rows.length?<p>No se encontraron clientes activos.</p>:more?<p>Hasta 50 coincidencias. Acota la búsqueda.</p>:null}</div>}
  {!value&&!open&&<small className="helper">Si el cliente no existe, regístralo en Clientes.</small>}
 </div>;
}
