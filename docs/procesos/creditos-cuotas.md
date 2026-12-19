# Créditos y cuotas
Fuentes: backend/private/habitual_credit.php, credit_operations.php, credit_installments.php, credit_cheques.php en main consultado 2026-12-19. Ficha parcial; frontend, contratos completos y dependencias transitivas pendientes.
## Flujo
Cliente → venta a crédito → cuenta por cobrar → pie y calendario opcionales → abonos → saldo y vencimientos → ajustes, devolución o reembolso cuando corresponda. Cheques y transferencias múltiples tienen controles propios.
## API y SQL observado
R=lectura, C=inserción, U=actualización. Rutas relativas al grupo Slim.
| Ruta | Tablas directas o helpers identificados |
|---|---|
| GET /clients | habitual_clients R |
| POST /clients | habitual_clients C |
| POST /clients/{id}/update | habitual_clients R/U |
| GET /clients/commercial | habitual_clients R |
| POST /clients/commercial | habitual_clients C |
| POST /clients/commercial/{id}/update | habitual_clients R/U |
| GET /clients/commercial/{id}/history | habitual_clients, sales, credit_accounts, credit_payments, credit_adjustments, credit_refunds, quotes, quote_followups, reservas, devoluciones y series R |
| GET /credit/accounts | consulta mediante titoCreditAccountListSql; desglose pendiente |
| GET /credit/accounts/{id} | sale_commercial_snapshots, credit_payments, users R; helpers de cuenta |
| GET /credit/installment-settings | configuración de cuotas |
| POST /credit/sales | habitual_clients, credit_accounts, products R; credit_sale_approvals C/U; sales C/U; serial_sale_snapshots, sale_items, credit_accounts C; credit_payments y credit_installment_plans C mediante creditPlanStore |
| POST /credit/accounts/{id}/payments | credit_accounts, credit_payments R; credit_payments C |
| GET /credit/adjustments | credit_adjustments, credit_accounts, habitual_clients R |
| GET /credit/accounts/{id}/adjustments | credit_accounts, credit_adjustments, users, credit_refunds, sale_items, products, credit_adjustment_items, credit_refund_payment_links R |
| POST /credit/accounts/{id}/returns | credit_adjustments R/C; otros efectos mediante helpers |
| POST /credit/accounts/{id}/void | credit_adjustments R/C; customer_returns, sale_items R; credit_accounts, sales U |
| POST /credit/accounts/{id}/refunds | credit_refunds R/C; vínculos y caja por revisar |
| GET /reports/financial-summary | helper titoCreditFinancialSummary/period; SQL pendiente |
| GET /credit/cheques | credit_cheques, credit_accounts, habitual_clients R |
| GET /credit/cheques/{id}/events | credit_cheques, credit_cheque_events, users R |
| POST /credit/cheques | credit_cheques R/C |
| GET /credit/cheques/{id}/reversal-preview | credit_cheques, credit_cheque_collections, credit_payments, bank_reconciliation_matches R |
| POST /credit/cheques/{id}/status | credit_cheques R/U; eventos mediante helper |
## Cálculo real del saldo
titoCreditTotals lee ajustes, pagos y reembolsos; excluye pagos cuya imputación RT-014 esté revertida mediante bankTransferActivePaymentClause.
net_total_clp = original - adjusted_clp.
balance_clp = max(0, net_total_clp - paid_clp).
refund_due_clp = max(0, paid_clp - net_total_clp - refunded_clp).
No representar deuda negativa como saldo de cuenta: exceso se informa como reembolso pendiente. Rechaza libro inconsistente si neto negativo o reembolso superior al exceso.
## Cuotas
creditPlanParse y creditPlanParseSchedule validan plan; creditPlanCheck verifica total y fechas. creditPlanStore registra pago inicial cuando corresponde; creditPlanStoreCalendar guarda credit_installment_plans con installments_json, initial_payment_id e initial_payment_clp. creditPlanProject proyecta calendario a partir de pagos y ajustes. Plan de cuotas exige CLP_FIXED y primera fecha igual a fecha de compromiso.
POST /credit/sales admite request_id, client_id, due_date, notes, items, warehouse_id, commercial, credit_mode, installment_plan, approval_action. No se presume habilitación de todas las modalidades.
## Seguridad y dependencias
titoCreditAccountLock bloquea cuenta y venta por empresa con FOR UPDATE; creditUFAssertFixed controla modalidad. Rutas de pagos y consulta de cuentas usan adminOnly en código observado. Revisar permisos restantes por ruta. Ajustes físicos y monetarios deben quedar en un único commit según diseño del módulo. RT-014 impide ajustes incompatibles con imputaciones activas. Revisar caja, inventario, series, aprobaciones, UF, conciliación y cheques antes de declarar mapa completo.
## QA pendiente
Venta a crédito, pie, cuotas, vencimientos, abonos parciales, liquidación, sobrepago, idempotencia, aislamiento, devolución, anulación, reembolso, cheques, RT-014 y rollback. No se ejecutaron pruebas nuevas.
