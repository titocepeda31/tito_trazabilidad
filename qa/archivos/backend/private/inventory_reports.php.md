# backend/private/inventory_reports.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | tabla candidata: users |
| ACC-02 | P0 | Accesos | tabla candidata: users |
| ACC-03 | P0 | Accesos | tabla candidata: users |
| ACC-04 | P0 | Accesos | tabla candidata: users |
| ACC-05 | P0 | Accesos | tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: users |
| CAT-159 | P0 | Productos y precios | módulo PROJECT_MAP (orientativo); ruta candidata: GET /inventory/changes; tabla candidata: product_changes; tabla candidata: products |
| COM-01 | P0 | Compras XML | tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products |
| COM-02 | P0 | Compras XML | tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products |
| COM-03 | P0 | Compras XML | tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products |
| COM-04 | P0 | Compras XML | tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: sales; tabla candidata: users |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: sales |
| COT-161 | P0 | Agenda comercial | tabla candidata: users |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: users |
| INV-01 | P0 | Inventario | módulo PROJECT_MAP (orientativo); tabla candidata: products |
| INV-02 | P0 | Inventario | módulo PROJECT_MAP (orientativo); tabla candidata: products |
| INV-03 | P0 | Inventario | módulo PROJECT_MAP (orientativo); tabla candidata: products |
| INV-04 | P0 | Inventario | módulo PROJECT_MAP (orientativo); tabla candidata: products |
| POS-01 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-02 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-03 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-04 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-05 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: sale_items; tabla candidata: sales |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: dte_sale_test_attempts; tabla candidata: sales |
| CAT-01 | P1 | Catálogo | tabla candidata: product_changes; tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: product_changes; tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: product_changes; tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: product_changes; tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | módulo PROJECT_MAP (orientativo); tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products |
| DASH-01 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: sales; tabla candidata: users |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: users |
