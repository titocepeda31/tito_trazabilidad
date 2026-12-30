import React,{useState} from 'react';
import PasswordField from './PasswordField.jsx';
import {generatePassword,passwordSetupError} from './passwordSetup.js';

export default function PasswordSetup({disabled=false,value,onChange,confirm,onConfirmChange,label='Nueva contraseña'}){
 const [error,setError]=useState('');
 const [notice,setNotice]=useState('');
 function generate(){
  try{const next=generatePassword();onChange(next);onConfirmChange(next);setError('');setNotice('Contraseña generada y confirmada. Puedes verla con el botón Mostrar. Guárdala en tu gestor o entrégala de forma privada.');}
  catch(e){setError(e.message);setNotice('');}
 }
 return <>
  <p className="helper">Puedes usar una frase larga con espacios o tu gestor de contraseñas. No necesitas combinar símbolos. Se conserva el mínimo actual de 12 bytes y el máximo de 72.</p>
  <button type="button" className="ghost" disabled={disabled} onClick={generate}>Generar contraseña</button>
  <PasswordField label={label} name="password" required autoComplete="new-password" value={value} disabled={disabled} error={error} onChange={e=>{const next=e.target.value;onChange(next);setError(next?passwordSetupError(next):'');setNotice('');}}/>
  <PasswordField label="Repetir contraseña" name="confirm" required autoComplete="new-password" value={confirm} disabled={disabled} onChange={e=>onConfirmChange(e.target.value)}/>
  {notice&&<p role="status" className="helper">{notice}</p>}
 </>;
}
