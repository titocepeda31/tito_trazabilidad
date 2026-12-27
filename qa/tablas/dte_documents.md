# dte_documents

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-03 | P0 | Accesos | ruta candidata: GET /reports/financial-movements |
| ACC-04 | P0 | Accesos | ruta candidata: GET /reports/financial-movements |
| CRE-02 | P0 | Créditos | ruta candidata: GET /reports/financial-movements |
| RT014-01 | P0 | Transferencias múltiples | ruta candidata: GET /reports/financial-movements |
| SALE-121 | P0 | Ventas e historial diario | ruta candidata: GET /reports/financial-movements |
| DTE-01 | sandbox | Facturación | ruta candidata: GET /dte/documents; ruta candidata: POST /dte/documents; tabla matriz QA |
| DTE-02 | sandbox | Facturación | ruta candidata: GET /dte/documents; ruta candidata: POST /dte/documents; tabla matriz QA |
| DTE-03 | sandbox | Facturación | ruta candidata: GET /dte/documents; ruta candidata: POST /dte/documents; tabla matriz QA |
| DTE-04 | sandbox | Facturación | ruta candidata: GET /dte/documents; ruta candidata: POST /dte/documents; tabla matriz QA |
| DTE-05 | sandbox | Facturación | ruta candidata: GET /dte/documents; ruta candidata: POST /dte/documents; tabla matriz QA |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/financial-movements |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta candidata: GET /dte/documents; ruta candidata: GET /dte/sales-review; ruta candidata: POST /dte/documents; tabla matriz QA |
