# backend/public/index.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | ruta candidata: POST /auth/login; tabla candidata: sessions; tabla candidata: users |
| ACC-02 | P0 | Accesos | ruta candidata: POST /auth/login; tabla candidata: sessions; tabla candidata: users |
| ACC-03 | P0 | Accesos | ruta candidata: POST /auth/login; tabla candidata: sessions; tabla candidata: users |
| ACC-04 | P0 | Accesos | ruta candidata: POST /auth/login; tabla candidata: sessions; tabla candidata: users |
| ACC-05 | P0 | Accesos | ruta candidata: POST /auth/login; tabla candidata: sessions; tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: business_access_state; tabla candidata: sessions; tabla candidata: users |
| CAT-159 | P0 | Productos y precios | módulo PROJECT_MAP (orientativo); ruta candidata: GET /products; ruta candidata: POST /products; tabla candidata: products |
| COM-01 | P0 | Compras XML | tabla candidata: products |
| COM-02 | P0 | Compras XML | tabla candidata: products |
| COM-03 | P0 | Compras XML | tabla candidata: products |
| COM-04 | P0 | Compras XML | tabla candidata: products |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: credit_accounts; tabla candidata: sales; tabla candidata: users |
| COT-05 | P0 | Cotizaciones | tabla candidata: habitual_clients |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_accounts; tabla candidata: sales |
| COT-161 | P0 | Agenda comercial | tabla candidata: habitual_clients; tabla candidata: users |
| CRE-01 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-02 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-03 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-04 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-144 | P0 | Cobranza | tabla candidata: credit_accounts |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | módulo PROJECT_MAP (orientativo); tabla candidata: business_access_state; tabla candidata: sessions; tabla candidata: users |
| INV-01 | P0 | Inventario | ruta candidata: POST /stock/adjust; tabla candidata: products |
| INV-02 | P0 | Inventario | ruta candidata: POST /stock/adjust; tabla candidata: products |
| INV-03 | P0 | Inventario | ruta candidata: POST /stock/adjust; tabla candidata: products |
| INV-04 | P0 | Inventario | ruta candidata: POST /stock/adjust; tabla candidata: products |
| POS-01 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-02 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-03 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-04 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-05 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| SALE-121 | P0 | Ventas e historial diario | módulo PROJECT_MAP (orientativo); ruta candidata: GET /sales; ruta candidata: GET /sales/last-current; tabla candidata: credit_accounts; tabla candidata: sale_items; tabla candidata: sales |
| SCHEMA-88 | P0 | Diagnóstico estructural | módulo PROJECT_MAP (orientativo) |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: sales |
| CAT-01 | P1 | Catálogo | ruta candidata: GET /products; ruta candidata: POST /products; tabla candidata: products |
| CAT-02 | P1 | Catálogo | ruta candidata: GET /products; ruta candidata: POST /products; tabla candidata: products |
| CAT-03 | P1 | Catálogo | ruta candidata: GET /products; ruta candidata: POST /products; tabla candidata: products |
| CAT-04 | P1 | Catálogo | ruta candidata: GET /products; ruta candidata: POST /products; tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products |
| DASH-01 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| SALE-174 | P1 | Ventas y cuadratura | módulo PROJECT_MAP (orientativo); ruta candidata: GET /sales; tabla candidata: credit_accounts; tabla candidata: sales; tabla candidata: users; tabla candidata: warehouses |
| USR-NAME-136 | P1 | Usuarios e identidad | módulo PROJECT_MAP (orientativo); ruta candidata: GET /me; ruta candidata: POST /auth/login; tabla candidata: sessions; tabla candidata: users |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: GET /me; ruta candidata: GET /products; ruta candidata: POST /products |
