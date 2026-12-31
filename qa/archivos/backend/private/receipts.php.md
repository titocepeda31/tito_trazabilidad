# backend/private/receipts.php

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
| COM-01 | P0 | Compras XML | módulo PROJECT_MAP (orientativo); ruta candidata: GET /receipts; ruta candidata: POST /receipts; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products; tabla candidata: receipt_xml_sources |
| COM-02 | P0 | Compras XML | módulo PROJECT_MAP (orientativo); ruta candidata: GET /receipts; ruta candidata: POST /receipts; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products; tabla candidata: receipt_xml_sources |
| COM-03 | P0 | Compras XML | módulo PROJECT_MAP (orientativo); ruta candidata: GET /receipts; ruta candidata: POST /receipts; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products; tabla candidata: receipt_xml_sources |
| COM-04 | P0 | Compras XML | módulo PROJECT_MAP (orientativo); ruta candidata: GET /receipts; ruta candidata: POST /receipts; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products; tabla candidata: receipt_xml_sources |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: users |
| COT-161 | P0 | Agenda comercial | tabla candidata: users |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: users |
| INV-01 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-02 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-03 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-04 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| POS-01 | P0 | Ventas POS | tabla candidata: products; tabla candidata: serial_units |
| POS-02 | P0 | Ventas POS | tabla candidata: products; tabla candidata: serial_units |
| POS-03 | P0 | Ventas POS | tabla candidata: products; tabla candidata: serial_units |
| POS-04 | P0 | Ventas POS | tabla candidata: products; tabla candidata: serial_units |
| POS-05 | P0 | Ventas POS | tabla candidata: products; tabla candidata: serial_units |
| CAT-01 | P1 | Catálogo | tabla candidata: product_suppliers; tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: product_suppliers; tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: product_suppliers; tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: product_suppliers; tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | módulo PROJECT_MAP (orientativo); ruta candidata: GET /receipts; ruta candidata: GET /receipts/supplier-costs; ruta candidata: POST /receipts; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products; tabla candidata: receipt_xml_sources |
| DASH-01 | P1 | Dashboard | tabla candidata: receipt_xml_sources; tabla candidata: serial_units |
| DASH-02 | P1 | Dashboard | tabla candidata: receipt_xml_sources; tabla candidata: serial_units |
| DASH-03 | P1 | Dashboard | tabla candidata: receipt_xml_sources; tabla candidata: serial_units |
| DASH-04 | P1 | Dashboard | tabla candidata: receipt_xml_sources; tabla candidata: serial_units |
| DASH-05 | P1 | Dashboard | tabla candidata: receipt_xml_sources; tabla candidata: serial_units |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: users; tabla candidata: warehouses |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: users |
