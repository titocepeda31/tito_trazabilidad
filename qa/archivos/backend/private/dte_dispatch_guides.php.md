# backend/private/dte_dispatch_guides.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | tabla candidata: products |
| COM-01 | P0 | Compras XML | tabla candidata: products |
| COM-02 | P0 | Compras XML | tabla candidata: products |
| COM-03 | P0 | Compras XML | tabla candidata: products |
| COM-04 | P0 | Compras XML | tabla candidata: products |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: credit_accounts; tabla candidata: credit_adjustments; tabla candidata: customer_returns; tabla candidata: sales |
| COT-01 | P0 | Cotizaciones | tabla candidata: quotes |
| COT-02 | P0 | Cotizaciones | tabla candidata: quotes |
| COT-03 | P0 | Cotizaciones | tabla candidata: quotes |
| COT-04 | P0 | Cotizaciones | tabla candidata: quotes |
| COT-05 | P0 | Cotizaciones | tabla candidata: habitual_clients; tabla candidata: quotes |
| COT-06 | P0 | Cotizaciones | tabla candidata: quotes; tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_accounts; tabla candidata: quotes; tabla candidata: sales |
| COT-129 | P0 | Agenda comercial | tabla candidata: quotes |
| COT-161 | P0 | Agenda comercial | tabla candidata: habitual_clients; tabla candidata: quotes |
| CRE-01 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-02 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-03 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-04 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-144 | P0 | Cobranza | tabla candidata: credit_accounts |
| INV-01 | P0 | Inventario | tabla candidata: products |
| INV-02 | P0 | Inventario | tabla candidata: products |
| INV-03 | P0 | Inventario | tabla candidata: products |
| INV-04 | P0 | Inventario | tabla candidata: products |
| POS-01 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-02 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-03 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-04 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-05 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: credit_accounts; tabla candidata: customer_returns; tabla candidata: sale_items; tabla candidata: sales |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns; tabla candidata: sales |
| DTE52-SCHEMA-COMMERCIAL | sandbox | Guías | archivo matriz QA; tabla candidata: dte_dispatch_guide_drafts; tabla candidata: quote_dispatches |
| GUI-01 | sandbox | Guías | ruta candidata: GET /dte/dispatch-guides; tabla candidata: dte_dispatch_guide_drafts; tabla candidata: quote_dispatches |
| GUI-02 | sandbox | Guías | ruta candidata: GET /dte/dispatch-guides; tabla candidata: dte_dispatch_guide_drafts; tabla candidata: quote_dispatches |
| GUI-03 | sandbox | Guías | ruta candidata: GET /dte/dispatch-guides; tabla candidata: dte_dispatch_guide_drafts; tabla candidata: quote_dispatches |
| GUI-04 | sandbox | Guías | ruta candidata: GET /dte/dispatch-guides; tabla candidata: dte_dispatch_guide_drafts; tabla candidata: quote_dispatches |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: customer_returns |
| CAT-01 | P1 | Catálogo | tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products |
| DASH-01 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: credit_accounts; tabla candidata: sales; tabla candidata: warehouses |
