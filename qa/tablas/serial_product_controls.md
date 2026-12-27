# serial_product_controls

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | ruta candidata: GET /products |
| COM-01 | P0 | Compras XML | ruta candidata: POST /receipts; ruta candidata: POST /receipts/xml/preview |
| COM-02 | P0 | Compras XML | ruta candidata: POST /receipts; ruta candidata: POST /receipts/xml/preview |
| COM-03 | P0 | Compras XML | ruta candidata: POST /receipts; ruta candidata: POST /receipts/xml/preview |
| COM-04 | P0 | Compras XML | ruta candidata: POST /receipts; ruta candidata: POST /receipts/xml/preview |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| INV-01 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| INV-02 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| INV-03 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| INV-04 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales |
| CAT-01 | P1 | Catálogo | ruta candidata: GET /products |
| CAT-02 | P1 | Catálogo | ruta candidata: GET /products |
| CAT-03 | P1 | Catálogo | ruta candidata: GET /products |
| CAT-04 | P1 | Catálogo | ruta candidata: GET /products |
| COM-COST-117 | P1 | Recepciones y costos | ruta candidata: POST /receipts |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: GET /products; ruta candidata: POST /sales/discount-requests |
