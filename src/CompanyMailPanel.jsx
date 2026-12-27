import React,{useEffect,useState} from 'react';
const defaults={smtp_host:'smtp.gmail.com',smtp_port:587,smtp_user:'',sender_email:'',sender_name:'',revision:0,password:''};
export default function CompanyMailPanel({request,notify}){
  const [info,setInfo]=useState(null),[form,setForm]=useState(defaults),[dirty,setDirty]=useState(false),[busy,setBusy]=useState(false),[error,setError]=useState('');
  function apply(data){setInfo(data);setForm({...defaults,...(data.settings||{}),password:''});setDirty(false);}
  async function load(){setBusy(true);setError('');try{apply(await request('/settings/mail'));}catch(e){setError(e.message);}finally{setBusy(false);}}
  useEffect(()=>{void load()},[]);
  function change(k,v){setForm(s=>({...s,[k]:v}));setDirty(true);}
  async function action(path,body){setBusy(true);setError('');try{const data=await request('/settings/mail'+path,{method:'POST',body});apply(data);if(path==='/test')notify(data.settings?.test_status==='accepted'?'Correo de prueba aceptado por el servidor. Revisa tu bandeja.':'No se confirmó el envío de prueba.',data.settings?.test_status==='accepted'?'success':'error');else notify('Configuración actualizada.','success');}catch(e){setError(e.message);}finally{setBusy(false);}}
  function save(e){e.preventDefault();const {smtp_host,smtp_port,smtp_user,sender_email,sender_name,password,revision}=form;void action('',{smtp_host,smtp_port,smtp_user,sender_email,sender_name,password,revision});}
  const settings=info?.settings,locked=busy||!info?.ready||!info?.server_ready;
  return <div className="quotes-page">
    <div className="section-intro"><div><p className="eyebrow">ADMINISTRACIÓN</p><h2>Correo electrónico</h2><p className="muted">Configura el envío de cotizaciones de esta empresa.</p></div><button type="button" className="ghost" disabled={busy} onClick={()=>{if(!dirty||window.confirm('¿Descartar cambios sin guardar?'))void load()}}>Actualizar</button></div>
    {error&&<p className="warning-box" role="alert">{error}</p>}
    {!info?<p className="helper">{busy?'Consultando configuración…':'No se pudo consultar la configuración.'}</p>:<>
      {!info.ready?<p className="warning-box">Instala SQL 107 para configurar SMTP.</p>:!info.server_ready?<p className="warning-box">Falta la clave de cifrado o soporte SMTP seguro en el servidor. Contacta al administrador técnico.</p>:null}
      <section className="panel pad formstack"><div className="panel-heading"><div><h3>Estado del envío</h3><p>{settings?.enabled&&info.server_ready?'SMTP habilitado':settings?'SMTP deshabilitado':info.legacy_configured?'Transporte anterior configurado':'Sin configurar'}</p></div><span className={'pill '+(settings?.enabled&&info.server_ready?'green':'amber')}>{settings?.enabled&&info.server_ready?'Activo':'Pendiente'}</span></div>
        <label>Enlace público de cotizaciones<input readOnly value={info.public_url||'No disponible'}/></label>
        <p className="helper">El enlace lo controla el servidor. El envío no confirma que el destinatario haya recibido o aceptado la cotización.</p>
      </section>
      <form className="panel pad formstack" onSubmit={save}><h3>Servidor y remitente</h3>
        <label>Servidor SMTP<select required value={form.smtp_host} disabled={locked} onChange={e=>change('smtp_host',e.target.value)}>{!info.hosts.includes(form.smtp_host)&&<option value={form.smtp_host} disabled>{form.smtp_host} (no autorizado)</option>}{info.hosts.map(h=><option key={h} value={h}>{h}</option>)}</select></label>
        <label>Puerto y seguridad<select value={form.smtp_port} disabled={locked} onChange={e=>change('smtp_port',Number(e.target.value))}><option value={587}>587 · STARTTLS obligatorio</option><option value={465}>465 · TLS</option></select></label>
        <label>Usuario SMTP<input required maxLength={254} autoComplete="off" value={form.smtp_user} disabled={locked} onChange={e=>change('smtp_user',e.target.value)}/></label>
        <label>Contraseña SMTP<input type="password" maxLength={512} autoComplete="new-password" value={form.password} required={!settings?.has_password} disabled={locked} onChange={e=>change('password',e.target.value)} placeholder={settings?.has_password?'Guardada · deja en blanco para conservarla':'Contraseña de aplicación'}/></label>
        <label>Correo remitente<input required type="email" value={form.sender_email} disabled={locked} onChange={e=>change('sender_email',e.target.value)}/></label>
        <label>Nombre del remitente<input required maxLength={120} value={form.sender_name} disabled={locked} onChange={e=>change('sender_name',e.target.value)}/></label>
        <p className="helper">Usa una contraseña de aplicación o credencial SMTP autorizada por tu proveedor. El secreto se cifra y no se devuelve al navegador. Guardar cambios desactiva SMTP hasta repetir la prueba.</p>
        <button className="primary" disabled={locked||!dirty}>{busy?'Procesando…':'Guardar configuración'}</button>
      </form>
      <section className="panel pad formstack"><h3>Prueba y activación</h3><label>Correo de prueba (tu cuenta)<input readOnly value={info.test_recipient||''}/></label>
        {settings?.test_status&&<p role="status" className={settings.test_status==='accepted'?'success-summary':'helper'}>{settings.test_status==='accepted'?'Servidor SMTP aceptó la prueba. Confirma recepción.':settings.test_status==='failed'?'La prueba no se confirmó. Revisa credenciales, conexión y permisos.':'Resultado pendiente; espera antes de repetir.'}</p>}
        <button type="button" className="ghost" disabled={locked||dirty||!settings} onClick={()=>{if(window.confirm('¿Enviar un correo de prueba a '+info.test_recipient+'?'))void action('/test',{revision:settings.revision});}}>Enviar correo de prueba</button>
        <button type="button" className={settings?.enabled?'ghost':'primary'} disabled={busy||dirty||!settings||(!settings.enabled&&(locked||settings.test_status!=='accepted'))} onClick={()=>void action('/enable',{revision:settings.revision,enabled:!settings.enabled})}>{settings?.enabled?'Desactivar envío SMTP':'Activar envío SMTP'}</button>
        {!settings&&<p className="helper">Guarda primero la configuración.</p>}
      </section>
    </>}
  </div>
}