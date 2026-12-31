# backend/private/credit_uf.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: credit_accounts |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-144 | P0 | Cobranza | ruta candidata: GET /reports/financial-summary; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| RT014-01 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-02 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-03 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-04 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: credit_accounts |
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
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: credit_accounts; tabla candidata: credit_payments |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta candidata: POST /dte/documents |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: GET /credit/alerts |
