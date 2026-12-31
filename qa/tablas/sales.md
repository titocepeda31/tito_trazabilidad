# sales

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla matriz QA |
| COT-06 | P0 | Cotizaciones | tabla matriz QA |
| COT-123 | P0 | Cotizaciones y pagos | tabla matriz QA |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-144 | P0 | Cobranza | ruta candidata: GET /reports/financial-summary |
| POS-01 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales; tabla matriz QA |
| POS-02 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales; tabla matriz QA |
| POS-03 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales; tabla matriz QA |
| POS-04 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales; tabla matriz QA |
| POS-05 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales; tabla matriz QA |
| RT014-01 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| RT014-02 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| RT014-03 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| RT014-04 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| SALE-121 | P0 | Ventas e historial diario | ruta candidata: GET /sales; ruta candidata: GET /sales/last-current; tabla matriz QA |
| DTE-01 | sandbox | Facturación | ruta candidata: GET /dte/documents; ruta candidata: POST /dte/documents |
| DTE-02 | sandbox | Facturación | ruta candidata: GET /dte/documents; ruta candidata: POST /dte/documents |
| DTE-03 | sandbox | Facturación | ruta candidata: GET /dte/documents; ruta candidata: POST /dte/documents |
| DTE-04 | sandbox | Facturación | ruta candidata: GET /dte/documents; ruta candidata: POST /dte/documents |
| DTE-05 | sandbox | Facturación | ruta candidata: GET /dte/documents; ruta candidata: POST /dte/documents |
| DTE-AUTO-DEV | sandbox | Facturación | tabla matriz QA |
| GUI-01 | sandbox | Guías | ruta candidata: GET /dte/dispatch-guides |
| GUI-02 | sandbox | Guías | ruta candidata: GET /dte/dispatch-guides |
| GUI-03 | sandbox | Guías | ruta candidata: GET /dte/dispatch-guides |
| GUI-04 | sandbox | Guías | ruta candidata: GET /dte/dispatch-guides |
| BAN-01 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| BAN-02 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| BAN-03 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| BAN-04 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| DASH-01 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla matriz QA |
| DASH-02 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla matriz QA |
| DASH-03 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla matriz QA |
| DASH-04 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla matriz QA |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla matriz QA |
| GAR-01 | P1 | Garantías | ruta candidata: GET /warranties/coverages; ruta candidata: POST /service/cases |
| GAR-02 | P1 | Garantías | ruta candidata: GET /warranties/coverages; ruta candidata: POST /service/cases |
| GAR-03 | P1 | Garantías | ruta candidata: GET /warranties/coverages; ruta candidata: POST /service/cases |
| GAR-04 | P1 | Garantías | ruta candidata: GET /warranties/coverages; ruta candidata: POST /service/cases |
| SALE-174 | P1 | Ventas y cuadratura | ruta candidata: GET /sales; tabla matriz QA |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta candidata: GET /dte/documents; ruta candidata: GET /dte/sales-review; ruta candidata: POST /dte/documents |
