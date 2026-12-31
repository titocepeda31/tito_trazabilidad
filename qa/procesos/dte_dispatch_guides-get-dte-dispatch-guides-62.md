# GET /dte/dispatch-guides

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: sales |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: sales |
| POS-01 | P0 | Ventas POS | tabla candidata: sales |
| POS-02 | P0 | Ventas POS | tabla candidata: sales |
| POS-03 | P0 | Ventas POS | tabla candidata: sales |
| POS-04 | P0 | Ventas POS | tabla candidata: sales |
| POS-05 | P0 | Ventas POS | tabla candidata: sales |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: sales |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: sales |
| DTE52-SCHEMA-COMMERCIAL | sandbox | Guías | archivo matriz QA: backend/private/dte_dispatch_guides.php; tabla candidata: dte_dispatch_guide_drafts; tabla candidata: quote_dispatches |
| GUI-01 | sandbox | Guías | ruta matriz QA; tabla candidata: dte_dispatch_guide_drafts; tabla candidata: quote_dispatches |
| GUI-02 | sandbox | Guías | ruta matriz QA; tabla candidata: dte_dispatch_guide_drafts; tabla candidata: quote_dispatches |
| GUI-03 | sandbox | Guías | ruta matriz QA; tabla candidata: dte_dispatch_guide_drafts; tabla candidata: quote_dispatches |
| GUI-04 | sandbox | Guías | ruta matriz QA; tabla candidata: dte_dispatch_guide_drafts; tabla candidata: quote_dispatches |
| DASH-01 | P1 | Dashboard | tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sales |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: sales |
