import React,{useState} from 'react';
import {createRoot} from 'react-dom/client';
import ReservationsPanel from '../src/ReservationsPanel.jsx';
import '../src/styles.css';
const mode=new URLSearchParams(location.search).get('mode');
const product={id:1,product_id:1,name:'Equipo QA',sale_unit:'unidad',serial_control:1,allocated_quantity:'2.000',pending_stock_quantity:'0.000',quantity:'2.000',remaining_quantity:'2.000',dispatched_quantity:'0.000'};
const row={id:12,sale_id:41,client_name:'Cliente QA',status:'pending',advance_commitment:true,items:[product]};
const calls=[];let completed=false;
window.dispatchCalls=calls;
async function request(path,options){
 if(path.startsWith('/sales/reservations?'))return {reservations:completed?[]:[row]};
 if(path.startsWith('/sales/serial-clients'))return {clients:[]};
 if(path.endsWith('/advance-dispatch-preview'))return {preview_only:true,dispatch_enabled:mode!=='disabled',all_series_validated:!!options.body.items[0].serial_numbers,reservation_id:12,sale_id:41,items:[{product_id:1,name:'Equipo QA',quantity_milli:1000,pending_before_milli:2000,pending_after_milli:1000,serial_selection_required:true,series_validated:!!options.body.items[0].serial_numbers,validated_serial_numbers:options.body.items[0].serial_numbers||[]}]};
 if(path.endsWith('/advance-dispatch')){
  calls.push(structuredClone(options.body));
  if(mode==='stale'){throw Object.assign(new Error('Cambió el saldo'),{status:409});}
  if(calls.length===1){throw new Error('Conexión interrumpida');}
  completed=true;return {already_recorded:true,dispatch:{id:22,completes_commitment:0}};
 }
 throw Error('Ruta no prevista: '+path);
}
function Fixture(){
 const [notice,setNotice]=useState('');
 return <><ReservationsPanel request={request} notify={setNotice} warehouseId={7} products={[]} onChanged={async()=>{}} onDispatch={()=>{}} disabled={false}/><p data-testid="notice">{notice}</p></>;
}
createRoot(document.getElementById('root')).render(<Fixture/>);
