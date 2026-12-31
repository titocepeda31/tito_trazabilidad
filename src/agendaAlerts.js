export function parseAgendaAlerts(data){
 if(!data||typeof data.today!=='string'||!/^\d{4}-\d{2}-\d{2}$/.test(data.today)||!Number.isSafeInteger(data.today_count)||data.today_count<0||!Number.isSafeInteger(data.overdue_count)||data.overdue_count<0)throw Error('Respuesta de alertas inválida.');
 return {date:data.today,todayCount:data.today_count,overdueCount:data.overdue_count};
}
export function shouldNotifyAgenda(previous,next){
 return next.todayCount+next.overdueCount>0&&(!previous||previous.date!==next.date||next.todayCount>previous.todayCount||next.overdueCount>previous.overdueCount);
}
