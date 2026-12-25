import React,{useState} from 'react';
import '../src/styles.css';
import '../src/roles.css';
// Real shell styles and sidebar states, synthetic company/session only.
export default function DesktopShell({children}){
 const [collapsed,setCollapsed]=useState(new URLSearchParams(location.search).get('collapsed')==='1');
 return <div className={collapsed?'app-shell sidebar-collapsed':'app-shell'}><aside className="sidebar"><div className="brand"><span className="brand-box">T</span><span className="brand-copy">Tito QA</span></div><button className="sidebar-toggle" aria-label="Alternar menú" onClick={()=>setCollapsed(v=>!v)}>☰</button><nav><button className="navitem selected">▦ <span className="nav-label">Entorno ficticio</span></button></nav></aside><div className="content-shell"><header className="topbar"><strong>Tito Trazabilidad · QA visual</strong><small>Datos ficticios · sin conexión externa</small></header><main className="main-content">{children}</main></div></div>;
}
