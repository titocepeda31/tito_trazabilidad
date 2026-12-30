# habitual_clients

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COT-01 | P0 | Cotizaciones | ruta candidata: POST /quotes |
| COT-02 | P0 | Cotizaciones | ruta candidata: POST /quotes |
| COT-03 | P0 | Cotizaciones | ruta candidata: POST /quotes |
| COT-04 | P0 | Cotizaciones | ruta candidata: POST /quotes |
| COT-05 | P0 | Cotizaciones | ruta candidata: POST /public/quote/preview; ruta candidata: POST /public/quote/respond; ruta candidata: POST /quotes; tabla matriz QA |
| COT-129 | P0 | Agenda comercial | ruta candidata: GET /quotes/agenda |
| COT-161 | P0 | Agenda comercial | ruta candidata: GET /quotes/followups/quotes; ruta candidata: POST /quotes/followups; tabla matriz QA |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-144 | P0 | Cobranza | ruta candidata: GET /reports/financial-summary |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales |
| RT014-01 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| RT014-02 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| RT014-03 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| RT014-04 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| DTE-01 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-02 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-03 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-04 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-05 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DASH-01 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-02 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-03 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-04 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| GAR-01 | P1 | Garantías | ruta candidata: GET /service/cases; ruta candidata: GET /warranties/coverages |
| GAR-02 | P1 | Garantías | ruta candidata: GET /service/cases; ruta candidata: GET /warranties/coverages |
| GAR-03 | P1 | Garantías | ruta candidata: GET /service/cases; ruta candidata: GET /warranties/coverages |
| GAR-04 | P1 | Garantías | ruta candidata: GET /service/cases; ruta candidata: GET /warranties/coverages |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta candidata: POST /dte/documents |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: GET /credit/alerts |
