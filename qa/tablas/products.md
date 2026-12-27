# products

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | ruta candidata: GET /inventory/changes; ruta candidata: GET /products; ruta candidata: POST /products; tabla matriz QA |
| COM-01 | P0 | Compras XML | ruta candidata: POST /receipts; ruta candidata: POST /receipts/xml/preview; tabla matriz QA |
| COM-02 | P0 | Compras XML | ruta candidata: POST /receipts; ruta candidata: POST /receipts/xml/preview; tabla matriz QA |
| COM-03 | P0 | Compras XML | ruta candidata: POST /receipts; ruta candidata: POST /receipts/xml/preview; tabla matriz QA |
| COM-04 | P0 | Compras XML | ruta candidata: POST /receipts; ruta candidata: POST /receipts/xml/preview; tabla matriz QA |
| COT-01 | P0 | Cotizaciones | ruta candidata: POST /quotes |
| COT-02 | P0 | Cotizaciones | ruta candidata: POST /quotes |
| COT-03 | P0 | Cotizaciones | ruta candidata: POST /quotes |
| COT-04 | P0 | Cotizaciones | ruta candidata: POST /quotes |
| COT-05 | P0 | Cotizaciones | ruta candidata: POST /quotes |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| INV-01 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers; tabla matriz QA |
| INV-02 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers; tabla matriz QA |
| INV-03 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers; tabla matriz QA |
| INV-04 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers; tabla matriz QA |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales; tabla matriz QA |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales; tabla matriz QA |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales; tabla matriz QA |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales; tabla matriz QA |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales; tabla matriz QA |
| DTE-01 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-02 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-03 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-04 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-05 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| CAT-01 | P1 | Catálogo | ruta candidata: GET /products; ruta candidata: GET /reports/product-families; ruta candidata: POST /products; ruta candidata: POST /reports/product-families; tabla matriz QA |
| CAT-02 | P1 | Catálogo | ruta candidata: GET /products; ruta candidata: GET /reports/product-families; ruta candidata: POST /products; ruta candidata: POST /reports/product-families; tabla matriz QA |
| CAT-03 | P1 | Catálogo | ruta candidata: GET /products; ruta candidata: GET /reports/product-families; ruta candidata: POST /products; ruta candidata: POST /reports/product-families; tabla matriz QA |
| CAT-04 | P1 | Catálogo | ruta candidata: GET /products; ruta candidata: GET /reports/product-families; ruta candidata: POST /products; ruta candidata: POST /reports/product-families; tabla matriz QA |
| COM-COST-117 | P1 | Recepciones y costos | ruta candidata: GET /receipts/supplier-costs; ruta candidata: POST /receipts; tabla matriz QA |
| DASH-01 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-02 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-03 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-04 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| GAR-01 | P1 | Garantías | ruta candidata: GET /service/cases; ruta candidata: POST /service/cases |
| GAR-02 | P1 | Garantías | ruta candidata: GET /service/cases; ruta candidata: POST /service/cases |
| GAR-03 | P1 | Garantías | ruta candidata: GET /service/cases; ruta candidata: POST /service/cases |
| GAR-04 | P1 | Garantías | ruta candidata: GET /service/cases; ruta candidata: POST /service/cases |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta candidata: GET /dte/tax/products; ruta candidata: POST /dte/documents; ruta candidata: POST /dte/tax/products |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: GET /products; ruta candidata: POST /products; ruta candidata: POST /sales/discount-requests |
