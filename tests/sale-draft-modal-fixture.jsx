import React,{useState} from 'react';
import {createRoot} from 'react-dom/client';
import SaleDraftReview from '../src/SaleDraftReview.jsx';
import '../src/styles.css';

function Fixture(){
  const [open,setOpen]=useState(false),[count,setCount]=useState(0);
  const rows=Array.from({length:20},(_,i)=>({id:i+1,name:'Producto de prueba '+(i+1),quantity:1,unit:'unidad',unit_price_clp:1190,subtotal_clp:1190}));
  return <main><button onClick={()=>setOpen(true)}>Revisar borrador de venta</button><output data-testid="confirmed">{count}</output><input aria-label="Carrito original" defaultValue="20"/>
    {open&&<SaleDraftReview modal customer={{name:'Cliente ficticio'}} warehouse="Bodega QA" payment="efectivo" documentLabel="Factura de prueba" rows={rows} total={23800} onBack={()=>setOpen(false)} onConfirm={()=>{setCount(n=>n+1);setOpen(false);}}/>}
  </main>;
}
createRoot(document.getElementById('root')).render(<Fixture/>);
