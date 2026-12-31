# backend/private/mixed_payments.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: sales |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | módulo PROJECT_MAP (orientativo); ruta candidata: POST /sales/mixed-payment-preview; tabla candidata: sale_payment_lines; tabla candidata: sales |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-144 | P0 | Cobranza | tabla candidata: sale_payment_lines |
| POS-01 | P0 | Ventas POS | módulo PROJECT_MAP (orientativo); ruta candidata: POST /sales; tabla candidata: sales |
| POS-02 | P0 | Ventas POS | módulo PROJECT_MAP (orientativo); ruta candidata: POST /sales; tabla candidata: sales |
| POS-03 | P0 | Ventas POS | módulo PROJECT_MAP (orientativo); ruta candidata: POST /sales; tabla candidata: sales |
| POS-04 | P0 | Ventas POS | módulo PROJECT_MAP (orientativo); ruta candidata: POST /sales; tabla candidata: sales |
| POS-05 | P0 | Ventas POS | módulo PROJECT_MAP (orientativo); ruta candidata: POST /sales; tabla candidata: sales |
| RT011-UI-RELEASE | P0 | Pagos mixtos | ruta candidata: POST /sales/mixed-payment-preview; tabla candidata: sale_payment_lines |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: sales |
| DTE-01 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-02 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-03 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-04 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-05 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: sales |
| DASH-01 | P1 | Dashboard | tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sales |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: sale_payment_lines; tabla candidata: sales |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta candidata: POST /dte/documents |
| QA-UI-011 | UI | UI-003 | archivo matriz QA |
| QA-UI-012 | UI | UI-003 | archivo matriz QA |
| QA-UI-013 | UI | UI-003 | archivo matriz QA |
| QA-UI-014 | UI | UI-003 | archivo matriz QA |
| QA-UI-015 | UI | UI-003 | archivo matriz QA |
| QA-UI-016 | UI | UI-003 | archivo matriz QA |
