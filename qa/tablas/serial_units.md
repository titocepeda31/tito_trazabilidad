# serial_units

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COM-01 | P0 | Compras XML | ruta candidata: POST /receipts |
| COM-02 | P0 | Compras XML | ruta candidata: POST /receipts |
| COM-03 | P0 | Compras XML | ruta candidata: POST /receipts |
| COM-04 | P0 | Compras XML | ruta candidata: POST /receipts |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| INV-01 | P0 | Inventario | ruta candidata: POST /warehouse-transfers; tabla matriz QA |
| INV-02 | P0 | Inventario | ruta candidata: POST /warehouse-transfers; tabla matriz QA |
| INV-03 | P0 | Inventario | ruta candidata: POST /warehouse-transfers; tabla matriz QA |
| INV-04 | P0 | Inventario | ruta candidata: POST /warehouse-transfers; tabla matriz QA |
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
| COM-COST-117 | P1 | Recepciones y costos | ruta candidata: POST /receipts |
| DASH-01 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla matriz QA |
| DASH-02 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla matriz QA |
| DASH-03 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla matriz QA |
| DASH-04 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla matriz QA |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla matriz QA |
| GAR-01 | P1 | Garantías | ruta candidata: GET /service/cases; ruta candidata: GET /warranties/coverages; ruta candidata: POST /service/cases |
| GAR-02 | P1 | Garantías | ruta candidata: GET /service/cases; ruta candidata: GET /warranties/coverages; ruta candidata: POST /service/cases |
| GAR-03 | P1 | Garantías | ruta candidata: GET /service/cases; ruta candidata: GET /warranties/coverages; ruta candidata: POST /service/cases |
| GAR-04 | P1 | Garantías | ruta candidata: GET /service/cases; ruta candidata: GET /warranties/coverages; ruta candidata: POST /service/cases |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta candidata: POST /dte/documents |
