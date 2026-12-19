# Devoluciones y notas de crédito
Fuentes: customer_returns.php, credit_operations.php, dte_credit_notes.php, dte_nc_emission.php, dte_return_credit.php, main 2026-12-19. Ficha parcial.
## Flujo
Buscar venta/serie → evaluar devolución → registrar devolución y eventual reposición → confirmar reembolso por separado → consultar documento tributario original → previsualizar NC → guardar borrador → emisión condicionada y conciliación posterior. Venta a crédito usa ajustes y reembolsos del libro de crédito.
## API y tablas
R lectura, C inserción, U actualización; rutas relativas al grupo Slim.
| Ruta | Tablas directas y helpers identificados |
|---|---|
| GET /returns | customer_returns, users R |
| GET /returns/assessments | customer_return_assessments, users R |
| POST /sales/{id}/return-assessments | sales, credit_accounts, sale_items, products, customer_return_items R; customer_return_assessments R/C |
| GET /returns/search | serial_units, serial_sale_units, sales, sale_items, serial_sale_snapshots, serial_sale_reversals, credit_accounts, products R |
| GET /sales/{id}/returns | sales, serial_sale_snapshots, sale_items, products, customer_return_items, customer_returns, users, serial_sale_reversals, serial_units R |
| POST /sales/{id}/returns | sales, credit_accounts, sale_items, products R; customer_returns R/C; customer_return_items R/C; helpers de stock y series |
| GET /returns/{id}/refund-distribution | customer_returns R; helpers pagos mixtos |
| POST /returns/{id}/confirm-refund | customer_returns R/U; cash_movements C si efectivo y sesión aplicable |
| POST /credit/accounts/{id}/returns | credit_adjustments R/C; helpers |
| POST /credit/accounts/{id}/void | credit_adjustments R/C; customer_returns, sale_items R; credit_accounts, sales U |
| POST /credit/accounts/{id}/refunds | credit_refunds R/C |
| GET /dte/return-credit/{kind}/{id} | customer_returns, credit_adjustments, credit_accounts R |
| GET /dte/originals/{id}/credit-notes | dte_original_documents, dte_credit_note_drafts, dte_nc_attempts R mediante helpers |
| POST /dte/originals/{id}/credit-notes/preview | helpers de original, fuente e historial |
| POST /dte/originals/{id}/credit-notes | dte_credit_note_drafts R/C; helpers de original y fuente |
| GET /dte/originals/{id}/credit-notes/{draft}/emission | dte_credit_note_drafts R; helper de intentos |
| POST /dte/originals/{id}/credit-notes/{draft}/provider-preview | contexto de emisión, rollback |
| POST /dte/originals/{id}/credit-notes/{draft}/emit | dte_credit_note_drafts R; dte_nc_attempts C/U; dte_external_credit_notes R mediante contexto |
## Controles
Devolución usa transacción y bloqueo de empresa, request_id y payload_hash. Reposición depende de resolución/condición y helpers titoRestoreSerialLocationStock o titoApplyLocationStock; no asumir que toda devolución repone. Confirmación de reembolso bloquea registro y cambia pending a confirmed, conserva método, referencia, actor y fecha. Efectivo registra movimiento mediante titoCashRegisterExternal. Pagos mixtos tienen distribución propia.
NC: dteNcOriginal bloquea documento original, dteNcSource vincula devolución o ajuste, dteNcBuild calcula propuesta, borrador conserva snapshot JSON y SHA256; reintento valida hash. SQL 053 requerido para borrador. dteNcEmissionEnabled condiciona emisión; contexto impide duplicar nota externa registrada. Preview proveedor revierte transacción. Intento conserva idempotency_key y payload_sha256. No asumir emisión efectiva por crear borrador ni por confirmar devolución.
## QA pendiente
Devolución parcial/total, condición y serie, reposición, pagos mixtos, reembolso, crédito, duplicados, original tributario, montos y referencias, borrador, emisión deshabilitada/habilitada en sandbox, conciliación, recuperación y rollback. Archivo dte_external_nc.php no encontrado en ruta consultada; localizar implementación real de notas externas, descarte, recuperación y conciliación en segunda pasada. Frontend y dependencias indirectas pendientes. No se ejecutaron pruebas nuevas.
