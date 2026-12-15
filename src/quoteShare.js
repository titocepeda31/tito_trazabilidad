import {quotePresentationModel} from './quotePresentation.js';
import {quoteVatBreakdown,quoteVatNote} from './quoteVat.js';
import {qtyFormat,pesos} from './api.js';
import {quoteTotalLabel,quoteLineLabel,quoteReferenceLabel} from './quoteCurrency.js';

const safeText=value=>String(value??'').replace(/[\u0000-\u001f\u007f]/g,' ').trim();
const discountLabel=(quote,item)=>{const l=quote.commercial?.lines?.find(x=>Number(x.product_id)===Number(item.product_id));return l?.discount_basis_points?' (incluye '+(l.discount_basis_points/100).toLocaleString('es-CL')+'% de descuento)':'';};
const taxLines=({quote,items})=>{const b=quoteVatBreakdown(quote.total_clp,quote.commercial?.lines||items);if(!b)return [];return [...(quote.commercial?.operation_unit==='UF'?['Equivalencia referencial CLP:']:[]),'Neto'+(b.estimated?' estimado':'')+': '+pesos(b.net),'IVA'+(b.estimated?' estimado':' incluido')+': '+pesos(b.vat),quoteVatNote(b)];};
const quoteLines=(data,businessName)=>{
 const {quote}=data,m=quotePresentationModel(data,businessName);
 return [m.name,m.legal,m.rut?'RUT: '+m.rut:'',m.address,m.contact,'COTIZACIÓN #'+quote.id,
 'Cliente: '+safeText(quote.customer_name),quote.customer_rut?'RUT cliente: '+safeText(quote.customer_rut):'',
 'Contacto: '+safeText(quote.customer_contact||'No indicado'),'Vigencia: '+safeText(quote.valid_until),m.seller?'Vendedor: '+m.seller:'',m.revision?'Revisión: '+m.revision:'',
 ...m.rows.map(i=>safeText(i.product_name_snapshot)+' — '+qtyFormat(i.quantity)+' '+safeText(i.sale_unit)+' x '+quoteLineLabel(quote,i)+' = '+quoteLineLabel(quote,i,true)+(i.discountLabel?' (descuento incluido '+i.discountLabel+')':'')),
 ...taxLines(data),'TOTAL: '+quoteTotalLabel(quote),quoteReferenceLabel(quote),quote.notes?'Observaciones: '+safeText(quote.notes):'',
 ...(m.bankLines.length?['Datos de transferencia',...m.bankLines]:[]),m.conditions,m.terms].filter(Boolean);
};

export function openQuoteEmail(data,businessName,to=''){
  const subject='Cotización #'+data.quote.id+' — '+safeText(businessName||'Tito POS');
  const body='Hola,\n\nTe envío la cotización solicitada:\n\n'+quoteLines(data,businessName).join('\n')+'\n\nSaludos.';
  const mailto='mailto:'+encodeURIComponent(to.trim())+'?subject='+encodeURIComponent(subject)+'&body='+encodeURIComponent(body);
  window.location.href=mailto;
}

