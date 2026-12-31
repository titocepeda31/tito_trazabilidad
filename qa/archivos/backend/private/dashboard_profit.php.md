# backend/private/dashboard_profit.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: credit_accounts; tabla candidata: credit_adjustments; tabla candidata: customer_returns; tabla candidata: sales |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_accounts; tabla candidata: sales |
| CRE-01 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-02 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-03 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-04 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-144 | P0 | Cobranza | tabla candidata: credit_accounts |
| INV-01 | P0 | Inventario | tabla candidata: serial_units |
| INV-02 | P0 | Inventario | tabla candidata: serial_units |
| INV-03 | P0 | Inventario | tabla candidata: serial_units |
| INV-04 | P0 | Inventario | tabla candidata: serial_units |
| POS-01 | P0 | Ventas POS | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-02 | P0 | Ventas POS | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-03 | P0 | Ventas POS | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-04 | P0 | Ventas POS | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-05 | P0 | Ventas POS | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: credit_accounts; tabla candidata: customer_returns; tabla candidata: sale_items; tabla candidata: sales |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns; tabla candidata: sales |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: customer_returns; tabla candidata: serial_sale_reversals |
| DASH-01 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-02 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-03 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-04 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: credit_accounts; tabla candidata: sales |
