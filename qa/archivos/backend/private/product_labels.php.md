# backend/private/product_labels.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | ruta candidata: POST /products; tabla candidata: products |
| COM-01 | P0 | Compras XML | tabla candidata: products |
| COM-02 | P0 | Compras XML | tabla candidata: products |
| COM-03 | P0 | Compras XML | tabla candidata: products |
| COM-04 | P0 | Compras XML | tabla candidata: products |
| INV-01 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-02 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-03 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-04 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| POS-01 | P0 | Ventas POS | tabla candidata: products; tabla candidata: serial_units |
| POS-02 | P0 | Ventas POS | tabla candidata: products; tabla candidata: serial_units |
| POS-03 | P0 | Ventas POS | tabla candidata: products; tabla candidata: serial_units |
| POS-04 | P0 | Ventas POS | tabla candidata: products; tabla candidata: serial_units |
| POS-05 | P0 | Ventas POS | tabla candidata: products; tabla candidata: serial_units |
| CAT-01 | P1 | Catálogo | ruta candidata: POST /products; tabla candidata: products |
| CAT-02 | P1 | Catálogo | ruta candidata: POST /products; tabla candidata: products |
| CAT-03 | P1 | Catálogo | ruta candidata: POST /products; tabla candidata: products |
| CAT-04 | P1 | Catálogo | ruta candidata: POST /products; tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products |
| DASH-01 | P1 | Dashboard | tabla candidata: serial_units |
| DASH-02 | P1 | Dashboard | tabla candidata: serial_units |
| DASH-03 | P1 | Dashboard | tabla candidata: serial_units |
| DASH-04 | P1 | Dashboard | tabla candidata: serial_units |
| DASH-05 | P1 | Dashboard | tabla candidata: serial_units |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: warehouses |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: POST /products |
