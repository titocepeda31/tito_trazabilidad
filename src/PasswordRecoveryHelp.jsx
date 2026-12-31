import React,{useEffect,useRef,useState} from 'react';
import {api} from './api.js';

export default function PasswordRecoveryHelp({request=api,children,footer}){
 const [email,setEmail]=useState(''),[busy,setBusy]=useState(false),[message,setMessage]=useState(''),[error,setError]=useState(''),[cooldown,setCooldown]=useState(false),[recovering,setRecovering]=useState(false);
 const lock=useRef(false),cooling=useRef(false),timer=useRef(null),emailInput=useRef(null),openButton=useRef(null),hasNavigated=useRef(false);
 useEffect(()=>()=>clearTimeout(timer.current),[]);
 useEffect(()=>{if(hasNavigated.current)(recovering?emailInput:openButton).current?.focus();},[recovering]);
 function navigate(next){hasNavigated.current=true;setRecovering(next);}
 async function submit(e){e.preventDefault();if(lock.current||cooling.current)return;lock.current=true;setBusy(true);setMessage('');setError('');try{await request('/auth/password/forgot',{method:'POST',body:{email:email.trim()}});cooling.current=true;setCooldown(true);timer.current=setTimeout(()=>{cooling.current=false;setCooldown(false);},60000);setMessage('Si la cuenta está activa y el correo está habilitado, recibirás un enlace para restablecer tu contraseña. Revisa también spam.');}catch{setError('No se pudo enviar la solicitud. Revisa tu conexión y vuelve a intentarlo.');}finally{lock.current=false;setBusy(false);}}
 return <>
  <section className="auth-card" hidden={recovering}>
   {children}
   <button ref={openButton} type="button" className="ghost wide password-recovery-toggle" onClick={()=>navigate(true)}>¿Olvidaste tu contraseña?</button>
   {footer}
  </section>
  <section className="auth-card password-recovery-card" hidden={!recovering} aria-labelledby="password-recovery-title">
   <div className="mark" aria-hidden="true">T</div>
   <h2 id="password-recovery-title">Recupera tu contraseña</h2>
   <form className="formstack" onSubmit={submit}>
    <label>Correo de recuperación<input ref={emailInput} type="email" autoComplete="email" maxLength={190} required value={email} disabled={busy} onChange={e=>setEmail(e.target.value)}/></label>
    <button type="submit" className="primary wide" disabled={busy||cooldown}>{busy?'Solicitando…':cooldown?'Espera un minuto para reenviar':message?'Reenviar enlace':'Enviar enlace de recuperación'}</button>
   </form>
   {message&&<p className="password-recovery-feedback" role="status">{message}</p>}
   {error&&<p className="password-recovery-feedback" role="alert">{error}</p>}
   <button type="button" className="ghost wide password-recovery-toggle" onClick={()=>navigate(false)}>Volver al inicio de sesión</button>
  </section>
 </>;
}
