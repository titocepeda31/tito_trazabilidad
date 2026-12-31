# backend/private/habitual_credit.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | tabla candidata: users |
| ACC-02 | P0 | Accesos | tabla candidata: users |
| ACC-03 | P0 | Accesos | tabla candidata: users |
| ACC-04 | P0 | Accesos | tabla candidata: users |
| ACC-05 | P0 | Accesos | tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: users |
| CAT-159 | P0 | Productos y precios | tabla candidata: products |
| COM-01 | P0 | Compras XML | tabla candidata: products |
| COM-02 | P0 | Compras XML | tabla candidata: products |
| COM-03 | P0 | Compras XML | tabla candidata: products |
| COM-04 | P0 | Compras XML | tabla candidata: products |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: credit_accounts; tabla candidata: credit_adjustments; tabla candidata: customer_returns; tabla candidata: sales; tabla candidata: users |
| COT-01 | P0 | Cotizaciones | tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-02 | P0 | Cotizaciones | tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-03 | P0 | Cotizaciones | tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-04 | P0 | Cotizaciones | tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-05 | P0 | Cotizaciones | tabla candidata: habitual_clients; tabla candidata: quotes |
| COT-06 | P0 | Cotizaciones | tabla candidata: quotes; tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: credit_sale_approvals; tabla candidata: quotes; tabla candidata: sales |
| COT-129 | P0 | Agenda comercial | tabla candidata: quote_followups; tabla candidata: quotes |
| COT-161 | P0 | Agenda comercial | módulo PROJECT_MAP (orientativo); tabla candidata: habitual_clients; tabla candidata: quote_followups; tabla candidata: quotes; tabla candidata: users |
| CRE-01 | P0 | Créditos | módulo PROJECT_MAP (orientativo); ruta candidata: POST /credit/sales; tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: credit_sale_approvals |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-144 | P0 | Cobranza | módulo PROJECT_MAP (orientativo); ruta candidata: GET /reports/financial-summary; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: users |
| INV-01 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-02 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-03 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-04 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| POS-01 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-02 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-03 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-04 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-05 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| RT014-01 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-02 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-03 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-04 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: credit_accounts; tabla candidata: customer_returns; tabla candidata: sale_items; tabla candidata: sales |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns; tabla candidata: sales |
| DTE52-SCHEMA-COMMERCIAL | sandbox | Guías | tabla candidata: quote_dispatches |
| GUI-01 | sandbox | Guías | tabla candidata: quote_dispatches |
| GUI-02 | sandbox | Guías | tabla candidata: quote_dispatches |
| GUI-03 | sandbox | Guías | tabla candidata: quote_dispatches |
| GUI-04 | sandbox | Guías | tabla candidata: quote_dispatches |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: customer_returns; tabla candidata: serial_sale_reversals |
| CAT-01 | P1 | Catálogo | tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products |
| DASH-01 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-02 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-03 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-04 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| GAR-01 | P1 | Garantías | tabla candidata: service_cases |
| GAR-02 | P1 | Garantías | tabla candidata: service_cases |
| GAR-03 | P1 | Garantías | tabla candidata: service_cases |
| GAR-04 | P1 | Garantías | tabla candidata: service_cases |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: sales; tabla candidata: users; tabla candidata: warehouses |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: users |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: GET /credit/alerts |