/** PDF descargable y compartible en Android (el destinatario confirma el envío). */
export async function createQuotePdf(data,businessName){
 const {jsPDF}=await import('jspdf');
 const doc=new jsPDF({unit:'mm',format:'a4',compress:true});
 const {quote}=data,m=quotePresentationModel(data,businessName);
 const left=16,right=194,width=178,ink=[31,49,61],accent=[29,101,105],muted=[90,103,112];
 let y=20;
 function font(size=10,bold=false,color=ink){doc.setFont('helvetica',bold?'bold':'normal');doc.setFontSize(size);doc.setTextColor(...color);}
 function page(){doc.addPage();y=20;font(9,true,accent);doc.text('COTIZACIÓN #'+quote.id,left,y);doc.text(m.name.slice(0,55),right,y,{align:'right'});y+=9;}
 function ensure(h){if(y+h>275)page();}
 function write(raw,size=10,bold=false,color=ink){
   const value=safeText(raw);if(!value)return;font(size,bold,color);
   const lines=doc.splitTextToSize(value,width);
   for(const line of lines){ensure(size*.43+2);font(size,bold,color);doc.text(line,left,y);y+=size*.43+1.4;}y+=1;
 }
 function rule(){ensure(6);doc.setDrawColor(205,219,223);doc.line(left,y,right,y);y+=6;}
 if(m.logo){try{const image=doc.getImageProperties(m.logo),scale=Math.min(40/image.width,22/image.height);doc.addImage(m.logo,m.logo.startsWith('data:image/png')?'PNG':'JPEG',left,y-4,image.width*scale,image.height*scale);y+=image.height*scale+3;}catch{}}
 write(m.name,19,true,accent);if(m.legal&&m.legal!==m.name)write(m.legal,10,true);write(m.rut?'RUT '+m.rut:'',9);write(m.address,9);write(m.contact,9);
 rule();write('COTIZACIÓN #'+quote.id,18,true);write('Emisión: '+safeText(quote.created_at).slice(0,10)+'   |   Vigencia: '+safeText(quote.valid_until),10,true);write('Cliente: '+safeText(quote.customer_name),11,true);write(quote.customer_rut?'RUT cliente: '+quote.customer_rut:'');write(quote.customer_contact?'Contacto: '+quote.customer_contact:'');write(m.seller?'Vendedor: '+m.seller:'',9);write(m.revision?'Revisión: '+m.revision:'',9);y+=4;
 const col=[left,left+82,left+109,left+145],cw=[82,27,36,33];
 function tableHead(){ensure(10);doc.setFillColor(...accent);doc.rect(left,y-5,width,9,'F');font(9,true,[255,255,255]);['Producto','Cantidad','Precio unit.','Subtotal'].forEach((v,i)=>doc.text(v,col[i]+2,y));y+=8;}
 tableHead();
 for(const item of m.rows){
   font(9,false);const desc=safeText(item.product_name_snapshot)+(item.discountLabel?' · Dcto. incluido '+item.discountLabel:'');
   const cells=[desc,qtyFormat(item.quantity)+' '+safeText(item.sale_unit),quoteLineLabel(quote,item),quoteLineLabel(quote,item,true)].map((v,i)=>doc.splitTextToSize(String(v),cw[i]-4));
   const n=Math.max(...cells.map(x=>x.length)),height=n*4.2+4;
   if(y+height>275){page();tableHead();}
   font(9,false);cells.forEach((ls,i)=>doc.text(ls,col[i]+2,y));y+=height;doc.setDrawColor(225,232,235);doc.line(left,y-3,right,y-3);
 }
 y+=3;ensure(32);for(const line of taxLines(data))write(line,9);
 write('TOTAL COTIZADO: '+quoteTotalLabel(quote),16,true,accent);write(quoteReferenceLabel(quote),9);
 if(quote.notes){rule();write('Observaciones',11,true);write(quote.notes);}
 if(m.bankLines.length){rule();write('Datos de transferencia',11,true);for(const line of m.bankLines)write(line,9);}
 if(m.conditions){rule();write('Condiciones comerciales',11,true);write(m.conditions,9);}
 write(m.terms,8,false,muted);
 const count=doc.getNumberOfPages();for(let n=1;n<=count;n++){doc.setPage(n);font(8,false,muted);doc.text('Cotización #'+quote.id+' · '+n+' / '+count,left,286);}
 return doc.output('blob');
}
export async function shareQuotePdf(data,businessName){
  const blob=await createQuotePdf(data,businessName);
  const name='cotizacion-'+data.quote.id+'.pdf';
  const file=new File([blob],name,{type:'application/pdf'});
  if(navigator.share&&(!navigator.canShare||navigator.canShare({files:[file]}))){
    try{
      await navigator.share({files:[file],title:'Cotización #'+data.quote.id,text:'Cotización de '+safeText(businessName||'Tito POS')});
      return 'shared';
    }catch(error){
      if(error?.name==='AbortError')return 'cancelled';
      // Si el navegador no soporta adjuntos, se guarda el PDF.
    }
  }
  const url=URL.createObjectURL(blob);
  const a=document.createElement('a');
  a.href=url;a.download=name;document.body.appendChild(a);a.click();a.remove();
  window.setTimeout(()=>URL.revokeObjectURL(url),2500);
  return 'downloaded';
}
