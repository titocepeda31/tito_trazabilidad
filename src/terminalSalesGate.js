/** RT-001: la sucursal se verifica desde el usuario autenticado, no desde
 * un QR. No se acepta una respuesta de la API antigua como autorización. */
export function terminalVerified(status) {
  return status?.feature_ready===true && status?.access_mode==='user' &&
    Number(status.location?.warehouse_id)>0;
}
export function mustVerifyTerminalBeforeMutation(path,method='GET') {
  if(String(method).toUpperCase()!=='POST')return false;
  return path==='/sales'||path==='/credit/sales'||
    /^\/quotes\/[1-9]\d*\/convert$/.test(path)||
    /^\/credit\/accounts\/[1-9]\d*\/(payments|refunds)$/.test(path)||
    /^\/returns\/[1-9]\d*\/confirm-refund$/.test(path)||
    path==='/sales/discount-approve'||path==='/sales/delegated-discount-approve';
}
export function cashSessionVerified(cash,status){
  if(!terminalVerified(status)||cash?.session?.status!=='open')return false;
  const branch=Number(status.location.warehouse_id);
  return Number(cash.warehouse_id)===branch &&
    Number(cash.session.warehouse_id)===branch &&
    Number(cash.session.id)>0 && Number(cash.session.drawer_id)>0;
}
