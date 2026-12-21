import React from 'react';
import {createRoot} from 'react-dom/client';
import CompanyMailPanel from '../src/CompanyMailPanel.jsx';
import '../src/styles.css';
let settings=null;
const view=()=>({ready:true,server_ready:true,hosts:['smtp.gmail.com','smtp.office365.com'],public_url:'https://example.invalid/',test_recipient:'admin@example.invalid',settings,legacy_configured:false});
async function request(path,opts){
 if(!opts)return view();
 if(path==='/settings/mail'){
  const {password,revision,...rest}=opts.body;
  if(!password&&!settings)throw Error('Falta contraseña');
  settings={...rest,revision:revision+1,enabled:false,has_password:true,test_status:null};return view();
 }
 if(path==='/settings/mail/test'){settings={...settings,test_status:'accepted',enabled:false};return view();}
 if(path==='/settings/mail/enable'){settings={...settings,enabled:opts.body.enabled};return view();}
 throw Error('Ruta no esperada');
}
createRoot(document.getElementById('root')).render(<CompanyMailPanel request={request} notify={()=>{}}/>);
