# cash_sessions

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAJ-01 | P0 | Cajas | ruta candidata: POST /cash/fund-discrepancies; ruta candidata: POST /cash/sessions/open; tabla matriz QA |
| CAJ-02 | P0 | Cajas | ruta candidata: POST /cash/sessions/open; tabla matriz QA |
| CAJ-03 | P0 | Cajas | ruta candidata: POST /cash/sessions/open; tabla matriz QA |
| CAJ-04 | P0 | Cajas | ruta candidata: POST /cash/sessions/open; tabla matriz QA |
| CAJ-05 | P0 | Cajas | ruta candidata: GET /cash/history; tabla matriz QA |
| COT-06 | P0 | Cotizaciones | tabla matriz QA |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales |
| SALE-121 | P0 | Ventas e historial diario | ruta candidata: GET /sales/last-current; tabla matriz QA |
| SCHEMA-88 | P0 | Diagnóstico estructural | tabla matriz QA |
| DASH-01 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-02 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-03 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-04 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| SALE-174 | P1 | Ventas y cuadratura | tabla matriz QA |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: POST /sales/discount-requests |
