import React from 'react';
import {createRoot} from 'react-dom/client';
import DesktopShell from './desktop-shell.jsx';
import WarrantiesPanel from '../src/WarrantiesPanel.jsx';
const coverage={id:1,sale_id:41,product_name:'Taladro percutor profesional QA',serial_number:'SERIE-QA-001',client_name:'Cliente de pruebas',kind:'manufacturer',sale_status:'completed',starts_on:'2026-12-01',ends_on:'2027-12-01',activation_status:'pending',offered:1,terms:'Condiciones documentadas exclusivamente para pruebas de presentación.',revision:1};
const calls=[];
async function request(path,options){
 calls.push({path,method:options?.method||'GET'});
 if(options?.method&&options.method!=='GET')throw Error('La auditoría visual no permite escrituras');
 if(path.startsWith('/warranties/coverages?'))return {rows:[coverage],more:false};
 if(path==='/warranties/coverages/1')return {coverage,today:'2026-12-24',periods:[],events:[{id:1,kind:'note',event_on:'2026-12-02',note:'Equipo recibido para evaluación de garantía.',evidence_reference:'QA-DOC-001',actor_email:'encargado@example.invalid'}]};
 if(path==='/warranties/policies')return {rows:[{id:1,kind:'manufacturer',product_name:coverage.product_name,offered:1,duration_value:12,duration_unit:'months',terms:coverage.terms}]};
 if(path.startsWith('/service/repair-warranties?'))return {rows:[{id:1,case_id:21,product_name:coverage.product_name,serial_number:coverage.serial_number,provider_name:'Servicio QA',technician_name:'Técnico de pruebas',billing_kind:'warranty',completed_on:'2026-12-05',delivered_on:'2026-12-06',work_description:'Revisión técnica',components:'Sin repuestos',terms:coverage.terms,evidence_reference:'QA-DOC-002'}],more:false};
 if(path.startsWith('/service/held-units?'))return {rows:[{unit_id:1,serial_number:coverage.serial_number,product_name:coverage.product_name,status:'warranty_hold',warehouse_name:'Bodega de pruebas'}],more:false};
 if(path==='/service/held-units/1')return {unit:{unit_id:1,hold_event_id:1,status:'warranty_hold',product_name:coverage.product_name,serial_number:coverage.serial_number,warehouse_name:'Bodega QA',manufacturer_name:'Fabricante QA'},origin:{event_type:'exchange_received',source:{exchange_id:1}},resolution_complete:true,events:[]};
 if(path.startsWith('/warranties/replacements?'))return {rows:[],more:false};
 if(path.startsWith('/service/replacements?')||path.startsWith('/service/free-exchanges?'))return {rows:[],more:false,today:'2026-12-24'};
 throw Error('Ruta de fixture no definida: '+path);
}
window.qaCalls=()=>calls;
createRoot(document.getElementById('root')).render(<DesktopShell><WarrantiesPanel request={request} notify={()=>{}}/></DesktopShell>);
