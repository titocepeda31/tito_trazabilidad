# credit_payments

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COT-123 | P0 | Cotizaciones y pagos | tabla matriz QA |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla matriz QA |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla matriz QA |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla matriz QA |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla matriz QA |
| CRE-144 | P0 | Cobranza | ruta candidata: GET /reports/financial-summary; tabla matriz QA |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales |
| RT014-01 | P0 | Transferencias múltiples | ruta candidata: GET /credit/bank-transfers; ruta candidata: POST /credit/bank-transfers; tabla matriz QA |
| RT014-02 | P0 | Transferencias múltiples | ruta candidata: GET /credit/bank-transfers; ruta candidata: POST /credit/bank-transfers; tabla matriz QA |
| RT014-03 | P0 | Transferencias múltiples | ruta candidata: GET /credit/bank-transfers; ruta candidata: POST /credit/bank-transfers; tabla matriz QA |
| RT014-04 | P0 | Transferencias múltiples | ruta candidata: GET /credit/bank-transfers; ruta candidata: POST /credit/bank-transfers; tabla matriz QA |
| DTE-01 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-02 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-03 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-04 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-05 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| BAN-01 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| BAN-02 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| BAN-03 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| BAN-04 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| DASH-01 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-02 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-03 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-04 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| SALE-174 | P1 | Ventas y cuadratura | tabla matriz QA |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta candidata: POST /dte/documents |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: GET /credit/alerts |
