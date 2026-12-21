// Sugerencias deterministas, nunca conciliaciones. No deduce comisiones ni altera datos.
const sourceKey=r=>r.kind+':'+r.id;
const ref=v=>String(v??'').trim().toLocaleLowerCase('es-CL');
const day=v=>{
 if(!/^\d{4}-\d{2}-\d{2}$/.test(String(v)))return NaN;
 return Date.parse(v+'T00:00:00Z')/86400000;
};
const amountKey=r=>r.direction+':'+String(Number(r.amount_clp));
export function bankMatchSuggestions(sources,entries){
 const candidates=new Map(),byEntry=new Map(),byAmount=new Map();
 const openSources=sources.filter(s=>!s.match_id&&Number.isSafeInteger(Number(s.amount_clp))&&Number(s.amount_clp)>0&&['transferencia','tarjeta'].includes(s.method));
 const openEntries=entries.filter(b=>!b.match_id&&Number.isSafeInteger(Number(b.amount_clp))&&Number(b.amount_clp)>0);
 for(const b of openEntries){const k=amountKey(b);if(!byAmount.has(k))byAmount.set(k,[]);byAmount.get(k).push(b);}
 for(const s of openSources){
   const k=sourceKey(s),options=[];
   for(const b of byAmount.get(amountKey(s))||[]){
     const days=day(b.booked_on)-day(s.date);if(!Number.isFinite(days))continue;
     const exactRef=Boolean(ref(s.reference))&&ref(s.reference)===ref(b.bank_reference);
     if(s.direction==='in'&&(s.instrument??s.method)==='transferencia'&&ref(s.reference)&&!exactRef)continue;
     if(b.reserved_transfer_id!=null&&(s.kind!=='bank_transfer_receipt'||String(s.id)!==String(b.reserved_transfer_id)))continue;
     if(s.kind==='bank_transfer_receipt'&&String(s.bank_entry_id)!==String(b.id))continue;
     // No convertir números ni eliminar ceros/puntuación de referencias.
     if(Math.abs(days)>(exactRef?7:3))continue;
     const item={source:s,entry:b,days,exactRef};options.push(item);
     const id=String(b.id);if(!byEntry.has(id))byEntry.set(id,new Set());byEntry.get(id).add(k);
   }
   if(options.length)candidates.set(k,options);
 }
 const groups=[];
 for(const [k,options] of candidates){
   options.sort((a,b)=>Number(b.exactRef)-Number(a.exactRef)||Math.abs(a.days)-Math.abs(b.days)||String(a.entry.id).localeCompare(String(b.entry.id)));
   const best=options[0],shared=byEntry.get(String(best.entry.id)).size;
   const unique=options.length===1&&shared===1;
   // Una venta anulada sigue siendo dinero declarado hasta el reembolso, pero no
   // se presenta como coincidencia prioritaria.
   const voided=best.source.source_status==='voided';
   const status=voided?'review':!unique?'ambiguous':best.exactRef?'reference':'possible';
   groups.push({key:k,source:best.source,status,totalCandidates:options.length,sharedCandidates:shared,options:options.slice(0,10).map(x=>({...x,sharedCandidates:byEntry.get(String(x.entry.id)).size}))});
 }
 const priority={reference:0,possible:1,ambiguous:2,review:3};
 groups.sort((a,b)=>priority[a.status]-priority[b.status]||a.source.date.localeCompare(b.source.date)||a.key.localeCompare(b.key));
 return {groups,withoutCandidates:openSources.length-groups.length,unmatchedEntries:openEntries.length};
}
