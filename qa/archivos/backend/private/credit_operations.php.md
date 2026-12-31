# backend/private/credit_operations.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | tabla candidata: users |
| ACC-02 | P0 | Accesos | tabla candidata: users |
| ACC-03 | P0 | Accesos | ruta candidata: GET /reports/financial-movements; tabla candidata: users |
| ACC-04 | P0 | Accesos | ruta candidata: GET /reports/financial-movements; tabla candidata: users |
| ACC-05 | P0 | Accesos | tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: users |
| CAT-159 | P0 | Productos y precios | tabla candidata: products |
| COM-01 | P0 | Compras XML | tabla candidata: products |
| COM-02 | P0 | Compras XML | tabla candidata: products |
| COM-03 | P0 | Compras XML | tabla candidata: products |
| COM-04 | P0 | Compras XML | tabla candidata: products |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: credit_accounts; tabla candidata: credit_adjustments; tabla candidata: customer_returns; tabla candidata: sales; tabla candidata: users |
| COT-05 | P0 | Cotizaciones | tabla candidata: habitual_clients |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: sales |
| COT-161 | P0 | Agenda comercial | tabla candidata: habitual_clients; tabla candidata: users |
| CRE-01 | P0 | Créditos | módulo PROJECT_MAP (orientativo); tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-02 | P0 | Créditos | módulo PROJECT_MAP (orientativo); ruta candidata: GET /reports/financial-movements; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-03 | P0 | Créditos | módulo PROJECT_MAP (orientativo); tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-04 | P0 | Créditos | módulo PROJECT_MAP (orientativo); tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-144 | P0 | Cobranza | ruta candidata: GET /reports/financial-summary; tabla candidata: bank_transfer_receipts; tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: quote_advance_movements |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: users |
| INV-01 | P0 | Inventario | tabla candidata: products |
| INV-02 | P0 | Inventario | tabla candidata: products |
| INV-03 | P0 | Inventario | tabla candidata: products |
| INV-04 | P0 | Inventario | tabla candidata: products |
| POS-01 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-02 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-03 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-04 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-05 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| RT014-01 | P0 | Transferencias múltiples | ruta candidata: GET /reports/financial-movements; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-02 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-03 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-04 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| SALE-121 | P0 | Ventas e historial diario | ruta candidata: GET /reports/financial-movements; tabla candidata: credit_accounts; tabla candidata: customer_returns; tabla candidata: sale_items; tabla candidata: sales |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns; tabla candidata: sales |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: customer_returns |
| CAT-01 | P1 | Catálogo | tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products |
| DASH-01 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales |
| DASH-02 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales |
| DASH-03 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales |
| DASH-04 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/financial-movements; ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: sales; tabla candidata: users |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: users |
