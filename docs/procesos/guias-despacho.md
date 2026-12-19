# Guías de despacho
Fuentes main consultadas 2026-12-19: backend/private/dte_dispatch_guides.php, advance_dispatches.php, dte_guide_emission.php, dte_guide_reconciliation.php, dte_guide_recovery.php. Ficha parcial.
## Procesos separados
Despacho de cotización → propuesta tributaria → borrador → preview proveedor → intento de emisión → conciliación/recuperación. Despacho anticipado tiene circuito separado. No equiparar borrador o archivo de laboratorio con DTE autorizado.
## API y tablas
R lectura, C inserción, U actualización. Rutas relativas al grupo Slim.
| Ruta | SQL directo y helpers identificados |
|---|---|
| GET /dte/dispatch-guides | quote_dispatches, sales, dte_dispatch_guide_drafts R |
| GET /dte/dispatch-guides/{dispatch} | quote_dispatches, dte_dispatch_guide_drafts R |
| POST /dte/dispatch-guides/{dispatch}/preview | helpers de despacho y líneas |
| POST /dte/dispatch-guides/{dispatch} | dte_dispatch_guide_drafts R/C |
| POST /dte/dispatch-guides/{dispatch}/{draft}/discard | dte_dispatch_guide_drafts R/U |
| GET /dte/dispatch-guides/{dispatch}/{draft}/emission | dte_dispatch_guide_drafts R |
| POST /dte/dispatch-guides/{dispatch}/{draft}/provider-preview | helpers de contexto de emisión |
| POST /dte/dispatch-guides/{dispatch}/{draft}/emit | dte_dispatch_guide_drafts R; dte_guide_attempts C/U |
| POST /dte/guide-attempts/{id}/reconcile | dte_guide_attempts, dte_dispatch_guide_drafts, dte_tax_reviews, dte_documents R; dte_guide_reconciliations R/C |
| GET /dte/guide-attempts/{id}/queries | dte_guide_attempts, dte_guide_queries R |
| POST /dte/guide-attempts/{id}/queries | dte_guide_attempts R/U; dte_guide_queries C |
| GET /dte/advance-dispatches | advance_dispatches R |
| GET /dte/advance-dispatches/{id}/guide-file | advance_dispatches R |
| GET /dte/advance-dispatches/{id}/guide-draft | advance_dispatches R |
| POST /dte/advance-dispatches/{id}/guide-preview | advance_dispatches, sales, dte_sale_test_attempts R |
| POST /dte/advance-dispatches/{id}/guide-draft | advance_dispatches R/U; sales, dte_sale_test_attempts R |
| POST /sales/reservations/{id}/advance-dispatch | helpers: advance_dispatches, advance_dispatch_items, advance_dispatch_units C; serial_reservation_items, serial_reservations U; serial_sale_snapshots C; dependencias de stock y garantías pendientes |
## Dependencias
Propuesta de guía normal consulta quotes, habitual_clients, warehouses, sale_items, products, serial_product_controls, customer_returns, credit_adjustments y credit_accounts. Contexto de emisión consulta dte_documents, dte_tax_reviews, dte_guide_attempts y dte_guide_reconciliations. Despacho anticipado consulta reservas, ventas, series, XML de recepción y coberturas. Preview anticipado devuelve snapshot y hash tras rollback.
## Estado observado
En main, advanceDispatchEnabled() retorna false y dteGuideEmissionEnabled() retorna false. Rutas presentes no equivalen a operación habilitada. PR39 no forma parte de esta revisión de main; revisar separadamente antes de integrar. No emitir documentos reales para QA.
## QA pendiente
Despacho total/parcial, cantidades y series, stock reservado, garantías por entrega, borrador y descarte, datos tributarios, idempotencia, rechazo proveedor, conciliación y recuperación, permisos, aislamiento y rollback. Frontend, contratos completos y dependencias transitivas pendientes. Sin pruebas nuevas ni cambios operativos.
