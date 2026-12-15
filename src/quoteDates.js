// Calendar days in Chile, independent of browser timezone and DST.
export function quoteDateInChile(now=new Date(),days=0){
  if(!(now instanceof Date)||Number.isNaN(now.getTime())||!Number.isInteger(days)||days<0||days>365)throw new Error('Fecha o vigencia inválida');
  const parts=new Intl.DateTimeFormat('en-CA',{timeZone:'America/Santiago',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(now);
  const p=Object.fromEntries(parts.map(x=>[x.type,x.value]));
  const d=new Date(Date.UTC(Number(p.year),Number(p.month)-1,Number(p.day)+days));
  return d.toISOString().slice(0,10);
}
export const defaultQuoteDate=(now=new Date())=>quoteDateInChile(now,7);
