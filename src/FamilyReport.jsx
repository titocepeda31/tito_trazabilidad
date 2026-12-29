import React,{useState} from 'react';
import {pesos,qtyFormat} from './api.js';

const path='/reports/product-families';
export default function FamilyReport({rows,period,request,refresh,loading}){
 const [catalog,setCatalog]=useState(null),[name,setName]=useState(''),[query,setQuery]=useState('');
 const [busy,setBusy]=useState(false),[error,setError]=useState(''),[sort,setSort]=useState('gross_clp');
 async function fetchPage(offset=0,q=query,body=null){
   setBusy(true);setError('');
   try{
     if(body){
       await request(path,{method:'POST',body});
       if(body.action==='create')setName('');
       else await refresh();
     }
     const result=await request(path+'?offset='+offset+'&q='+encodeURIComponent(q));
     setCatalog({...result,offset,q});
   }catch(e){setError(e.message);setCatalog(null);}
   finally{setBusy(false);}
 }
 if(!Array.isArray(rows))return <section className="panel pad">Familias pendientes de actualización de API y SQL 105.</section>;
 const ranked=[...rows].sort((a,b)=>Number(b[sort])-Number(a[sort]));
 return <section className="panel pad">
   <h3>Familias más vendidas · {period}</h3>
   <p>Ventas vigentes antes de devoluciones. La familia actual se aplica también a ventas anteriores.</p>
   <label>Ordenar por <select value={sort} onChange={e=>setSort(e.target.value)}>
     <option value="gross_clp">Monto vendido</option><option value="units">Unidades</option>
     <option value="kg">Kilos</option><option value="liters">Litros</option><option value="meters">Metros</option>
   </select></label>
   {!rows.length?<p>Sin ventas en el período.</p>:<div className="table-wrap"><table>
     <thead><tr><th>Familia</th><th>Monto vendido</th><th>Ventas</th><th>Unidades</th><th>Kg</th><th>Litros</th><th>Metros</th></tr></thead>
     <tbody>{ranked.map(r=><tr key={r.id??'none'}><td>{r.name??'Sin categoría'}</td><td>{pesos(r.gross_clp)}</td>
       <td>{r.sales_count}</td>{['units','kg','liters','meters'].map(k=><td key={k}>{qtyFormat(r[k])}</td>)}</tr>)}</tbody>
   </table></div>}
   <details onToggle={e=>{if(e.currentTarget.open&&!catalog&&!busy)fetchPage();}}>
    <summary>Crear familias y clasificar productos</summary>
    {error&&<p role="alert">{error}</p>}
    <fieldset disabled={busy||loading}>
     <form className="inline-actions" onSubmit={e=>{e.preventDefault();fetchPage(0,query,{action:'create',name:name.trim()});}}>
       <input aria-label="Nueva familia" placeholder="Nueva familia" required maxLength={120} value={name} onChange={e=>setName(e.target.value)}/>
       <button disabled={!name.trim()}>Crear familia</button>
     </form>
     <form className="inline-actions" onSubmit={e=>{e.preventDefault();fetchPage();}}>
       <input aria-label="Producto o SKU" placeholder="Producto o SKU" maxLength={120} value={query} onChange={e=>setQuery(e.target.value)}/>
       <button>Buscar</button>
     </form>
     {busy&&<p>Actualizando…</p>}
     {catalog&&<><p>Los cambios se guardan al seleccionar una familia. Primero aparecen los productos sin clasificar.</p>
       <div className="table-wrap"><table><thead><tr><th>Producto</th><th>SKU</th><th>Familia</th></tr></thead>
       <tbody>{catalog.products.map(p=><tr key={p.id}><td>{p.name}</td><td>{p.sku}</td><td>
         <select aria-label={'Familia de '+p.name} value={p.category_id??''} onChange={e=>fetchPage(0,catalog.q,{action:'assign',product_id:Number(p.id),category_id:e.target.value?Number(e.target.value):null})}>
           <option value="">Sin categoría</option>
           {p.category_id&&!catalog.families.some(c=>String(c.id)===String(p.category_id))&&<option disabled value={p.category_id}>{p.family} (inactiva)</option>}
           {catalog.families.map(c=><option key={c.id} value={c.id}>{c.name}</option>)}
         </select></td></tr>)}</tbody></table></div>
       {!catalog.products.length&&<p>Sin productos para esta búsqueda.</p>}
       <button type="button" disabled={!catalog.offset} onClick={()=>fetchPage(catalog.offset-25,catalog.q)}>Anterior</button>
       <button type="button" disabled={!catalog.more} onClick={()=>fetchPage(catalog.offset+25,catalog.q)}>Siguiente</button>
     </>}
    </fieldset>
   </details>
 </section>;
}
