import React,{useId,useState} from 'react';
import {findReceiptSuppliers} from './receiptHistoryFilters.js';

// Committed values are supplier IDs; typing alone never selects a supplier.
export default function ReceiptSupplierPicker({suppliers,value,onChange,label='Proveedor',disabled=false,required=false,error='',fallbackLabel=''}){
  const id=useId(),listId=id+'-list';
  const [query,setQuery]=useState(''),[open,setOpen]=useState(false),[active,setActive]=useState(0);
  const selected=suppliers.find(s=>String(s.id)===String(value));
  const suggestions=findReceiptSuppliers(suppliers,query);
  const visible=open&&!disabled;
  const index=Math.min(active,Math.max(0,suggestions.length-1));
  const text=value?(selected?[selected.name,selected.tax_id].filter(Boolean).join(' · '):fallbackLabel||'Proveedor seleccionado'):query;
  function choose(s){onChange(String(s.id));setQuery('');setOpen(false);setActive(0);}
  function clear(){onChange('');setQuery('');setActive(0);setOpen(false);}
  return <div className="receipt-supplier-picker">
    <label htmlFor={id}>{label}</label>
    <div className="receipt-supplier-input">
      <input id={id} role="combobox" autoComplete="off" aria-autocomplete="list" aria-expanded={visible}
        aria-controls={visible?listId:undefined} aria-activedescendant={visible&&suggestions.length?listId+'-'+index:undefined}
        aria-invalid={Boolean(error)} aria-describedby={error?id+'-error':undefined}
        required={required} disabled={disabled} value={text} placeholder="Buscar por nombre o RUT…"
        onFocus={()=>{setOpen(true);setActive(0);}}
        onBlur={()=>setOpen(false)}
        onChange={e=>{setQuery(e.target.value);if(value)onChange('');setActive(0);setOpen(true);}}
        onKeyDown={e=>{
          if(e.key==='Escape'&&visible){e.preventDefault();setOpen(false);return;}
          if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();setOpen(true);if(visible)setActive(Math.max(0,Math.min(suggestions.length-1,index+(e.key==='ArrowDown'?1:-1))));return;}
          if(e.key==='Enter'&&visible){e.preventDefault();if(suggestions[index])choose(suggestions[index]);}
        }}/>
      {!disabled&&text&&<button type="button" className="ghost mini" aria-label={'Limpiar '+label.toLowerCase()} onMouseDown={e=>e.preventDefault()} onClick={clear}>×</button>}
    </div>
    {visible&&<div className="receipt-supplier-suggestions" id={listId} role="listbox" aria-label={label}>
      {suggestions.map((s,i)=><div id={listId+'-'+i} key={s.id} role="option" aria-selected={i===index}
        className={'receipt-supplier-option '+(i===index?'active':'')} onMouseDown={e=>e.preventDefault()} onClick={()=>choose(s)}>
        <strong>{s.name}</strong>{s.tax_id&&<small>{s.tax_id}</small>}
      </div>)}
      {!suggestions.length&&<div className="receipt-supplier-empty" role="presentation">No se encontraron proveedores.</div>}
    </div>}
    {!disabled&&!value&&query&&!visible&&<small className="helper">Selecciona un proveedor de las sugerencias.</small>}
    {error&&<small id={id+'-error'} className="role-field-error" role="alert">{error}</small>}
  </div>;
}
