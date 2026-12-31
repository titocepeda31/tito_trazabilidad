# backend/private/warehouses.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | tabla candidata: sessions; tabla candidata: users |
| ACC-02 | P0 | Accesos | tabla candidata: sessions; tabla candidata: users |
| ACC-03 | P0 | Accesos | tabla candidata: sessions; tabla candidata: users |
| ACC-04 | P0 | Accesos | tabla candidata: sessions; tabla candidata: users |
| ACC-05 | P0 | Accesos | tabla candidata: sessions; tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: sessions; tabla candidata: users |
| CAJ-01 | P0 | Cajas | ruta candidata: POST /cash/fund-discrepancies; ruta candidata: POST /cash/sessions/open; tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| CAJ-02 | P0 | Cajas | ruta candidata: POST /cash/sessions/open; tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| CAJ-03 | P0 | Cajas | ruta candidata: POST /cash/sessions/open; tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| CAJ-04 | P0 | Cajas | ruta candidata: POST /cash/sessions/open; tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| CAJ-05 | P0 | Cajas | tabla candidata: cash_sessions |
| CAT-159 | P0 | Productos y precios | tabla candidata: products; tabla candidata: warehouse_stocks |
| COM-01 | P0 | Compras XML | ruta candidata: POST /receipts; tabla candidata: products |
| COM-02 | P0 | Compras XML | ruta candidata: POST /receipts; tabla candidata: products |
| COM-03 | P0 | Compras XML | ruta candidata: POST /receipts; tabla candidata: products |
| COM-04 | P0 | Compras XML | ruta candidata: POST /receipts; tabla candidata: products |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: sales; tabla candidata: users |
| COT-01 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-02 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-03 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-04 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-06 | P0 | Cotizaciones | tabla candidata: cash_sessions; tabla candidata: sales; tabla candidata: warehouse_stocks |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: sales |
| COT-161 | P0 | Agenda comercial | tabla candidata: users |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: sessions; tabla candidata: users |
| INV-01 | P0 | Inventario | módulo PROJECT_MAP (orientativo); ruta candidata: GET /warehouse-transfers; ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers; tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| INV-02 | P0 | Inventario | módulo PROJECT_MAP (orientativo); ruta candidata: GET /warehouse-transfers; ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers; tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| INV-03 | P0 | Inventario | módulo PROJECT_MAP (orientativo); ruta candidata: GET /warehouse-transfers; ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers; tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| INV-04 | P0 | Inventario | módulo PROJECT_MAP (orientativo); ruta candidata: GET /warehouse-transfers; ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers; tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sales; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sales; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sales; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sales; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sales; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: cash_sessions; tabla candidata: sales |
| SCHEMA-88 | P0 | Diagnóstico estructural | tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: sales |
| CAT-01 | P1 | Catálogo | tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | ruta candidata: POST /receipts; tabla candidata: products; tabla candidata: warehouse_stocks |
| DASH-01 | P1 | Dashboard | tabla candidata: sales; tabla candidata: serial_units |
| DASH-02 | P1 | Dashboard | tabla candidata: sales; tabla candidata: serial_units |
| DASH-03 | P1 | Dashboard | tabla candidata: sales; tabla candidata: serial_units |
| DASH-04 | P1 | Dashboard | tabla candidata: sales; tabla candidata: serial_units |
| DASH-05 | P1 | Dashboard | tabla candidata: sales; tabla candidata: serial_units |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: cash_sessions; tabla candidata: sales; tabla candidata: users; tabla candidata: warehouses |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: sessions; tabla candidata: users |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: POST /sales/discount-requests |
