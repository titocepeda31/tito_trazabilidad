# backend/private/commercial_prices.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | ruta candidata: GET /products; ruta candidata: POST /products; tabla candidata: product_commercial_prices; tabla candidata: products |
| COM-01 | P0 | Compras XML | ruta candidata: POST /receipts; tabla candidata: products |
| COM-02 | P0 | Compras XML | ruta candidata: POST /receipts; tabla candidata: products |
| COM-03 | P0 | Compras XML | ruta candidata: POST /receipts; tabla candidata: products |
| COM-04 | P0 | Compras XML | ruta candidata: POST /receipts; tabla candidata: products |
| COT-01 | P0 | Cotizaciones | ruta candidata: POST /quotes; tabla candidata: quote_items; tabla candidata: quotes |
| COT-02 | P0 | Cotizaciones | ruta candidata: POST /quotes; tabla candidata: quote_items; tabla candidata: quotes |
| COT-03 | P0 | Cotizaciones | ruta candidata: POST /quotes; tabla candidata: quote_items; tabla candidata: quotes |
| COT-04 | P0 | Cotizaciones | ruta candidata: POST /quotes; tabla candidata: quote_items; tabla candidata: quotes |
| COT-05 | P0 | Cotizaciones | ruta candidata: POST /quotes; tabla candidata: quote_items; tabla candidata: quotes |
| COT-06 | P0 | Cotizaciones | tabla candidata: quote_items; tabla candidata: quotes |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: quotes |
| COT-129 | P0 | Agenda comercial | tabla candidata: quotes |
| COT-161 | P0 | Agenda comercial | tabla candidata: quotes |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| INV-01 | P0 | Inventario | tabla candidata: products |
| INV-02 | P0 | Inventario | tabla candidata: products |
| INV-03 | P0 | Inventario | tabla candidata: products |
| INV-04 | P0 | Inventario | tabla candidata: products |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: products |
| CAT-01 | P1 | Catálogo | ruta candidata: GET /products; ruta candidata: POST /products; tabla candidata: products |
| CAT-02 | P1 | Catálogo | ruta candidata: GET /products; ruta candidata: POST /products; tabla candidata: products |
| CAT-03 | P1 | Catálogo | ruta candidata: GET /products; ruta candidata: POST /products; tabla candidata: products |
| CAT-04 | P1 | Catálogo | ruta candidata: GET /products; ruta candidata: POST /products; tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | ruta candidata: POST /receipts; tabla candidata: products |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: GET /products; ruta candidata: POST /products; ruta candidata: POST /sales/discount-requests |
