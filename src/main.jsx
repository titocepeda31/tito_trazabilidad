import SessionIdentity from './SessionIdentity.jsx';
import UserFullNameForm from './UserFullNameForm.jsx';
import {userDisplayName} from './userIdentity.js';
import './inventory-sales-layout.css';
import PublicQuoteResponse from './PublicQuoteResponse.jsx';
import {SectionNav,SectionNavItem} from './SectionNav.jsx';
import React, { useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { readSheet } from 'read-excel-file/browser';
import { API_BASE, ApiError, api, newId, pesos, qtyFormat } from './api';
import { csvParse, guessSeparator, headers, suggestMap, validateRows } from './import-utils';
import { inChilePeriod, pageSlice } from './historyFilters.js';
import './styles.css';
import './originCatalog.css';
import {useSellerCommissions,pct as commissionPct} from './SellerCommissionsPanel.jsx';
import CommissionMonthlyReport from './CommissionMonthlyReport.jsx';
import PosClientCreate from './PosClientCreate.jsx';
import PosCustomerRut from './PosCustomerRut.jsx';
import ReceiptsPanel from './receipts.jsx';
import InventoryHistory from './InventoryHistory.jsx';
import ProductLife from './ProductLife.jsx';
import QuotesPanel from './QuotesPanel.jsx';
import QuoteFollowupsPanel from './QuoteFollowupsPanel.jsx';
import SaleDraftReview from './SaleDraftReview.jsx';
import MixedPaymentPreview from './MixedPaymentPreview.jsx';
import CreditAlertsIndicator from './CreditAlertsIndicator.jsx';
import CreditInstallmentForm,{emptyCreditPlan} from './CreditInstallmentForm.jsx';
import {installmentPayload,commercialCreditDueDate} from './creditInstallments.js';
import {quoteDateInChile} from './quoteDates.js';
import {saleReviewKeyOf,saleReviewMatches,saleDraftRows,saleDraftAmountsValid} from './saleDraft.js';
import ReturnsPanel from './ReturnsPanel.jsx';
import ServiceCasesPanel from './ServiceCasesPanel.jsx';
import WarrantiesPanel from './WarrantiesPanel.jsx';
import ClientsPanel from './ClientsPanel.jsx';
import FinancialSummary from './FinancialSummary.jsx';
import ManagementDashboard from './ManagementDashboard.jsx';
import LabelsPanel from './LabelsPanel.jsx';
import SerialOpeningPanel from './SerialOpeningPanel.jsx';
import PilotSetupPanel from './PilotSetupPanel.jsx';
import IncidentsPanel from './IncidentsPanel.jsx';
import DtePanel from './DtePanel.jsx';
import DteSaleTest from './DteSaleTest.jsx';
import {emitDevelopmentDocument} from './developmentEmission.js';
import CurrencyPanel from './CurrencyPanel.jsx';
import {ProductPriceDraftEntry} from './ProductPriceDraftPanel.jsx';
import CommercialPriceFields,{commercialPayload} from './CommercialPriceFields.jsx';
import WarehousesPanel from './WarehousesPanel.jsx';
import AccountPanel from './AccountPanel.jsx';
import OrganizationPanel from './OrganizationPanel.jsx';
import CompanyMailPanel from './CompanyMailPanel.jsx';
import SalesPointsPanel from './SalesPointsPanel.jsx';
import OriginCatalogPanel from './OriginCatalogPanel.jsx';
import SerialsPanel from './SerialsPanel.jsx';
import TraceabilityPanel from './TraceabilityPanel.jsx';
import ReservationsPanel from './ReservationsPanel.jsx';
import PlatformPanel from './PlatformPanel.jsx';
import RolesPanel from './RolesPanel.jsx';
import RestrictedWorkspace from './RestrictedWorkspace.jsx';
import RemoteApprovalsPanel from './RemoteApprovalsPanel.jsx';
import CreditApprovalsPanel from './CreditApprovalsPanel.jsx';
import CreditApprovalWait from './CreditApprovalWait.jsx';
import {installOneSignalDevVerification} from './onesignalVerify.js';
import useCashierApprovalQueue from './useCashierApprovalQueue.js';
import CashierRemoteQueue from './CashierRemoteQueue.jsx';
import useApprovalPushNavigation from './useApprovalPushNavigation.js';
import PasswordField from './PasswordField.jsx';
import {saleHistoryDocument,saleHistoryPayment,saleHistoryState} from './saleHistory.js';
import {terminalVerified,cashSessionVerified,mustVerifyTerminalBeforeMutation} from './terminalSalesGate.js';
import CashSessionsPanel from './CashSessionsPanel.jsx';
import {openSaleVoucher} from './saleVoucher.js';
import {resolveScannedProduct} from './barcodeScan.js';

// onesignal:managed v1 - verificación de SDK solo en desarrollo.
if (import.meta.env.DEV) installOneSignalDevVerification();

// onesignal:managed v1 - PWA raíz; OneSignal usa exclusivamente /push/onesignal/.
if (typeof navigator !== 'undefined' && 'serviceWorker' in navigator) {
  window.addEventListener('load',()=>navigator.serviceWorker.register('/alerts-sw.js').catch(()=>{}));
}

const menu = [
  { key: 'inicio', label: 'Inicio', ico: '▦' },
  { key: 'incidencias', label: 'Incidencias', ico: '!' },
  { key: 'preparacion', label: 'Puesta en marcha', ico: '✓' },
  { key: 'inventario', label: 'Inventario', ico: '▤' },
  { key: 'importar', label: 'Importar', ico: '⇧' },
  { key: 'etiquetas', label: 'Etiquetas', ico: '▤' },
  { key: 'apertura', label: 'Inventario inicial', ico: '⇥' },
  { key: 'recepciones', label: 'Mercadería', ico: '▣' },
  { key: 'bodegas', label: 'Bodegas', ico: '▤' },
  { key: 'caja', label: 'Gestión de cajas', ico: '▣' },
  { key: 'vender', label: 'Vender', ico: '▣' },
  { key: 'ventas', label: 'Ventas', ico: '◷' },
  { key: 'dte', label: 'Documentos tributarios', ico: '▤' },
  { key: 'currency', label: 'CLP y UF', ico: '＄' },
  { key: 'devoluciones', label: 'Devoluciones', ico: '↩' },
  { key: 'garantias', label: 'Garantías', ico: '◇' },
  { key: 'servicio', label: 'Servicio técnico', ico: '⚒' },
  { key: 'clientes', label: 'Clientes', ico: '♧' },
  { key: 'cotizaciones', label: 'Cotizar', ico: '▤' },
  { key: 'agenda', label: 'Agenda comercial', ico: '◷' },
  { key: 'aprobaciones', label: 'Autorizaciones', ico: '✓' },
  { key: 'organizacion', label: 'Empresas y sucursales', ico: '▦' },
  { key: 'correo', label: 'Correo electrónico', ico: '✉' },
  { key: 'puntosventa', label: 'Puntos de venta', ico: '▣' },
  { key: 'origen', label: 'Fabricantes y proveedores', ico: '▧' },
  { key: 'series', label: 'Números de serie', ico: '#' },
  { key: 'trazabilidad', label: 'Trazabilidad', ico: '◎' },
  { key: 'usuarios', label: 'Usuarios', ico: '♙' },
  { key: 'roles', label: 'Roles y permisos', ico: '⚿' },
  { key: 'cuenta', label: 'Mi cuenta', ico: '♙' }
];

const menuGroups = [
  {
    "key": "home",
    "label": "General",
    "keys": [
      "inicio"
    ]
  },
  {
    "key": "sales",
    "label": "Ventas y clientes",
    "keys": [
      "vender",
      "ventas",
      "cotizaciones",
      "agenda",
      "clientes",
      "aprobaciones",
      "dte"
    ]
  },
  {
    "key": "cash",
    "label": "Caja y puntos de venta",
    "keys": [
      "caja",
      "puntosventa"
    ]
  },
  {
    "key": "inventory",
    "label": "Inventario y compras",
    "keys": [
      "inventario",
      "recepciones",
      "bodegas",
      "origen",
      "importar",
      "apertura",
      "etiquetas",
      "series",
      "trazabilidad"
    ]
  },
  {
    "key": "after",
    "label": "Postventa",
    "keys": [
      "devoluciones",
      "garantias",
      "servicio"
    ]
  },
  {
    "key": "admin",
    "label": "Administración",
    "keys": [
      "organizacion",
      "correo",
      "currency",
      "usuarios",
      "roles",
      "preparacion",
      "incidencias",
      "cuenta"
    ]
  }
];
const mobilePrimaryKeys=['inicio','inventario','vender','ventas'];
function groupVisibleMenu(visible){const byKey=new Map(visible.map(m=>[m.key,m]));return menuGroups.map(g=>({...g,items:g.keys.map(k=>byKey.get(k)).filter(Boolean)})).filter(g=>g.items.length);}

const menuSearchAliases={
 inicio:'dashboard resumen',vender:'pos punto de venta cobrar nueva venta',ventas:'historial ventas voucher',caja:'gaveta apertura abrir cerrar cierre arqueo cuadratura rendicion turno efectivo dispositivo computador celular qr activar habilitar autorizar caja terminal historial',terminal:'dispositivo computador celular qr activar habilitar autorizar caja terminal',puntosventa:'local mostrador caja',dte:'dte factura boleta nota credito guia despacho openfactura pdf',currency:'moneda unidad fomento conciliacion bancaria finanzas',recepciones:'compras recepcion mercaderia xml proveedor',inventario:'productos existencias stock sku',importar:'excel csv productos carga',apertura:'stock inicial',series:'serial equipo',trazabilidad:'hoja de vida historial producto',devoluciones:'reembolso devolver nota credito',garantias:'reparacion garantia legal fabricante',servicio:'reparacion taller',cotizaciones:'cotizacion presupuesto reserva',agenda:'seguimiento cotizacion vencimiento tareas comerciales',clientes:'credito cobranza fiado',organizacion:'empresa sucursal',correo:'smtp correo email remitente configuración',origen:'marca fabricante proveedor',aprobaciones:'descuento autorizacion',roles:'permisos acceso',usuarios:'cajero empleado',etiquetas:'codigo barras imprimir'
};
function normalizeMenuSearch(value){return String(value).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim();}
function filterMenuGroups(groups,query){
 const terms=normalizeMenuSearch(query).split(/\s+/).filter(Boolean);
 if(!terms.length)return groups;
 return groups.map(g=>({...g,items:g.items.filter(item=>{
   const haystack=normalizeMenuSearch([item.label,g.label,menuSearchAliases[item.key]||''].join(' '));
   return terms.every(term=>haystack.includes(term));
 })})).filter(g=>g.items.length);
}
function MenuSearch({value,onChange,onSelect,groups,dark=false}){
 const items=groups.flatMap(g=>g.items);
 return <div style={{position:'relative',margin:dark?'4px 0 10px':'0 0 16px',minWidth:0}}>
   <input type="search" aria-label="Buscar en el menú" placeholder="Buscar módulo…" value={value} onChange={e=>onChange(e.target.value)} onKeyDown={e=>{if(e.key==='Escape'){e.stopPropagation();onChange('');}else if(e.key==='Enter'&&value.trim()&&items.length===1){e.preventDefault();onSelect(items[0].key);}}} style={{width:'100%',minWidth:0,boxSizing:'border-box',fontSize:14,borderRadius:8,padding:'10px 12px',...(dark?{background:'#1b303d',border:'1px solid #55717e',color:'#fff',colorScheme:'dark'}:{})}}/>
   {value.trim()&&<small role="status" style={{display:'block',marginTop:5,color:dark?'#d1e0e6':undefined}}>{items.length?items.length+' resultado'+(items.length===1?'':'s'):'Sin resultados'}</small>}
 </div>;
}
function App() {
  const [token, setToken] = useState(() => sessionStorage.getItem('tito_token') || '');
  const [user, setUser] = useState(() => { try { return JSON.parse(sessionStorage.getItem('tito_user') || 'null'); } catch { return null; } });
  const [staffPermissions,setStaffPermissions] = useState({can_approve_discounts:false,can_sell_credit:false});
  const [page, setPage] = useState('inicio');
  const [managementTarget,setManagementTarget]=useState(null);
  useEffect(()=>{setManagementTarget(old=>old&&old.page!==page?null:old);},[page]);
  useEffect(()=>{setManagementTarget(null);},[token]);
  const [collapsedMenu,setCollapsedMenu]=useState({});
  const [sidebarCollapsed,setSidebarCollapsed]=useState(()=>{try{return localStorage.getItem('tito.sidebar.collapsed')==='1';}catch{return false;}});
  useEffect(()=>{try{localStorage.setItem('tito.sidebar.collapsed',sidebarCollapsed?'1':'0');}catch{}},[sidebarCollapsed]);
  const [menuQuery,setMenuQuery]=useState('');
  useEffect(()=>{setMenuQuery('');},[token]);
  const [dteSaleId,setDteSaleId]=useState(null);
  const [dteIssue,setDteIssue]=useState(false);
  useEffect(()=>{if(page!=='dte'){setDteSaleId(null);setDteIssue(false);}},[page]);
  const [traceUnitId,setTraceUnitId]=useState(null);
  const [creatingSaleClient,setCreatingSaleClient]=useState(false),[saleClientResult,setSaleClientResult]=useState(null);
  const [newSaleRequest,setNewSaleRequest] = useState(0);
  const terminalVersion=0;
  const [terminalStatus,setTerminalStatus]=useState(null);
  const [terminalChecking,setTerminalChecking]=useState(true);
  const [cashChecking,setCashChecking]=useState(true);
  const [cashStatus,setCashStatus]=useState(null);
  const [cashStatusError,setCashStatusError]=useState('');
  const [directCashClose,setDirectCashClose]=useState(false);
  const [cashSection,setCashSection]=useState('turns');
  function goCash(section='turns',close=false){setCashSection(section);setDirectCashClose(close);setPage('caja');}
  useEffect(()=>{if(page!=='caja')setDirectCashClose(false);},[page]);
  // Descartar enlaces de activación heredados; ya no autorizan ventas.
  useEffect(()=>{
    sessionStorage.removeItem('tito_pending_terminal_activation');
    if(/^#tito_activate=/.test(window.location.hash))window.history.replaceState(null,'',window.location.pathname+window.location.search);
  },[]);
  const [products, setProducts] = useState([]);
  const [sales, setSales] = useState([]);
  const [returnSaleId,setReturnSaleId]=useState(null);
  const [loaded, setLoaded] = useState(false);
  const [loading, setLoading] = useState(false);
  const [serverOk, setServerOk] = useState(false);
  const [approvalRequests,setApprovalRequests]=useState([]);
  const [approvalLoading,setApprovalLoading]=useState(false);
  const [approvalSection,setApprovalSection]=useState('discounts');
  const [notice, setNotice] = useState(null);
  const [loginBusy, setLoginBusy] = useState(false);
  const noticeTimer = useRef(null);

  function notify(message, type = 'info') {
    setNotice({ message, type });
    if (noticeTimer.current) clearTimeout(noticeTimer.current);
    noticeTimer.current = setTimeout(() => setNotice(null), 6500);
  }
  const [quoteResume,setQuoteResume]=useState(false);
  const endSession = () => { setQuoteResume(false); setTerminalStatus(null);setCashStatus(null);setToken(''); setUser(null); sessionStorage.removeItem('tito_token'); sessionStorage.removeItem('tito_user'); sessionStorage.removeItem('tito_pending_sale'); sessionStorage.removeItem('tito_last_sale'); sessionStorage.removeItem('tito_pending_remote_sale'); sessionStorage.removeItem('tito_remote_auto_attempted'); sessionStorage.removeItem('tito_remote_sale_queue_v2'); setProducts([]); setSales([]); setLoaded(false); setServerOk(false); setStaffPermissions({can_approve_discounts:false,can_sell_credit:false}); };
  async function request(path, options = {}) {
    try {
      // Antes de cada operación que podría generar una venta validamos el
      // terminal de nuevo en la API. Un local heredado nunca es autorización.
      if(mustVerifyTerminalBeforeMutation(path,options.method)){
        const status=await api('/account/terminal-status',{token});
        setTerminalStatus(status);
        if(!terminalVerified(status)){
          setCashStatus(null);goCash('turns');
          throw new ApiError('Verifica tu sucursal asignada antes de vender. Solicita ayuda al administrador.',403);
        }
        const cash=await api('/cash/current',{token});
        setCashStatus(cash);
        if(!cashSessionVerified(cash,status)){
          if(/^\/quotes\/[1-9]\d*\/convert$/.test(path))throw Object.assign(new ApiError('No tienes una caja abierta.',409),{code:'QUOTE_CASH_CLOSED'});
          goCash('turns');
          throw new ApiError('No hay gaveta abierta de esta sucursal. Abre tu turno de caja antes de vender o cobrar.',409);
        }
      }
      return await api(path,{...options,token});
    } catch (e) {
      // A drawer can close between preflight and the transactional server check.
      // Recheck only its state; never replay the commercial mutation here.
      if(/^\/quotes\/[1-9]\d*\/convert$/.test(path)&&e.status===409&&!e.code){
        try{const cash=await api('/cash/current',{token});setCashStatus(cash);if(cash?.session?.status!=='open')e.code='QUOTE_CASH_CLOSED';}catch{}
      }
      if (e instanceof ApiError && e.status === 401) { endSession(); }
      throw e;
    }
  }
  async function refreshIdentity(){
    if(!token)return;
    const data=await request('/me');
    if(sessionStorage.getItem('tito_token')===token){setUser(data.user);sessionStorage.setItem('tito_user',JSON.stringify(data.user));}
  }
  useEffect(()=>{
    if(!token)return;
    let alive=true;
    api('/me',{token}).then(data=>{if(alive&&sessionStorage.getItem('tito_token')===token){setUser(data.user);sessionStorage.setItem('tito_user',JSON.stringify(data.user));}}).catch(e=>{if(alive&&sessionStorage.getItem('tito_token')===token&&e.status===401)endSession();});
    return()=>{alive=false;};
  },[token]);
  async function refresh(show = false) {
    if (!token) return;
    if (show) setLoading(true);
    try {
      if(show)await refreshIdentity();
      const [p, s] = await Promise.all([request('/products'), user?.role==='admin'?request('/sales'):Promise.resolve({sales:[]})]);
      setProducts(p.products || []);
      setSales(s.sales || []);
      setLoaded(true); setServerOk(true);
    } catch (e) { setServerOk(false); notify(e.message, 'error'); }
    finally { setLoading(false); }
  }
  useEffect(() => { if (token&&!user?.custom_role) refresh(false); }, [token,user?.custom_role?.id]);
  // Se comprueba otra vez al entrar a Vender o Rendición para detectar
  // revocaciones, vencimientos y cambios de navegador sin mostrar Local 1.
  useEffect(()=>{
    if(!token||user?.custom_role){setTerminalStatus(null);setTerminalChecking(false);return;}
    // Mantener el panel de venta montado en segundo plano para no perder
    // colas de autorizaciones y reintentos cuando se navega a otras secciones.
    if(page!=='vender' && page!=='caja' && terminalVerified(terminalStatus))return;
    let alive=true;
    setTerminalChecking(true);
    api('/account/terminal-status',{token}).then(status=>{
      if(!alive)return;
      setTerminalStatus(status);setTerminalChecking(false);

    }).catch(()=>{if(alive){setTerminalStatus(null);setTerminalChecking(false);}});
    return ()=>{alive=false;};
  },[token,terminalVersion,page==='vender',page==='caja']);
  // Revalidar gaveta del cajero al entrar a Vender/Rendición, sin dar
  // por confirmado ningún fondo de efectivo antes de consultar al servidor.
  useEffect(()=>{
    if(!token||user?.custom_role||!terminalVerified(terminalStatus)){
      setCashStatus(null);setCashStatusError('');setCashChecking(false);return;
    }
    let alive=true;
    setCashChecking(true);setCashStatusError('');
    api('/cash/current',{token}).then(data=>{
      if(alive){setCashStatus(data);setCashChecking(false);}
    }).catch(e=>{
      if(alive){setCashStatus(null);setCashStatusError(e.message||'No se pudo comprobar la caja.');setCashChecking(false);}
    });
    return ()=>{alive=false;};
  },[token,terminalVersion,page==='vender',page==='caja',terminalStatus?.location?.warehouse_id]);

  useEffect(()=>{
    if(!token||user?.custom_role){setStaffPermissions({can_approve_discounts:false,can_sell_credit:false});return;}
    let alive=true;
    api('/account/staff-permissions',{token}).then(data=>{
      if(alive)setStaffPermissions({can_approve_discounts:data.can_approve_discounts===true,can_sell_credit:data.can_sell_credit===true,can_return_without_approval:data.can_return_without_approval===true,can_approve_returns:data.can_approve_returns===true,can_approve_cancellations:data.can_approve_cancellations===true,can_cancel_without_approval:data.can_cancel_without_approval===true});
    }).catch(()=>{if(alive)setStaffPermissions({can_approve_discounts:false,can_sell_credit:false});});
    return ()=>{alive=false;};
  },[token,page]);
  async function refreshApprovals(){
    if(!token||(user?.role!=='admin'&&!staffPermissions.can_approve_discounts))return;
    setApprovalLoading(true);
    try{
      const data=await api('/sales/discount-requests',{token});
      setApprovalRequests(data.requests||[]);
    }catch(error){if(error.status!==404)notify('No se pudo revisar la bandeja de descuentos: '+error.message,'error');}
    finally{setApprovalLoading(false);}
  }
  useEffect(()=>{
    if(!token||(user?.role!=='admin'&&!staffPermissions.can_approve_discounts)){setApprovalRequests([]);return;}
    let active=true,started=false;let known=new Set();
    async function poll(){
      try{
        const data=await api('/sales/discount-requests',{token});
        if(!active)return;
        const rows=data.requests||[];
        setApprovalRequests(rows);
        const current=new Set(rows.filter(r=>r.status==='pending').map(r=>Number(r.id)));
        if(started){
          const incoming=[...current].filter(id=>!known.has(id));
          if(incoming.length){
            notify('Hay '+incoming.length+' nueva(s) solicitud(es) de venta con descuento. Revisa Más → Autorizaciones.','info');
            // Los avisos del sistema son enviados por OneSignal; no duplicar la notificación local.
          }
        }
        known=current;started=true;
      }catch(e){/* La bandeja podría no estar instalada todavía: no bloquear el POS. */}
    }
    poll();
    const timer=setInterval(poll,12000);
    return ()=>{active=false;clearInterval(timer);};
  },[token,user?.role,staffPermissions.can_approve_discounts]);


  async function onLogin(e) {
    e.preventDefault();
    const form = new FormData(e.currentTarget);
    setLoginBusy(true);
    try {
      const data = await api('/auth/login', { method: 'POST', body: { email: String(form.get('email')).trim(), password: String(form.get('password')) } });
      sessionStorage.setItem('tito_token', data.token);
      sessionStorage.setItem('tito_user', JSON.stringify(data.user));
      setToken(data.token); setUser(data.user); setPage('inicio'); setServerOk(true);
    } catch (e) { notify(e.message, 'error'); }
    finally { setLoginBusy(false); }
  }
  async function logout() {
    // onesignal:managed v1: al cerrar sesión, desasociar el dispositivo
    // para no seguir avisando en un teléfono compartido.
    if(user?.role==='admin'&&window.titoOneSignalReady){
      try{
        const os=await Promise.race([
          window.titoOneSignalReady,
          new Promise((_,reject)=>setTimeout(()=>reject(new Error('timeout')),1500))
        ]);
        const subId=os.User.PushSubscription.id;
        if(subId){
          try{await request('/account/push-subscriptions/unregister',{method:'POST',body:{subscription_id:subId}});}
          catch{/* Se desactiva localmente de todos modos. */}
        }
        try{await os.User.PushSubscription.optOut();}catch{/* cierre de sesión prevalece */}
      }catch{/* permiso o SDK no disponible; no bloquear salida */}
    }
    try { await request('/auth/logout', { method: 'POST', body: {} }); } catch { /* cierre local siempre */ }
    endSession();
  }
  const isAdmin = user?.role === 'admin';
  const terminalCanSell=terminalVerified(terminalStatus);
  const cashCanSell=cashSessionVerified(cashStatus,terminalStatus);
  const salesScreenReady=terminalCanSell&&cashCanSell&&!terminalChecking&&!cashChecking;
  const {handledElsewhere,loginInNewTab}=useApprovalPushNavigation({token,user,onOpen:()=>{setApprovalSection('discounts');setPage('aprobaciones');void refreshApprovals();}});
  // Un enlace push abre la bandeja solo después de autenticar al administrador.
  useEffect(()=>{
    if(!token||user?.role!=='admin')return;
    const url=new URL(window.location.href);
    const requested=url.searchParams.get('approval_request');
    if(requested&&/^[1-9][0-9]*$/.test(requested)){
      setApprovalSection('discounts');setPage('aprobaciones');
      url.searchParams.delete('approval_request');
      window.history.replaceState(null,'',url.pathname+url.search+url.hash);
    }
  },[token,user?.role]);
  const pendingApprovals=approvalRequests.filter(r=>r.status==='pending').length;
  const canApproveDiscounts=isAdmin||staffPermissions.can_approve_discounts;
  const canSellCredit=isAdmin||staffPermissions.can_sell_credit;
  const visibleMenu = isAdmin ? menu : menu.filter(m => !['ventas','agenda','importar','usuarios','recepciones','bodegas','servicio','garantias','clientes','organizacion','correo','roles','puntosventa','origen','series','trazabilidad','etiquetas','apertura','preparacion','incidencias','dte','currency'].includes(m.key) && (m.key!=='aprobaciones'||canApproveDiscounts));
  const searching=Boolean(menuQuery.trim());
  const visibleGroups=filterMenuGroups(groupVisibleMenu(visibleMenu),menuQuery);
  const moreGroups=searching?visibleGroups:groupVisibleMenu(visibleMenu.filter(m=>!mobilePrimaryKeys.includes(m.key)));
  function selectMenuModule(key){if(key==='cotizaciones'&&!quoteResume&&page!=='cotizaciones')setManagementTarget(null);if(key==='trazabilidad')setTraceUnitId(null);if(key==='caja')goCash('turns');else setPage(key);setMenuQuery('');}
  const critical = products.filter(p => Number(p.stock_qty) <= 5);
  const stockValue = products.filter(p=>!p.uf_sale_blocked).reduce((total,p) => total + Number(p.stock_qty) * Number(p.price_clp), 0);
  const dateCL = d => d.toLocaleDateString('sv-SE', {timeZone:'America/Santiago'});
  const today = dateCL(new Date());
  const salesToday = sales.filter(s => {
    const utc = String(s.created_at).trim().replace(' ', 'T')+'Z';
    const date = new Date(utc);
    return Number.isFinite(date.valueOf()) && dateCL(date) === today;
  });
  if(token&&user?.custom_role)return <RestrictedWorkspace user={user} request={request} onLogout={logout}/>;
  return <>
    {!token ? <div className="auth-layout"><section className="auth-card">
      <div className="mark">T</div><div className="eyebrow">TITO LABS · SISTEMA COMERCIAL</div>
      <h1>Tito <span>POS</span></h1><p className="muted">Inventario, importación de productos y ventas desde un solo lugar.</p>
      {handledElsewhere?<div className="formstack" role="status"><p><strong>La solicitud se abrió en tu otra sesión de administrador.</strong></p><p>Vuelve a la ventana de Tito POS que ya tenías abierta. En Android puede ser necesario cambiar manualmente de pestaña o volver a la aplicación instalada.</p><button className="primary wide" type="button" onClick={loginInNewTab}>Iniciar sesión aquí de todos modos</button></div>:<form onSubmit={onLogin} className="formstack">
        <label>Correo electrónico<input name="email" type="email" autoComplete="username" required placeholder="correo@negocio.cl" /></label>
        <PasswordField label="Contraseña" name="password" autoComplete="current-password" required placeholder="Tu contraseña" />
        <button className="primary wide" disabled={loginBusy}>{loginBusy ? 'Ingresando…' : 'Entrar al sistema'} <span>→</span></button>
      </form>}<div className="auth-foot">Conectado a tu propia API PHP + MySQL</div>
    </section></div> : <div className={sidebarCollapsed?"app-shell sidebar-collapsed":"app-shell"}>
      <aside className="sidebar">
        <div className="brand"><span className="brand-box">T</span><span className="sidebar-brand-label">Tito <strong>POS</strong><small>Panel comercial</small></span><button type="button" className="sidebar-toggle" aria-expanded={!sidebarCollapsed} aria-label={sidebarCollapsed?"Expandir menú":"Contraer menú"} title={sidebarCollapsed?"Expandir menú":"Contraer menú"} onClick={()=>{setMenuQuery("");setSidebarCollapsed(v=>!v);}}>{sidebarCollapsed?"»":"«"}</button></div>
        <div className="sidebar-tag">ESPACIO DE TRABAJO</div>
        {!sidebarCollapsed&&<MenuSearch dark value={menuQuery} onChange={setMenuQuery} onSelect={selectMenuModule} groups={visibleGroups}/>}
        <nav aria-label="Menú principal" className="grouped-navigation">{visibleGroups.map(g=>{
          const activeGroup=g.items.some(m=>m.key===(page==='terminal'?'caja':page))||(page==='auditoria'&&g.key==='inventory');
          const open=sidebarCollapsed||searching||activeGroup||!collapsedMenu[g.key];
          return <section key={g.key} aria-label={g.label} style={{display:'grid',gap:3}}>
            {!sidebarCollapsed&&g.key!=='home'&&<button type="button" aria-expanded={open} disabled={searching||activeGroup} onClick={()=>setCollapsedMenu(old=>({...old,[g.key]:!old[g.key]}))} style={{display:'flex',alignItems:'center',justifyContent:'space-between',gap:6,textAlign:'left',background:activeGroup?'#23464d':'#263e4d',border:'1px solid '+(activeGroup?'#39645f':'#385262'),borderRadius:7,color:activeGroup?'#b4f5df':'#f1f6fa',fontSize:12,fontWeight:800,letterSpacing:'.025em',lineHeight:1.35,padding:'9px 10px',margin:'10px 0 4px',textTransform:'uppercase',opacity:1}}>{g.label}<span aria-hidden="true" style={{fontSize:16,lineHeight:1,flexShrink:0}}>{open?'▾':'▸'}</span></button>}
            {open&&g.items.map(item=><button key={item.key} title={sidebarCollapsed?item.label:undefined} aria-label={item.label+(item.key==='aprobaciones'&&pendingApprovals>0?` (${pendingApprovals} pendientes)`:"")} aria-current={(page==='terminal'?'caja':page)===item.key?'page':undefined} className={'navitem '+((page==='terminal'?'caja':page)===item.key?'selected':'')} style={{width:'100%',padding:'9px 12px',gap:10}} onClick={()=>selectMenuModule(item.key)}><span aria-hidden="true">{item.ico}</span><span className="sidebar-item-label">{item.label}</span>{item.key==='aprobaciones'&&pendingApprovals>0&&<span className="approval-count">{pendingApprovals}</span>}</button>)}
          </section>;
        })}</nav>
        <div className="sidebar-bottom"><div className="shop-card"><span className="shop-dot"/ ><div><strong>{user?.business_name || 'Mi negocio'}</strong><small>{userDisplayName(user)}</small></div></div><button className="small-link sidebar-logout" title="Cerrar sesión" aria-label="Cerrar sesión" onClick={logout}><span className="sidebar-item-label">Cerrar sesión </span>↗</button></div>
      </aside>
      <div className="content-shell"><header className="topbar session-topbar"><div><div className="topbar-kicker">TITO POS / {menu.find(m=>m.key===(page==='terminal'?'caja':page))?.label.toUpperCase()||'MÁS'}</div><strong>{user?.business_name || 'Mi negocio'}</strong></div><div className="top-right"><SessionIdentity user={user}/>{isAdmin&&<CreditAlertsIndicator key={user?.business_id} request={request} onOpen={()=>{setCreatingSaleClient(false);setManagementTarget({page:'clientes',alerts:true});setPage('clientes');}}/>}{canApproveDiscounts&&pendingApprovals>0&&<button className="approval-top-action" type="button" onClick={()=>{setApprovalSection('discounts');setPage('aprobaciones');}}>🔔 {pendingApprovals} pendiente{pendingApprovals!==1?'s':''}</button>}<span className="connection"><i className={serverOk?'':'off'}/> {serverOk?'API conectada':'API por comprobar'}</span><button className="ghost mini" onClick={()=>refresh(true)} disabled={loading}>{loading?'Actualizando…':'↻ Actualizar'}</button></div></header>
      <main className="main-content">
        {page==='inicio' && isAdmin && <ManagementDashboard request={request} onNavigate={(p,id)=>{setManagementTarget(p==='clientes'&&id==='alerts'?{page:p,alerts:true}:Number.isSafeInteger(id)&&id>0?{page:p,id}:null);if(p==='dte'){setDteSaleId(Number.isSafeInteger(id)&&id>0?id:null);setDteIssue(true);}if(p==='trazabilidad')setTraceUnitId(null);if(p==='caja')goCash('turns');else setPage(p);}} onNewSale={()=>{setNewSaleRequest(n=>n+1);setPage('vender');}}/>}
        {page==='inicio' && !isAdmin && <><div className="section-intro"><div><p className="eyebrow">RESUMEN GENERAL</p><h2>Tu negocio, en orden.</h2><p className="muted">Productos y movimientos registrados en Tito POS.</p></div><button className="primary" onClick={()=>{setNewSaleRequest(n=>n+1);setPage('vender');}}>+ Nueva venta</button></div>
          <div className="stats-grid"><Stat label="Productos listados" value={products.length} detail="API entrega máximo 1000" ico="▤"/><Stat label="Stock bajo (≤5)" value={critical.length} detail="Productos para revisar" ico="!" warning={critical.length>0}/><Stat label="Valor de inventario" value={pesos(stockValue)} detail="Estimado a precio de venta CLP; excluye UF pendientes" ico="$"/></div>
          {isAdmin&&<FinancialSummary request={request} notify={notify}/>}
          <section className="panel"><div className="panel-heading"><div><h3>Atención al inventario</h3><p>Productos con cinco unidades o menos</p></div><button className="text-button" onClick={()=>setPage('inventario')}>Ver inventario →</button></div>{!loaded ? <Empty text="Cargando productos…"/> : critical.length===0 ? <Empty text="No se detecta stock bajo en el listado actual."/> : <div className="table-wrap"><table><thead><tr><th>Producto</th><th>Código</th><th>Stock</th></tr></thead><tbody>{critical.slice(0,8).map(p=><tr key={p.id}><td><strong>{p.name}</strong></td><td className="mono">{p.sku||p.barcode}</td><td><span className="pill amber">{qtyFormat(p.stock_qty)} {p.sale_unit}</span></td></tr>)}</tbody></table></div>}</section>
        </>}
        {page==='inventario' && <Inventory products={products} onChange={()=>refresh(false)} request={request} notify={notify} canManage={isAdmin} onOpenHistory={()=>setPage('auditoria')} />}
        {page==='auditoria' && isAdmin && <InventoryHistory request={request} notify={notify} products={products} onBack={()=>setPage('inventario')} />}
        {page==='dte' && isAdmin && <DtePanel request={request} notify={notify} onNavigate={setPage} initialSale={dteSaleId} initialIssue={dteIssue}/>}
        {page==='incidencias' && isAdmin && <IncidentsPanel request={request}/>}
         {page==='currency' && isAdmin && <CurrencyPanel request={request}/>}
        {page==='preparacion' && isAdmin && <PilotSetupPanel request={request} onNavigate={p=>{if(p==='trazabilidad')setTraceUnitId(null);setPage(p);}}/>}
        {page==='apertura' && isAdmin && <SerialOpeningPanel request={request} notify={notify} onChange={()=>refresh(false)}/>}
        {page==='etiquetas' && isAdmin && <LabelsPanel request={request}/>}
        {page==='importar' && <><ImportPanel request={request} refresh={()=>refresh(false)} notify={notify} />{isAdmin&&<details className="panel pad"><summary>Consultar borradores de precios (opcional, no modifica inventario)</summary><ProductPriceDraftEntry request={request} mode="file"/></details>}</>}
        {page==='recepciones' && isAdmin && <ReceiptsPanel products={products} request={request} onChange={()=>refresh(false)} notify={notify} />}
        {page==='bodegas' && isAdmin && <WarehousesPanel request={request} notify={notify} onChange={()=>refresh(false)} />}
        {page==='caja'&&<><div className="section-intro"><div><p className="eyebrow">OPERACIÓN DE VENTAS</p><h2>Gestión de cajas</h2><p className="muted">Administra cajas, gavetas, turnos y rendiciones por sucursal.</p></div><button type="button" className="ghost" onClick={()=>setPage('vender')}>Ir a vender</button></div><SectionNav label="Secciones de gestión de cajas">{[...(isAdmin?[{key:'drawers',label:'Cajas y gavetas'}]:[]),{key:'turns',label:'Turnos activos'},{key:'history',label:'Historial'}].map(tab=><SectionNavItem key={tab.key} active={cashSection===tab.key} onClick={()=>goCash(tab.key)}>{tab.label}</SectionNavItem>)}</SectionNav></>}
        {(page==='vender'||(page==='caja'&&cashSection==='turns'))&&(!terminalCanSell||terminalChecking)&&<section className="panel pad" role="status">
          <p className="eyebrow">SUCURSAL DE VENTA</p>
          <h2>{terminalChecking?'Verificando tu sucursal…':'No se pudo confirmar tu sucursal'}</h2>
          <p className="muted">{terminalStatus?.location_error||'La sucursal se verifica con tu cuenta. No necesitas registrar este equipo.'}</p>
          {isAdmin&&<button type="button" className="primary" onClick={()=>goCash('drawers')}>Gestionar cajas y responsables</button>}
          <p className="helper">Solicita al administrador que asigne tu sucursal y gaveta si aún no tienes una.</p>
        </section>}
        {page==='caja'&&<CashSessionsPanel request={request} notify={notify} isAdmin={isAdmin} userId={Number(user?.id)} initialClose={directCashClose} onCashStatusChanged={setCashStatus} section={cashSection} onSectionChange={section=>goCash(section==='devices'?'drawers':section)} terminalReady={terminalCanSell&&!terminalChecking} terminalWarehouseId={terminalStatus?.location?.warehouse_id??null} />}
        {page==='vender'&&terminalCanSell&&!terminalChecking&&!salesScreenReady&&<section className="panel pad" role="status">
          <p className="eyebrow">TURNO DE CAJA</p>
          <h2>{cashChecking&&!cashStatusError?'Comprobando tu gaveta…':'Abre tu gaveta antes de vender'}</h2>
          <p className="muted">{cashStatusError?'No fue posible validar la caja: '+cashStatusError:
            cashStatus?.session?.status==='open'?'Tu turno pertenece a otra sucursal. Cierra o regulariza la gaveta antes de operar desde este terminal.':
            'Cada cajero necesita su propio turno y fondo inicial. Puedes operar desde cualquier equipo después de iniciar sesión.'}</p>
          {!cashChecking&&cashStatus&&!cashStatus.drawers?.length&&cashStatus.session?.status!=='open'&&<p className="warning-box">No tienes una gaveta asignada a tu usuario en esta sucursal. {isAdmin?'Puedes crearla o asignártela desde Gestión de cajas.':'Solicita al administrador que te asigne una gaveta.'}</p>}
          <div className="inline-actions" style={{flexWrap:'wrap'}}><button type="button" className="primary" onClick={()=>goCash('turns')}>Abrir caja</button>{isAdmin&&<button type="button" className="ghost" onClick={()=>goCash('drawers')}>Crear o asignar gaveta</button>}</div>
          <p className="helper">No se enviarán ventas ni abonos hasta confirmar una sesión abierta de esta sucursal.</p>
        </section>}
        <div style={{display:page==='vender'&&salesScreenReady?'contents':'none'}}>{terminalCanSell&&cashCanSell&&<SellPanel documentScope={String(user?.business_id)+':'+String(user?.id)} key={'terminal-'+terminalVersion+'-'+terminalStatus.location.warehouse_id+'-'+cashStatus.session.id} products={products} request={request} refresh={()=>refresh(false)} notify={notify} canDiscount={isAdmin} canApproveDiscount={canApproveDiscounts} canRegisterCredit={canSellCredit} canIssueSaleDocs={isAdmin||user?.role==='cashier'&&!user?.custom_role} isAdmin={isAdmin} terminalStatus={terminalStatus} cashStatus={cashStatus} onCashChanged={async()=>{try{setCashStatus(await api('/cash/current',{token}));}catch{setCashStatus(null);}}} onOpenCash={close=>goCash('turns',close===true)} onShowSales={isAdmin?()=>setPage('ventas'):undefined} onOpenDte={id=>{setDteSaleId(id);setDteIssue(true);setPage('dte');}} businessName={user?.business_name||'Tito POS'} active={page==='vender'} reviewVisible={salesScreenReady} newSaleRequest={newSaleRequest} onCreateClient={isAdmin?()=>{setCreatingSaleClient(true);setPage('clientes');}:undefined} createdClient={saleClientResult} onClientConsumed={()=>setSaleClientResult(null)} />}</div>
        {page==='organizacion' && isAdmin && <OrganizationPanel request={request} notify={notify} />}
        {page==='correo' && isAdmin && <CompanyMailPanel key={user?.business_id} request={request} notify={notify} />}
        {page==='puntosventa' && isAdmin && <SalesPointsPanel request={request}/>}
        {page==='origen' && isAdmin && <OriginCatalogPanel request={request}/>}
        {page==='trazabilidad' && isAdmin && <TraceabilityPanel request={request} initialUnitId={traceUnitId} onBack={traceUnitId?()=>{setTraceUnitId(null);setPage('series');}:undefined}/>}
        {page==='series' && isAdmin && <SerialsPanel request={request} onChange={refresh} onOpenTrace={id=>{setTraceUnitId(id);setPage('trazabilidad');}}/>}
        {page==='usuarios' && isAdmin && <UsersPanel onIdentityChanged={refreshIdentity} request={request} notify={notify} ownId={Number(user?.id)} />}
        {page==='roles' && isAdmin && <RolesPanel request={request} />}
        {page==='cuenta' && <AccountPanel user={user} request={request} notify={notify} onPasswordChanged={()=>{endSession();setPage('inicio');notify('Contraseña actualizada. Inicia sesión nuevamente.','success');}} />}
        {page==='ventas' && isAdmin && <SalesPanel sales={sales} onRefresh={()=>refresh(true)} request={request} notify={notify} canVoid={isAdmin} canRequestReturns={isAdmin||user?.role==='cashier'} canVoidDirect={isAdmin||staffPermissions.can_cancel_without_approval===true} onIssueDte={id=>{setDteSaleId(id);setDteIssue(true);setPage('dte');}} onOpenDte={id=>{setDteSaleId(id);setDteIssue(false);setPage('dte');}} onStartReturn={id=>{setReturnSaleId(id);setPage('devoluciones');}} businessName={user?.business_name||'Tito POS'} />}
        {page==='garantias' && isAdmin && <WarrantiesPanel request={request} notify={notify}/>}
        {page==='servicio' && isAdmin && <ServiceCasesPanel request={request} notify={notify} initialCase={managementTarget?.page==='servicio'?managementTarget.id:null}/>}
        {page==='devoluciones' && <ReturnsPanel isAdmin={isAdmin} actorId={Number(user?.id)} permissions={staffPermissions} documentScope={String(user?.business_id)+':'+String(user?.id)} sales={sales} request={request} notify={notify} initialSaleId={returnSaleId} onOpenDte={id=>{setDteSaleId(id);setPage('dte');}} onChange={()=>refresh(false)} />}
        {page==='clientes' && isAdmin && <ClientsPanel initialAlerts={managementTarget?.page==='clientes'&&managementTarget.alerts?managementTarget:null} initialCollection={managementTarget?.page==='clientes'?managementTarget.id:null} request={request} notify={notify} onChange={()=>refresh(false)} createForSale={creatingSaleClient} onSaleClientDone={c=>{setCreatingSaleClient(false);if(c)setSaleClientResult(c);setPage('vender');}} />}
        {page==='agenda'&&isAdmin&&<QuoteFollowupsPanel key={user?.business_id} request={request} notify={notify} backLabel="Volver a cotizaciones" onBack={()=>{if(!quoteResume)setManagementTarget(null);setPage('cotizaciones');}} onQuote={id=>{if(quoteResume){notify('Retoma primero la conversión pendiente de tu cotización.','error');setPage('cotizaciones');return;}setManagementTarget({page:'cotizaciones',id,fromAgenda:true});setPage('cotizaciones');}}/>}
        {page==='caja'&&quoteResume&&<section className="panel pad formstack"><p>La conversión de tu cotización está pendiente. Abre la caja y retoma la operación.</p><button type="button" className="primary" onClick={()=>setPage('cotizaciones')}>Retomar cotización</button></section>}
        {(isAdmin||(user?.role==='cashier'&&!user?.custom_role))&&<div hidden={page!=='cotizaciones'}>{(page==='cotizaciones'||quoteResume)&&<QuotesPanel operationScope={String(user?.business_id)+':'+String(user?.id)} initialQuote={managementTarget?.page==='cotizaciones'?managementTarget.id:null} onBackToAgenda={isAdmin&&managementTarget?.fromAgenda?()=>{setManagementTarget(null);setQuoteResume(false);setPage('agenda');}:undefined} onOpenAgenda={isAdmin?()=>setPage('agenda'):undefined} products={products} request={request} notify={notify} onSale={()=>{setQuoteResume(false);return refresh(true);}} businessName={user?.business_name||'Tito POS'} staffMode={!isAdmin} onOpenCash={()=>{setQuoteResume(true);goCash('turns');}}/>}</div>}
        {page==='aprobaciones' && (isAdmin||canApproveDiscounts) && <section className="approvals-module">
          <div className="section-intro"><div><p className="eyebrow">SUPERVISIÓN</p><h2>Autorizaciones</h2><p className="muted">{isAdmin?'Solicitudes de descuento y crédito, y su historial.':'Solicitudes de descuento y su historial.'}</p></div></div>
          <SectionNav label="Secciones de autorizaciones">
            {canApproveDiscounts&&<SectionNavItem active={!isAdmin||approvalSection==='discounts'} onClick={()=>setApprovalSection('discounts')}>Descuentos</SectionNavItem>}
            {isAdmin&&<SectionNavItem active={approvalSection==='credit'} onClick={()=>setApprovalSection('credit')}>Crédito</SectionNavItem>}
          </SectionNav>
          {canApproveDiscounts&&<div hidden={isAdmin&&approvalSection==='credit'}><RemoteApprovalsPanel requests={approvalRequests} request={request} notify={notify} onRefresh={refreshApprovals} loading={approvalLoading} canManagePush={isAdmin}/></div>}
          {isAdmin&&<div hidden={approvalSection!=='credit'}><CreditApprovalsPanel request={request} notify={notify}/></div>}
        </section>}
        {page==='mas' && <div className="more-page"><div className="section-intro"><div><p className="eyebrow">OPERACIONES</p><h2>Más herramientas</h2><p className="muted">Encuentra las funciones agrupadas por proceso.</p></div></div><MenuSearch value={menuQuery} onChange={setMenuQuery} onSelect={selectMenuModule} groups={moreGroups}/>{moreGroups.map(g=><section key={g.key} style={{marginBottom:24}}><h3 style={{marginBottom:10}}>{g.label}</h3><div className="more-menu">{g.items.map(m=><button type="button" key={m.key} className="panel pad more-option" onClick={()=>selectMenuModule(m.key)}><span>{m.ico}</span><strong>{m.label}{m.key==='aprobaciones'&&pendingApprovals>0?' ('+pendingApprovals+')':''}</strong><span>→</span></button>)}</div></section>)}</div>}
      </main></div>
      <nav className="bottom-nav">{visibleMenu.filter(m=>mobilePrimaryKeys.includes(m.key)).map(item=><button key={item.key} className={page===item.key?'active':''} onClick={()=>setPage(item.key)}><span>{item.ico}</span>{item.label}</button>)}<button className={page==='mas'||!mobilePrimaryKeys.includes(page)?'active':''} onClick={()=>setPage('mas')}><span>⋯</span>Más</button></nav>
    </div>}
    {notice && <div role="status" className={'toast '+notice.type}>{notice.message}<button onClick={()=>setNotice(null)} aria-label="Cerrar">×</button></div>}
  </>;
}
function Stat({ label, value, detail, ico, warning }) { return <div className="stat-card"><div className="stat-head"><span>{label}</span><span className={'stat-icon '+(warning?'warn':'')}>{ico}</span></div><strong>{value}</strong><small>{detail}</small></div>; }
function Empty({text}) { return <div className="empty">{text}</div>; }
function Inventory({products,request,onChange,notify,canManage,onOpenHistory}) {
  const [lifeProduct,setLifeProduct]=useState(null);
  const [commercialSettings,setCommercialSettings]=useState(null),[commercialSettingsError,setCommercialSettingsError]=useState('');
  useEffect(()=>{if(!canManage)return;let active=true;request('/currency/settings').then(r=>{if(active)setCommercialSettings({...r.settings,commercial_enabled:r.catalog_commercial_enabled===true});}).catch(e=>{if(active)setCommercialSettingsError(e.message);});return()=>{active=false;};},[request,canManage]);
  const [query,setQuery]=useState(''); const [showNew,setShowNew]=useState(false); const [adjust,setAdjust]=useState(null); const [edit,setEdit]=useState(null); const [saving,setSaving]=useState(false);
  const [stockView,setStockView]=useState('all'); const [stockOrder,setStockOrder]=useState('name'); const [inventoryPage,setInventoryPage]=useState(1);
  const [localById,setLocalById]=useState(null);
  const [locationById,setLocationById]=useState({});
  const [locations,setLocations]=useState([]);
  const [stockLocation,setStockLocation]=useState('total');
  const [locationLoaded,setLocationLoaded]=useState(false);
  const [stockDetailLoaded,setStockDetailLoaded]=useState(false);
  const [adjustCode,setAdjustCode]=useState('local');
  const [pendingAdjustment,setPendingAdjustment]=useState(()=>{try{return JSON.parse(sessionStorage.getItem('tito_pending_adjust')||'null');}catch{return null;}});
  useEffect(()=>{
    let active=true;
    setLocationLoaded(false);setStockDetailLoaded(false);
    // El stock y el catálogo de ubicaciones se cargan por separado:
    // una ruta nueva pendiente de publicar no debe romper los ajustes
    // históricos de inventario del administrador.
    request('/warehouses/stock').then(d=>{if(active){
      setLocalById(Object.fromEntries((d.stocks||[]).map(p=>[Number(p.product_id),Number(p.local_qty)])));
      setLocationById(Object.fromEntries((d.stocks||[]).map(p=>[Number(p.product_id),{
        local:Number(p.local_qty),bodega:Number(p.bodega_qty),locations:p.locations||{}
      }])));
      setStockDetailLoaded(true);
    }}).catch(e=>{if(active){
      setLocalById(null);setLocationById({});setStockDetailLoaded(false);
      notify('No se pudo cargar el stock detallado: '+e.message,'error');
    }});
    request('/warehouses/locations').then(w=>{if(active){
      setLocations(w.locations||[]);
      setLocationLoaded(true);
    }}).catch(e=>{if(active){
      setLocations([]);setStockLocation('total');setLocationLoaded(false);
      notify('Filtro por local/bodega pendiente de habilitar en API: '+e.message,'error');
    }});
    return ()=>{active=false;};
  },[products]);
  const stockFor=(p)=>stockLocation==='total'?Number(p.stock_qty):
    !stockDetailLoaded?NaN:Number(locationById[Number(p.id)]?.locations?.[stockLocation]??0);
  const stocksReady=stockLocation==='total'||(locationLoaded&&stockDetailLoaded);
  const chosenLocation=locations.find(w=>String(w.id)===stockLocation);
  const visible=useMemo(()=>(stocksReady?products:[])
    .filter(p=>[p.name,p.sku,p.barcode].some(v=>String(v??'').toLocaleLowerCase('es-CL').includes(query.trim().toLocaleLowerCase('es-CL'))))
    .filter(p=>stockView==='all'||(stockView==='none'?stockFor(p)<=0:stockView==='positive'?stockFor(p)>0:stockFor(p)>0&&stockFor(p)<=5))
    .sort((a,b)=>stockOrder==='stock_desc'?stockFor(b)-stockFor(a)||a.name.localeCompare(b.name,'es'):stockOrder==='stock_asc'?stockFor(a)-stockFor(b)||a.name.localeCompare(b.name,'es'):a.name.localeCompare(b.name,'es')),
    [products,query,stockView,stockOrder,stockLocation,locationById,stocksReady]);
  const inventoryPageData=pageSlice(visible,inventoryPage,30);
  const zeroStockCount=products.filter(p=>stockFor(p)<=0).length;
  useEffect(()=>setInventoryPage(1),[query,stockView,stockOrder,stockLocation]);
  async function add(e) {
    e.preventDefault(); const f=new FormData(e.currentTarget); setSaving(true);
    try { await request('/products',{method:'POST',body:{name:String(f.get('name')).trim(),sku:String(f.get('sku')).trim()||null,barcode:String(f.get('barcode')).trim()||null,generate_missing_sku:f.get('auto_sku')==='on',...commercialPayload(f),stock_qty:Number(f.get('stock')),sale_unit:String(f.get('unit'))}}); notify('Producto creado correctamente.','success');setShowNew(false);onChange(); }
    catch(err){notify(err.message,'error');} finally{setSaving(false);}
  }
  async function editProduct(e) {
    e.preventDefault();
    if(!edit)return;
    const f=new FormData(e.currentTarget);
    const body={
      name:String(f.get('name')||'').trim(),
      sku:String(f.get('sku')||'').trim()||null,
      barcode:String(f.get('barcode')||'').trim()||null,
      ...commercialPayload(f),
      generate_missing_sku:f.get('auto_sku')==='on'
    };
    if(!body.sku&&!body.barcode&&!body.generate_missing_sku){notify('Debes ingresar un SKU o código de barras.','error');return;}
    setSaving(true);
    try{
      await request('/products/'+edit.id+'/update',{method:'POST',body});
      notify('Producto actualizado; cambio registrado en auditoría.','success');
      setEdit(null);onChange();
    }catch(error){notify(error.message,'error');}
    finally{setSaving(false);}
  }
  async function sendStockAdjustment(body){
    setSaving(true);
    try{
      try{
        await request('/stock/adjust-by-location',{method:'POST',body});
      }catch(err){
        // Compatibilidad temporal con API anterior: solo ajustes del Local.
        if(err.status===404&&body.warehouse_code==='local'){
          await request('/stock/adjust',{method:'POST',body:{product_id:body.product_id,delta_qty:body.delta_qty,reason:body.reason}});
        }else throw err;
      }
      sessionStorage.removeItem('tito_pending_adjust');setPendingAdjustment(null);setAdjust(null);
      notify('Stock de '+(body.warehouse_code==='local'?'Local de venta':'Bodega de respaldo')+' actualizado. Ajuste registrado.','success');
      await onChange();
    }catch(err){
      if(err.status===404&&body.warehouse_code==='bodega'){
        sessionStorage.removeItem('tito_pending_adjust');setPendingAdjustment(null);
        notify('El ajuste directo de bodega todavía necesita instalarse en la API de cPanel.','error');
      }else if(!err.status||err.status>=500||err.status===408||err.status===429){
        notify('No se pudo confirmar el resultado. NO crees otro ajuste: revisa Historial y, si corresponde, reintenta el mismo registro.','error');
        await onChange();
      }else{
        sessionStorage.removeItem('tito_pending_adjust');setPendingAdjustment(null);
        notify('Ajuste rechazado: '+err.message,'error');
      }
    }finally{setSaving(false);}
  }
  function adjustStock(e){
    e.preventDefault();
    if(pendingAdjustment||saving)return;
    const f=new FormData(e.currentTarget);
    const delta=Number(f.get('delta'));
    if(!Number.isFinite(delta)||delta===0){notify('La variación debe ser distinta de cero.','error');return;}
    const available=locationById[Number(adjust.id)]?.[adjustCode];
    if(delta<0&&available!==undefined&&Math.abs(delta)>available+0.000001){
      notify('No puedes descontar '+qtyFormat(Math.abs(delta))+' porque en '+(adjustCode==='local'?'Local de venta':'Bodega de respaldo')+' hay '+qtyFormat(available)+'.','error');
      return;
    }
    const body={request_id:newId(),product_id:Number(adjust.id),warehouse_code:adjustCode,delta_qty:delta,reason:String(f.get('reason')).trim()};
    sessionStorage.setItem('tito_pending_adjust',JSON.stringify(body));setPendingAdjustment(body);sendStockAdjustment(body);
  }
  if(lifeProduct&&canManage)return <ProductLife key={lifeProduct.id} product={lifeProduct} request={request} onBack={()=>setLifeProduct(null)}/>;
  return <><div className="section-intro"><div><p className="eyebrow">GESTIÓN DE PRODUCTOS</p><h2>Inventario</h2><p className="muted">Busca por nombre, SKU o código de barras.</p></div>{canManage&&<div className="inline-actions"><button className="ghost" onClick={onOpenHistory}>◷ Historial y exportación</button><button className="primary" onClick={()=>setShowNew(true)}>+ Agregar producto</button></div>}</div>
    <section className="panel">
      <div className="inventory-status-summary"><strong>{products.length} productos cargados</strong><span>{stocksReady?zeroStockCount:'—'} sin stock · {stocksReady?products.length-zeroStockCount:'—'} con existencias</span><small>{chosenLocation?'Disponibilidad en '+chosenLocation.name:'Stock global de la empresa'}; unidades, kilos o litros según producto.</small></div>
      <div className="list-filters inventory-filters">
        <label>Ubicación del stock<select aria-label="Filtrar stock por ubicación" value={stockLocation} disabled={!locationLoaded||!stockDetailLoaded} onChange={e=>setStockLocation(e.target.value)}>
          <option value="total">Todas las ubicaciones · Total empresa</option>
          {locations.map(w=><option key={w.id} value={String(w.id)}>{w.name} · {Number(w.is_sales_location)===1?'Local':'Bodega'}</option>)}
        </select></label>
        <label>Buscar producto<input type="search" placeholder="Nombre, SKU o código de barras…" value={query} onChange={e=>setQuery(e.target.value)}/></label>
        <label>Existencias<select value={stockView} onChange={e=>setStockView(e.target.value)}><option value="all">Todos los productos</option><option value="none">Sin stock (0)</option><option value="positive">Con stock</option><option value="low">Stock bajo (1–5)</option></select></label>
        <label>Ordenar<select value={stockOrder} onChange={e=>setStockOrder(e.target.value)}><option value="name">Nombre A–Z</option><option value="stock_desc">Mayor stock primero</option><option value="stock_asc">Menor stock primero</option></select></label>
      </div>
      {stockLocation!=='total'&&!stocksReady&&<p className="warning-box">Cargando saldos de la ubicación… No se mostrarán existencias cero hasta verificar el servidor.</p>}
      <div className="table-wrap"><table><thead><tr><th>Producto</th><th>SKU / Código</th><th>Precio</th><th>{chosenLocation?'Stock en '+chosenLocation.name:'Stock total'}</th><th></th></tr></thead><tbody>{inventoryPageData.rows.map(p=><tr key={p.id}><td><strong>{p.name}</strong><small className="sub">{p.sale_unit}</small></td><td className="mono">{p.sku||'—'}<small className="sub">{p.barcode||'Sin código de barras'}</small></td><td>{p.price_unit==='UF'&&p.commercial_price?<><strong>{Number(p.commercial_price.final_amount).toLocaleString('es-CL',{maximumFractionDigits:6})} UF</strong><small className="sub">Ref. {pesos(p.price_clp)} · {p.commercial_price.reference_date}</small><small className="sub">Precio original en UF</small></>:pesos(p.price_clp)}</td><td><span className={'pill '+(stockFor(p)===0?'red':stockFor(p)<=5?'amber':'green')}>{qtyFormat(stockFor(p))} {p.sale_unit}</span>{stockLocation==='total'&&locationById[Number(p.id)]&&<small className="sub">Local original: {qtyFormat(locationById[Number(p.id)].local)} · Bodega original: {qtyFormat(locationById[Number(p.id)].bodega)}</small>}</td><td>{canManage&&<div className="inline-actions"><button className="ghost mini" onClick={()=>setLifeProduct(p)}>Hoja de vida</button><button className="ghost mini" onClick={()=>setEdit(p)}>Editar</button><button className="ghost mini" onClick={()=>{setAdjustCode('local');setAdjust(p);}}>Ajustar stock</button></div>}</td></tr>)}</tbody></table>{stocksReady&&visible.length===0&&<Empty text="No hay productos que coincidan con estos filtros."/>}</div>
      <div className="list-pagination"><span>Mostrando {inventoryPageData.rows.length} de {inventoryPageData.total} productos filtrados · Página {inventoryPageData.page} de {inventoryPageData.pages}</span><div className="inline-actions"><button type="button" className="ghost mini" disabled={inventoryPageData.page<=1} onClick={()=>setInventoryPage(p=>p-1)}>← Anterior</button><button type="button" className="ghost mini" disabled={inventoryPageData.page>=inventoryPageData.pages} onClick={()=>setInventoryPage(p=>p+1)}>Siguiente →</button></div></div>
    </section>
    {showNew && <Modal title="Nuevo producto" className="inventory-product-dialog" onClose={()=>setShowNew(false)}><form className="formstack" onSubmit={add}><label>Nombre<input required name="name" maxLength="120" placeholder="Ej. Tornillo 2 pulgadas"/></label><div className="field-row"><label>SKU<input name="sku" maxLength="50" placeholder="FER-001"/></label><label>Código de barras<input name="barcode" maxLength="50" placeholder="780…"/></label></div>{commercialSettings?.commercial_enabled?<CommercialPriceFields settings={commercialSettings}/>:<><label>Precio (CLP)<input name="price" type="number" min="0" max="1000000000" step="1" required/></label><p className="helper">{commercialSettingsError||'UF disponible cuando esté instalado SQL 040 y actualizado el backend.'}</p></>}<div className="field-row"><label>Stock inicial<input name="stock" type="number" min="0" max="1000000000" step="0.001" defaultValue="0" required /></label></div><label>Unidad<select name="unit"><option value="unidad">Unidad</option><option value="kg">Kg</option><option value="litro">Litro</option></select></label><label><input type="checkbox" name="auto_sku"/> Generar SKU interno si queda vacío</label><p className="helper">Conserva los códigos del proveedor. Si no hay SKU ni código de barras, activa la generación automática.</p><button className="primary wide" disabled={saving}>{saving?'Guardando…':'Guardar producto'}</button></form></Modal>}
    {edit&&<Modal title={'Editar producto · '+edit.name} onClose={()=>setEdit(null)}>
      <form className="formstack" onSubmit={editProduct}>
        <label>Nombre<input name="name" required maxLength="120" defaultValue={edit.name}/></label>
        <div className="field-row"><label>SKU<input name="sku" maxLength="50" defaultValue={edit.sku||''}/></label><label>Código de barras<input name="barcode" maxLength="50" defaultValue={edit.barcode||''}/></label></div>
        {!edit.sku&&<label><input type="checkbox" name="auto_sku"/> Asignar SKU interno si queda vacío</label>}{commercialSettings?.commercial_enabled?<CommercialPriceFields key={edit.id} product={edit} settings={commercialSettings} request={request}/>:edit.uf_sale_blocked?<p role="alert">Actualiza el backend para editar precios UF.</p>:<label>Precio de lista (CLP)<input name="price" type="number" min="0" max="1000000000" step="1" defaultValue={edit.price_clp} required/></label>}
        <p className="helper">Stock actual: {qtyFormat(edit.stock_qty)} {edit.sale_unit}. Para cambiar existencias, usa «Ajustar stock» y selecciona la ubicación. Las ventas anteriores conservan sus precios registrados.</p>
        <button className="primary wide" disabled={saving||(edit.uf_sale_blocked&&!commercialSettings?.commercial_enabled)}>{saving?'Guardando…':'Guardar cambios'}</button>
      </form>
    </Modal>}
    {adjust && <Modal title={'Ajustar stock · '+adjust.name} onClose={()=>{if(!saving)setAdjust(null);}}>
      <form className="formstack" onSubmit={adjustStock}>
        <p className="muted">Stock total empresa: <strong>{qtyFormat(adjust.stock_qty)} {adjust.sale_unit}</strong>. El ajuste modifica la ubicación seleccionada y cambia también el total.</p>
        <label>Ubicación<select value={adjustCode} disabled={saving||!!pendingAdjustment} onChange={e=>setAdjustCode(e.target.value)}><option value="local">Local de venta</option><option value="bodega">Bodega de respaldo</option></select></label>
        <p className="muted">Disponible en {adjustCode==='local'?'Local de venta':'Bodega de respaldo'}: <strong>{locationById[Number(adjust.id)]?.[adjustCode]===undefined?'Sin verificar':qtyFormat(locationById[Number(adjust.id)][adjustCode])+' '+adjust.sale_unit}</strong></p>
        <label>Variación (positivo para sumar, negativo para descontar)<input name="delta" type="number" required step={adjust.sale_unit==='unidad'?'1':'0.001'} placeholder="Ej. +5 o -2" disabled={saving||!!pendingAdjustment}/></label>
        <label>Motivo<input name="reason" required maxLength="250" placeholder="Ej. Diferencia en conteo físico" disabled={saving||!!pendingAdjustment}/></label>
        <button className="primary wide" disabled={saving||!!pendingAdjustment}>{saving?'Guardando…':'Registrar ajuste'}</button>
        {pendingAdjustment&&<div className="warning-box">Resultado pendiente: comprueba el historial antes de reenviar. <button type="button" className="ghost mini" disabled={saving} onClick={()=>sendStockAdjustment(pendingAdjustment)}>Reintentar la misma operación</button><button type="button" className="ghost mini" disabled={saving} onClick={()=>{if(window.confirm('¿Verificaste que esta operación no se registró?')){sessionStorage.removeItem('tito_pending_adjust');setPendingAdjustment(null);}}}>Descartar solo tras verificar</button></div>}
      </form>
    </Modal>}
  </>;
}
function ImportPanel({request,refresh,notify}) {
  const [fileName,setFileName]=useState('');const [matrix,setMatrix]=useState([]);const [mapping,setMapping]=useState(null);const [mode,setMode]=useState('preserve_existing');const [busy,setBusy]=useState(false);const [result,setResult]=useState(null);const [progress,setProgress]=useState('');
  const [warehouses,setWarehouses]=useState([]);
  const [warehouseId,setWarehouseId]=useState('');
  const [warehouseLoading,setWarehouseLoading]=useState(true);
  const [currencyConfig,setCurrencyConfig]=useState(null),[currencyLoading,setCurrencyLoading]=useState(true),[currencyError,setCurrencyError]=useState(''),[priceCurrency,setPriceCurrency]=useState(''),[importRate,setImportRate]=useState(null);
  async function loadImportCurrency(){
    setCurrencyLoading(true);setCurrencyError('');
    try{
      const cfg=await request('/currency/settings');setCurrencyConfig(cfg);
      setPriceCurrency(old=>old||(cfg.commercial_import_enabled&&Number(cfg.settings.allow_both)!==1?cfg.settings.default_unit:''));
      if(cfg.commercial_import_enabled){
        const uf=await request('/currency/uf?date='+encodeURIComponent(cfg.today));setImportRate(uf.rate||null);
      }
    }catch(e){setCurrencyError(e.message);setImportRate(null);}
    finally{setCurrencyLoading(false);}
  }
  useEffect(()=>{void loadImportCurrency();},[]);
  const [pendingImport,setPendingImport]=useState(()=>{try{return JSON.parse(sessionStorage.getItem('tito_pending_inventory_import')||'null');}catch{return null;}});
  useEffect(()=>{
    let alive=true;
    request('/warehouses').then(d=>{
      if(!alive)return;
      const options=(d.warehouses||[]).filter(w=>Number(w.is_active)===1);
      setWarehouses(options);
      const initial=options.find(w=>w.code==='local')||options[0];
      const resume=options.find(w=>Number(w.id)===Number(pendingImport?.warehouse_id));
      setWarehouseId(resume?String(resume.id):(initial?String(initial.id):''));
      if(!initial)notify('No hay locales o bodegas activos para importar.','error');
    }).catch(e=>{if(alive)notify('No se pudieron cargar las ubicaciones: '+e.message,'error');})
    .finally(()=>{if(alive)setWarehouseLoading(false);});
    return ()=>{alive=false;};
  },[]);
  const columns=matrix[0]?.map((v,i)=>String(v??`Columna ${i+1}`))??[];
  const [autoSku,setAutoSku]=useState(false),[priceBasis,setPriceBasis]=useState(''),[taxTreatment,setTaxTreatment]=useState(''),[confirmedPrices,setConfirmedPrices]=useState(false);
  const commercialEnabled=currencyConfig?.commercial_import_enabled===true;
  const allowedCurrencies=Number(currencyConfig?.settings?.allow_both)===1?['CLP','UF']:[currencyConfig?.settings?.default_unit||'CLP'];
  const preview=useMemo(()=>matrix.length>1&&mapping ? validateRows(matrix.slice(1),mapping,autoSku,{basis:priceBasis,treatment:taxTreatment,...(commercialEnabled?{commercial:true,currency:priceCurrency,allowedUnits:allowedCurrencies,rate:importRate?.clp_per_uf}: {})}) : {rows:[],errors:[]},[matrix,mapping,autoSku,priceBasis,taxTreatment,commercialEnabled,priceCurrency,currencyConfig,importRate]);
  useEffect(()=>setConfirmedPrices(false),[matrix,mapping,priceBasis,taxTreatment,priceCurrency,importRate,autoSku,warehouseId,mode]);
  const hasUf=preview.rows.some(r=>r.price_unit==='UF');
  const currencyConfirmed=!commercialEnabled||Boolean(priceCurrency);
  const needsRate=hasUf&&!importRate;
  const mustMap=['name','price_clp',...(priceBasis==='mixed'?['source_price_basis']:[]),...(taxTreatment==='mixed'?['tax_treatment']:[]),...(commercialEnabled&&priceCurrency==='mixed'?['price_unit']:[])];const missing=mustMap.some(k=>!(mapping?.[k]>=0));
  const usedColumns=headers.filter(h=>h!=='source_price_basis'||priceBasis==='mixed').filter(h=>h!=='tax_treatment'||taxTreatment==='mixed').filter(h=>h!=='price_unit'||(commercialEnabled&&priceCurrency==='mixed')).map(h=>mapping?.[h]).filter(i=>i>=0);const duplicateMapping=new Set(usedColumns).size!==usedColumns.length;
  const needsStock=mode!=='preserve_existing' && preview.rows.some(r=>r.stock_qty===null);
  const selectedWarehouse=warehouses.find(w=>String(w.id)===warehouseId);
  const tooMany=preview.rows.length>1000;
  const valid=Boolean(currencyConfig)&&!currencyLoading&&currencyConfirmed&&!needsRate&&Boolean(selectedWarehouse) && preview.rows.length>0 && !missing && !needsStock && !tooMany && !duplicateMapping && confirmedPrices && Boolean(priceBasis&&taxTreatment) && preview.errors.length===0;
  async function loadFile(e) {
    const file=e.target.files?.[0];if(!file||pendingImport)return;
    e.target.value='';setFileName(file.name);setResult(null);setProgress('');setPriceBasis('');setTaxTreatment('');setPriceCurrency(commercialEnabled&&allowedCurrencies.length===1?allowedCurrencies[0]:'');setConfirmedPrices(false);setBusy(true);
    try {
      if(file.size>10*1024*1024)throw new Error('Archivo demasiado grande (máximo 10 MB).');
      let rows;
      if(/\.xlsx$/i.test(file.name))rows=await readSheet(file);
      else if(/\.csv$/i.test(file.name)){
        const text=(await file.text()).replace(/^\uFEFF/,'');
        rows=csvParse(text,guessSeparator(text));
      } else throw new Error('Formato no admitido. Utiliza .xlsx o .csv.');
      if(!rows?.length)throw new Error('El archivo está vacío.');
      setMatrix(rows);setMapping(suggestMap(rows[0]));
    } catch(err){setMatrix([]);setMapping(null);notify(err.message,'error');}
    finally{setBusy(false);}
  }
  async function sendImport(payload){
    if(busy)return;
    setBusy(true);setResult(null);
    const summary={created:0,updated:0,unchanged:0,stock_adjusted:0};
    const all=payload.rows;
    try{
      for(let i=0;i<all.length;i+=30){
        const chunk_index=Math.floor(i/30);
        setProgress(`Importando lote ${chunk_index+1} de ${Math.ceil(all.length/30)}…`);
        const data=await request('/products/import',{method:'POST',body:{
          import_id:payload.import_id,chunk_index,warehouse_id:payload.warehouse_id,
          stock_mode:payload.stock_mode,...(payload.generate_missing_sku?{generate_missing_sku:true}:{}),...(payload.price_import_version?{price_import_version:payload.price_import_version}:{}),...(payload.price_import_version===2?{commercial_reference:payload.commercial_reference}:{}),rows:all.slice(i,i+30)
        }});
        for(const key of Object.keys(summary))summary[key]+=Number(data.summary?.[key]||0);
      }
      sessionStorage.removeItem('tito_pending_inventory_import');
      setPendingImport(null);setResult(summary);
      notify('Importación completada en '+payload.warehouse_name+'.','success');
      refresh();setProgress('');
    }catch(err){
      setProgress('Importación incompleta. Usa «Reintentar la misma importación» para evitar duplicar stock.');
      notify('Importación interrumpida: '+err.message+'. Algunos lotes pueden estar guardados. Reintenta la misma operación, no crees una nueva.','error');
    }finally{setBusy(false);}
  }
  function submit(){
    if(!valid||busy||pendingImport||!selectedWarehouse)return;
    const action=mode==='set_to_excel'
      ?'REEMPLAZAR las existencias SOLO en '+selectedWarehouse.name
      :mode==='add_excel'
      ?'SUMAR las cantidades del archivo SOLO en '+selectedWarehouse.name
      :'CONSERVAR las existencias de productos existentes; los nuevos entrarán en '+selectedWarehouse.name;
    if(!window.confirm('Destino: '+selectedWarehouse.name+'\nAcción: '+action+'.\nProductos: '+preview.rows.length+'.\nSe guardarán precios finales y las clasificaciones confirmadas. Los precios existentes coincidentes también podrán actualizarse. ¿Confirmas la importación?'))return;
    const payload={
      import_id:newId(),warehouse_id:Number(selectedWarehouse.id),
      warehouse_name:selectedWarehouse.name,stock_mode:mode,generate_missing_sku:autoSku,price_import_version:commercialEnabled?2:1,
      ...(commercialEnabled?{commercial_reference:hasUf?{date:currencyConfig.today,rate_id:Number(importRate.id)}:null}:{}),
      rows:preview.rows.map(({rowNumber,problems,finalPrice,referenceClp,...r})=>r)
    };
    sessionStorage.setItem('tito_pending_inventory_import',JSON.stringify(payload));
    setPendingImport(payload);
    void sendImport(payload);
  }
  return <><div className="section-intro"><div><p className="eyebrow">CARGA MASIVA</p><h2>Importar inventario</h2><p className="muted">Sigue los pasos: sube tu planilla, identifica sus precios, revisa el resultado y confirma la carga.</p></div></div>
    <section className="panel pad">
    <div className="stock-options">
      <label>Destino del inventario
        <select aria-label="Sucursal o bodega de destino" value={warehouseId} disabled={busy||warehouseLoading||Boolean(pendingImport)} onChange={e=>setWarehouseId(e.target.value)}>
          <option value="">— Selecciona una ubicación —</option>
          {warehouses.map(w=><option key={w.id} value={String(w.id)}>{w.name}{Number(w.is_sales_location)===1?' · Local':' · Bodega'}</option>)}
        </select>
      </label>
      <small>{warehouseLoading?'Cargando ubicaciones…':selectedWarehouse?'Las existencias se cargarán únicamente en '+selectedWarehouse.name+'. Las demás sucursales conservarán sus cantidades.':'No hay una ubicación válida. Comprueba las bodegas antes de importar.'}</small>
    </div>
    <h3>1. Prepara y selecciona tu archivo</h3><p className="helper">Primera fila: nombres de columnas. Una fila por producto. Formatea SKU y código de barras como texto. Si no tienes SKU, puedes generarlos. No uses este importador para números de serie físicos.</p><button type="button" className="ghost" onClick={()=>{const a=document.createElement('a');const url=URL.createObjectURL(new Blob(['\uFEFFSKU;Código de barras;Producto;Precio;Moneda;Stock;Unidad;Tipo de precio;Impuesto\n'+(!commercialEnabled||allowedCurrencies.includes('CLP')?'EJEMPLO-001;;Producto de ejemplo;100000;CLP;0;unidad;NETO;AFECTO\n':'')+(commercialEnabled&&allowedCurrencies.includes('UF')?'EJEMPLO-002;;Equipo de ejemplo;15,25;UF;0;unidad;FINAL;AFECTO\n':'')+''],{type:'text/csv;charset=utf-8'}));a.href=url;a.download='plantilla_productos.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}}>Descargar plantilla de ejemplo</button><p className="helper">Elimina las filas de ejemplo antes de cargar tus productos.</p>
    <label className="file-drop"><span className="file-glyph">⇧</span><strong>{fileName || 'Selecciona un archivo Excel o CSV'}</strong><span>Formatos .xlsx y .csv · Máximo 10 MB · Primera hoja del Excel</span><input type="file" accept=".xlsx,.csv" onChange={loadFile} disabled={busy||Boolean(pendingImport)||warehouseLoading}/></label>
    {matrix.length>0&&<>
    <h3>2. ¿En qué moneda vienen los precios?</h3>
    {currencyLoading?<p className="helper">Consultando configuración comercial…</p>:commercialEnabled?<div className="stock-options">{[...allowedCurrencies,...(allowedCurrencies.length===2?['mixed']:[])].map(u=><label key={u}><input type="radio" name="importcurrency" checked={priceCurrency===u} disabled={busy||Boolean(pendingImport)} onChange={()=>setPriceCurrency(u)}/> {u==='CLP'?'Todos en pesos chilenos (CLP)':u==='UF'?'Todos en UF':'El archivo mezcla pesos y UF (columna Moneda)'}</label>)}<p className="helper">Usa CLP o UF en la columna Moneda cuando varíe por fila. Los valores UF admiten hasta cuatro decimales, con coma o punto, sin separador de miles. La moneda no cambia por el formato visual de Excel.</p>{(priceCurrency==='UF'||priceCurrency==='mixed')&&<><p className="helper">{importRate?'UF de referencia '+currencyConfig.today+': $'+Number(importRate.clp_per_uf).toLocaleString('es-CL',{minimumFractionDigits:2,maximumFractionDigits:2}):'No hay valor UF registrado para hoy. Sincroniza en CLP y UF antes de cargar.'}</p><button className="ghost mini" type="button" disabled={busy||Boolean(pendingImport)} onClick={loadImportCurrency}>Actualizar referencia UF</button></>}</div>:<p className="helper">Importador anterior: solo CLP. {currencyError?'No se pudo consultar la configuración comercial: '+currencyError:'Actualiza el backend para habilitar CLP/UF.'}{currencyError&&<button type="button" className="ghost mini" disabled={busy} onClick={loadImportCurrency}>Reintentar configuración</button>}</p>}
    <h3>3. ¿Qué precio trae tu archivo?</h3><p>Selecciona una opción. No se agregará IVA a un precio que ya lo incluye.</p><div className="stock-options"><label><input type="radio" name="importpricebasis" checked={priceBasis==='gross'} disabled={busy||Boolean(pendingImport)} onChange={()=>setPriceBasis('gross')}/> <strong>Precio final (con IVA incluido)</strong> · Ejemplo: $119.000 → guardaremos $119.000.</label><label><input type="radio" name="importpricebasis" checked={priceBasis==='net'} disabled={busy||Boolean(pendingImport)} onChange={()=>setPriceBasis('net')}/> <strong>Precio neto (sin IVA)</strong> · Ejemplo afecto: $100.000 → guardaremos $119.000.</label><label><input type="radio" name="importpricebasis" checked={priceBasis==='mixed'} disabled={busy||Boolean(pendingImport)} onChange={()=>setPriceBasis('mixed')}/> <strong>Varía por fila</strong> · Incluye una columna Tipo de precio con NETO o FINAL.</label><p className="helper">Si el archivo tiene dos columnas, una neta y otra final, selecciona solo una como Precio y elige su tipo. Si no sabes qué precio contiene, consulta al responsable antes de continuar.</p></div><h3>4. ¿Qué impuesto tienen los productos?</h3><div className="stock-options">{[['vat19','Afectos a IVA 19% (mercadería habitual)'],['exempt','Exentos de IVA (con fundamento)'],['non_taxable','No afectos a IVA (con fundamento)'],['mixed','Varía por producto: columna Impuesto con AFECTO, EXENTO o NO AFECTO']].map(([k,l])=><label key={k}><input type="radio" name="importtax" checked={taxTreatment===k} disabled={busy||Boolean(pendingImport)} onChange={()=>setTaxTreatment(k)}/> {l}</label>)}</div><p className="helper">Exento y no afecto no suman IVA. Confirma la clasificación con tu contador. Si un producto ya tiene otra clasificación, el lote se detendrá. Los precios se guardarán como finales en su moneda original. Si un producto existente tiene otra moneda, cambia su unidad manualmente antes de importar. Revisa configuración DTE antes de emitir.</p><h3>5. Identifica tus columnas</h3><label><input type="checkbox" checked={autoSku} disabled={busy||Boolean(pendingImport)} onChange={e=>setAutoSku(e.target.checked)}/> Generar SKU interno donde falte (conservar SKU existente; identificar coincidencias por código de barras)</label>{autoSku&&<p className="helper">Los productos sin ambos códigos serán nuevos. Si ya existe un nombre coincidente, el lote se bloqueará para revisión. No volver a importar sin identificadores después de completar una carga: conserva el catálogo exportado con sus códigos.</p>}<div className="panel-heading extra-top"><div><h3>Asignación de columnas</h3><p>{preview.rows.length} productos detectados · Revisa antes de continuar</p></div></div><div className="mapping-grid">{headers.filter(h=>h!=='source_price_basis'||priceBasis==='mixed').filter(h=>h!=='tax_treatment'||taxTreatment==='mixed').filter(h=>h!=='price_unit'||(commercialEnabled&&priceCurrency==='mixed')).map(h=><label key={h}><span>{({sku:'SKU',barcode:'Código de barras',name:'Nombre *',price_clp:'Precio del archivo *',price_unit:'Moneda (CLP / UF) *',stock_qty:'Stock',sale_unit:'Unidad',source_price_basis:'Tipo de precio *',tax_treatment:'Impuesto *'})[h]}</span><select disabled={busy||Boolean(pendingImport)} value={mapping?.[h]??-1} onChange={e=>setMapping(m=>({...m,[h]:Number(e.target.value)}))}><option value="-1">— No incluir —</option>{columns.map((c,i)=><option key={i} value={i}>{c}</option>)}</select></label>)}</div>
    <h3>6. Decide cómo tratar las existencias</h3><div className="stock-options"><strong>Stock de productos existentes en el destino</strong>
      <label><input type="radio" name="stockmode" value="preserve_existing" checked={mode==='preserve_existing'} disabled={busy||Boolean(pendingImport)} onChange={()=>setMode('preserve_existing')}/> Conservar las existencias actuales <span>(recomendado)</span></label>
      <label><input type="radio" name="stockmode" value="add_excel" checked={mode==='add_excel'} disabled={busy||Boolean(pendingImport)} onChange={()=>setMode('add_excel')}/> Sumar cantidades del Excel al destino</label>
      <label><input type="radio" name="stockmode" value="set_to_excel" checked={mode==='set_to_excel'} disabled={busy||Boolean(pendingImport)} onChange={()=>setMode('set_to_excel')}/> Reemplazar existencias en el destino <span>(requiere confirmación)</span></label>
      <small>Los productos nuevos entran en la ubicación elegida con la cantidad del archivo. Los existentes solo cambian su cantidad en esa ubicación cuando eliges sumar o reemplazar. El catálogo y los precios son compartidos entre sucursales.</small>
    </div>
    <div className="panel-heading extra-top"><div><h3>7. Revisa el precio final que se guardará</h3><p>Primeras 12 filas · Se validan todas las filas. Corrige los errores antes de importar.</p></div><span className={'pill '+(preview.errors.length?'amber':'green')}>{preview.errors.length} errores</span></div>
    <div className="table-wrap"><table><thead><tr><th>#</th><th>Producto</th><th>SKU / Barras</th><th>Precio archivo</th><th>Tipo / impuesto</th><th>Precio final a guardar</th><th>Stock</th></tr></thead><tbody>{preview.rows.slice(0,12).map(r=><tr key={r.rowNumber}><td>{r.rowNumber}</td><td>{r.name||'—'}</td><td className="mono">{r.sku||r.barcode||(autoSku?'SKU automático':'—')}{autoSku&&!r.sku&&r.barcode&&<small className="sub">Asignar SKU si falta</small>}</td><td>{commercialEnabled?(r.source_amount===null?'Error':r.price_unit==='UF'?r.source_amount.replace('.',',')+' UF':pesos(Number(r.source_amount))):Number.isFinite(r.price_clp)?pesos(r.price_clp):'Error'}</td><td>{r.source_price_basis==='gross'?'Final':r.source_price_basis==='net'?'Neto':'—'} · {({vat19:'IVA 19%',exempt:'Exento',non_taxable:'No afecto'})[r.tax_treatment]||'—'}</td><td><strong>{r.finalPrice===null?'Pendiente':r.price_unit==='UF'?r.finalPrice.toLocaleString('es-CL',{maximumFractionDigits:6})+' UF':pesos(r.finalPrice)}</strong>{r.price_unit==='UF'&&r.referenceClp!==null&&<small className="sub">Ref. {pesos(r.referenceClp)}</small>}{!commercialEnabled&&r.finalPrice!==null&&r.finalPrice!==r.price_clp&&<small className="sub">+ {pesos(r.finalPrice-r.price_clp)} IVA</small>}</td><td>{r.stock_qty===null?'—':qtyFormat(r.stock_qty)}</td></tr>)}</tbody></table></div>
    {preview.errors.length>0&&<div className="error-list"><strong>Problemas detectados:</strong>{preview.errors.slice(0,12).map(x=><p key={x.row}>Fila {x.row}: {x.text}</p>)}{preview.errors.length>12&&<p>Y {preview.errors.length-12} errores más…</p>}</div>}
    {(!currencyConfirmed||needsRate)&&<p className="error-inline">Confirma la moneda y verifica la referencia UF si corresponde.</p>}{(!priceBasis||!taxTreatment)&&<p className="error-inline">Selecciona el tipo de precio y el tratamiento tributario.</p>}{missing&&<p className="error-inline">Asigna Nombre, Precio y las columnas tributarias requeridas si elegiste valores por fila.</p>}{duplicateMapping&&<p className="error-inline">No asignes una misma columna a dos campos.</p>}{needsStock&&<p className="error-inline">Para sumar o reemplazar stock, todas las filas necesitan cantidades.</p>}{tooMany&&<p className="error-inline">Límite de este MVP: 1000 productos por archivo. Divide el archivo y revisa el total cargado.</p>}
    <label><input type="checkbox" checked={confirmedPrices} disabled={busy||!currencyConfig||currencyLoading||!currencyConfirmed||needsRate||Boolean(pendingImport)||!priceBasis||!taxTreatment||missing||duplicateMapping||preview.errors.length>0||!preview.rows.length} onChange={e=>setConfirmedPrices(e.target.checked)}/> Confirmo que revisé las monedas, precios finales y los impuestos. Entiendo que el precio de productos existentes podrá actualizarse en todas las sucursales.</label><p className="helper">La carga se realiza en lotes de 30. Si un lote falla, los anteriores pueden estar guardados; reintenta la misma importación. No repitas el archivo como una nueva carga si seleccionaste sumar stock.</p><div className="action-bar"><span className="muted">{progress||'La importación cambia datos reales de MySQL.'}</span><button className="primary" disabled={!valid||busy||Boolean(pendingImport)||warehouseLoading} onClick={submit}>{busy?'Procesando…':`Importar ${preview.rows.length} productos`}</button></div>
    </>}
    {pendingImport&&<div className="warning-box"><strong>Importación pendiente: {pendingImport.warehouse_name}</strong>
      <p>El navegador conserva el identificador original para no duplicar productos o existencias si se interrumpió un lote.</p>
      <div className="inline-actions">
        <button type="button" className="primary" disabled={busy} onClick={()=>sendImport(pendingImport)}>Reintentar la misma importación</button>
        <button type="button" className="ghost mini" disabled={busy} onClick={()=>{
          if(window.confirm('Descarta esta importación solo si ya verificaste sus resultados y NO vas a repetir el archivo. ¿Descartar registro pendiente?')){
            sessionStorage.removeItem('tito_pending_inventory_import');setPendingImport(null);setProgress('');
          }
        }}>Descartar tras verificar</button>
      </div>
    </div>}
    {result&&<div className="success-summary"><strong>Importación finalizada</strong><p>Creados: {result.created} · Actualizados: {result.updated} · Sin cambios: {result.unchanged} · Stock ajustado: {result.stock_adjusted}</p></div>}</section>
  </>;
}
function SellPanel({ documentScope, products, request, refresh, notify, canDiscount, canApproveDiscount, canRegisterCredit, canIssueSaleDocs, isAdmin, terminalStatus, cashStatus, onCashChanged, onOpenCash, onShowSales, onOpenDte, businessName, active, reviewVisible, newSaleRequest, onCreateClient, createdClient, onClientConsumed }) {
  const [localById,setLocalById]=useState(null);
  const [reservedById,setReservedById]=useState({}),[dispatchReservation,setDispatchReservation]=useState(null);
  const [saleLocationId,setSaleLocationId]=useState(null);
  const [saleLocations,setSaleLocations]=useState([]);
  const [legacyStock,setLegacyStock]=useState(false);
  const [saleCurrency,setSaleCurrency]=useState(null),[operationUnit,setOperationUnit]=useState('CLP'),[commercialReview,setCommercialReview]=useState(null),[commercialError,setCommercialError]=useState(''),[commercialLoading,setCommercialLoading]=useState(false),[reviewRevision,setReviewRevision]=useState(0);
  useEffect(()=>{let alive=true;request('/sales/commercial-settings').then(r=>{if(alive){setSaleCurrency(r);setOperationUnit(old=>r.enabled?(saleCurrency?.enabled&&Number(r.settings.allow_both)===1&&['CLP','UF'].includes(old)?old:r.settings.default_unit):'CLP');}}).catch(()=>{if(alive)setSaleCurrency(null);});return()=>{alive=false;};},[active]);
  useEffect(()=>{
    let alive=true;
    request('/account/sales-location').then(d=>{
      if(!alive)return;
      setSaleLocationId(Number(d.warehouse_id));setSaleLocations(d.locations||[]);
    }).catch(e=>{if(alive){setSaleLocationId(null);notify('No se pudo confirmar la sucursal de esta caja: '+e.message,'error');}});
    return ()=>{alive=false;};
  },[]);
  const stockRequestSequence=useRef(0);
  async function loadStoreStock(){
    const sequence=++stockRequestSequence.current;
    if(!saleLocationId){setLocalById(null);return;}
    try{
      const data=await request('/warehouses/stock');
      if(sequence!==stockRequestSequence.current)return;
      setLegacyStock(false);
      setReservedById(Object.fromEntries((data.stocks||[]).map(p=>[Number(p.product_id),Number(p.reserved_locations?.[String(saleLocationId)]??0)])));
      setLocalById(Object.fromEntries((data.stocks||[]).map(p=>[Number(p.product_id),Number(p.locations?.[String(saleLocationId)]??(saleLocations.find(x=>Number(x.id)===saleLocationId)?.code==='local'?p.local_qty:0))])));
    }catch(e){
      if(sequence!==stockRequestSequence.current)return;
      if(e.status===404){setLegacyStock(true);setLocalById(null);return;}
      setLegacyStock(false);setLocalById(null);notify('No se pudo verificar stock del local: '+e.message,'error');
    }
  }
  useEffect(()=>{if(active)void loadStoreStock();},[active,products,saleLocationId]);
  useEffect(()=>{
    if(!canRegisterCredit)return;
    let open=true;
    request('/clients').then(d=>{if(open)setCreditClients(d.clients||[]);}).catch(()=>{if(open)setCreditClients([]);});
    return ()=>{open=false;};
  },[canRegisterCredit,active]);
  const saleProducts=useMemo(()=>{const available=products.filter(p=>!p.uf_sale_blocked||saleCurrency?.enabled);return legacyStock?available:localById===null?[]:available.map(p=>({...p,stock_qty:localById[Number(p.id)]??0}));},[products,localById,legacyStock,saleCurrency]);
  const reservableProducts=useMemo(()=>saleProducts.filter(p=>!p.uf_sale_blocked).map(p=>({...p,free_qty:Math.max(0,Number(p.stock_qty)-(reservedById[Number(p.id)]||0))})),[saleProducts,reservedById]);
  const [advanceEnabled,setAdvanceEnabled]=useState(false),[deferredDelivery,setDeferredDelivery]=useState(false);
  useEffect(()=>{let alive=true;request('/sales/advance-settings').then(d=>{if(alive)setAdvanceEnabled(d.enabled===true);}).catch(()=>{if(alive)setAdvanceEnabled(false);});return()=>{alive=false;};},[active]);
  const [search,setSearch]=useState('');const [cart,setCart]=useState([]);const [payment,setPayment]=useState('efectivo');const [busy,setBusy]=useState(false);const [pending,setPending]=useState(()=>{try{const p=JSON.parse(sessionStorage.getItem('tito_pending_sale')||'null');return p?.discount_request_id?null:p;}catch{return null;}});
  const [lastSale,setLastSale]=useState(null);
  useEffect(()=>{if(!active)return;let alive=true;setLastSale(null);request('/sales/last-current').then(r=>{if(!alive)return;let cached=null;try{cached=JSON.parse(sessionStorage.getItem('tito_last_sale')||'null');}catch{}setLastSale(r.sale?{...(Number(cached?.id)===Number(r.sale.id)&&cached?.document_scope===documentScope?cached:{}),id:Number(r.sale.id),total:Number(r.sale.total_clp),payment:r.sale.payment_method,is_credit:r.sale.is_credit===true}:null);}).catch(()=>{if(alive)setLastSale(null);});return()=>{alive=false;};},[active,isAdmin,cashStatus?.session?.id,documentScope]);
  const [checkoutDoc,setCheckoutDoc]=useState('none');
  const [bankRef,setBankRef]=useState(''),[bankRefSettings,setBankRefSettings]=useState(null);
  useEffect(()=>{if(!active)return;let alive=true;setBankRefSettings(null);request('/sales/bank-transfer-settings').then(r=>{if(alive)setBankRefSettings(r);}).catch(()=>{if(alive)setBankRefSettings(null);});return()=>{alive=false;};},[active]);
  const bankRefValid=payment!=='transferencia'||(!bankRef.trim()?!bankRefSettings?.reference_required:/^[A-Za-z0-9._:-]{1,120}$/.test(bankRef.trim()));
  const [saleReviewKey,setSaleReviewKey]=useState(null);
  const [mixedReview,setMixedReview]=useState(null);
  const [saleDocBusy,setSaleDocBusy]=useState(false);
  const canTestDoc=canIssueSaleDocs&&['efectivo','transferencia'].includes(payment);
  function pendingDocumentType(requestId){try{const d=JSON.parse(sessionStorage.getItem('tito_pending_sale_document')||'null');return d?.request_id===requestId&&d.scope===documentScope&&['33','39'].includes(d.type)?d.type:null;}catch{return null;}}
  function clearPendingDocument(requestId){if(pendingDocumentType(requestId))sessionStorage.removeItem('tito_pending_sale_document');}
  const [remoteBusy,setRemoteBusy]=useState(false);
  const [serialClients,setSerialClients]=useState([]),[serialClient,setSerialClient]=useState(''),[serialClientQuery,setSerialClientQuery]=useState(''),[serialClientError,setSerialClientError]=useState('');
  const [customerMode,setCustomerMode]=useState('');
  const [rutLookup,setRutLookup]=useState('idle');
  const [showPosClient,setShowPosClient]=useState(false);
  const [creditClients,setCreditClients]=useState([]);
  const [creditClientId,setCreditClientId]=useState('');
  const [creditMode,setCreditMode]=useState('CLP_FIXED');
  const [creditDueDate,setCreditDueDate]=useState('');
  const [creditNotes,setCreditNotes]=useState('');
  const [planAvailable,setPlanAvailable]=useState(false),[creditApprovalAvailable,setCreditApprovalAvailable]=useState(false),[usePlan,setUsePlan]=useState(false),[creditPlan,setCreditPlan]=useState(emptyCreditPlan);
  useEffect(()=>{let alive=true;setPlanAvailable(false);setCreditApprovalAvailable(false);if(canRegisterCredit&&active)request('/credit/installment-settings').then(r=>{if(alive){setPlanAvailable(r.available===true);setCreditApprovalAvailable(r.approval_available===true);}}).catch(()=>{if(alive){setPlanAvailable(false);setCreditApprovalAvailable(false);}});return()=>{alive=false;};},[isAdmin,canRegisterCredit,active]);
  const {queue:remoteQueue,addRequest:addRemoteRequest,registerApproved:retryRemote,cancelRequest:cancelRemote,dismissRequest:dismissRemote}=
    useCashierApprovalQueue({request,refresh,notify});
  const [approvalPlan,setApprovalPlan]=useState(null);
  const [creditPending,setCreditPending]=useState(()=>{try{return JSON.parse(sessionStorage.getItem('tito_pending_credit_sale')||'null');}catch{return null;}});
  const [approvalEmail,setApprovalEmail]=useState('');
  const [approvalPassword,setApprovalPassword]=useState('');
  const inputRef=useRef(null);
  async function printLastSale(){
    if(!lastSale?.id||busy)return;
    // Reservar pestaña durante el clic: el usuario puede imprimir desde el visor PDF.
    const tab=window.open('','_blank');
    try{
      const sale=await request('/sales/'+Number(lastSale.id));
      const result=await openSaleVoucher(sale,businessName,{isCredit:!!lastSale.is_credit,tab,autoPrint:true});
      if(result==='downloaded')notify('Voucher PDF descargado. Ábrelo para imprimir o compartir.','info');
    }catch(error){if(tab&&!tab.closed)tab.close();notify('No se pudo generar el voucher: '+error.message,'error');}
  }
  function startNextSale(){
    if(pending||creditPending||approvalPlan||saleDocBusy)return;
    setCheckoutDoc('none');
    sessionStorage.removeItem('tito_last_sale');setLastSale(null);
    setCart([]);resetCustomer();setSearch('');setPayment('efectivo');setCreditClientId('');setCreditDueDate('');setCreditNotes('');setUsePlan(false);setCreditPlan(emptyCreditPlan());setOperationUnit(saleCurrency?.enabled?saleCurrency.settings.default_unit:'CLP');setCommercialReview(null);
    inputRef.current?.focus();
  }
  useEffect(()=>{if(newSaleRequest>0)startNextSale();},[newSaleRequest]);
  useEffect(()=>{if(active&&!busy&&!pending&&!creditPending&&!approvalPlan)inputRef.current?.focus();},[active,busy,pending,creditPending,approvalPlan,lastSale?.id]);
  const matches=useMemo(()=>{const q=search.trim().toLocaleLowerCase('es-CL');return !q?[]:saleProducts.filter(p=>[p.name,p.sku,p.barcode].some(v=>String(v??'').toLocaleLowerCase('es-CL').includes(q))).slice(0,12);},[saleProducts,search]);
  const commercialMode=!dispatchReservation&&(operationUnit==='UF'||cart.some(c=>c.product.uf_sale_blocked)||(payment==='credito'&&saleCurrency?.enabled&&cart.some(c=>Number(c.product.serial_control)===1)));
  const commercialDiscountAllowed=saleCurrency?.commercial_discount_allowed===true;
  const commercialDiscounts=cart.filter(c=>String(c.commercialDiscount??'').trim()!=='').map(c=>{
    const raw=String(c.commercialDiscount).trim().replace(',','.');
    const bps=/^[0-9]{1,2}(?:\.[0-9]{1,2})?$/.test(raw)?Math.round(Number(raw)*100):NaN;
    return {product_id:Number(c.product.id),basis_points:bps,reason:String(c.commercialDiscountReason??'').trim()};
  }).filter(d=>d.basis_points!==0);
  const discountInvalid=commercialDiscounts.some(d=>!Number.isInteger(d.basis_points)||d.basis_points<1||d.basis_points>9999||!d.reason||d.reason.length>120)||(!commercialDiscountAllowed&&commercialDiscounts.length>0);
  const reviewKey=JSON.stringify([operationUnit,cart.map(c=>[Number(c.product.id),Number(c.quantity)]),commercialDiscounts]);
  const validReview=commercialReview?.key===reviewKey?commercialReview.data:null;
  useEffect(()=>{
    let alive=true;setCommercialReview(null);setCommercialError('');setCommercialLoading(false);
    if(!commercialMode||!saleCurrency?.enabled||!active||!cart.length||pending||discountInvalid||cart.some(c=>!Number.isFinite(Number(c.quantity))||Number(c.quantity)<=0))return;
    setCommercialLoading(true);
    const timer=setTimeout(()=>{const [,rows,discounts]=JSON.parse(reviewKey);request('/sales/commercial-preview',{method:'POST',body:{operation_unit:operationUnit,items:rows.map(([product_id,quantity])=>({product_id,quantity})),...(discounts.length?{discounts}:{})}}).then(r=>{if(alive)setCommercialReview({key:reviewKey,data:r});}).catch(e=>{if(alive)setCommercialError(e.message);}).finally(()=>{if(alive)setCommercialLoading(false);});},350);
    return()=>{alive=false;clearTimeout(timer);};
  },[reviewKey,commercialMode,saleCurrency?.enabled,active,reviewRevision,Boolean(pending),discountInvalid]);
  useEffect(()=>{if(payment==='credito'&&!canRegisterCredit)setPayment('efectivo');},[canRegisterCredit,payment]);
  const total=commercialMode?(validReview?.commercial?.total_clp??0):cart.reduce((acc,c)=>acc+Math.round(Number(c.unitPrice)*c.quantity),0);
  const planned=payment==='credito'&&usePlan;
  const planPayload=planned?installmentPayload(creditPlan,total,quoteDateInChile()):null;
  const commercialDue30=commercialCreditDueDate(quoteDateInChile(),30),commercialDue60=commercialCreditDueDate(quoteDateInChile(),60);
  const planValid=payment!=='credito'||(canRegisterCredit&&(isAdmin||creditApprovalAvailable)&&(isAdmin||creditMode==='CLP_FIXED')&&(!planned||(planAvailable&&creditMode==='CLP_FIXED'&&Boolean(planPayload))));
  const listTotal=commercialMode?(validReview?.commercial?.list_total_clp??total):cart.reduce((acc,c)=>acc+Math.round(Number(c.product.price_clp)*c.quantity),0);
  const discountTotal=Math.max(0,listTotal-total);
  const lock=!!pending||!!creditPending||!!approvalPlan||busy;
  const hasSerialCart=cart.some(c=>Number(c.product.serial_control)===1);
  const customerSearchVersion=useRef(0);
  function changeCustomerRut(value){customerSearchVersion.current++;setSerialClientQuery(value);setSerialClient('');setCreditClientId('');setSerialClients([]);setCustomerMode('');setSerialClientError('');setRutLookup(value.trim()?'waiting':'idle');}
  async function searchSerialClients(value=serialClientQuery){const rut=value.trim();if(!rut||dispatchReservation)return;const version=++customerSearchVersion.current;setRutLookup('loading');setSerialClientError('');try{const d=await request('/sales/clients/by-rut?rut='+encodeURIComponent(rut));if(version!==customerSearchVersion.current)return;if(d.client){setSerialClients([d.client]);setSerialClient(String(d.client.id));setCreditClientId(String(d.client.id));setCustomerMode('registered');setRutLookup('found');}else{setRutLookup('missing');}}catch(e){if(version===customerSearchVersion.current){setSerialClientError(e.message);setRutLookup('error');}}}
  useEffect(()=>{if(!active||lock||dispatchReservation||showPosClient||rutLookup!=='waiting')return;const timer=setTimeout(()=>void searchSerialClients(serialClientQuery),450);return()=>clearTimeout(timer);},[serialClientQuery,active,lock,dispatchReservation,showPosClient,rutLookup]);
  useEffect(()=>{if(!createdClient)return;customerSearchVersion.current++;setSerialClients([createdClient]);setSerialClient(String(createdClient.id));setCreditClientId(String(createdClient.id));setCustomerMode('registered');setSerialClientQuery(createdClient.rut||'');setRutLookup('found');onClientConsumed?.();},[createdClient]);
  function resetCustomer(){setBankRef('');setDeferredDelivery(false);customerSearchVersion.current++;setCustomerMode('');setShowPosClient(false);setSerialClient('');setCreditClientId('');setSerialClientQuery('');setSerialClients([]);setSerialClientError('');setRutLookup('idle');}
  async function findSaleSeries(id,loc,q=''){setCart(c=>c.map(x=>x.product.id===id?{...x,serialBusy:true,serialError:''}:x));try{const d=await request('/sales/serial-available?product_id='+id+'&warehouse_id='+loc+'&q='+encodeURIComponent(q));setCart(c=>c.map(x=>x.product.id===id&&x.serialWarehouse===loc?{...x,available:d.units||[],serialMore:d.more,serialBusy:false}:x));}catch(e){setCart(c=>c.map(x=>x.product.id===id&&x.serialWarehouse===loc?{...x,serialError:e.message,serialBusy:false}:x));}}
  function add(product) {if(lock||dispatchReservation||(product.uf_sale_blocked&&!saleCurrency?.enabled))return;
    const free=Math.max(0,Number(product.stock_qty)-(reservedById[Number(product.id)]||0));const already=Number(cart.find(c=>Number(c.product.id)===Number(product.id))?.quantity||0);if(!deferredDelivery&&(free<=0||(Number(product.serial_control)!==1&&already+1>free))){notify('Stock libre insuficiente para '+product.name+'.','error');return;}
    if(product.uf_sale_blocked&&!commercialMode&&discountTotal>0&&!window.confirm('Agregar UF activa el cálculo comercial; los descuentos CLP manuales no se trasladan automáticamente. ¿Continuar?'))return;const controlled=Number(product.serial_control)===1;if(controlled&&!deferredDelivery&&cart.some(x=>x.product.id===product.id)){setSearch('');return;}
    setCart(c=>{const existing=c.find(x=>x.product.id===product.id);return existing ? c.map(x=>x.product.id===product.id?{...x,quantity:String((Number(x.quantity)||0)+1)}:x):[...c,{product,quantity:controlled&&!deferredDelivery?'0':'1',unitPrice:Number(product.price_clp),discountReason:'Precio negociado',serials:[],available:[],serialSearch:'',serialWarehouse:saleLocationId,serialBusy:controlled&&!deferredDelivery}];});setSearch('');if(controlled&&!deferredDelivery)void findSaleSeries(product.id,saleLocationId);}
  function prepareDispatch(r){if(deferredDelivery){notify('Desactiva entrega posterior para preparar una reserva existente.','error');return;}if(r.advance_commitment){notify('Esta venta ya está registrada. No se debe generar otra.','error');return;}if(lock||busy||cart.length){notify('Vacía el carrito antes de preparar una reserva.','error');return;}const rows=r.items.map(i=>({item:i,product:saleProducts.find(p=>Number(p.id)===Number(i.product_id))}));if(rows.some(x=>!x.product)){notify('No se pudo cargar uno de los productos reservados.','error');return;}setDispatchReservation(r);setOperationUnit('CLP');setCustomerMode('registered');setSerialClients([{id:r.client_id,name:r.client_name}]);setSerialClient(String(r.client_id));setPayment('efectivo');setCart(rows.map(({product})=>({product,quantity:'0',unitPrice:Number(product.price_clp),discountReason:'Precio negociado',serials:[],available:[],serialSearch:'',serialWarehouse:saleLocationId,serialBusy:true})));for(const {product} of rows)void findSaleSeries(product.id,saleLocationId);}
  function toggleSaleSeries(id,n,checked){setCart(c=>c.map(x=>{if(x.product.id!==id)return x;const serials=checked?[...new Set([...x.serials,n])]:x.serials.filter(s=>s!==n);return {...x,serials,quantity:String(serials.length)};}));}

  function scan(e) {if(e.key!=='Enter')return;e.preventDefault();if(lock||dispatchReservation)return;const result=resolveScannedProduct(products,search);if(result.status==='empty')return;if(result.status==='ambiguous'){notify('El código coincide con más de un producto del catálogo cargado. Selecciona el producto manualmente y revisa los códigos.','error');return;}if(result.status==='missing'){notify('No existe un producto con ese código en el catálogo cargado.','error');return;}const found=saleProducts.find(p=>Number(p.id)===Number(result.product.id));if(found)add(found);else notify('El producto no está disponible para esta venta.','error');}
  function changeQty(id,raw){if(lock)return;setCart(c=>c.map(x=>x.product.id===id?{...x,quantity:raw}:x));}
  function stepQty(id,delta){if(lock)return;setCart(c=>c.map(x=>x.product.id===id?{...x,quantity:String(Math.max(1,Math.round((Number(x.quantity)||0)+delta)))}:x));}
  function removeFromCart(id){if(lock||dispatchReservation)return;setCart(c=>c.filter(x=>x.product.id!==id));}
  function changePrice(id,raw){if(lock)return;setCart(c=>c.map(x=>x.product.id===id?{...x,unitPrice:raw===''?'':Number(raw)}:x));}
  function changeReason(id,value){if(lock)return;setCart(c=>c.map(x=>x.product.id===id?{...x,discountReason:value}:x));}
  async function registerCredit(salePayload){
    const {_approval_wait,...actual}=salePayload;salePayload=actual;
    setBusy(true);
    try{
      const result=await request('/credit/sales',{method:'POST',body:salePayload});
      const receipt={id:Number(result.sale_id),total:Number(result.total_clp),payment:'credito',is_credit:true,items:salePayload.items.length,when:new Date().toISOString()};
      sessionStorage.setItem('tito_last_sale',JSON.stringify(receipt));setLastSale(receipt);
      sessionStorage.removeItem('tito_pending_credit_sale');setCreditPending(null);
      setCart([]);resetCustomer();setSearch('');setPayment('efectivo');setCheckoutDoc('none');setCreditClientId('');setCreditDueDate('');setCreditNotes('');setUsePlan(false);setCreditPlan(emptyCreditPlan());setCreditMode('CLP_FIXED');setOperationUnit(saleCurrency?.enabled?saleCurrency.settings.default_unit:'CLP');setCommercialReview(null);
      notify(result.already_recorded?'Esta venta a crédito ya estaba registrada.':'Venta a crédito #'+receipt.id+' registrada; el pago quedó PENDIENTE.','success');
      await refresh();await loadStoreStock();
    }catch(err){
      if(err.status>=400&&err.status<500&&err.status!==408&&err.status!==429){
        if(!_approval_wait){sessionStorage.removeItem('tito_pending_credit_sale');setCreditPending(null);}
        if(salePayload.commercial){setCommercialReview(null);setReviewRevision(n=>n+1);}
        notify('Venta a crédito rechazada: '+err.message,'error');
      }else{
        notify('Resultado incierto al registrar la venta a crédito: '+err.message+'. Comprueba Clientes → Crédito heredado y reintenta EL MISMO registro; no generes otra venta.','error');
      }
    }finally{setBusy(false);}
  }
  async function registerDelegatedDiscount(salePayload){
    setBusy(true);
    try{
      const result=await request('/sales/delegated-discount-approve',{method:'POST',body:{sale:salePayload}});
      const authorized={...salePayload,discount_approval_token:result.discount_approval_token};
      sessionStorage.setItem('tito_pending_sale',JSON.stringify(authorized));setPending(authorized);
      await register(authorized);
    }catch(err){
      notify('No se pudo autorizar este descuento delegado: '+err.message,'error');
    }finally{setBusy(false);}
  }
  async function register(salePayload) {
    setBusy(true);
    let recorded=false;
    try {
      const data=await request('/sales',{method:'POST',body:salePayload});
      const receipt={id:Number(data.sale_id),total:Number(data.total_clp),payment:salePayload.payment_method,items:salePayload.items.length,when:new Date().toISOString(),document_scope:documentScope,test_document_type:canIssueSaleDocs?pendingDocumentType(salePayload.request_id):null,deferred_delivery:data.deferred_delivery===true,reservation_id:data.reservation_id??null};
      if(['33','39'].includes(receipt.test_document_type)&&!receipt.deferred_delivery)receipt.automatic_document={status:'sending',message:'Solicitando documento de desarrollo…'};
      recorded=true;
      sessionStorage.removeItem('tito_pending_sale');setPending(null);
      sessionStorage.setItem('tito_last_sale',JSON.stringify(receipt));
      clearPendingDocument(salePayload.request_id);
      setLastSale(receipt);
      setDispatchReservation(null);setCart([]);resetCustomer();setSearch('');setPayment('efectivo');setCheckoutDoc('none');setCreditClientId('');setCreditDueDate('');setCreditNotes('');setOperationUnit(saleCurrency?.enabled?saleCurrency.settings.default_unit:'CLP');setCommercialReview(null);
      notify('Venta #'+receipt.id+(receipt.deferred_delivery?' registrada con entrega pendiente. Factura pendiente de emisión.':' registrada correctamente.'),'success');
      if(['33','39'].includes(receipt.test_document_type)&&!receipt.deferred_delivery){
        setSaleDocBusy(true);
        try{receipt.automatic_document=await emitDevelopmentDocument(request,{saleId:receipt.id,documentType:Number(receipt.test_document_type),requestId:salePayload.request_id});sessionStorage.setItem('tito_last_sale',JSON.stringify(receipt));setLastSale({...receipt});}
        finally{setSaleDocBusy(false);}
      }
      await onCashChanged();
      sessionStorage.removeItem('tito_pending_sale');setPending(null);
      refresh();await loadStoreStock();
    } catch(e) {
      if(recorded){notify('Venta registrada. No la repitas. No se pudo actualizar la vista: '+e.message,'error');return;}
      if (e.status>=400 && e.status<500 && e.status!==408 && e.status!==429) {
        sessionStorage.removeItem('tito_pending_sale');setPending(null);clearPendingDocument(salePayload.request_id);
        if(salePayload.commercial){setCommercialReview(null);setReviewRevision(n=>n+1);}
        notify(`Venta no registrada: ${e.message}`, 'error');
      } else notify('Resultado incierto por error de conexión. Reintenta exactamente la misma venta; así evitamos duplicarla.', 'error');
    } finally {setBusy(false);}
  }
  function checkout() {
    if(!saleReviewMatches(saleReviewKey,saleDraftSnapshot)||!canReview){notify('Revisa los datos de la venta antes de confirmar.','error');return;}
    setSaleReviewKey(null);
    if(lock||busy||saleDocBusy||!saleLocationId||(!legacyStock&&localById===null)||!cart.length){if(!legacyStock&&localById===null)notify('No fue posible cargar el stock del local.','error');return;}
    for(const c of cart){const q=Number(c.quantity);const freshProduct=saleProducts.find(p=>Number(p.id)===Number(c.product.id));const stock=dispatchReservation?Number(dispatchReservation.items.find(i=>Number(i.product_id)===Number(c.product.id))?.remaining_quantity??dispatchReservation.items.find(i=>Number(i.product_id)===Number(c.product.id))?.quantity??0):Math.max(0,Number(freshProduct?.stock_qty??0)-(reservedById[Number(c.product.id)]||0));if(!Number.isFinite(q)||q<=0||(c.product.sale_unit==='unidad'&&!Number.isInteger(q))||Math.abs(Math.round(q*1000)-q*1000)>0.00001||(!deferredDelivery&&q>stock)){notify(`Cantidad o stock insuficiente para ${c.product.name}.`,'error');return;}}
    if(commercialMode&&(!saleCurrency?.enabled||!validReview||commercialLoading||discountInvalid)){notify('Revisa los importes comerciales antes de confirmar.','error');return;}
    if(!commercialMode)for(const c of cart){
      const agreed=Number(c.unitPrice),list=Number(c.product.price_clp);
      if(!Number.isInteger(agreed)||agreed<0||agreed>list||(list>0&&agreed===0)){
        notify(`Revisa el precio acordado de ${c.product.name}. Debe ser un monto válido en pesos y no superar el precio de lista.`,'error');return;
      }
    }
    if(dispatchReservation&&dispatchReservation.items.some(i=>cart.find(c=>Number(c.product.id)===Number(i.product_id))?.serials.length!==Number(i.quantity))){notify('Selecciona exactamente las unidades reservadas.','error');return;}
    if(deferredDelivery){if(!advanceEnabled||!['efectivo','transferencia'].includes(payment)||!serialClient||!serialClients.find(c=>String(c.id)===serialClient)?.rut){notify('Entrega posterior de prueba requiere cliente con RUT y pago efectivo o transferencia.','error');return;}if(!canDiscount&&discountTotal>0){notify('Los descuentos con autorización remota aún no se admiten en esta modalidad.','error');return;}}
    if(hasSerialCart&&!deferredDelivery){if(payment!=='credito'&&!serialClient){notify('Selecciona el cliente de los equipos.','error');return;}if(payment==='credito'&&!commercialMode){notify('El crédito por serie requiere habilitar la venta comercial (SQL 043 y 043b).','error');return;}if(!commercialMode&&!canDiscount&&discountTotal>0){notify('Descuento autorizado por terceros pendiente para ventas por serie.','error');return;}if(cart.some(c=>Number(c.product.serial_control)===1&&(c.serials.length!==Number(c.quantity)||c.serials.length>500))){notify('Selecciona una serie por unidad.','error');return;}}
    if(serialClientQuery.trim()&&!serialClient){notify('Completa la identificación del cliente antes de confirmar.','error');return;}
    if((hasSerialCart||payment==='credito'||(canTestDoc&&checkoutDoc==='33'))&&!serialClient){notify('Esta venta requiere un cliente registrado.','error');return;}
    if(!serialClient&&!window.confirm('No ingresaste un RUT. ¿Confirmar venta como consumidor final?'))return;
    if(payment!=='credito'&&canTestDoc&&checkoutDoc==='33'&&(!(hasSerialCart||customerMode==='registered')||!serialClients.find(c=>String(c.id)===serialClient)?.rut)){notify('Para factura selecciona un cliente registrado con RUT.','error');return;}
    if(payment==='credito'){
      if(!canRegisterCredit){notify('No estás habilitado para registrar ventas a crédito.','error');return;}
      if(!canApproveDiscount&&(commercialMode?commercialDiscounts.length>0:cart.some(c=>Number(c.unitPrice)<Number(c.product.price_clp)))){notify('Para fiar con descuento también necesitas permiso para autorizar descuentos.','error');return;}
      const customer=serialClients.find(c=>String(c.id)===String(creditClientId));
      if(!customer||Number(customer.credit_enabled)!==1||Number(customer.is_active)!==1){notify('Selecciona un cliente habitual habilitado para crédito.','error');return;}
      const indexed=creditMode==='UF_INDEXED'&&operationUnit==='UF'&&saleCurrency?.indexed_credit_enabled===true;
      if(indexed&&!creditDueDate){notify('Indica fecha de vencimiento del crédito UF.','error');return;}
      const body={request_id:newId(),warehouse_id:saleLocationId,client_id:Number(creditClientId),due_date:planned?planPayload.installments[0].due_on:creditDueDate||null,notes:creditNotes.trim()||null,...(planned?{installment_plan:planPayload}:{}),...(indexed?{credit_mode:'UF_INDEXED'}:{}),...(commercialMode?{commercial:{operation_unit:operationUnit,expected:validReview.expected,...(commercialDiscounts.length?{discounts:commercialDiscounts}:{})}}:{}),items:cart.map(c=>({
        product_id:Number(c.product.id),quantity:Number(c.quantity),
        ...(commercialMode?(Number(c.product.serial_control)===1?{serial_numbers:c.serials}:{}):{unit_price_clp:Number(c.unitPrice),discount_reason:Number(c.unitPrice)<Number(c.product.price_clp)?c.discountReason||'Precio negociado':null})
      }))};
      if(!planned&&commercialMode&&!window.confirm(indexed?'¿Registrar deuda reajustable por '+validReview.commercial.total_uf+' UF? Se aplicará la UF del día a cada pago. No se registra un cobro.':'¿Registrar crédito por '+pesos(total)+'? La deuda queda fija en pesos desde esta fecha; no se registra un pago recibido.'))return;
      const pendingCredit=isAdmin?body:{...body,_approval_wait:true};sessionStorage.setItem('tito_pending_credit_sale',JSON.stringify(pendingCredit));setCreditPending(pendingCredit);if(isAdmin)void registerCredit(body);
      return;
    }
    const body={request_id:newId(),warehouse_id:saleLocationId,payment_method:payment,...(payment==='mixto'?{payments:mixedReview.lines,expected_total_clp:total}:{}),...(deferredDelivery?{deferred_delivery:true}:{}),...(payment==='transferencia'&&bankRefSettings?.reference_ready&&bankRef.trim()?{bank_reference:bankRef.trim().toUpperCase()}:{}),customer_mode:serialClient?'registered':'consumer_final',...(serialClient?{client_id:Number(serialClient)}:{}),...(dispatchReservation?{reservation_id:Number(dispatchReservation.id)}:{}),...(commercialMode?{commercial:{operation_unit:operationUnit,expected:validReview.expected,...(commercialDiscounts.length?{discounts:commercialDiscounts}:{})}}:{}),items:cart.map(c=>({
      product_id:Number(c.product.id),quantity:Number(c.quantity),...(!deferredDelivery&&Number(c.product.serial_control)===1?{serial_numbers:c.serials}:{}),
      ...(!commercialMode&&Number(c.unitPrice)<Number(c.product.price_clp)?{unit_price_clp:Number(c.unitPrice),discount_reason:c.discountReason||'Precio negociado'}:{})
    }))};
    if(deferredDelivery&&!window.confirm('¿Registrar venta de prueba por '+pesos(total)+' con entrega posterior de todos los productos? Se registrará el pago y compromiso sin salida física. Factura de desarrollo pendiente.'))return;
    if(!deferredDelivery&&commercialMode&&!window.confirm('¿Confirmar venta al contado por '+pesos(total)+'? Se conserva la unidad '+operationUnit+' y el valor UF revisado.'))return;
    if(deferredDelivery&&isAdmin)sessionStorage.setItem('tito_pending_sale_document',JSON.stringify({request_id:body.request_id,type:'33',scope:documentScope}));
    else if(canTestDoc&&['33','39'].includes(checkoutDoc))sessionStorage.setItem('tito_pending_sale_document',JSON.stringify({request_id:body.request_id,type:checkoutDoc,scope:documentScope}));
    else sessionStorage.removeItem('tito_pending_sale_document');
    if(!canDiscount&&(commercialMode?commercialDiscounts.length>0:cart.some(c=>Number(c.unitPrice)<Number(c.product.price_clp)))){
      if(canApproveDiscount){void registerDelegatedDiscount(body);return;}
      setApprovalPlan(body);
      return;
    }
    sessionStorage.setItem('tito_pending_sale',JSON.stringify(body));setPending(body);register(body);
  }
  async function approveDiscount(e){
    e.preventDefault();if(!approvalPlan||busy)return;
    const email=approvalEmail.trim().toLowerCase();
    if(!email||!approvalPassword){notify('El administrador debe ingresar su correo y contraseña.','error');return;}
    setBusy(true);
    try{
      const approved=await request('/sales/discount-approve',{method:'POST',body:{
        sale:approvalPlan,supervisor_email:email,supervisor_password:approvalPassword
      }});
      if(!approved.ok||!approved.discount_approval_token)throw new Error('No se recibió autorización válida.');
      const authorizedSale={...approvalPlan,discount_approval_token:approved.discount_approval_token};
      sessionStorage.setItem('tito_pending_sale',JSON.stringify(authorizedSale));
      setPending(authorizedSale);
      setApprovalPlan(null);setApprovalPassword('');setApprovalEmail('');
      notify('Descuento autorizado por '+approved.authorized_by+'. Registrando venta…','info');
      await register(authorizedSale);
    }catch(error){
      setApprovalPassword('');
      if(error.status===404)notify('La autorización de descuentos aún no está instalada en la API.','error');
      else notify('No se pudo autorizar: '+error.message,'error');
    }finally{setBusy(false);}
  }
  async function requestRemoteApproval(){
    if(!approvalPlan||remoteBusy)return;
    setRemoteBusy(true);
    try{
      const id=await addRemoteRequest(approvalPlan,{total_clp:total,list_total_clp:listTotal,discount_clp:discountTotal});
      // Esta venta queda aparcada en su propia solicitud. El siguiente cliente
      // recibe un carrito completamente nuevo, sin mezclar productos ni pagos.
      setApprovalPlan(null);setApprovalPassword('');setApprovalEmail('');
      setCart([]);resetCustomer();setSearch('');setPayment('efectivo');
      notify('Solicitud #'+id+' enviada. Puedes atender al siguiente cliente mientras se autoriza.','success');
      void loadStoreStock();
    }catch(error){
      notify('No se pudo confirmar la solicitud: '+error.message+'. Puedes reintentar sin cambiar los datos.','error');
    }finally{setRemoteBusy(false);}
  }
  const identificationRequired=deferredDelivery||hasSerialCart||payment==='credito'||(canTestDoc&&checkoutDoc==='33');
  const selectedPosCustomer=serialClients.find(c=>String(c.id)===serialClient);
  const customerSelected=!!serialClient||(!identificationRequired&&!serialClientQuery.trim());
  const draftRows=saleDraftRows(cart,commercialMode?(validReview?.commercial||{}):null);
  const saleDraftSnapshot=[draftRows,cart.map(c=>[c.product.id,c.discountReason,c.commercialDiscount,c.commercialDiscountReason]),serialClient,serialClientQuery,selectedPosCustomer?.name,selectedPosCustomer?.rut,creditClientId,payment,bankRef.trim(),checkoutDoc,deferredDelivery,canTestDoc,creditMode,creditDueDate,creditNotes,planned,creditPlan,planAvailable,creditApprovalAvailable,saleLocationId,dispatchReservation?.id,commercialMode,operationUnit,validReview?.expected,total,discountTotal,cashStatus?.session?.id];
  const saleDraftKey=saleReviewKeyOf(saleDraftSnapshot);
  const draftOpen=saleReviewMatches(saleReviewKey,saleDraftSnapshot);
  useEffect(()=>{if(saleReviewKey!==null&&(!active||!reviewVisible||saleReviewKey!==saleDraftKey))setSaleReviewKey(null);},[active,reviewVisible,saleDraftKey,saleReviewKey]);
  const mixedOperational=payment==='mixto'&&!commercialMode&&!hasSerialCart&&!dispatchReservation&&!deferredDelivery&&discountTotal===0;
  const canReview=(payment!=='mixto'||(mixedOperational&&mixedReview?.key===saleDraftKey))&&bankRefValid&&planValid&&cart.length>0&&customerSelected&&saleLocationId&&!lock&&!saleDocBusy&&saleDraftAmountsValid(draftRows,total)&&(!commercialMode||Boolean(validReview&&!commercialLoading&&!discountInvalid&&saleCurrency?.enabled));
  if(showPosClient)return <PosClientCreate request={request} initialRut={serialClientQuery} warehouseId={saleLocationId} onBack={()=>setShowPosClient(false)} onDone={c=>{customerSearchVersion.current++;setSerialClients(old=>[c,...old.filter(x=>String(x.id)!==String(c.id))]);setSerialClient(String(c.id));setCreditClientId(String(c.id));setCustomerMode('registered');setSerialClientQuery(c.rut||'');setRutLookup('found');setSerialClientError('');setShowPosClient(false);notify('Cliente seleccionado para esta venta.','success');}}/>;
  return <><div className="section-intro" style={{marginBottom:12}}><div><h2>Punto de venta</h2><p className="muted">Busca o escanea productos para vender.</p></div></div>
    <section className="panel" style={{padding:"12px 16px",marginBottom:12,display:"flex",alignItems:"center",justifyContent:"space-between",flexWrap:"wrap",gap:12}}>
      <div style={{display:"flex",alignItems:"center",flexWrap:"wrap",gap:16}}>
        <div><small className="helper">SUCURSAL</small><br/><strong>{saleLocations.find(w=>Number(w.id)===Number(saleLocationId))?.name||cashStatus.session.warehouse_name||'Verificando sucursal…'}</strong></div>
        <div><small className="helper">TURNO ACTIVO</small><br/><strong style={{color:"#078d6c"}}>● {cashStatus.session.drawer_name}</strong></div>
      </div>
      <div className="inline-actions" style={{flexWrap:"wrap"}}>
        <button type="button" className="ghost mini" disabled={busy||remoteBusy||saleDocBusy||Boolean(pending)} onClick={()=>onOpenCash(false)}>Rendición</button>
        <button type="button" className="primary mini" disabled={busy||remoteBusy||saleDocBusy||Boolean(pending)||cart.length>0||Boolean(dispatchReservation)} onClick={()=>onOpenCash(true)}>Cerrar caja</button>
      </div>
      {(cart.length>0||dispatchReservation||pending)&&<p className="helper" style={{width:"100%"}}>Finaliza o cancela la operación pendiente antes de cerrar la caja.</p>}
    </section>
    {advanceEnabled&&!dispatchReservation&&<section className="panel pad"><label className="credit-toggle"><input type="checkbox" checked={deferredDelivery} disabled={lock||cart.length>0} onChange={e=>{setDeferredDelivery(e.target.checked);setCheckoutDoc(e.target.checked?'33':'none');if(e.target.checked)setPayment('efectivo');}}/> Venta con entrega posterior (prueba)</label>{deferredDelivery&&<p className="helper">Todos los productos se comprometen sin salida física; la factura se prepara después del registro. No emitir documentos reales en este modo.</p>}{cart.length>0&&<small className="helper">Vacía el carrito para cambiar la modalidad de entrega.</small>}</section>}
    {legacyStock&&<p className="warning-box">Modo anterior: se utiliza stock global.</p>}
    {lastSale&&<section className="panel" style={{padding:"10px 14px",marginBottom:12,borderColor:"#a8d9c7",background:"#f1faf6"}}>
      <div style={{display:"flex",alignItems:"center",justifyContent:"space-between",flexWrap:"wrap",gap:10}}>
        <div role="status"><strong style={{color:"#087b5f"}}>✓ {lastSale.is_credit?'Crédito registrado':'Última venta confirmada'} #{lastSale.id} · {pesos(lastSale.total)}</strong><span className="helper"> · {lastSale.is_credit?'Pago pendiente':lastSale.payment}</span></div>
        <div className="inline-actions" style={{flexWrap:"wrap"}}>
          <button type="button" className="ghost mini" onClick={printLastSale} disabled={busy||saleDocBusy}>Voucher</button>
          <button type="button" className="ghost mini" disabled={busy||saleDocBusy} onClick={onShowSales} hidden={!isAdmin}>Historial</button>
          {isAdmin&&<button type="button" className="ghost mini" disabled={busy||saleDocBusy} onClick={()=>onOpenDte(lastSale.id)}>Documento</button>}
          <button type="button" className="ghost mini" disabled={busy||saleDocBusy} onClick={()=>{sessionStorage.removeItem('tito_last_sale');setLastSale(null);}} aria-label="Ocultar resumen de última venta">×</button>
        </div>
      </div>
      {lastSale.deferred_delivery&&<p className="helper">Entrega pendiente · Reserva #{lastSale.reservation_id}. Factura de desarrollo desde el administrador; no hay salida física.</p>}
      {canIssueSaleDocs&&lastSale.document_scope===documentScope&&['33','39'].includes(lastSale.test_document_type)&&<DteSaleTest key={lastSale.id+'-'+(lastSale.automatic_document?.status||'pending')} request={request} saleId={lastSale.id} checkoutType={lastSale.test_document_type} readOnly={!isAdmin} onBusyChange={setSaleDocBusy} automaticResult={lastSale.automatic_document}/>}
    </section>}
    {saleLocationId&&<ReservationsPanel compact key={saleLocationId} request={request} notify={notify} warehouseId={saleLocationId} products={reservableProducts} onChanged={loadStoreStock} onDispatch={prepareDispatch} disabled={lock||busy||!!dispatchReservation||cart.length>0}/>}
    {dispatchReservation&&<section className="panel pad"><strong>Preparando reserva #{dispatchReservation.id} · {dispatchReservation.client_name}</strong><p>{dispatchReservation.items.map(i=>i.name+' × '+i.quantity).join(' · ')}</p><button type="button" className="ghost" disabled={lock||busy} onClick={()=>{setDispatchReservation(null);setCart([]);setSerialClient('');}}>Salir de preparación sin cancelar reserva</button></section>}
    <CashierRemoteQueue queue={remoteQueue} onRetry={id=>retryRemote(id,{manual:true})} onCancel={cancelRemote} onDismiss={dismissRemote} onShowSales={onShowSales}/>
    <div className="sell-grid"><section className="panel pad"><div className="sale-product-heading"><h3>Agregar productos</h3><button className="ghost mini" type="button" disabled={busy} onClick={()=>{void refresh();void loadStoreStock();}}>↻ Actualizar existencias</button></div><input ref={inputRef} className="search-sale" type="search" placeholder="⌕  Buscar o escanear código…" value={search} onKeyDown={scan} onChange={e=>setSearch(e.target.value)} disabled={lock}/><p className="helper">Un lector USB tipo teclado puede ingresar el código y pulsar Enter.</p>
      <div className="product-tiles">{matches.map(p=><button key={p.id} disabled={lock||!!dispatchReservation||(!deferredDelivery&&Number(p.stock_qty)-(reservedById[Number(p.id)]||0)<=0)} onClick={()=>add(p)} className="product-tile"><span><strong>{p.name}</strong><small>{p.sku||p.barcode||'Sin código'} · Libre local {qtyFormat(Math.max(0,Number(p.stock_qty)-(reservedById[Number(p.id)]||0)))}</small></span><b>{p.price_unit==='UF'&&p.commercial_price?Number(p.commercial_price.final_amount).toLocaleString('es-CL',{maximumFractionDigits:6})+' UF':pesos(p.price_clp)}</b><span className="addcircle">+</span></button>)}{matches.length===0&&<Empty text={localById===null&&!legacyStock?'Cargando stock del local…':search.trim()?'No hay productos que coincidan.':'Escribe un nombre, SKU o código para buscar productos.'}/>}</div>{search.trim()&&matches.length===12&&<p className="helper">Se muestran hasta 12 coincidencias. Escribe más letras para precisar.</p>}</section>
      <section className="panel pad cart-panel"><div className="panel-heading"><div><h3>Detalle de venta</h3><p>{cart.length} productos distintos</p></div>{cart.length>0&&!lock&&!dispatchReservation&&<button className="text-button" onClick={()=>setCart([])}>Vaciar</button>}</div>{pending&&!busy&&<div className="warning-box">Hay una venta con resultado pendiente. Comprueba el historial antes de reintentar para evitar duplicados.</div>}
      {saleCurrency?.enabled&&!dispatchReservation&&<label>Unidad de la venta<select value={operationUnit} disabled={lock||busy} onChange={e=>{const next=e.target.value;if(next!==operationUnit&&discountTotal>0&&!window.confirm('Cambiar la unidad modifica cómo se calcula el descuento. Revisa los importes nuevamente. ¿Continuar?'))return;setOperationUnit(next);}}>{(Number(saleCurrency.settings.allow_both)===1?['CLP','UF']:[saleCurrency.settings.default_unit]).map(u=><option key={u} value={u}>{u==='UF'?'Unidad de Fomento (UF)':'Pesos chilenos (CLP)'}</option>)}</select></label>}
      {commercialMode&&<p className="helper">Venta comercial en CLP o UF. Al vender a crédito el saldo se fija en pesos. El descuento a crédito requiere permiso de autorización; las reservas siguen pendientes.</p>}
      {cart.length===0?<Empty text="Agrega productos para comenzar una venta."/>:<div className="cart-items">{cart.map(c=>{
        const hasDiscount=!commercialMode&&Number(c.unitPrice)<Number(c.product.price_clp);
        const commercialLine=validReview?.commercial?.lines.find(l=>Number(l.product_id)===Number(c.product.id));
        return <div key={c.product.id} className="cart-item cart-item-negotiable">
          <div className="cart-product-name"><strong>{c.product.name}</strong><small>Precio de lista: {c.product.price_unit==='UF'&&c.product.commercial_price?Number(c.product.commercial_price.final_amount).toLocaleString('es-CL',{maximumFractionDigits:6})+' UF':pesos(c.product.price_clp)} / {c.product.sale_unit}</small><button type="button" className="ghost mini remove-cart" disabled={lock||!!dispatchReservation} onClick={()=>removeFromCart(c.product.id)}>Quitar producto</button></div>
          <div className="cart-controls">
            {Number(c.product.serial_control)===1&&!deferredDelivery?<div><strong>Series: {c.serials.length}</strong><p className="helper">Selecciona equipos de entrega inmediata.</p><div className="field-row"><input value={c.serialSearch} maxLength={120} disabled={lock||c.serialBusy} onChange={e=>setCart(a=>a.map(x=>x.product.id===c.product.id?{...x,serialSearch:e.target.value}:x))} placeholder="Buscar serie"/><button type="button" className="ghost mini" disabled={lock||c.serialBusy} onClick={()=>findSaleSeries(c.product.id,saleLocationId,c.serialSearch)}>Buscar</button></div>{c.serialError&&<p role="alert">{c.serialError}</p>}<div style={{maxHeight:180,overflowY:'auto'}}>{c.available.map(s=><label key={s.id}><input type="checkbox" checked={c.serials.includes(s.serial_number)} disabled={lock||(!c.serials.includes(s.serial_number)&&c.serials.length>=500)} onChange={e=>toggleSaleSeries(c.product.id,s.serial_number,e.target.checked)}/>{s.serial_number}</label>)}{c.serialBusy&&<p>Cargando…</p>}{!c.serialBusy&&!c.available.length&&<p>Sin series disponibles.</p>}</div>{c.serialMore&&<p>Filtra para ver más series.</p>}{c.serials.filter(n=>!c.available.some(s=>s.serial_number===n)).map(n=><button type="button" key={n} className="ghost mini" disabled={lock} onClick={()=>toggleSaleSeries(c.product.id,n,false)}>{n} ×</button>)}</div>:<label>Cantidad <span className="sale-quantity-control"><button type="button" aria-label={'Restar uno a '+c.product.name} disabled={lock||Number(c.quantity)<=1||c.product.sale_unit!=='unidad'} onClick={()=>stepQty(c.product.id,-1)}>−</button><input aria-label={'Cantidad '+c.product.name} type="text" inputMode={c.product.sale_unit==='unidad'?'numeric':'decimal'} autoComplete="off" value={c.quantity} disabled={lock} onFocus={e=>e.currentTarget.select()} onChange={e=>changeQty(c.product.id,e.target.value)}/><button type="button" aria-label={'Sumar uno a '+c.product.name} disabled={lock||c.product.sale_unit!=='unidad'} onClick={()=>stepQty(c.product.id,1)}>+</button></span></label>}
            {commercialMode?<div><small>Precio unitario a cobrar</small><strong style={{display:'block'}}>{commercialLine?pesos(commercialLine.unit_price_clp):'Pendiente'}</strong>{operationUnit==='UF'&&commercialLine&&<small>{Number(commercialLine.unit_price_uf).toLocaleString('es-CL',{maximumFractionDigits:6})} UF</small>}</div>:<label>Precio unitario acordado ($)<input aria-label={'Precio unitario acordado de '+c.product.name} type="number" min={Number(c.product.price_clp)>0?1:0} max={Number(c.product.price_clp)} step="1" value={c.unitPrice} disabled={lock} onChange={e=>changePrice(c.product.id,e.target.value)}/></label>}
          </div>
          {commercialMode&&commercialDiscountAllowed&&<div className="formstack"><label>Descuento comercial (%)<input type="text" inputMode="decimal" placeholder="0" value={c.commercialDiscount??''} disabled={lock||busy} onChange={e=>setCart(old=>old.map(x=>x.product.id===c.product.id?{...x,commercialDiscount:e.target.value}:x))}/></label>{String(c.commercialDiscount??'').trim()!==''&&Number(String(c.commercialDiscount).replace(',','.'))!==0&&<label>Motivo de la rebaja<input maxLength={120} value={c.commercialDiscountReason??''} disabled={lock||busy} onChange={e=>setCart(old=>old.map(x=>x.product.id===c.product.id?{...x,commercialDiscountReason:e.target.value}:x))}/></label>}{commercialLine?.discount_basis_points&&<small>Lista: {pesos(commercialLine.list_price_clp)} · descuento {commercialLine.discount_basis_points/100}%</small>}</div>}
          {hasDiscount&&<div className="discount-note"><span>Rebaja: {pesos((Number(c.product.price_clp)-Number(c.unitPrice))*Number(c.quantity))}</span><label>Motivo <select value={c.discountReason} disabled={lock} onChange={e=>changeReason(c.product.id,e.target.value)}><option>Precio negociado</option><option>Compra por volumen</option><option>Cliente habitual</option><option>Promoción puntual</option></select></label></div>}
          <div className="item-subtotal">Subtotal: <strong>{commercialMode?(commercialLine?pesos(commercialLine.subtotal_clp):'Pendiente'):pesos(Number(c.unitPrice)*c.quantity)}</strong></div>
        </div>;
      })}</div>}
      <div className="cart-bottom"><PosCustomerRut value={serialClientQuery} onChange={changeCustomerRut} onLookup={()=>searchSerialClients()} status={rutLookup} error={serialClientError} customer={selectedPosCustomer} required={identificationRequired} disabled={lock||busy||saleDocBusy||!!dispatchReservation} reservation={!!dispatchReservation} onCreate={()=>setShowPosClient(true)}/>{!canApproveDiscount&&discountTotal>0&&<p className="discount-approval-notice"><strong>Se requiere autorización del administrador.</strong> El cajero no puede completar esta venta con descuento sin su aprobación.</p>}<label>Medio de pago<select value={payment} onChange={e=>{setPayment(e.target.value);setBankRef('');if(!['efectivo','transferencia'].includes(e.target.value))setCheckoutDoc('none');}} disabled={lock}><option value="efectivo">Efectivo</option><option value="transferencia">Transferencia</option>{!deferredDelivery&&<><option value="tarjeta">Tarjeta</option><option value="otro">Otro</option><option value="mixto">Pagos mixtos · revisión</option></>}{!deferredDelivery&&<option value="credito" disabled={!canRegisterCredit}>Crédito comercial o interno{!canRegisterCredit?' · sin permiso':''}</option>}</select></label>{!canRegisterCredit&&!deferredDelivery&&<small className="helper">No estás autorizado para vender a crédito. Solicita habilitación al administrador.</small>}{payment==='transferencia'&&bankRefSettings?.reference_ready&&<label>Referencia bancaria<input value={bankRef} maxLength={120} disabled={lock||busy} required={bankRefSettings.reference_required} onChange={e=>setBankRef(e.target.value)} placeholder="Identificador del comprobante"/><small className="helper">Usa el identificador del banco, no el monto. Cada transferencia tiene su propia referencia.</small>{!bankRefValid&&<small>Ingresa una referencia válida, sin espacios.</small>}</label>}{canTestDoc&&!deferredDelivery&&<label>Documento de venta · desarrollo<select value={checkoutDoc} disabled={lock||busy} onChange={e=>setCheckoutDoc(e.target.value)}><option value="none">Sin DTE de prueba / emitir después</option><option value="39">Boleta de prueba (39)</option><option value="33">Factura de prueba (33)</option></select><small className="helper">Se registra la venta una sola vez. Al confirmar se solicitará automáticamente este documento en OpenFactura desarrollo, con los datos de prueba configurados y el IVA 19% supuesto. No es oficial.</small></label>}{payment==='credito'&&canRegisterCredit&&<div className="credit-checkout-fields">
        <p className="warning-box">{planned?'El pie se registra solo al confirmar la venta; el saldo restante queda por cobrar.':'Esta operación entregará mercadería ahora y dejará todo el monto como deuda pendiente. No se contabiliza como dinero recibido.'}</p>
        {commercialMode&&operationUnit==='UF'&&isAdmin&&<label>Modalidad de deuda<select value={saleCurrency?.indexed_credit_enabled?creditMode:'CLP_FIXED'} disabled={lock} onChange={e=>{setCreditMode(e.target.value);if(e.target.value==='UF_INDEXED')setUsePlan(false);}}><option value="CLP_FIXED">Fija en pesos al emitir</option><option value="UF_INDEXED" disabled={!saleCurrency?.indexed_credit_enabled}>Reajustable en UF{saleCurrency?.indexed_credit_enabled?'':' · pendiente de habilitación'}</option></select></label>}{commercialMode&&<p className="helper">{creditMode==='UF_INDEXED'&&operationUnit==='UF'&&saleCurrency?.indexed_credit_enabled?'Saldo en UF; se aplica la tasa de cada pago.':'La deuda y los abonos posteriores permanecen en pesos.'} {planned?'Se registra únicamente el pie recibido.':'No se cobra al confirmar.'}</p>}{selectedPosCustomer&&Number(selectedPosCustomer.credit_enabled)!==1&&<p className="warning-box">El cliente no está habilitado para crédito. Solicita autorización al administrador.</p>}
        <label>Modalidad de crédito<select value={usePlan?'cuotas':'simple'} disabled={lock} onChange={e=>setUsePlan(e.target.value==='cuotas')}><option value="simple">Crédito simple / comercial · pagar después</option><option value="cuotas" disabled={!planAvailable||creditMode==='UF_INDEXED'}>Crédito interno con pie inicial y cuotas{!planAvailable?' · no disponible':''}</option></select></label>
        {!isAdmin&&<p className="helper">El administrador debe autorizar esta venta antes de confirmarla. {!creditApprovalAvailable?'La autorización de crédito aún no está disponible.':''}</p>}{planned?<CreditInstallmentForm form={creditPlan} onChange={setCreditPlan} total={total} today={quoteDateInChile()} disabled={lock}/>:<>{creditMode==='CLP_FIXED'&&<div><strong>Plazo comercial (sin pie ni cuotas)</strong><div className="action-row"><button type="button" className={creditDueDate===commercialDue30?'primary mini':'ghost mini'} aria-pressed={creditDueDate===commercialDue30} disabled={lock} onClick={()=>setCreditDueDate(commercialDue30)}>30 días</button> <button type="button" className={creditDueDate===commercialDue60?'primary mini':'ghost mini'} aria-pressed={creditDueDate===commercialDue60} disabled={lock} onClick={()=>setCreditDueDate(commercialDue60)}>60 días</button></div><small className="helper">Días corridos desde hoy (fecha de venta en Chile). Ajusta la fecha según la recepción de la factura y el acuerdo aplicable.</small>{creditDueDate>commercialDue30&&<p className="warning-box">Plazo superior a 30 días: verifica el acuerdo excepcional y los requisitos aplicables antes de emitir la factura. Registra su referencia en la observación.</p>}</div>}<label>Fecha comprometida de pago (opcional)<input type="date" value={creditDueDate} disabled={lock} onChange={e=>setCreditDueDate(e.target.value)}/></label></>}
        <label>Observación (opcional)<input maxLength={250} value={creditNotes} disabled={lock} onChange={e=>setCreditNotes(e.target.value)} placeholder="Ej. Don Cristóbal autorizó pagar el viernes"/></label>
      </div>}{discountTotal>0&&<div className="discount-total"><span>Total antes de rebajas</span><span>{pesos(listTotal)}</span><strong>Descuentos aplicados</strong><strong>-{pesos(discountTotal)}</strong></div>}{commercialMode&&<div className="panel pad"><p className="helper">{discountInvalid?'Indica un porcentaje válido (0,01 a 99,99) y un motivo para cada rebaja.':commercialLoading?'Calculando con UF registrada…':commercialError||(!validReview?'Completa las cantidades para revisar los importes.':'UF aplicada el '+validReview.commercial.settlement_date+': $'+Number(validReview.commercial.clp_per_uf).toLocaleString('es-CL',{minimumFractionDigits:2,maximumFractionDigits:2}))}</p>{validReview&&<p><strong>{Number(validReview.commercial.total_uf).toLocaleString('es-CL',{maximumFractionDigits:6})} UF</strong>{operationUnit==='CLP'?' · equivalencia referencial':' · importe comercial'}</p>}<button type="button" className="ghost mini" disabled={lock||busy||commercialLoading||!cart.length} onClick={()=>setReviewRevision(n=>n+1)}>Actualizar importes</button></div>}<div className="grand-total"><span>Total a cobrar</span><strong>{commercialMode&&!validReview?'Pendiente':pesos(total)}</strong></div>
      {creditPending?creditPending._approval_wait?<CreditApprovalWait key={creditPending.request_id} body={Object.fromEntries(Object.entries(creditPending).filter(([k])=>k!=='_approval_wait'))} request={request} busy={busy} onFinish={b=>registerCredit({...b,_approval_wait:true})} onClear={()=>{sessionStorage.removeItem('tito_pending_credit_sale');setCreditPending(null);setSaleReviewKey(null);}}/>:<div className="warning-box"><strong>Venta a crédito pendiente de confirmación</strong><p>Reintenta el MISMO registro. No crees una segunda venta mientras verificas el resultado.</p><button className="primary wide" disabled={busy} onClick={()=>registerCredit(creditPending)}>{busy?'Verificando…':'Reintentar el mismo crédito'}</button></div>:pending?<><button className="primary wide" disabled={busy} onClick={()=>register(pending)}>{busy?'Verificando…':'Reintentar exactamente la venta pendiente'}</button><button className="ghost wide" disabled={busy} onClick={()=>{if(window.confirm('Solo descarta este intento si verificaste que no existe una venta pendiente en el sistema. ¿Deseas descartarlo?')){sessionStorage.removeItem('tito_pending_sale');clearPendingDocument(pending.request_id);setPending(null);}}}>Descartar intento (revisar antes)</button></>:<>{payment==='mixto'?<MixedPaymentPreview total={total} request={request} canCredit={canRegisterCredit} disabled={lock||saleDocBusy||cart.length===0} cartKey={saleDraftKey} canOperational={mixedOperational&&customerSelected&&Boolean(saleLocationId)} onInvalidate={()=>{setMixedReview(null);setSaleReviewKey(null);}} onReview={lines=>{setMixedReview({key:saleDraftKey,lines});setSaleReviewKey(saleDraftKey);}}/>:<button type="button" className="primary wide" disabled={!canReview} onClick={()=>setSaleReviewKey(saleDraftKey)}>Revisar borrador de venta</button>}{active&&reviewVisible&&draftOpen&&canReview&&<SaleDraftReview modal businessName={businessName} customer={selectedPosCustomer} warehouse={saleLocations.find(x=>Number(x.id)===Number(saleLocationId))?.name||cashStatus.session.warehouse_name} payment={payment} documentLabel={deferredDelivery?'Factura de prueba · entrega posterior':canTestDoc&&checkoutDoc==='33'?'Factura de prueba':canTestDoc&&checkoutDoc==='39'?'Boleta de prueba':'Registro interno / emisión posterior'} rows={draftRows} total={total} discount={discountTotal} ufLabel={commercialMode&&operationUnit==='UF'?'Unidad comercial UF · '+(validReview?.commercial?.total_uf??'')+' UF':null} creditLabel={payment==='credito'?(planned&&planPayload?'Pie '+pesos(planPayload.initial_payment_clp)+' · '+planPayload.initial_payment_method+' · Saldo '+pesos(total-planPayload.initial_payment_clp)+' · '+planPayload.installments.map((r,i)=>'Cuota '+(i+1)+': '+r.due_on+' '+pesos(r.amount_clp)).join(' | '):'Sin cobro al confirmar · '+(creditDueDate?'Vencimiento '+creditDueDate:'Vencimiento por definir')):null} source={canTestDoc&&!deferredDelivery&&['33','39'].includes(checkoutDoc)?'Al confirmar esta venta autorizas la emisión automática del documento seleccionado exclusivamente en desarrollo, con emisor/receptor de prueba e IVA 19% supuesto. La venta se conserva si el envío falla.':payment==='mixto'?'Piloto interno sin emisión tributaria. '+mixedReview?.lines.map(l=>(l.method==='efectivo'?'Efectivo':'Transferencia')+' '+pesos(l.amount_clp)+(l.reference?' · Ref. '+l.reference:'')).join(' | '):deferredDelivery?'Venta de prueba con entrega posterior: no descuenta existencias al confirmar.':undefined} confirmLabel={deferredDelivery?'Registrar venta con entrega posterior':payment==='credito'&&!isAdmin?'Solicitar autorización':'Confirmar venta'} onBack={()=>setSaleReviewKey(null)} onConfirm={checkout}/>}</>}
      <p className="helper">Registro interno de venta. No constituye boleta ni factura del SII.</p></div></section></div>
    {approvalPlan&&<Modal title="Autorizar descuento de esta venta" onClose={()=>{if(!busy){setApprovalPlan(null);setApprovalPassword('');setApprovalEmail('');}}}>
      <div className="discount-approval-summary">
        <p>El cajero solicita un descuento puntual. El administrador debe revisar los montos y aprobar esta venta desde este dispositivo.</p>
        <div className="discount-approval-products">{approvalPlan.commercial&&validReview?.commercial?<><p>Unidad: {operationUnit} · UF {validReview.commercial.settlement_date}: {pesos(Number(validReview.commercial.clp_per_uf))}</p>{validReview.commercial.lines.filter(l=>l.discount_basis_points).map(l=><div key={l.product_id} className="discount-approval-product"><strong>{l.product_name_snapshot}</strong><small>{qtyFormat(l.quantity)} {l.sale_unit} · {pesos(l.list_price_clp)} → {pesos(l.unit_price_clp)} por unidad · {l.discount_basis_points/100}% · {l.discount_reason}</small></div>)}</>:cart.filter(c=>Number(c.unitPrice)<Number(c.product.price_clp)).map(c=><div key={c.product.id} className="discount-approval-product"><strong>{c.product.name}</strong><small>{qtyFormat(c.quantity)} {c.product.sale_unit} · {pesos(c.product.price_clp)} → {pesos(c.unitPrice)} por unidad · {c.discountReason}</small></div>)}</div>
        <div className="sale-detail-total"><span>Antes de rebaja</span><strong>{pesos(listTotal)}</strong></div>
        <div className="sale-detail-total"><span>Descuento solicitado</span><strong>-{pesos(discountTotal)}</strong></div>
        <div className="sale-detail-total"><span>Total a cobrar</span><strong>{pesos(total)}</strong></div>
        <p className="helper">La autorización se aplica solo a esta venta y vence en 5 minutos. No concede permisos generales al cajero.</p>
      </div>
      <form className="formstack" onSubmit={approveDiscount}>
        <label>Correo del administrador<input type="email" autoComplete="off" inputMode="email" required value={approvalEmail} disabled={busy} onChange={e=>setApprovalEmail(e.target.value)} placeholder="administrador@negocio.cl"/></label>
        <PasswordField label="Contraseña del administrador" autoComplete="off" required value={approvalPassword} disabled={busy} onChange={e=>setApprovalPassword(e.target.value)}/>
        <button className="primary wide" type="submit" disabled={busy||remoteBusy}>{busy?'Verificando autorización…':'Autorizar presencialmente y registrar'}</button>
        <button className="ghost wide" type="button" disabled={busy||remoteBusy} onClick={requestRemoteApproval}>{remoteBusy?'Enviando solicitud…':'Solicitar autorización a distancia'}</button>
        <button className="ghost wide" type="button" disabled={busy} onClick={()=>{setApprovalPlan(null);setApprovalPassword('');setApprovalEmail('');}}>Cancelar sin vender</button>
      </form>
    </Modal>}
  </>;
}

function timeChile(raw) {
  if (!raw) return '—';
  const stamp = new Date(String(raw).replace(' ','T')+'Z');
  return Number.isFinite(stamp.valueOf())
    ? stamp.toLocaleString('es-CL',{timeZone:'America/Santiago',dateStyle:'medium',timeStyle:'short'})
    : String(raw);
}

function SalesPanel({sales,onRefresh,request,notify,canVoid,canRequestReturns,canVoidDirect,onOpenDte,onIssueDte,onStartReturn,businessName}) {
  const [historyRows,setHistoryRows]=useState(sales),[historyTotals,setHistoryTotals]=useState(null),[historyNext,setHistoryNext]=useState(null),[historyLoading,setHistoryLoading]=useState(false);
  const historySequence=useRef(0);
  const [detail,setDetail]=useState(null);
  const [salesSection,setSalesSection]=useState('history');
  const [discountAuthorization,setDiscountAuthorization]=useState(null);
  const [voidTarget,setVoidTarget]=useState(null);
  const [returnCount,setReturnCount]=useState(null);
  const [creditSales,setCreditSales]=useState({});
  const [salesQuery,setSalesQuery]=useState(''); const [salesPeriod,setSalesPeriod]=useState('today'); const [salesStatus,setSalesStatus]=useState('all'); const [salesPage,setSalesPage]=useState(1);
  useEffect(()=>{
    if(!canVoid)return;
    let active=true;
    request('/credit/accounts').then(d=>{if(active)setCreditSales(Object.fromEntries((d.accounts||[]).map(a=>[Number(a.sale_id),a])));}).catch(()=>{});
    return ()=>{active=false;};
  },[sales,canVoid]);
  const [busy,setBusy]=useState(false);
  async function loadHistory(before=null){const sequence=++historySequence.current;setHistoryLoading(true);try{const p=new URLSearchParams({period:salesPeriod,status:salesStatus,q:salesQuery,...(before?{before}:{})});const d=await request('/sales?'+p);if(sequence===historySequence.current){setHistoryRows(old=>before?[...old,...d.sales]:d.sales||[]);setHistoryTotals(d.totals);setHistoryNext(d.next_before);}}catch(e){notify(e.message,'error');}finally{if(sequence===historySequence.current)setHistoryLoading(false);}}
  useEffect(()=>{const t=setTimeout(()=>void loadHistory(),200);return()=>clearTimeout(t);},[salesPeriod,salesStatus,salesQuery,sales]);
  const completed=historyRows.filter(s=>(s.status||'completed')==='completed');
  const total=completed.reduce((sum,s)=>sum+Number(s.total_clp),0);
  const filteredSales=useMemo(()=>historyRows.filter(s=>{
    const q=salesQuery.trim().toLocaleLowerCase('es-CL');
    const status=s.status||'completed';
    return (!q||[s.id,s.client_name,s.seller_email,s.warehouse_name,s.payment_method,saleHistoryPayment(s),creditSales[s.id]?'Crédito':''].some(x=>String(x??'').toLocaleLowerCase('es-CL').includes(q)||(q==='credito'&&Boolean(s.credit))))
      &&(salesStatus==='all'||status===salesStatus)
      &&inChilePeriod(s.created_at,salesPeriod);
  }),[historyRows,salesQuery,salesStatus,salesPeriod,creditSales]);
  const salesPageData=pageSlice(filteredSales,salesPage,20);
  useEffect(()=>setSalesPage(1),[salesQuery,salesPeriod,salesStatus]);
  async function printExistingSale(){
    if(!detail?.sale?.id||busy)return;
    const tab=window.open('','_blank');
    try{
      const result=await openSaleVoucher(detail,businessName,{isCredit:Boolean(creditSales[detail.sale.id]),tab,autoPrint:true});
      if(result==='downloaded')notify('Voucher PDF descargado. Ábrelo para imprimir o compartir.','info');
    }catch(error){if(tab&&!tab.closed)tab.close();notify('No se pudo generar el voucher: '+error.message,'error');}
  }
  async function openSale(id) {
    setBusy(true);
    try {
      const sale=await request('/sales/'+id);
      setDetail(sale);
      setDiscountAuthorization(null);
      setReturnCount(null);
      if(canRequestReturns){
        try{const info=await request('/sales/'+id+'/returns');setReturnCount((info.returns||[]).length);}
        catch(e){if(e.status!==404)notify('No se pudo revisar el historial de devoluciones: '+e.message,'error');}
      }
      try{
        const result=await request('/sales/'+id+'/discount-approval');
        if(result.approval)setDiscountAuthorization(result.approval);
        else{
          try{
            const remote=await request('/sales/'+id+'/remote-discount-approval');
            if(remote.approval)setDiscountAuthorization(remote.approval);
          }catch(e){if(e.status!==404)notify('No se pudo verificar aprobación remota: '+e.message,'error');}
        }
      }catch(e){if(e.status!==404)notify('No se pudo verificar la autorización: '+e.message,'error');}
    }
    catch(error){notify(error.message,'error');}
    finally {setBusy(false);}
  }
  async function voidSale(e) {
    e.preventDefault();
    if(!voidTarget)return;
    if(creditSales[voidTarget.id]){notify('Las ventas a crédito no pueden anularse directamente mientras exista una cuenta por cobrar.','error');return;}
    if(returnCount===null){notify('No se pudo verificar el estado de devoluciones.','error');return;}
    const f=new FormData(e.currentTarget);
    const reason=String(f.get('reason')||'').trim();
    if(reason.length<5){notify('El motivo debe contener al menos 5 caracteres.','error');return;}
    if(voidTarget.serial_client_name&&f.get('serial_inspection_confirmed')!=='on'){notify('Confirma la recepción física y estado de todas las series vendidas.','error');return;}
    if(!window.confirm((canVoidDirect?'¿Confirmar anulación':'¿Solicitar autorización para anular')+' de la venta #'+voidTarget.id+'? Solo se procesa el saldo no devuelto. Si corresponde, se solicitará NC en desarrollo; el reembolso se registra por separado.'))return;
    setBusy(true);
    try{
      const payload={request_id:newId(),reason,serial_inspection_confirmed:f.get('serial_inspection_confirmed')==='on'};
      const result=await request('/sales/'+voidTarget.id+(canVoidDirect?'/void':'/return-requests'),{method:'POST',body:canVoidDirect?payload:{operation_kind:'void',payload}});
      if(!canVoidDirect){notify('Solicitud pendiente de aprobación. No se modificó la venta ni el stock.','success');setVoidTarget(null);return;}
      if(result.return_id){const tax=await emitDevelopmentDocument(request,{saleId:Number(result.sale_id),documentType:61,returnId:Number(result.return_id),requestId:payload.request_id});notify(tax.message,tax.status==='provider_confirmed'?'success':'info');}
      setVoidTarget(null);
      notify('Venta #'+result.sale_id+' anulada. Stock repuesto; comprueba cualquier devolución de dinero por separado.','success');
      await onRefresh();
      await openSale(result.sale_id);
    }catch(error){notify(error.message,'error');}
    finally{setBusy(false);}
  }
  const lineDiscount=(item)=>Math.max(0,Math.round(Number(item.quantity)*(Number(item.list_price_clp)-Number(item.unit_price_clp))));
  const showSummary=canVoid&&salesSection!=='history';
  const showBreakdown=showSummary&&salesSection==='breakdown';
  return <div className="sales-page">
    <div className="section-intro"><div><p className="eyebrow">HISTORIAL</p><h2>Ventas registradas</h2><p className="muted">{showBreakdown?'Revisa cómo se componen las ventas netas y los cobros registrados.':showSummary?'Consulta los principales indicadores de ventas y cobros.':'Selecciona una venta para revisar sus productos y descuentos.'}</p></div>{!showSummary&&<button type="button" className="ghost" disabled={busy} onClick={onRefresh}>↻ Actualizar</button>}</div>
    {canVoid&&<SectionNav label="Secciones de ventas"><SectionNavItem active={!showSummary} disabled={busy} onClick={()=>setSalesSection('history')}>Historial de ventas</SectionNavItem><SectionNavItem active={showSummary&&!showBreakdown} disabled={busy} onClick={()=>setSalesSection('summary')}>Libro diario · resumen financiero</SectionNavItem><SectionNavItem active={showBreakdown} disabled={busy} onClick={()=>setSalesSection('breakdown')}>Desglose financiero</SectionNavItem></SectionNav>}
    <div className="sales-history" hidden={showSummary}>
    <div className="panel stats-grid two sales-stats"><Stat label="Ventas listadas" value={historyTotals?.count??historyRows.length} detail="Filtro actual (incluye anuladas)" ico="◷"/><Stat label="Ventas vigentes (bruto)" value={pesos(historyTotals?.gross_clp??total)} detail="Filtro actual, sin descontar devoluciones. No representa cobros." ico="$"/></div>
    <section className="panel pad sales-list">
      <div className="sales-list-heading"><h3>Historial de ventas</h3></div>
      <div className="list-filters sales-filters">
        <label>Buscar venta<input type="search" placeholder="N.º, vendedor o medio de pago…" value={salesQuery} onChange={e=>setSalesQuery(e.target.value)}/></label>
        <label>Período<select value={salesPeriod} onChange={e=>setSalesPeriod(e.target.value)}><option value="all">Todo el historial</option><option value="today">Hoy</option><option value="week">Esta semana</option><option value="month">Este mes</option></select></label>
        <label>Estado<select value={salesStatus} onChange={e=>setSalesStatus(e.target.value)}><option value="all">Todas</option><option value="completed">Vigentes</option><option value="voided">Anuladas</option></select></label>
      </div><p className="list-filter-note">Filtros del servidor · fechas de Chile. Las ventas y los cobros se consultan por separado en Libro diario.</p>
      <div className="table-wrap"><table><thead><tr><th>Venta</th><th>Cliente</th><th>Fecha Chile</th><th>Vendedor</th><th>Sucursal</th><th>Documento</th><th>Modalidad / pago</th><th>Estado</th><th>Total</th><th>Detalle</th></tr></thead><tbody>{salesPageData.rows.map(s=><tr key={s.id}><td><strong>#{s.id}</strong></td><td>{s.client_name||(s.customer_mode==='consumer_final'?'Consumidor final':'—')}</td><td>{timeChile(s.created_at)}</td><td>{s.seller_email||'—'}</td><td>{s.warehouse_name||'Local original'}</td><td>{saleHistoryDocument(s)}{s.credit_notes?.map((n,i)=><small className="sub" key={i}>NC{n.environment==='development'?' de prueba':''} #{n.folio}</small>)}</td><td>{saleHistoryPayment(s)}<small className="sub">{s.payment_lines?.map(l=>l.method+': '+pesos(l.amount_clp)).join(' + ')}</small></td><td><span className={'pill '+((s.status||'completed')==='voided'?'amber':'green')}>{saleHistoryState(s)}</span></td><td><strong className={(s.status||'completed')==='voided'?'muted':''}>{pesos(s.total_clp)}</strong></td><td><button className="ghost mini" disabled={busy} onClick={()=>openSale(s.id)}>Ver</button></td></tr>)}</tbody></table>{filteredSales.length===0&&<Empty text={sales.length===0?"Todavía no hay ventas registradas.":"No hay ventas que coincidan con estos filtros en los registros cargados."}/>}</div>
      <div className="list-pagination"><span>{salesPageData.total} ventas encontradas · Página {salesPageData.page} de {salesPageData.pages}</span><div className="inline-actions"><button type="button" className="ghost mini" disabled={salesPageData.page<=1} onClick={()=>setSalesPage(p=>p-1)}>← Anterior</button><button type="button" className="ghost mini" disabled={salesPageData.page>=salesPageData.pages} onClick={()=>setSalesPage(p=>p+1)}>Siguiente →</button></div></div></section>
      {historyNext&&<button type="button" className="ghost" disabled={historyLoading} onClick={()=>loadHistory(historyNext)}>Cargar más ventas</button>}
    </div>
    {canVoid&&<div className="sales-summary" hidden={!showSummary}><FinancialSummary request={request} notify={notify} variant="compact" view={showBreakdown?'breakdown':'overview'}/></div>}
    {detail&&<Modal className="sale-detail-dialog" title={'Venta #'+detail.sale.id+' · '+(detail.sale.warehouse_name||'Local original')} onClose={()=>setDetail(null)}>
      <div className="sales-detail-body">
      {detail.sale.status==='voided'&&<div className="warning-box"><strong>Venta anulada</strong><p>Motivo: {detail.sale.void_reason||'No informado'}</p><p>Por: {detail.sale.voided_by_email||'Administrador'} · {timeChile(detail.sale.voided_at)}</p></div>}
      {discountAuthorization&&<div className="discount-authorization-audit"><strong>Descuento autorizado</strong><span>Administrador: {discountAuthorization.supervisor_email} · {timeChile(discountAuthorization.approved_at)}</span></div>}
      <div className="sale-meta"><div><small>Fecha</small><strong>{timeChile(detail.sale.created_at)}</strong></div><div><small>Vendedor</small><strong>{detail.sale.seller_email||'—'}</strong></div><div><small>Medio registrado</small><strong className="capitalize">{creditSales[detail.sale.id]?'Crédito · pago diferido':detail.sale.payment_method}</strong></div>{(detail.sale.client_name||detail.sale.serial_client_name||detail.sale.customer_mode==='consumer_final')&&<div><small>Cliente</small><strong>{detail.sale.client_name||detail.sale.serial_client_name||'Consumidor final'}{detail.sale.client_rut?' · '+detail.sale.client_rut:''}</strong></div>}</div>
      <section className="sales-detail-products"><h4>Productos de la venta</h4><div className="table-wrap"><table className="sale-detail-table"><thead><tr><th>Producto</th><th>Cantidad</th><th>Precio</th><th>Subtotal</th></tr></thead><tbody>{detail.items.map(item=><tr key={item.id}><td><strong>{item.product_name||'Producto #'+item.product_id}</strong><small className="sub">{item.sku||''}</small>{item.serial_numbers?.length>0&&<small className="sub">Series: {item.serial_numbers.join(', ')}</small>}{lineDiscount(item)>0&&<small className="discount-line">Rebaja: {pesos(lineDiscount(item))} · {item.discount_reason||'Sin motivo registrado'}</small>}</td><td>{qtyFormat(item.quantity)}</td><td>{pesos(item.unit_price_clp)}</td><td><strong>{pesos(item.subtotal_clp)}</strong></td></tr>)}</tbody></table></div></section>
      {detail.sale.commercial&&<div className="panel pad"><strong>{detail.sale.commercial.quote_id?'Origen: cotización #'+detail.sale.commercial.quote_id:'Venta directa comercial'}</strong><p>Unidad acordada: {detail.sale.commercial.operation_unit} · Fecha de liquidación: {detail.sale.commercial.settlement_date}</p>{detail.sale.commercial.operation_unit==='UF'&&<p>Importe acordado: {Number(detail.sale.commercial.quoted_total_uf??detail.sale.commercial.total_uf).toLocaleString('es-CL',{maximumFractionDigits:6})} UF · UF aplicada: ${Number(detail.sale.commercial.clp_per_uf).toLocaleString('es-CL',{minimumFractionDigits:2,maximumFractionDigits:2})}</p>}{detail.sale.commercial.quote_id?<p>Equivalente al cotizar: {pesos(detail.sale.commercial.quoted_total_clp)}</p>:detail.sale.commercial.operation_unit==='CLP'&&<p>UF de referencia: ${Number(detail.sale.commercial.clp_per_uf).toLocaleString('es-CL',{minimumFractionDigits:2,maximumFractionDigits:2})} · {Number(detail.sale.commercial.total_uf).toLocaleString('es-CL',{maximumFractionDigits:6})} UF</p>}</div>}
      {detail.sale.payment_lines?.length>0&&<section className="panel pad"><h4>Componentes de pago</h4><div className="table-wrap"><table><thead><tr><th>Medio</th><th>Importe</th><th>Referencia</th></tr></thead><tbody>{detail.sale.payment_lines.map(p=><tr key={p.id}><td>{{efectivo:'Efectivo',transferencia:'Transferencia',debito:'Débito',tarjeta_credito:'Tarjeta de crédito',otro:'Otro'}[p.method]||p.method}</td><td>{pesos(p.amount_clp)}</td><td>{p.reference||'—'}</td></tr>)}</tbody></table></div></section>}
      <div className="sale-detail-total"><span>Total registrado</span><strong>{pesos(detail.sale.total_clp)}</strong></div>
      {canVoid&&<DteSaleTest key={detail.sale.id} request={request} saleId={detail.sale.id} readOnly/>}
      <div className="inline-actions sale-voucher-actions">
        {canVoid&&<button type="button" className="ghost" disabled={busy} onClick={()=>onOpenDte(detail.sale.id)}>Documentos tributarios de esta venta</button>}{canVoid&&detail.sale.status==='completed'&&<button type="button" className="ghost" disabled={busy} onClick={()=>onIssueDte(detail.sale.id)}>Preparar factura o boleta</button>}
        <button type="button" className="primary" disabled={busy} onClick={printExistingSale}>Imprimir voucher · 80 mm</button>
        <p className="helper">Se abrirá un PDF con el detalle de esta venta; podrás imprimirlo o guardarlo desde el navegador.</p>
      </div>
      {canVoid&&detail.sale.status!=='voided'&&creditSales[detail.sale.id]&&<p className="warning-box">Esta venta es a crédito. Para registrar una devolución, una anulación completa o un reembolso, usa Más → Clientes → Documentos por cobrar → Ver / gestionar. Allí se ajustan conjuntamente deuda e inventario.</p>}

      {canRequestReturns&&detail.sale.status!=='voided'&&!creditSales[detail.sale.id]&&<div className="sale-return-actions"><button className="primary wide" type="button" disabled={busy} onClick={()=>{setDetail(null);onStartReturn(detail.sale.id);}}>↩ Registrar devolución de productos</button>
        {returnCount!==null?<button className="ghost wide danger-button" disabled={busy} onClick={()=>setVoidTarget(detail.sale)}>{canVoidDirect?'Anular venta (solo saldo pendiente)':'Solicitar anulación de venta'}</button>:<p className="helper">Comprueba primero las devoluciones de la venta.</p>}
      </div>}
      <p className="helper">Registro interno de venta. No reemplaza boleta o factura del SII.</p>
      </div>
    </Modal>}
    {voidTarget&&<Modal className="sale-void-dialog" title={'Anular venta #'+voidTarget.id} onClose={()=>setVoidTarget(null)}>
      <div className="warning-box"><strong>Operación irreversible desde Tito POS</strong><p>Se mantendrá el registro y se devolverán las cantidades al inventario una sola vez. No hay reembolso bancario ni anulación de boletas SII.</p></div>
      <form className="formstack" onSubmit={voidSale}>
        {<label className="sales-inspection-check"><input type="checkbox" name="serial_inspection_confirmed" required/> Confirmo que recibí físicamente todos los productos pendientes de devolver, incluidas sus series, y están aptos para reventa.</label>}
        <label>Motivo de anulación<textarea name="reason" required minLength="5" maxLength="250" rows="3" placeholder="Ej. Venta registrada por error"/></label>
        <button className="primary wide" disabled={busy}>{busy?'Procesando…':'Confirmar anulación'}</button>
      </form>
    </Modal>}
  </div>;
}

function UsersPanel({request,notify,ownId,onIdentityChanged}) {
  const [users,setUsers]=useState([]);
  const [nameAvailable,setNameAvailable]=useState(false);
  const [salesLocations,setSalesLocations]=useState([]);
  const [staff,setStaff]=useState([]);
  const [staffEvents,setStaffEvents]=useState([]);
  const [delegationAvailable,setDelegationAvailable]=useState(false);
  const [loading,setLoading]=useState(true);
  const [busy,setBusy]=useState(false);
  const [showNew,setShowNew]=useState(false);
  const [newRole,setNewRole]=useState('cashier');
  const [resetUser,setResetUser]=useState(null);
  const [managedId,setManagedId]=useState(null);
  const [detailTab,setDetailTab]=useState('access');
  const detailHeading=useRef(null);
  const listHeading=useRef(null);
  const returnFocus=useRef(false);
  const [showActivity,setShowActivity]=useState(false);
  const [showCommissionReport,setShowCommissionReport]=useState(false);
  const [activityLoading,setActivityLoading]=useState(false);
  const [activityError,setActivityError]=useState('');
  const [filter,setFilter]=useState('');
  const [staffError,setStaffError]=useState('');
  const commissions=useSellerCommissions({request,notify});
  const staffIndex=new Map(staff.map(person=>[Number(person.id),person]));
  const managed=users.find(u=>Number(u.id)===managedId);
  const managedStaff=managed?staffIndex.get(Number(managed.id)):null;
  const managedCommission=managed?commissions.index.get(Number(managed.id)):null;
  const filtered=users.filter(u=>[u.full_name,u.email,u.role==='admin'?'Administrador':'Cajero vendedor',locationLabel(u),Number(u.is_active)===1?'Activo':'Desactivado'].join(' ').toLowerCase().includes(filter.trim().toLowerCase()));
  const userBusy=busy||commissions.busy;
  useEffect(()=>{if(managedId!==null||showActivity||showNew){detailHeading.current?.focus({preventScroll:true});detailHeading.current?.scrollIntoView({block:'start'});}else if(returnFocus.current){listHeading.current?.focus({preventScroll:true});returnFocus.current=false;}},[managedId,showActivity,showNew,showCommissionReport]);
  function openUser(id,tab='access'){if(userBusy)return;const person=users.find(u=>Number(u.id)===Number(id));if(!person)return;commissions.cancelEdit();commissions.clearHistory();setResetUser(tab==='password'?person:null);setDetailTab(tab);setManagedId(Number(id));if(tab==='commission')void commissions.readHistory(person);}
  function backToUsers(){if(userBusy)return;commissions.cancelEdit();commissions.clearHistory();setResetUser(null);returnFocus.current=true;setManagedId(null);setShowActivity(false);setShowNew(false);setShowCommissionReport(false);}
  function selectDetailTab(tab){if(userBusy)return;setResetUser(tab==='password'?managed:null);commissions.cancelEdit();setDetailTab(tab);if(tab==='commission'&&managed){commissions.clearHistory();void commissions.readHistory(managed);}}
  function locationLabel(u){
    const assigned=salesLocations.find(w=>Number(w.id)===Number(u.sales_warehouse_id));
    if(assigned)return assigned.name;
    if(u.sales_warehouse_id)return 'Ubicación no disponible';
    return salesLocations.length===1?salesLocations[0].name+' (automática)':'Sin asignar';
  }
  async function load() {
    try { const [data,w]=await Promise.all([request('/users'),request('/warehouses')]);setUsers(data.users||[]);setNameAvailable(data.full_name_ready===true);setSalesLocations((w.warehouses||[]).filter(x=>Number(x.is_sales_location)===1&&Number(x.is_active)===1)); }
    catch(e){notify(e.message,'error');}
    finally{setLoading(false);}
  }
  async function loadStaff(){
    try{
      const p=await request('/staff/permissions');
      setStaff(p.staff||[]);setDelegationAvailable(true);setStaffError('');
    }catch(error){
      setStaff([]);setDelegationAvailable(false);
      setStaffError(error.status===404?'Permisos especiales no disponibles en la API.':error.message);
    }
  }
  useEffect(()=>{load();void loadStaff();},[]);
  async function loadActivity(){
    setActivityLoading(true);setActivityError('');
    try{const e=await request('/staff/events');setStaffEvents(e.events||[]);}
    catch(e){setActivityError(e.message);}
    finally{setActivityLoading(false);}
  }
  function openActivity(){if(userBusy)return;setShowCommissionReport(false);setStaffEvents([]);setShowActivity(true);void loadActivity();}
  function openReport(){if(userBusy)return;setShowActivity(false);setShowCommissionReport(true);}
  async function refreshUsers(){setLoading(true);await Promise.all([load(),loadStaff(),commissions.load()]);}
  async function changeSalesLocation(user,warehouseId){
    const location=salesLocations.find(w=>Number(w.id)===warehouseId);
    if(!location||!window.confirm('Asignar '+location.name+' a '+user.email+'? Se cerrarán sus sesiones para aplicar el cambio.'))return;
    setBusy(true);
    try{await request('/users/'+user.id+'/sales-location',{method:'POST',body:{warehouse_id:warehouseId}});notify('Sucursal asignada; el cajero debe iniciar sesión nuevamente.','success');await load();}
    catch(e){notify('No se pudo asignar la sucursal: '+e.message,'error');}
    finally{setBusy(false);}
  }
  async function changeDelegation(person,key,enabled){
    const field=key==='can_approve_discounts'?'autorizar descuentos':'registrar fiados';
    if(!window.confirm((enabled?'¿Habilitar':'¿Revocar')+' '+field+' para '+person.email+'?'))return;
    setBusy(true);
    try{
      const next={
        can_approve_discounts:key==='can_approve_discounts'?enabled:Number(person.can_approve_discounts)===1,
        can_sell_credit:key==='can_sell_credit'?enabled:Number(person.can_sell_credit)===1
      };
      await request('/staff/permissions/'+person.id,{method:'POST',body:next});
      notify('Permisos actualizados para '+person.email+'.','success');
      await loadStaff();
    }catch(error){notify('No se actualizaron los permisos: '+error.message,'error');}
    finally{setBusy(false);}
  }
  async function changeReturnPermission(person,key,enabled){
    if(!window.confirm((enabled?'¿Habilitar':'¿Revocar')+' este permiso de devolución para '+person.email+'?'))return;
    setBusy(true);try{const keys=['can_return_without_approval','can_approve_returns','can_approve_cancellations','can_cancel_without_approval'];const body=Object.fromEntries(keys.map(k=>[k,k===key?enabled:Number(person[k])===1]));await request('/staff/return-permissions/'+person.id,{method:'POST',body});await loadStaff();notify('Permisos de devolución actualizados.','success');}catch(e){notify(e.message,'error');}finally{setBusy(false);}
  }
  async function create(e) {
    e.preventDefault();
    const f=new FormData(e.currentTarget);
    const password=String(f.get('password')||'');
    if(password!==String(f.get('confirm')||'')){notify('Las contraseñas no coinciden.','error');return;}
    setBusy(true);
    try {
      await request('/users',{method:'POST',body:{
        ...(f.has('full_name')?{full_name:String(f.get('full_name')||'').trim()||null}:{}),email:String(f.get('email')||'').trim(),role:String(f.get('role')||'cashier'),password,
        ...(f.get('role')==='cashier'?{can_sell_credit:f.has('can_sell_credit'),can_return_without_approval:f.has('can_return_without_approval')}:{})
      }});
      notify('Usuario creado correctamente.','success');setShowNew(false);returnFocus.current=true;await refreshUsers();
    }catch(e){notify(e.message,'error');}
    finally{setBusy(false);}
  }
  async function update(id,body,label) {
    if(!window.confirm(label))return;
    setBusy(true);
    try {await request('/users/'+id+'/update',{method:'POST',body});notify('Usuario actualizado.','success');await load();await loadStaff();if(body.full_name!==undefined&&Number(id)===Number(ownId))await onIdentityChanged?.();}
    catch(e){notify(e.message,'error');}
    finally{setBusy(false);}
  }
  async function reset(e) {
    e.preventDefault();
    const f=new FormData(e.currentTarget),password=String(f.get('password')||'');
    if(password!==String(f.get('confirm')||'')){notify('Las contraseñas no coinciden.','error');return;}
    setBusy(true);
    try {await request('/users/'+resetUser.id+'/update',{method:'POST',body:{password}});
      notify('Contraseña actualizada. El usuario deberá iniciar sesión nuevamente.','success');setResetUser(null);setDetailTab('access');
    }catch(e){notify(e.message,'error');}
    finally{setBusy(false);}
  }
  return <>
    {!managedId&&!showNew&&<>
    <div className="section-intro users-intro"><div><p className="eyebrow">ACCESOS</p><h2 ref={listHeading} tabIndex={-1}>Usuarios</h2><p className="muted">Administra accesos, comisiones y permisos desde una sola ficha.</p></div>{!showActivity&&!showCommissionReport&&<button type="button" className="primary" disabled={userBusy} onClick={()=>{setNewRole('cashier');setShowNew(true);}}>+ Nuevo usuario</button>}</div>
    <SectionNav label="Secciones de usuarios"><SectionNavItem active={!showActivity&&!showCommissionReport} disabled={userBusy} onClick={backToUsers}>Usuarios registrados</SectionNavItem><SectionNavItem active={showCommissionReport} disabled={userBusy} onClick={openReport}>Reporte de comisiones</SectionNavItem><SectionNavItem active={showActivity} disabled={userBusy} onClick={openActivity}>Actividad de permisos</SectionNavItem></SectionNav>
    </>}
    {showCommissionReport&&<CommissionMonthlyReport request={request} onBack={backToUsers}/>}
    {!managedId&&!showActivity&&!showNew&&!showCommissionReport&&<>
    <section className="panel users-unified">
      <div className="users-toolbar"><input aria-label="Buscar usuario por nombre, correo, rol, sucursal o estado" placeholder="Buscar por nombre, correo, rol, sucursal o estado…" value={filter} onChange={e=>setFilter(e.target.value)}/><small>{filtered.length} de {users.length} usuarios</small><button className="ghost mini" disabled={loading||userBusy||commissions.loading} onClick={refreshUsers}>Actualizar</button></div>
      {commissions.error&&<p className="warning-box" role="alert">Comisiones: {commissions.error}</p>}
      {staffError&&<p className="warning-box" role="alert">Permisos: {staffError}</p>}
      <div className="table-wrap"><table className="users-compact-table"><thead><tr><th scope="col">N.º</th><th scope="col">Usuario</th><th>Sucursal de caja</th><th>Comisión</th><th>Permisos especiales</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>{filtered.map((u,index)=>{
        const c=commissions.index.get(Number(u.id)),staffUser=staffIndex.get(Number(u.id)),active=Number(u.is_active)===1;
        const permissionText=u.role==='admin'?'Administrador':!delegationAvailable||!staffUser?'No disponible':!active?'Inactivo':[Number(staffUser.can_approve_discounts)===1?'Descuentos':null,Number(staffUser.can_sell_credit)===1?'Fiados':null,Number(staffUser.can_return_without_approval)===1?'Devoluciones':null,Number(staffUser.can_approve_returns)===1?'Aprobar devoluciones':null,Number(staffUser.can_approve_cancellations)===1?'Aprobar anulaciones':null,Number(staffUser.can_cancel_without_approval)===1?'Anular ventas':null].filter(Boolean).join(' · ')||'Sin delegaciones';
        return <tr key={u.id}><td className="users-row-number" data-label="N.º">{index+1}</td><td data-label="Usuario"><strong>{userDisplayName(u)}</strong><small className="sub">{u.email}</small><small className="sub">{u.role==='admin'?'Administrador':'Cajero / vendedor'}{Number(u.id)===ownId?' · Tu cuenta':''}</small></td><td data-label="Sucursal de caja">{locationLabel(u)}</td><td data-label="Comisión"><button type="button" className="ghost mini users-cell-link" disabled={userBusy} aria-label={'Comisión de '+u.email} onClick={()=>openUser(u.id,'commission')}>{commissions.loading?'…':!commissions.available?'No disponible':commissionPct(c?.commission_bps)}</button></td><td data-label="Permisos especiales"><button type="button" className="ghost mini users-cell-link" disabled={userBusy} aria-label={'Permisos de '+u.email} onClick={()=>openUser(u.id,'permissions')}>{permissionText}</button></td><td data-label="Estado"><span className={'pill '+(active?'green':'amber')}>{active?'Activo':'Desactivado'}</span></td><td data-label="Acciones"><button type="button" className="ghost mini" disabled={userBusy} aria-label={'Gestionar '+u.email} onClick={()=>openUser(u.id)}>Gestionar</button><button type="button" className="ghost mini" disabled={userBusy} aria-label={'Cambiar contraseña de '+u.email} onClick={()=>openUser(u.id,'password')}>Contraseña</button></td></tr>;
      })}</tbody></table>{loading&&<Empty text="Cargando usuarios…"/>}{!loading&&!filtered.length&&<Empty text={users.length?'No hay coincidencias.':'No hay usuarios registrados.'}/>}</div>
    </section>
    </>}
    {managed&&<div className="user-detail-page"><button type="button" className="ghost mini" disabled={userBusy} onClick={backToUsers}>← Volver a usuarios</button><div className="section-intro user-detail-heading"><div><p className="eyebrow">FICHA DE USUARIO</p><h2 ref={detailHeading} tabIndex={-1}>{managed.email}</h2><p className="muted">{managed.role==='admin'?'Administrador':'Cajero / vendedor'} · {locationLabel(managed)} · {Number(managed.is_active)===1?'Activo':'Desactivado'}</p></div></div>
      <SectionNav label="Secciones de usuario">{[['access','Acceso y sucursal'],['commission','Comisiones'],['permissions','Permisos'],['password','Contraseña']].map(([key,label])=><SectionNavItem key={key} active={detailTab===key} disabled={userBusy} onClick={()=>selectDetailTab(key)}>{label}</SectionNavItem>)}</SectionNav>
      <section className="panel pad user-detail-content">
      <div className="users-manage-sections">
        {detailTab==='access'&&<section><h3>Acceso y sucursal</h3><UserFullNameForm user={managed} available={nameAvailable} busy={userBusy} onSave={update}/><div className="catalog-form"><label>Rol<select value={managed.role} disabled={userBusy||Number(managed.id)===ownId} onChange={e=>update(managed.id,{role:e.target.value},'¿Cambiar el rol de '+managed.email+'?')}><option value="admin">Administrador</option><option value="cashier">Cajero</option></select></label>
        <label>Sucursal de caja<select value={managed.sales_warehouse_id||''} disabled={userBusy||Number(managed.is_active)!==1||!salesLocations.length} onChange={e=>changeSalesLocation(managed,Number(e.target.value))}><option value="" disabled>Automática si existe una sola ubicación de caja</option>{salesLocations.map(w=><option value={w.id} key={w.id}>{w.name}</option>)}</select></label></div><div className="inline-actions"><button className="ghost mini" disabled={userBusy||Number(managed.id)===ownId} onClick={()=>update(managed.id,{is_active:!Number(managed.is_active)},'¿Cambiar el estado de '+managed.email+'?')}>{Number(managed.is_active)?'Desactivar usuario':'Activar usuario'}</button></div></section>}
        {detailTab==='password'&&resetUser&&<section><h3>Cambiar contraseña</h3><form className="catalog-form" onSubmit={reset}><PasswordField label="Nueva contraseña" minLength={12} maxLength={72} name="password" required autoComplete="new-password"/><PasswordField label="Repetir nueva contraseña" minLength={12} maxLength={72} name="confirm" required autoComplete="new-password"/><div className="catalog-form-actions"><button type="button" className="ghost" disabled={busy} onClick={()=>selectDetailTab('access')}>Cancelar</button><button className="primary" disabled={busy}>{busy?'Guardando…':'Actualizar contraseña'}</button></div></form></section>}
        {detailTab==='commission'&&<section><h3>Comisión de venta</h3>{commissions.error&&<p role="alert" className="warning-box">{commissions.error}</p>}<p>{!commissions.available?'No disponible':commissionPct(managedCommission?.commission_bps)}</p><div className="inline-actions"><button className="ghost mini" disabled={userBusy||commissions.loading||!commissions.available||Number(managed.is_active)!==1} onClick={()=>commissions.openEdit(managed,managedCommission)}>Cambiar porcentaje</button><button className="ghost mini" disabled={userBusy||!commissions.available} onClick={()=>commissions.readHistory(managed)}>Actualizar historial</button></div>{commissions.editor}{commissions.historyView}</section>}
        {detailTab==='permissions'&&<section><h3>Permisos especiales</h3>{managed.role==='admin'?<p className="muted">El administrador tiene permisos de su rol; no necesita delegaciones de cajero.</p>:!delegationAvailable||!managedStaff?<p className="muted">No se pudieron consultar los permisos de este usuario.</p>:<><div className="user-permission-list"><label className="staff-switch"><input type="checkbox" disabled={userBusy||Number(managed.is_active)!==1} checked={Number(managedStaff.can_approve_discounts)===1} onChange={e=>changeDelegation(managedStaff,'can_approve_discounts',e.target.checked)}/>Autorizar descuentos propios</label><label className="staff-switch"><input type="checkbox" disabled={userBusy||Number(managed.is_active)!==1} checked={Number(managedStaff.can_sell_credit)===1} onChange={e=>changeDelegation(managedStaff,'can_sell_credit',e.target.checked)}/>Registrar fiados</label>{[['can_return_without_approval','Realizar devoluciones sin aprobación'],['can_approve_returns','Aprobar devoluciones de otros'],['can_approve_cancellations','Aprobar anulaciones de otros'],['can_cancel_without_approval','Anular ventas sin aprobación (incluye propias)']].map(([key,label])=><label className="staff-switch" key={key}><input type="checkbox" disabled={userBusy||Number(managed.is_active)!==1||!managedStaff.return_permissions_ready} checked={Number(managedStaff[key])===1} onChange={e=>changeReturnPermission(managedStaff,key,e.target.checked)}/>{label}</label>)}{!managedStaff.return_permissions_ready&&<p className="helper">Permisos de devolución pendientes de instalación autorizada de SQL109.</p>}</div><p className="helper">No permite editar catálogo, autorizar clientes nuevos ni modificar límites de crédito.</p></>}</section>}
      </div></section>
    </div>}
    {showActivity&&<section className="panel pad catalog-editor"><h3 ref={detailHeading} tabIndex={-1}>Actividad de autorizaciones</h3>
      <div className="inline-actions"><button type="button" className="ghost mini" disabled={activityLoading} onClick={loadActivity}>Actualizar</button><small>Últimos 50 eventos</small></div>
      {activityLoading&&<p role="status">Cargando actividad…</p>}{activityError&&<p role="alert" className="warning-box">{activityError}</p>}
      {!activityLoading&&!activityError&&!staffEvents.length&&<Empty text="Aún no hay autorizaciones delegadas registradas."/>}
      {staffEvents.map(event=><article className="commission-event" key={event.id}><strong>{({discount_authorized:'Descuento propio autorizado',discount_approved:'Solicitud aprobada',discount_rejected:'Solicitud rechazada',credit_sale:'Venta a crédito'})[event.event_type]||event.event_type}</strong><p>{event.actor_email} · {timeChile(event.created_at)}</p><small>{event.sale_id?'Venta #'+event.sale_id:event.description}{event.amount_clp===null?'':' · '+pesos(event.amount_clp)}</small></article>)}
      <p className="helper">Un descuento autorizado no garantiza que la venta haya terminado. Confirma su cierre en Ventas. Los avisos push requieren dispositivo registrado del administrador.</p>
    </section>}
    {showNew&&<div className="user-detail-page"><button type="button" className="ghost mini" disabled={busy} onClick={backToUsers}>← Volver a usuarios</button><div className="section-intro user-detail-heading"><div><p className="eyebrow">ACCESOS</p><h2 ref={detailHeading} tabIndex={-1}>Crear usuario</h2></div></div><section className="panel pad user-detail-content"><form className="catalog-form" onSubmit={create}><label>Nombre completo<input name="full_name" autoComplete="name" maxLength={160} required disabled={busy||!nameAvailable}/>{!nameAvailable&&<small className="helper">Nombre pendiente de instalación autorizada de SQL110.</small>}</label><label>Correo<input type="email" name="email" required maxLength="190" autoComplete="off"/></label><label>Rol<select name="role" value={newRole} onChange={e=>setNewRole(e.target.value)}><option value="cashier">Cajero</option><option value="admin">Administrador</option></select></label>{newRole==='cashier'&&<div className="catalog-wide user-permission-list"><label className="staff-switch"><input type="checkbox" name="can_sell_credit" defaultChecked/> Registrar fiados (crédito interno)</label><label className="staff-switch"><input type="checkbox" name="can_return_without_approval" defaultChecked/> Realizar devoluciones sin autorización individual</label><p className="helper">Puedes desmarcar estos permisos. El crédito conserva su autorización por venta.</p></div>}<PasswordField label="Contraseña (mínimo 12 caracteres)" name="password" minLength={12} maxLength={72} required autoComplete="new-password"/><PasswordField label="Repetir contraseña" name="confirm" minLength={12} required autoComplete="new-password"/><p className="helper catalog-wide">Entrega la contraseña de forma privada al trabajador. No se envían correos automáticamente.</p><div className="catalog-form-actions"><button type="submit" className="primary" disabled={busy}>{busy?'Guardando…':'Crear usuario'}</button></div></form></section></div>}
  </>;
}
function Modal({title,onClose,children,className=''}) { useEffect(()=>{function esc(e){if(e.key==='Escape')onClose();}document.addEventListener('keydown',esc);return()=>document.removeEventListener('keydown',esc);},[onClose]);return <div className="modal-backdrop" onMouseDown={e=>{if(e.target===e.currentTarget)onClose();}}><div className={className?`modal ${className}`:"modal"} role="dialog" aria-modal="true" aria-label={title}><div className="modal-head"><h3>{title}</h3><button className="ghost close" onClick={onClose} aria-label="Cerrar">×</button></div>{children}</div></div>}

const quoteResponseToken=new URLSearchParams(window.location.hash.slice(1)).get('cotizacion');
createRoot(document.getElementById('root')).render(quoteResponseToken!==null?<PublicQuoteResponse token={quoteResponseToken}/>:new URLSearchParams(window.location.search).get('platform')==='1'?<PlatformPanel/>:<App/>);
