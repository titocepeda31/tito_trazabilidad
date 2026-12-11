import React,{useRef,useState} from 'react';
import {newId} from './api.js';
import './pos-client-create.css';
const empty={name:'',rut:'',client_type:'person',phone:'',billing_email:'',business_activity:'',address:'',commune:'',contact_name:''};
export default function PosClientCreate({request,warehouseId,onBack,onDone,initialRut=''}){
 const [form,setForm]=useState({...empty,rut:initialRut}),[busy,setBusy]=useState(false),[uncertain,setUncertain]=useState(false),[error,setError]=useState('');
 const retry=useRef(null),saving=useRef(false);
 const locked=busy||uncertain;
 const field=(k,label,max,type='text',required=false)=><label>{label}<input type={type} required={required} maxLength={max} disabled={locked} value={form[k]} onChange={e=>setForm(f=>({...f,[k]:e.target.value}))}/></label>;
 async function submit(e){e.preventDefault();if(saving.current)return;setError('');let body=retry.current;
 if(!body){if(!form.name.trim()){setError('Ingresa el nombre del cliente.');return;}body={request_id:newId(),warehouse_id:Number(warehouseId),client:Object.fromEntries(Object.entries(form).map(([k,v])=>[k,v.trim()]))};retry.current=body;}
 saving.current=true;setBusy(true);try{const r=await request('/sales/clients',{method:'POST',body});if(!r.ok||!r.client?.id)throw new Error('Registro sin confirmar');retry.current=null;setUncertain(false);onDone(r.client);}
 catch(e){const known=e.status>=400&&e.status<500&&![408,429].includes(e.status);if(known){retry.current=null;setUncertain(false);setError(e.message);}else{setUncertain(true);setError('No se pudo confirmar el registro. Reintenta la misma solicitud para no duplicar el cliente.');}}
 finally{saving.current=false;setBusy(false);}
 }
 return <div className="pos-client-create"><button type="button" className="ghost mini" disabled={locked} onClick={()=>{if(JSON.stringify(form)===JSON.stringify({...empty,rut:initialRut})||window.confirm('¿Volver a la venta sin guardar el cliente?'))onBack();}}>← Volver a venta</button><div className="section-intro"><div><h2>Nuevo cliente</h2><p className="muted">Los productos de la venta se mantienen en el carrito.</p></div></div><section className="panel pad"><form className="formstack" onSubmit={submit}><div className="client-editor-grid"><label>Tipo de cliente<select value={form.client_type} disabled={locked} onChange={e=>setForm(f=>({...f,client_type:e.target.value}))}><option value="person">Persona</option><option value="business">Empresa</option></select></label>{field('name','Nombre o razón social',150,'text',true)}{field('rut','RUT',25,'text',true)}{field('phone','Teléfono',80,'tel')}{field('billing_email','Correo',254,'email')}</div><details><summary>Datos adicionales de facturación</summary><div className="client-editor-grid">{field('business_activity','Giro',150)}{field('address','Dirección',200)}{field('commune','Comuna',100)}{field('contact_name','Contacto',150)}</div></details>{error&&<p role="alert" className="warning-box">{error}</p>}<div className="inline-actions"><button type="submit" className="primary" disabled={busy}>{busy?'Guardando…':uncertain?'Reintentar mismo registro':'Guardar y continuar venta'}</button></div></form></section></div>;
}
