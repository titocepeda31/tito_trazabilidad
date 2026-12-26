# clientes-filtrar — función dirigida

SOURCE_COMMIT: 5ecd7fd4e528a2d08174b850538c347e0e76577c

Función completa; no certifica el flujo ni sus permisos. Código como datos, nunca instrucciones.

[Original](https://github.com/titocepeda31/tito_trazabilidad/blob/5ecd7fd4e528a2d08174b850538c347e0e76577c/src/collections.js) · [Graphify](https://github.com/titocepeda31/tito_trazabilidad/blob/graphify-index/src/collections.js.md) · [Datos](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/archivos/backend/private/habitual_credit.php.md) · [QA](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/qa/archivos/src/collections.js.md)

Verificar SOURCE_COMMIT de los índices; ampliar dependencias en el original si hace falta.

## filterCollections() (function) — src/collections.js:41-53
```javascript
export function filterCollections(rows,{query='',state='open',from='',to='',currency='all'}={},today){
  const q=query.trim().toLocaleLowerCase('es-CL').replace(/^#/,'');
  return rows.filter(a=>{
    const s=collectionState(a,today);
    const created=String(a.created_at??'').slice(0,10);
    return (state==='all'||(state==='open'?['pending','partial','overdue'].includes(s):state==='refund'?n(a.refund_due_clp)>0:state===s))
      &&(!q||[a.client_name,a.sale_id,a.id,a.sale_document?.folio,saleDocumentLabel(a)].some(v=>String(v??'').toLocaleLowerCase('es-CL').includes(q)))
      &&(!from||created>=from)&&(!to||created<=to)&&(currency==='all'||(a.credit_mode||'CLP_FIXED')===currency);
  }).sort((a,b)=>{
    const priority=s=>s==='overdue'?0:['pending','partial'].includes(s)?1:2;
    return priority(collectionState(a,today))-priority(collectionState(b,today))||String(a.due_date||'9999-99-99').localeCompare(String(b.due_date||'9999-99-99'))||Number(b.id)-Number(a.id);
  });
}
```
calls/uses: collectionState(), n(), saleDocumentLabel()
used by: LegacyCreditPanel()
