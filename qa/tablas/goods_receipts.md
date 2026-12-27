# goods_receipts

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | ruta candidata: GET /products |
| COM-01 | P0 | Compras XML | ruta candidata: GET /receipts; ruta candidata: POST /receipts; ruta candidata: POST /receipts/xml/preview; tabla matriz QA |
| COM-02 | P0 | Compras XML | ruta candidata: GET /receipts; ruta candidata: POST /receipts; ruta candidata: POST /receipts/xml/preview; tabla matriz QA |
| COM-03 | P0 | Compras XML | ruta candidata: GET /receipts; ruta candidata: POST /receipts; ruta candidata: POST /receipts/xml/preview; tabla matriz QA |
| COM-04 | P0 | Compras XML | ruta candidata: GET /receipts; ruta candidata: POST /receipts; ruta candidata: POST /receipts/xml/preview; tabla matriz QA |
| CAT-01 | P1 | Catálogo | ruta candidata: GET /products |
| CAT-02 | P1 | Catálogo | ruta candidata: GET /products |
| CAT-03 | P1 | Catálogo | ruta candidata: GET /products |
| CAT-04 | P1 | Catálogo | ruta candidata: GET /products |
| COM-COST-117 | P1 | Recepciones y costos | ruta candidata: GET /receipts; ruta candidata: GET /receipts/supplier-costs; ruta candidata: POST /receipts; tabla matriz QA |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: GET /products |
