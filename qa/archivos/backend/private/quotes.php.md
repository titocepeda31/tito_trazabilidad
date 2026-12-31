# backend/private/quotes.php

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
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: credit_accounts; tabla candidata: sales; tabla candidata: users |
| COT-01 | P0 | Cotizaciones | módulo PROJECT_MAP (orientativo); ruta candidata: GET /quotes; ruta candidata: POST /quotes; tabla candidata: quote_items; tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-02 | P0 | Cotizaciones | módulo PROJECT_MAP (orientativo); ruta candidata: GET /quotes; ruta candidata: POST /quotes; tabla candidata: quote_items; tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-03 | P0 | Cotizaciones | módulo PROJECT_MAP (orientativo); ruta candidata: GET /quotes; ruta candidata: POST /quotes; tabla candidata: quote_items; tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-04 | P0 | Cotizaciones | módulo PROJECT_MAP (orientativo); ruta candidata: GET /quotes; ruta candidata: POST /quotes; tabla candidata: quote_items; tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-05 | P0 | Cotizaciones | ruta candidata: GET /quotes; ruta candidata: POST /public/quote/respond; ruta candidata: POST /quotes; tabla candidata: habitual_clients; tabla candidata: quote_events; tabla candidata: quote_items; tabla candidata: quotes |
| COT-06 | P0 | Cotizaciones | módulo PROJECT_MAP (orientativo); ruta candidata: GET /quotes; tabla candidata: quote_events; tabla candidata: quote_items; tabla candidata: quotes; tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | módulo PROJECT_MAP (orientativo); tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: credit_sale_approvals; tabla candidata: quote_events; tabla candidata: quotes; tabla candidata: sales |
| COT-129 | P0 | Agenda comercial | módulo PROJECT_MAP (orientativo); ruta candidata: GET /quotes/agenda; ruta candidata: GET /quotes/followups; tabla candidata: quote_followups; tabla candidata: quotes |
| COT-161 | P0 | Agenda comercial | módulo PROJECT_MAP (orientativo); ruta candidata: GET /quotes/followups; ruta candidata: POST /quotes/followups; tabla candidata: habitual_clients; tabla candidata: quote_followups; tabla candidata: quotes; tabla candidata: users |
| CRE-01 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: credit_sale_approvals |
| CRE-02 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-03 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-04 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-144 | P0 | Cobranza | tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: quote_advance_movements |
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
| RT014-01 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-02 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-03 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-04 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: credit_accounts; tabla candidata: sale_items; tabla candidata: sales |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: sales |
| DTE52-SCHEMA-COMMERCIAL | sandbox | Guías | tabla candidata: quote_dispatches |
| GUI-01 | sandbox | Guías | tabla candidata: quote_dispatches |
| GUI-02 | sandbox | Guías | tabla candidata: quote_dispatches |
| GUI-03 | sandbox | Guías | tabla candidata: quote_dispatches |
| GUI-04 | sandbox | Guías | tabla candidata: quote_dispatches |
| CAT-01 | P1 | Catálogo | tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products |
| DASH-01 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: sales; tabla candidata: users; tabla candidata: warehouses |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: users |
