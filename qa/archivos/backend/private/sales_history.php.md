# backend/private/sales_history.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | tabla candidata: users |
| ACC-02 | P0 | Accesos | tabla candidata: users |
| ACC-03 | P0 | Accesos | tabla candidata: users |
| ACC-04 | P0 | Accesos | tabla candidata: users |
| ACC-05 | P0 | Accesos | tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: users |
| CAJ-01 | P0 | Cajas | tabla candidata: cash_sessions |
| CAJ-02 | P0 | Cajas | tabla candidata: cash_sessions |
| CAJ-03 | P0 | Cajas | tabla candidata: cash_sessions |
| CAJ-04 | P0 | Cajas | tabla candidata: cash_sessions |
| CAJ-05 | P0 | Cajas | tabla candidata: cash_sessions |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: credit_accounts; tabla candidata: credit_adjustments; tabla candidata: customer_returns; tabla candidata: sales; tabla candidata: users |
| COT-06 | P0 | Cotizaciones | tabla candidata: cash_sessions; tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_accounts; tabla candidata: sales |
| COT-161 | P0 | Agenda comercial | tabla candidata: users |
| CRE-01 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-02 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-03 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-04 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-144 | P0 | Cobranza | tabla candidata: credit_accounts |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: users |
| POS-01 | P0 | Ventas POS | tabla candidata: sale_items; tabla candidata: sales |
| POS-02 | P0 | Ventas POS | tabla candidata: sale_items; tabla candidata: sales |
| POS-03 | P0 | Ventas POS | tabla candidata: sale_items; tabla candidata: sales |
| POS-04 | P0 | Ventas POS | tabla candidata: sale_items; tabla candidata: sales |
| POS-05 | P0 | Ventas POS | tabla candidata: sale_items; tabla candidata: sales |
| SALE-121 | P0 | Ventas e historial diario | módulo PROJECT_MAP (orientativo); ruta candidata: GET /sales/last-current; tabla candidata: cash_sessions; tabla candidata: credit_accounts; tabla candidata: customer_returns; tabla candidata: dte_original_documents; tabla candidata: sale_items; tabla candidata: sales |
| SCHEMA-88 | P0 | Diagnóstico estructural | tabla candidata: cash_sessions |
| DTE-01 | sandbox | Facturación | tabla candidata: dte_original_documents |
| DTE-02 | sandbox | Facturación | tabla candidata: dte_original_documents |
| DTE-03 | sandbox | Facturación | tabla candidata: dte_original_documents |
| DTE-04 | sandbox | Facturación | tabla candidata: dte_original_documents |
| DTE-05 | sandbox | Facturación | tabla candidata: dte_original_documents |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns; tabla candidata: dte_sale_test_attempts; tabla candidata: sales |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: customer_returns |
| DASH-01 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| SALE-174 | P1 | Ventas y cuadratura | módulo PROJECT_MAP (orientativo); tabla candidata: cash_sessions; tabla candidata: credit_accounts; tabla candidata: sales; tabla candidata: users; tabla candidata: warehouses |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: users |
