import React from 'react';
import {createRoot} from 'react-dom/client';
import {DevelopmentDocuments} from '../src/DtePanel.jsx';
import DteSaleTest from '../src/DteSaleTest.jsx';
const mode=new URLSearchParams(location.search).get('mode');
const env={environment:'development',production_enabled:false};
const original={id:1,document_type:33,folio:123,status:mode==='uncertain'?'reserved':'provider_confirmed',xml_sha256:mode==='missingxml'?null:'a'.repeat(64)};
const note={id:2,document_type:61,folio:124,status:'provider_confirmed'};
let attempts=mode==='missing'?[]:mode==='duplicate'?[original,note]:[original];
window.calls=[];
async function request(path,options){
 window.calls.push({path,body:options?.body});
 if(path.startsWith('/dte/sale-test?'))return {...env,ready:true,page:1,more:false,rows:[{...original,sale_id:15,issue_on:'2026-12-22'},{...note,sale_id:16,issue_on:'2026-12-22'},{...original,id:3,sale_id:17,status:'reserved',folio:null}]};
 if(path.endsWith('/preview'))return {...env,sale_id:15,document_type:61,enabled:true,sha256:'b'.repeat(64),payload:{dte:{Encabezado:{Totales:{MntTotal:1190}},Referencia:[{TpoDocRef:33,FolioRef:123}],Detalle:[{NmbItem:'Producto',QtyItem:'1.000',PrcItem:1190,MontoItem:1190}]}}};
 if(path.endsWith('/emit')){attempts=[original,note];return {...env,ok:true};}
 if(path==='/sales/15/dte-test')return {...env,ready:true,enabled:mode!=='disabled',attempts,lines:[{sale_item_id:5,product_name:'Producto',quantity:'1.000',sale_unit:'unidad'}]};
 throw Error('Unexpected request '+path);
}
createRoot(document.getElementById('root')).render(mode==='registry'?<DevelopmentDocuments request={request} initialSale="" technical/>:<DteSaleTest request={request} saleId={15} creditOnly={mode!=='readonly'} readOnly={mode==='readonly'}/>);