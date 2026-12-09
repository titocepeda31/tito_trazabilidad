const normalize=value=>String(value??'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase('es-CL').trim();
const compare=(a,b)=>String(a??'').localeCompare(String(b??''),'es-CL',{numeric:true,sensitivity:'base'});
export function drawerStatus(d){
  if(Number(d.active_sessions)>0)return {key:'open',label:Number(d.is_active)===1?'Turno abierto':'Desactivada · rendición pendiente'};
  if(Number(d.is_active)!==1)return {key:'inactive',label:'Desactivada'};
  if(!d.assigned_cashier_id||!d.assigned_email||(d.assigned_user_active!=null&&Number(d.assigned_user_active)!==1))return {key:'unassigned',label:'Sin responsable activo'};
  return {key:'available',label:'Disponible'};
}
export function drawerFilterOptions(drawers){
  const warehouses=new Map(),cashiers=new Map();
  for(const d of drawers){
    if(d.warehouse_id!=null)warehouses.set(String(d.warehouse_id),{id:String(d.warehouse_id),name:d.warehouse_name||'Bodega '+d.warehouse_id});
    if(d.assigned_cashier_id!=null)cashiers.set(String(d.assigned_cashier_id),{id:String(d.assigned_cashier_id),name:d.assigned_email||'Usuario '+d.assigned_cashier_id});
  }
  return {warehouses:[...warehouses.values()].sort((a,b)=>compare(a.name,b.name)),cashiers:[...cashiers.values()].sort((a,b)=>compare(a.name,b.name))};
}
export function filterDrawerGroups(drawers,filters={}){
  const groups=new Map(),query=normalize(filters.query);
  for(const d of drawers){
    if(filters.warehouse&&String(d.warehouse_id)!==String(filters.warehouse))continue;
    if(filters.cashier&&String(d.assigned_cashier_id)!==String(filters.cashier))continue;
    if(filters.status&&drawerStatus(d).key!==filters.status&&!(filters.status==='inactive'&&Number(d.is_active)!==1))continue;
    if(query&&!normalize([d.name,d.code,d.terminal_label,d.warehouse_name,d.assigned_email,d.terminal_id].join(' ')).includes(query))continue;
    const id=String(d.warehouse_id??''),name=d.warehouse_name||'Bodega sin identificar';
    if(!groups.has(id))groups.set(id,{id,name,drawers:[]});
    groups.get(id).drawers.push(d);
  }
  return [...groups.values()].sort((a,b)=>compare(a.name,b.name)).map(g=>({...g,drawers:g.drawers.sort((a,b)=>(Number(b.active_sessions)>0)-(Number(a.active_sessions)>0)||compare(a.terminal_label||a.name,b.terminal_label||b.name))}));
}
export function drawerTurnId(drawer,history=[]){
  if(Number(drawer.active_sessions)<=0)return null;
  if(Number(drawer.active_session_id)>0)return Number(drawer.active_session_id);
  const exact=history.find(s=>s.status==='open'&&Number(s.drawer_id)===Number(drawer.id));
  return Number(exact?.id)>0?Number(exact.id):null;
}
