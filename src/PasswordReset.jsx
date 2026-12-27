import React,{useRef,useState} from 'react';
import {api} from './api.js';
import PasswordSetup from './PasswordSetup.jsx';
import {passwordSetupError} from './passwordSetup.js';
import PasswordRecoveryHelp from './PasswordRecoveryHelp.jsx';
export function capturePasswordReset(location,history){
 const params=new URLSearchParams(location.hash.slice(1));if(!params.has('password-reset'))return null;
 const token=params.get('password-reset');history.replaceState(null,'',location.pathname);return /^[a-f0-9]{64}$/.test(token||'')?token:'';
}
export default function PasswordReset({initialToken,request=api,onBack=()=>window.location.replace(window.location.pathname)}){
 const token=useRef(initialToken),lock=useRef(false);const [password,setPassword]=useState(''),[confirm,setConfirm]=useState(''),[busy,setBusy]=useState(false),[done,setDone]=useState(false),[error,setError]=useState('');
 async function reset(e){e.preventDefault();if(lock.current)return;const issue=passwordSetupError(password);if(issue){setError(issue);return;}if(password!==confirm){setError('La confirmación no coincide.');return;}lock.current=true;setBusy(true);setError('');try{const r=await request('/auth/password/reset',{method:'POST',body:{token:token.current,password}});if(r.ok!==true)throw Error('No se confirmó el cambio.');token.current='';setPassword('');setConfirm('');setDone(true);try{sessionStorage.removeItem('tito_token');sessionStorage.removeItem('tito_user');}catch{}}catch(e){setError(e.status===400?'El enlace no es válido o ya venció. Solicita uno nuevo.':e.status===422?e.message:'No se pudo confirmar el cambio. Intenta iniciar sesión antes de solicitar otro enlace.');}finally{lock.current=false;setBusy(false);}}
 return <div className="auth-layout"><section className="auth-card"><h1>Restablecer contraseña</h1>{done?<><p role="status">Contraseña actualizada. Todas las sesiones anteriores se cerraron. Inicia sesión con tu nueva contraseña.</p><button type="button" className="primary" onClick={onBack}>Ir a iniciar sesión</button></>:<>{!token.current?<p role="alert">El enlace no es válido. Solicita uno nuevo.</p>:<form className="formstack" onSubmit={reset}><p>Elige una nueva contraseña. El enlace es de un solo uso y vence a los 15 minutos de solicitarlo.</p><PasswordSetup disabled={busy} value={password} onChange={setPassword} confirm={confirm} onConfirmChange={setConfirm}/><button type="submit" className="primary" disabled={busy}>{busy?'Guardando…':'Guardar nueva contraseña'}</button></form>}{error&&<p role="alert">{error}</p>}<PasswordRecoveryHelp request={request}/><button type="button" className="ghost" disabled={busy} onClick={onBack}>Volver a iniciar sesión</button></>}</section></div>;
}
