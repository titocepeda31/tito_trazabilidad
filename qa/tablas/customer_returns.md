# customer_returns

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | ruta candidata: GET /commissions/monthly; tabla matriz QA |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-144 | P0 | Cobranza | ruta candidata: GET /reports/financial-summary |
| SALE-121 | P0 | Ventas e historial diario | tabla matriz QA |
| DTE-01 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-02 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-03 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-04 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-05 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-AUTO-DEV | sandbox | Facturación | tabla matriz QA |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla matriz QA |
| BAN-01 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| BAN-02 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| BAN-03 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| BAN-04 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| DASH-01 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-02 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-03 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-04 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DEV-01 | P1 | Devoluciones y NC | tabla matriz QA |
| DEV-02 | P1 | Devoluciones y NC | tabla matriz QA |
| DEV-03 | P1 | Devoluciones y NC | tabla matriz QA |
| DEV-04 | P1 | Devoluciones y NC | tabla matriz QA |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta candidata: POST /dte/documents |
