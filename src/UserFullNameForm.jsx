import React,{useEffect,useState} from 'react';
export default function UserFullNameForm({user,available,busy,onSave}){
 const [name,setName]=useState(user.full_name||'');
 useEffect(()=>setName(user.full_name||''),[user.id,user.full_name]);
 return <form className="catalog-form user-name-form" onSubmit={e=>{e.preventDefault();void onSave(user.id,{full_name:name.trim()||null},'¿Guardar el nombre de este usuario?');}}><label>Nombre completo<input name="full_name" autoComplete="name" maxLength={160} disabled={busy||!available} value={name} onChange={e=>setName(e.target.value)}/></label><p className="helper">{available?'Si se deja vacío, la cabecera mostrará «Nombre pendiente». El correo sigue siendo el identificador de acceso.':'Pendiente instalación autorizada de SQL110 para guardar nombres.'}</p><div className="catalog-form-actions"><button className="primary" disabled={busy||!available||name.trim()===(user.full_name||'')}>Guardar nombre</button></div></form>;
}
