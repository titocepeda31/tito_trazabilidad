# backend/private/dte_commercial_mail.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: sales |
| COT-05 | P0 | Cotizaciones | tabla candidata: habitual_clients |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: sales |
| COT-161 | P0 | Agenda comercial | tabla candidata: habitual_clients |
| POS-01 | P0 | Ventas POS | tabla candidata: sales |
| POS-02 | P0 | Ventas POS | tabla candidata: sales |
| POS-03 | P0 | Ventas POS | tabla candidata: sales |
| POS-04 | P0 | Ventas POS | tabla candidata: sales |
| POS-05 | P0 | Ventas POS | tabla candidata: sales |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: dte_original_documents; tabla candidata: sales |
| DTE-01 | sandbox | Facturación | tabla candidata: dte_original_documents |
| DTE-02 | sandbox | Facturación | tabla candidata: dte_original_documents |
| DTE-03 | sandbox | Facturación | tabla candidata: dte_original_documents |
| DTE-04 | sandbox | Facturación | tabla candidata: dte_original_documents |
| DTE-05 | sandbox | Facturación | tabla candidata: dte_original_documents |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: sales |
| DTE52-SCHEMA-COMMERCIAL | sandbox | Guías | tabla candidata: dte_dispatch_guide_drafts; tabla candidata: dte_guide_attempts; tabla candidata: dte_guide_reconciliations |
| GUI-01 | sandbox | Guías | tabla candidata: dte_dispatch_guide_drafts; tabla candidata: dte_guide_attempts |
| GUI-02 | sandbox | Guías | tabla candidata: dte_dispatch_guide_drafts; tabla candidata: dte_guide_attempts |
| GUI-03 | sandbox | Guías | tabla candidata: dte_dispatch_guide_drafts; tabla candidata: dte_guide_attempts |
| GUI-04 | sandbox | Guías | tabla candidata: dte_dispatch_guide_drafts; tabla candidata: dte_guide_attempts |
| DASH-01 | P1 | Dashboard | tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sales |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: sales |
