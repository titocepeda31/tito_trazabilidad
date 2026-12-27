import React,{useEffect,useRef,useState} from 'react';
import {newId} from './api.js';
import './originCatalog.css';
const fields=[['name','Nombre',120],['role_label','Cargo o área',100],['email','Correo',160],['phone','Teléfono',40]];
export default function SupplierContacts({supplier,request,onBack}){
 const [data,setData]=useState(null),[form,setForm]=useState(null),[busy,setBusy]=useState(false),[error,setError]=useState(''),[notice,setNotice]=useState('');
 const [retry,setRetry]=useState(null);
 const seq=useRef(0),saving=useRef(false);
 const base='/origin-catalog/suppliers/'+supplier.id+'/contacts';
 async function load(){const n=++seq.current;setError('');try{const d=await request(base);if(n===seq.current)setData(d);}catch(e){if(n===seq.current)setError(e.message);}}
 useEffect(()=>{void load();return()=>{seq.current++;};},[]);
 function open(r){setError('');setNotice('');setForm(r?{...r,is_active:Number(r.is_active)===1}:{name:'',role_label:'',email:'',phone:'',is_active:true,request_id:newId()});}
 async function send(op){
   if(saving.current)return;saving.current=true;setBusy(true);setError('');setNotice('');
   try{await request(op.path,{method:'POST',body:op.body});setForm(null);setRetry(null);setNotice('Contacto guardado.');await load();}
   catch(e){setError(e.message||'No se pudo confirmar.');if(!op.edit&&(!e.status||e.status>=500))setRetry(op);}
   finally{saving.current=false;setBusy(false);}
 }
 function save(e){e.preventDefault();if(!form||busy||retry)return;
   const body={...Object.fromEntries(fields.map(([k])=>[k,form[k].trim()])),is_active:form.is_active};
   if(!body.name||(!body.email&&!body.phone)){setError('Ingresa nombre y correo o teléfono.');return;}
   if(form.id)body.revision=Number(form.revision);else body.request_id=form.request_id;
   void send({path:base+(form.id?'/'+form.id+'/update':''),body,edit:Boolean(form.id)});
 }
 const active=Number(data?.supplier?.is_active)===1;
 return <>
 <div className="section-intro"><div><p className="eyebrow">CATÁLOGOS DE ORIGEN</p><h2>Contactos de proveedores</h2><p className="muted">{supplier.name}</p></div><button type="button" className="ghost" disabled={busy||Boolean(retry)} onClick={onBack}>Volver a proveedores</button></div>
 <section className="panel pad catalog-editor">
 {error&&<p role="alert" className="role-error">{error}</p>}{notice&&<p role="status">{notice}</p>}
 {!data?<button type="button" className="ghost" onClick={load}>Consultar contactos</button>:<>
 {!form&&(data.supplier.contact_name||data.supplier.email||data.supplier.phone)&&<div className="catalog-contact-original"><strong>Contacto de la ficha del proveedor</strong><p>{[data.supplier.contact_name,data.supplier.email,data.supplier.phone].filter(Boolean).join(' · ')}</p><small>Se edita desde la ficha del proveedor.</small></div>}
 {!data.available?<p className="warning-box">Contactos adicionales aún no disponibles. Falta instalar la migración 090.</p>:<>
 {!form&&<><div className="catalog-editor-head"><h3>Contactos adicionales</h3><div className="inline-actions"><button type="button" className="primary" disabled={!active||busy||Boolean(form)||Boolean(retry)} onClick={()=>open(null)}>+ Añadir contacto</button><button type="button" className="ghost" disabled={busy||Boolean(retry)} onClick={load}>Actualizar</button></div></div>
 {!active&&<p className="helper">Proveedor inactivo. No se pueden añadir o activar contactos.</p>}
 <div className="table-wrap"><table><thead><tr><th>Nombre</th><th>Cargo</th><th>Correo</th><th>Teléfono</th><th>Estado</th><th>Acción</th></tr></thead><tbody>{data.contacts.map(r=><tr key={r.id}><td>{r.name}</td><td>{r.role_label||'—'}</td><td>{r.email||'—'}</td><td>{r.phone||'—'}</td><td>{Number(r.is_active)?'Activo':'Inactivo'}</td><td><button type="button" className="ghost mini" disabled={busy||Boolean(form)||Boolean(retry)} onClick={()=>open(r)}>Editar</button></td></tr>)}</tbody></table></div>
 {!data.contacts.length&&<p className="helper">No hay contactos adicionales registrados.</p>}</>}
 {retry&&<div className="warning-box"><p>Resultado de creación sin confirmar. Reintenta con el mismo identificador para no duplicar el contacto.</p><button type="button" className="primary" disabled={busy} onClick={()=>send(retry)}>Reintentar mismo contacto</button></div>}
 {form&&<><div className="catalog-editor-head"><h3>{form.id?'Editar contacto':'Nuevo contacto'}</h3><button type="button" className="ghost" disabled={busy||Boolean(retry)} onClick={()=>{setForm(null);setError('');}}>Cancelar</button></div><form className="catalog-form role-form" onSubmit={save}>{fields.map(([key,label,max])=><label key={key}>{label}<input required={key==='name'} type={key==='email'?'email':key==='phone'?'tel':'text'} maxLength={max} value={form[key]||''} disabled={busy||Boolean(retry)} onChange={e=>setForm(f=>({...f,[key]:e.target.value}))}/></label>)}<label className="role-check catalog-wide"><input type="checkbox" checked={form.is_active} disabled={busy||Boolean(retry)} onChange={e=>setForm(f=>({...f,is_active:e.target.checked}))}/> Activo</label><p className="helper catalog-wide">Desactivar conserva el historial del contacto y no modifica otros representantes.</p><div className="catalog-form-actions"><button type="submit" className="primary" disabled={busy||Boolean(retry)}>{busy?'Guardando…':'Guardar contacto'}</button></div></form></>}
 </>}</>}
 </section></>;
}
