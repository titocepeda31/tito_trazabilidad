export function userDisplayName(user){
 return typeof user?.full_name==='string'&&user.full_name.trim()?user.full_name.trim():'Nombre pendiente';
}
export function userRoleLabel(user){
 const custom=user?.custom_role?.name;
 if(typeof custom==='string'&&custom.trim())return custom.trim();
 return user?.role==='admin'?'Administrador':user?.role==='cashier'?'Vendedor / cajero':'Rol pendiente';
}
