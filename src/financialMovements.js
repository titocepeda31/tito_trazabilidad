export const financialPeriods=['today','week','month','all_time'];
export const financialPeriodLabels={today:'Hoy',week:'Esta semana',month:'Este mes',all_time:'Histórico'};
export function summaryPath(period){
  if(!financialPeriods.includes(period))throw new Error('Período inválido');
  return '/reports/financial-summary?period='+encodeURIComponent(period);
}
export function requireFinancialScope(summary,period){
  if(!summary||summary.scope!==period)throw new Error('La API no confirmó el período solicitado. Actualiza el backend antes de consultar estas cifras.');
  return summary;
}
export function movementPath({period,q='',kind='all',method='all',page=1}){
  if(!financialPeriods.includes(period))throw new Error('Período inválido');
  return '/reports/financial-movements?'+new URLSearchParams({period,q:q.trim(),kind,method,page:String(page)});
}
export function validateMovementWindow(result,summary){
  if(!result||result.scope!==summary.scope||!Array.isArray(result.movements)||!result.totals||
    (result.window_start_local??null)!==(summary.window_start_local??null)||
    (result.window_end_local??null)!==(summary.window_end_local??null)){
    throw new Error('Cambió el período o la API no confirmó los movimientos. Actualiza el resumen.');
  }
  return result;
}
const displayDate=new Intl.DateTimeFormat('es-CL',{timeZone:'America/Santiago',dateStyle:'short',timeStyle:'short'});
export function movementDate(row){
  if(row.calendar_date)return row.calendar_date.split('-').reverse().join('-');
  return row.event_epoch==null?'—':displayDate.format(new Date(Number(row.event_epoch)*1000));
}
