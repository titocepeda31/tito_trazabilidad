# backend/private/management_dashboard.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAJ-01 | P0 | Cajas | tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| CAJ-02 | P0 | Cajas | tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| CAJ-03 | P0 | Cajas | tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| CAJ-04 | P0 | Cajas | tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| CAJ-05 | P0 | Cajas | tabla candidata: cash_sessions |
| CAT-159 | P0 | Productos y precios | tabla candidata: products; tabla candidata: warehouse_stocks |
| COM-01 | P0 | Compras XML | tabla candidata: products |
| COM-02 | P0 | Compras XML | tabla candidata: products |
| COM-03 | P0 | Compras XML | tabla candidata: products |
| COM-04 | P0 | Compras XML | tabla candidata: products |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: return_operation_requests; tabla candidata: sales |
| COT-01 | P0 | Cotizaciones | tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-02 | P0 | Cotizaciones | tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-03 | P0 | Cotizaciones | tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-04 | P0 | Cotizaciones | tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-05 | P0 | Cotizaciones | tabla candidata: quotes |
| COT-06 | P0 | Cotizaciones | tabla candidata: cash_sessions; tabla candidata: quotes; tabla candidata: sales; tabla candidata: warehouse_stocks |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: quotes; tabla candidata: sales |
| COT-129 | P0 | Agenda comercial | tabla candidata: quote_followups; tabla candidata: quotes |
| COT-161 | P0 | Agenda comercial | tabla candidata: quote_followups; tabla candidata: quotes |
| INV-01 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| INV-02 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| INV-03 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| INV-04 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-01 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-02 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-03 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-04 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-05 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: cash_sessions; tabla candidata: sale_items; tabla candidata: sales |
| SCHEMA-88 | P0 | Diagnóstico estructural | tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: return_operation_requests; tabla candidata: sales |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: sale_warranty_coverages; tabla candidata: serial_sale_reversals |
| CAT-01 | P1 | Catálogo | tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products; tabla candidata: warehouse_stocks |
| DASH-01 | P1 | Dashboard | módulo PROJECT_MAP (orientativo); ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-02 | P1 | Dashboard | módulo PROJECT_MAP (orientativo); ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-03 | P1 | Dashboard | módulo PROJECT_MAP (orientativo); ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-04 | P1 | Dashboard | módulo PROJECT_MAP (orientativo); ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-05 | P1 | Dashboard | módulo PROJECT_MAP (orientativo); ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| GAR-01 | P1 | Garantías | tabla candidata: sale_warranty_coverages; tabla candidata: service_cases |
| GAR-02 | P1 | Garantías | tabla candidata: sale_warranty_coverages; tabla candidata: service_cases |
| GAR-03 | P1 | Garantías | tabla candidata: sale_warranty_coverages; tabla candidata: service_cases |
| GAR-04 | P1 | Garantías | tabla candidata: sale_warranty_coverages; tabla candidata: service_cases |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: cash_sessions; tabla candidata: sales; tabla candidata: warehouses |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: GET /credit/alerts |
