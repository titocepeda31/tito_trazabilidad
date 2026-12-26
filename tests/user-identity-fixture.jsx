import React from 'react';
import {createRoot} from 'react-dom/client';
import {App,UsersPanel} from '../src/main.jsx?qa-identity';
import DesktopShell from './desktop-shell.jsx';
const options=new URLSearchParams(location.search);
const users=[{id:11,email:'admin@example.invalid',full_name:null,role:'admin',is_active:1},{id:12,email:'seller@example.invalid',full_name:'María José Muñoz',role:'cashier',is_active:1}];
const calls=[];let refreshes=0;
const request=async(path,options={})=>{
 calls.push({path,...options});
 if(path==='/users'){
  if(options.method==='POST'){users.push({id:13,...options.body,is_active:1});return{ok:true,user_id:13};}
  return{users:[...users],full_name_ready:new URLSearchParams(location.search).get('ready')!=='0'};
 }
 if(/^\/users\/\d+\/update$/.test(path)){const id=Number(path.split('/')[2]);Object.assign(users.find(u=>u.id===id),options.body);return{ok:true};}
 if(path==='/warehouses')return{warehouses:[]};
 if(path==='/seller-commissions')return{ready:true,users:[],commissions:[]};
 if(path==='/pos/staff')return{ready:true,users:[],events:[]};
 return{ready:false,users:[],staff:[],events:[],commissions:[]};
};
window.qaIdentity=()=>({calls,refreshes,users});
createRoot(document.getElementById('root')).render(options.get('view')==='users'?<DesktopShell><UsersPanel request={request} notify={()=>{}} ownId={11} onIdentityChanged={async()=>{refreshes++;}}/></DesktopShell>:<App/>);
