# Cajas y movimientos de efectivo
Fuente: backend/private/cash_register.php en main, consultado 2026-12-19. Ficha parcial.
## Flujo
Configurar gaveta y fondo fijo → asignar cajero → abrir turno → registrar movimientos de efectivo → retirar efectivo si corresponde → contar y cerrar → consultar historial.
## API y tablas
R=lectura, C=inserción, U=actualización. Rutas relativas al grupo Slim.
| Ruta | Tablas directas y helpers identificados |
|---|---|
| GET /cash/current | cash_sessions, cash_drawers R |
| GET /cash/history | cash_sessions, cash_drawers, warehouses, users R |
| GET /cash/sessions/{id} | cash_movements R; titoCashBalance |
| GET /cash/drawers | cash_drawers, cash_sessions, warehouses, users, pos_terminals R |
| POST /cash/drawers | warehouses, users, businesses R; cash_drawers, pos_terminals C |
| GET /cash/drawers/{id}/fund-history | cash_drawers, cash_drawer_fund_history R |
| POST /cash/drawers/{id}/opening-fund | businesses R; cash_drawers R/U; cash_drawer_fund_history C mediante helper |
| POST /cash/drawers/{id}/update | businesses, cash_sessions R; cash_drawers R/U; pos_terminals U |
| POST /cash/drawers/{id}/assign | businesses, cash_sessions, users R; cash_drawers R/U |
| POST /cash/sessions/open | businesses, cash_drawers, cash_sessions R; cash_sessions C |
| POST /cash/sessions/{id}/withdraw | cash_sessions, cash_movements R; cash_movements C |
| POST /cash/sessions/{id}/close | cash_sessions R/U; titoCashBalance |
| POST /cash/policy | businesses, users, cash_drawers, cash_sessions R; cash_policy C/U |
## Libro de efectivo
titoCashRegisterSale inserta cash_movements únicamente si hay sesión y pago efectivo; tarjeta y transferencia no ingresan a gaveta.
titoCashRegisterExternal inserta movimientos de abonos, devoluciones, reembolsos y anticipos; UUID estable derivado del origen. Requiere transacción y comprueba liquidez para salidas.
titoCashBalance lee sesión, gaveta, bodega, usuario y movimientos agrupados. Efectivo esperado = fondo inicial + ventas efectivo + abonos efectivo + anticipos efectivo + adiciones - retiros - devoluciones cliente - reembolsos crédito - reembolsos anticipos. Totales por medio de pago se consultan aparte mediante helpers. No confundir ventas totales con efectivo físico.
## Apertura y cierre
Apertura: request_id, drawer_id, opening_clp, confirmed_receipt. Requiere esquema SQL 084, gaveta activa asignada al cajero y ubicación, fondo autorizado. Bloqueo de empresa, idempotencia y restricciones únicas de turno.
Cierre: counted_clp, reason. Bloquea turno abierto, permite administrador o cajero titular. Diferencia = contado - esperado; si no es cero exige justificación de al menos cinco caracteres. Guarda esperado, contado, diferencia, motivo, actor y fecha en cash_sessions. Rollback ante error.
Retiro: request_id, amount_clp; contrato completo pendiente. Fondo fijo: default_opening_clp, expected_previous_clp y motivo; auditoría en cash_drawer_fund_history. Política obligatoria exige gaveta activa por usuario admin/cashier activo y al menos un turno abierto.
## QA pendiente
Apertura simultánea, fondo autorizado, reintentos, permisos, ventas efectivo/tarjeta/transferencia, pagos mixtos, abonos, retiros, devoluciones, cierre exacto y con diferencia, cierre concurrente, aislamiento y rollback. Desglose por denominaciones de interfaz no verificado; backend de cierre recibe total contado. Revisar dependencias de terminales heredadas y su vigencia, helpers de pagos mixtos y conciliación. Sin pruebas nuevas.
