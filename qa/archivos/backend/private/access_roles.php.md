# backend/private/access_roles.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | módulo PROJECT_MAP (orientativo); ruta candidata: GET /access/roles; ruta candidata: POST /auth/login; tabla candidata: access_roles; tabla candidata: access_user_branches; tabla candidata: sessions; tabla candidata: users |
| ACC-02 | P0 | Accesos | módulo PROJECT_MAP (orientativo); ruta candidata: GET /access/roles; ruta candidata: POST /auth/login; tabla candidata: access_roles; tabla candidata: access_user_branches; tabla candidata: sessions; tabla candidata: users |
| ACC-03 | P0 | Accesos | módulo PROJECT_MAP (orientativo); ruta candidata: GET /access/roles; ruta candidata: POST /auth/login; tabla candidata: access_roles; tabla candidata: access_user_branches; tabla candidata: sessions; tabla candidata: users |
| ACC-04 | P0 | Accesos | módulo PROJECT_MAP (orientativo); ruta candidata: GET /access/roles; ruta candidata: POST /auth/login; tabla candidata: access_roles; tabla candidata: access_user_branches; tabla candidata: sessions; tabla candidata: users |
| ACC-05 | P0 | Accesos | módulo PROJECT_MAP (orientativo); ruta candidata: GET /access/roles; ruta candidata: POST /auth/login; tabla candidata: access_roles; tabla candidata: access_user_branches; tabla candidata: sessions; tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: sessions; tabla candidata: users |
| CAT-159 | P0 | Productos y precios | tabla candidata: products; tabla candidata: warehouse_stocks |
| COM-01 | P0 | Compras XML | tabla candidata: products |
| COM-02 | P0 | Compras XML | tabla candidata: products |
| COM-03 | P0 | Compras XML | tabla candidata: products |
| COM-04 | P0 | Compras XML | tabla candidata: products |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: users |
| COT-06 | P0 | Cotizaciones | tabla candidata: warehouse_stocks |
| COT-161 | P0 | Agenda comercial | tabla candidata: users |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: sessions; tabla candidata: users |
| INV-01 | P0 | Inventario | tabla candidata: products; tabla candidata: warehouse_stocks |
| INV-02 | P0 | Inventario | tabla candidata: products; tabla candidata: warehouse_stocks |
| INV-03 | P0 | Inventario | tabla candidata: products; tabla candidata: warehouse_stocks |
| INV-04 | P0 | Inventario | tabla candidata: products; tabla candidata: warehouse_stocks |
| POS-01 | P0 | Ventas POS | tabla candidata: products; tabla candidata: warehouse_stocks |
| POS-02 | P0 | Ventas POS | tabla candidata: products; tabla candidata: warehouse_stocks |
| POS-03 | P0 | Ventas POS | tabla candidata: products; tabla candidata: warehouse_stocks |
| POS-04 | P0 | Ventas POS | tabla candidata: products; tabla candidata: warehouse_stocks |
| POS-05 | P0 | Ventas POS | tabla candidata: products; tabla candidata: warehouse_stocks |
| CAT-01 | P1 | Catálogo | tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products; tabla candidata: warehouse_stocks |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: users; tabla candidata: warehouses |
| USR-NAME-136 | P1 | Usuarios e identidad | ruta candidata: POST /auth/login; tabla candidata: access_user_roles; tabla candidata: sessions; tabla candidata: users |
