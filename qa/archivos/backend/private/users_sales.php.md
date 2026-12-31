# backend/private/users_sales.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | módulo PROJECT_MAP (orientativo); tabla candidata: sessions; tabla candidata: users |
| ACC-02 | P0 | Accesos | módulo PROJECT_MAP (orientativo); tabla candidata: sessions; tabla candidata: users |
| ACC-03 | P0 | Accesos | módulo PROJECT_MAP (orientativo); tabla candidata: sessions; tabla candidata: users |
| ACC-04 | P0 | Accesos | módulo PROJECT_MAP (orientativo); tabla candidata: sessions; tabla candidata: users |
| ACC-05 | P0 | Accesos | módulo PROJECT_MAP (orientativo); tabla candidata: sessions; tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: sessions; tabla candidata: users |
| CAT-159 | P0 | Productos y precios | tabla candidata: products |
| COM-01 | P0 | Compras XML | tabla candidata: products |
| COM-02 | P0 | Compras XML | tabla candidata: products |
| COM-03 | P0 | Compras XML | tabla candidata: products |
| COM-04 | P0 | Compras XML | tabla candidata: products |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: sale_commission_snapshots; tabla candidata: sales; tabla candidata: users |
| COT-01 | P0 | Cotizaciones | tabla candidata: quotes |
| COT-02 | P0 | Cotizaciones | tabla candidata: quotes |
| COT-03 | P0 | Cotizaciones | tabla candidata: quotes |
| COT-04 | P0 | Cotizaciones | tabla candidata: quotes |
| COT-05 | P0 | Cotizaciones | tabla candidata: quotes |
| COT-06 | P0 | Cotizaciones | módulo PROJECT_MAP (orientativo); tabla candidata: quotes; tabla candidata: sale_commission_snapshots; tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: quotes; tabla candidata: sale_commission_snapshots; tabla candidata: sales |
| COT-129 | P0 | Agenda comercial | tabla candidata: quotes |
| COT-161 | P0 | Agenda comercial | tabla candidata: quotes; tabla candidata: users |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: sessions; tabla candidata: users |
| INV-01 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-02 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-03 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-04 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| SALE-121 | P0 | Ventas e historial diario | módulo PROJECT_MAP (orientativo); tabla candidata: sale_items; tabla candidata: sales |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: return_permission_changes; tabla candidata: return_staff_permissions; tabla candidata: sales |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: sale_commission_snapshots |
| CAT-01 | P1 | Catálogo | tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products |
| DASH-01 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-02 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-03 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-04 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-05 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| SALE-174 | P1 | Ventas y cuadratura | módulo PROJECT_MAP (orientativo); tabla candidata: sales; tabla candidata: users; tabla candidata: warehouses |
| USR-NAME-136 | P1 | Usuarios e identidad | módulo PROJECT_MAP (orientativo); ruta candidata: GET /users; ruta candidata: POST /users; tabla candidata: access_user_roles; tabla candidata: sessions; tabla candidata: users |
