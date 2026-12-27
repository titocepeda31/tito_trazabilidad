# warehouse_stocks

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | tabla matriz QA |
| COM-01 | P0 | Compras XML | ruta candidata: POST /receipts |
| COM-02 | P0 | Compras XML | ruta candidata: POST /receipts |
| COM-03 | P0 | Compras XML | ruta candidata: POST /receipts |
| COM-04 | P0 | Compras XML | ruta candidata: POST /receipts |
| COT-06 | P0 | Cotizaciones | tabla matriz QA |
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
| COM-COST-117 | P1 | Recepciones y costos | ruta candidata: POST /receipts; tabla matriz QA |
| DASH-01 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-02 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-03 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-04 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
