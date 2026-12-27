# backend/private/receipt_costs.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | ruta candidata: GET /products; tabla candidata: products |
| COM-01 | P0 | Compras XML | ruta candidata: GET /receipts; ruta candidata: POST /receipts; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products |
| COM-02 | P0 | Compras XML | ruta candidata: GET /receipts; ruta candidata: POST /receipts; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products |
| COM-03 | P0 | Compras XML | ruta candidata: GET /receipts; ruta candidata: POST /receipts; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products |
| COM-04 | P0 | Compras XML | ruta candidata: GET /receipts; ruta candidata: POST /receipts; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products |
| INV-01 | P0 | Inventario | tabla candidata: products |
| INV-02 | P0 | Inventario | tabla candidata: products |
| INV-03 | P0 | Inventario | tabla candidata: products |
| INV-04 | P0 | Inventario | tabla candidata: products |
| POS-01 | P0 | Ventas POS | tabla candidata: products |
| POS-02 | P0 | Ventas POS | tabla candidata: products |
| POS-03 | P0 | Ventas POS | tabla candidata: products |
| POS-04 | P0 | Ventas POS | tabla candidata: products |
| POS-05 | P0 | Ventas POS | tabla candidata: products |
| CAT-01 | P1 | Catálogo | ruta candidata: GET /products; tabla candidata: products |
| CAT-02 | P1 | Catálogo | ruta candidata: GET /products; tabla candidata: products |
| CAT-03 | P1 | Catálogo | ruta candidata: GET /products; tabla candidata: products |
| CAT-04 | P1 | Catálogo | ruta candidata: GET /products; tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | módulo PROJECT_MAP (orientativo); ruta candidata: GET /receipts; ruta candidata: POST /receipts; tabla candidata: goods_receipt_items; tabla candidata: goods_receipts; tabla candidata: products; tabla candidata: receipt_cost_snapshots |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: GET /products |
