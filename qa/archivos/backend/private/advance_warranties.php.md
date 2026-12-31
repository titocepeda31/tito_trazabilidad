# backend/private/advance_warranties.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: sales |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: sales |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: sale_items; tabla candidata: sales |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: sale_items; tabla candidata: sales |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: sale_items; tabla candidata: sales |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: sale_items; tabla candidata: sales |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: sale_items; tabla candidata: sales |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: sale_items; tabla candidata: sales |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: sales |
| DTE52-SCHEMA-COMMERCIAL | sandbox | Guías | tabla candidata: advance_dispatch_items; tabla candidata: advance_dispatches |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: sale_warranty_coverages |
| DASH-01 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| GAR-01 | P1 | Garantías | módulo PROJECT_MAP (orientativo); tabla candidata: sale_warranty_coverages |
| GAR-02 | P1 | Garantías | módulo PROJECT_MAP (orientativo); tabla candidata: sale_warranty_coverages |
| GAR-03 | P1 | Garantías | módulo PROJECT_MAP (orientativo); tabla candidata: sale_warranty_coverages |
| GAR-04 | P1 | Garantías | módulo PROJECT_MAP (orientativo); tabla candidata: sale_warranty_coverages |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: sales |
