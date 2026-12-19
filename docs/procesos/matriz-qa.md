# Matriz maestra QA
64 casos iniciales, no ejecutados. Referencia: fichas del manual y main 606856d2c08100f51f6e147d04e368ed26711f08; selector DTE PR39 separado. Las rutas y tablas son referencias del proceso, no un contrato exhaustivo por caso.
## Entorno y criterios
MySQL desechable con migraciones y datos sintéticos; dos empresas, administrador y vendedor, caja, bodega, productos con/sin series, clientes y XML ficticios. Nunca usar datos reales ni emitir DTE reales. Registrar commit, migraciones, fixture, solicitud/respuesta redactada, estado SQL antes/después y resultado. Cada caso debe comprobar persistencia o ausencia de cambios según expectativa. Estados: Pendiente, Aprobado, Fallido, Bloqueado. CI histórico no equivale a aprobación de estos casos.
## Casos
| ID | Proceso | Resultado esperado | API de referencia | Tablas de referencia | Estado | Evidencia |
|---|---|---|---|---|---|---|
| RT014-01 | Transferencias múltiples | Distribuir un recibo entre tres deudas; remanente correcto | /credit/bank-transfers | bank_transfer_receipts, bank_transfer_allocations, credit_payments | Pendiente | — |
| RT014-02 | Transferencias múltiples | Rechazar exceso de saldo y duplicado | /credit/bank-transfers | bank_transfer_receipts, bank_transfer_allocations, credit_payments | Pendiente | — |
| RT014-03 | Transferencias múltiples | Revertir aplicación y restaurar deuda | /credit/bank-transfers | bank_transfer_receipts, bank_transfer_allocations, credit_payments | Pendiente | — |
| RT014-04 | Transferencias múltiples | Dos solicitudes concurrentes no duplican aplicación | /credit/bank-transfers | bank_transfer_receipts, bank_transfer_allocations, credit_payments | Pendiente | — |
| COT-01 | Cotizaciones | Crear y editar cotización con neto/IVA/total | /quotes | quotes, quote_items, serial_reservations | Pendiente | — |
| COT-02 | Cotizaciones | Reservar y cancelar series | /quotes | quotes, quote_items, serial_reservations | Pendiente | — |
| COT-03 | Cotizaciones | Convertir una sola vez a venta | /quotes | quotes, quote_items, serial_reservations | Pendiente | — |
| COT-04 | Cotizaciones | Vencimiento y liberación de reserva | /quotes | quotes, quote_items, serial_reservations | Pendiente | — |
| POS-01 | Ventas POS | Venta contado con stock y caja correctos | /sales | sales, sale_items, products, warehouse_stocks, serial_units, cash_movements | Pendiente | — |
| POS-02 | Ventas POS | Venta serializada con cliente | /sales | sales, sale_items, products, warehouse_stocks, serial_units, cash_movements | Pendiente | — |
| POS-03 | Ventas POS | Rechazar stock insuficiente y serie repetida | /sales | sales, sale_items, products, warehouse_stocks, serial_units, cash_movements | Pendiente | — |
| POS-04 | Ventas POS | Reintento UUID no duplica venta | /sales | sales, sale_items, products, warehouse_stocks, serial_units, cash_movements | Pendiente | — |
| POS-05 | Ventas POS | Pago mixto según habilitación | /sales | sales, sale_items, products, warehouse_stocks, serial_units, cash_movements | Pendiente | — |
| CRE-01 | Créditos | Crear crédito con pie y cuotas | /credit/sales; /credit/accounts/{id}/payments | credit_accounts, credit_payments, credit_installment_plans | Pendiente | — |
| CRE-02 | Créditos | Abono parcial y total | /credit/sales; /credit/accounts/{id}/payments | credit_accounts, credit_payments, credit_installment_plans | Pendiente | — |
| CRE-03 | Créditos | Calendario y mora correctos | /credit/sales; /credit/accounts/{id}/payments | credit_accounts, credit_payments, credit_installment_plans | Pendiente | — |
| CRE-04 | Créditos | Rechazar sobrepago y reversar ajuste según reglas | /credit/sales; /credit/accounts/{id}/payments | credit_accounts, credit_payments, credit_installment_plans | Pendiente | — |
| INV-01 | Inventario | Traslado conserva stock global | /warehouse-transfers; /stock/adjust | products, warehouse_stocks, serial_units | Pendiente | — |
| INV-02 | Inventario | Ajuste negativo no invade reserva | /warehouse-transfers; /stock/adjust | products, warehouse_stocks, serial_units | Pendiente | — |
| INV-03 | Inventario | Serie única y trazabilidad | /warehouse-transfers; /stock/adjust | products, warehouse_stocks, serial_units | Pendiente | — |
| INV-04 | Inventario | Rollback ante fallo intermedio | /warehouse-transfers; /stock/adjust | products, warehouse_stocks, serial_units | Pendiente | — |
| COM-01 | Compras XML | Preview sin persistencia | /receipts; /receipts/xml/preview | goods_receipts, goods_receipt_items, receipt_xml_sources, products | Pendiente | — |
| COM-02 | Compras XML | Recepción XML incrementa stock una vez | /receipts; /receipts/xml/preview | goods_receipts, goods_receipt_items, receipt_xml_sources, products | Pendiente | — |
| COM-03 | Compras XML | Rechazar folio duplicado o RUT incompatible | /receipts; /receipts/xml/preview | goods_receipts, goods_receipt_items, receipt_xml_sources, products | Pendiente | — |
| COM-04 | Compras XML | Recepción manual y series | /receipts; /receipts/xml/preview | goods_receipts, goods_receipt_items, receipt_xml_sources, products | Pendiente | — |
| CAJ-01 | Cajas | Abrir con fondo autorizado | /cash/sessions/open; /cash/sessions/{id}/close | cash_sessions, cash_movements, cash_drawers | Pendiente | — |
| CAJ-02 | Cajas | Venta efectivo aumenta caja y tarjeta no | /cash/sessions/open; /cash/sessions/{id}/close | cash_sessions, cash_movements, cash_drawers | Pendiente | — |
| CAJ-03 | Cajas | Retiro sin fondos rechazado | /cash/sessions/open; /cash/sessions/{id}/close | cash_sessions, cash_movements, cash_drawers | Pendiente | — |
| CAJ-04 | Cajas | Cierre con diferencia y motivo | /cash/sessions/open; /cash/sessions/{id}/close | cash_sessions, cash_movements, cash_drawers | Pendiente | — |
| GAR-01 | Garantías | Cobertura generada al vender | /warranties/coverages; /service/cases | sale_warranty_coverages, service_cases | Pendiente | — |
| GAR-02 | Garantías | Suspensión y reanudación sin doble conteo | /warranties/coverages; /service/cases | sale_warranty_coverages, service_cases | Pendiente | — |
| GAR-03 | Garantías | Caso de servicio y eventos | /warranties/coverages; /service/cases | sale_warranty_coverages, service_cases | Pendiente | — |
| GAR-04 | Garantías | Cambio de serie conserva historial | /warranties/coverages; /service/cases | sale_warranty_coverages, service_cases | Pendiente | — |
| DEV-01 | Devoluciones y NC | Devolución parcial con stock correcto | /sales/{id}/returns; /returns/{id}/confirm-refund | customer_returns, sale_refund_lines, dte_credit_note_drafts | Pendiente | — |
| DEV-02 | Devoluciones y NC | Reembolso confirmado una sola vez | /sales/{id}/returns; /returns/{id}/confirm-refund | customer_returns, sale_refund_lines, dte_credit_note_drafts | Pendiente | — |
| DEV-03 | Devoluciones y NC | Borrador NC vinculado al original | /sales/{id}/returns; /returns/{id}/confirm-refund | customer_returns, sale_refund_lines, dte_credit_note_drafts | Pendiente | — |
| DEV-04 | Devoluciones y NC | Rechazar devolución superior a venta | /sales/{id}/returns; /returns/{id}/confirm-refund | customer_returns, sale_refund_lines, dte_credit_note_drafts | Pendiente | — |
| GUI-01 | Guías | Preview y borrador sin emisión | /dte/dispatch-guides | quote_dispatches, dte_dispatch_guide_drafts, dte_guide_attempts | Pendiente | — |
| GUI-02 | Guías | Descarte de borrador | /dte/dispatch-guides | quote_dispatches, dte_dispatch_guide_drafts, dte_guide_attempts | Pendiente | — |
| GUI-03 | Guías | Bloqueo de emisión real | /dte/dispatch-guides | quote_dispatches, dte_dispatch_guide_drafts, dte_guide_attempts | Pendiente | — |
| GUI-04 | Guías | Despacho anticipado bloqueado en main | /dte/dispatch-guides | quote_dispatches, dte_dispatch_guide_drafts, dte_guide_attempts | Pendiente | — |
| DTE-01 | Facturación | Revisión tributaria y totales | /dte/documents; /dte/documents/{id}/provider-preview | dte_documents, dte_tax_reviews, dte_original_documents | Pendiente | — |
| DTE-02 | Facturación | Preview sin transmisión | /dte/documents; /dte/documents/{id}/provider-preview | dte_documents, dte_tax_reviews, dte_original_documents | Pendiente | — |
| DTE-03 | Facturación | Importar XML original sin duplicar venta | /dte/documents; /dte/documents/{id}/provider-preview | dte_documents, dte_tax_reviews, dte_original_documents | Pendiente | — |
| DTE-04 | Facturación | Emisión comercial bloqueada | /dte/documents; /dte/documents/{id}/provider-preview | dte_documents, dte_tax_reviews, dte_original_documents | Pendiente | — |
| DTE-05 | Facturación | Selector OpenFactura en PR39: valor desconocido rechazado | /dte/documents; /dte/documents/{id}/provider-preview | dte_documents, dte_tax_reviews, dte_original_documents | Pendiente | — |
| BAN-01 | Conciliación | Importación preview y commit sin duplicados | /reports/bank-reconciliation | bank_statement_entries, bank_reconciliation_matches, bank_card_settlements | Pendiente | — |
| BAN-02 | Conciliación | Conciliar monto y sentido exactos | /reports/bank-reconciliation | bank_statement_entries, bank_reconciliation_matches, bank_card_settlements | Pendiente | — |
| BAN-03 | Conciliación | Liquidación tarjeta bruto menos comisión | /reports/bank-reconciliation | bank_statement_entries, bank_reconciliation_matches, bank_card_settlements | Pendiente | — |
| BAN-04 | Conciliación | Reversa libera vínculo sin borrar historial | /reports/bank-reconciliation | bank_statement_entries, bank_reconciliation_matches, bank_card_settlements | Pendiente | — |
| CAT-01 | Catálogo | Alta y edición auditada | /products; /reports/product-families | products, product_categories, product_changes, product_suppliers | Pendiente | — |
| CAT-02 | Catálogo | Importación idempotente | /products; /reports/product-families | products, product_categories, product_changes, product_suppliers | Pendiente | — |
| CAT-03 | Catálogo | Familia duplicada rechazada | /products; /reports/product-families | products, product_categories, product_changes, product_suppliers | Pendiente | — |
| CAT-04 | Catálogo | Asignación de familia de otra empresa rechazada | /products; /reports/product-families | products, product_categories, product_changes, product_suppliers | Pendiente | — |
| ACC-01 | Accesos | Login válido e inválido | /auth/login; /access/roles | users, sessions, access_roles, access_user_branches | Pendiente | — |
| ACC-02 | Accesos | Usuario desactivado y sesión expirada | /auth/login; /access/roles | users, sessions, access_roles, access_user_branches | Pendiente | — |
| ACC-03 | Accesos | Rol restringido rechaza operación | /auth/login; /access/roles | users, sessions, access_roles, access_user_branches | Pendiente | — |
| ACC-04 | Accesos | Aislamiento entre empresas | /auth/login; /access/roles | users, sessions, access_roles, access_user_branches | Pendiente | — |
| ACC-05 | Accesos | Login POS sin emparejamiento obligatorio RT001 | /auth/login; /access/roles | users, sessions, access_roles, access_user_branches | Pendiente | — |
| DASH-01 | Dashboard | Totales coinciden con ventas completas | /reports/management-dashboard | sales, sale_items, serial_units, receipt_xml_sources | Pendiente | — |
| DASH-02 | Dashboard | Ranking familias y productos | /reports/management-dashboard | sales, sale_items, serial_units, receipt_xml_sources | Pendiente | — |
| DASH-03 | Dashboard | Utilidad con costo XML conocido | /reports/management-dashboard | sales, sale_items, serial_units, receipt_xml_sources | Pendiente | — |
| DASH-04 | Dashboard | Costo desconocido no inventa utilidad | /reports/management-dashboard | sales, sale_items, serial_units, receipt_xml_sources | Pendiente | — |
| DASH-05 | Dashboard | Períodos Chile y aislamiento | /reports/management-dashboard | sales, sale_items, serial_units, receipt_xml_sources | Pendiente | — |
## Orden de ejecución
P0: accesos, inventario, compras, caja, POS, cotizaciones, créditos y RT014; P1: devoluciones, garantías, conciliación, catálogo, dashboard; DTE y guías probar bloqueos y sandbox sin habilitar producción. No aprobar piloto operativo con fallos críticos de aislamiento, dinero, stock, duplicidad o emisión. Separar QA técnico de autorización comercial. Pendiente desarrollar fixtures y automatización, verificar rutas exactas por caso y ejecutar.
