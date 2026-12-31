# backend/private/advance_commercial_execution.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: advance_reversal_executions; tabla candidata: customer_returns; tabla candidata: sale_commission_snapshots; tabla candidata: sales |
| COT-01 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-02 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-03 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-04 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-06 | P0 | Cotizaciones | tabla candidata: sale_commission_snapshots; tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: sale_commission_snapshots; tabla candidata: sales |
| POS-01 | P0 | Ventas POS | tabla candidata: sale_items; tabla candidata: sales |
| POS-02 | P0 | Ventas POS | tabla candidata: sale_items; tabla candidata: sales |
| POS-03 | P0 | Ventas POS | tabla candidata: sale_items; tabla candidata: sales |
| POS-04 | P0 | Ventas POS | tabla candidata: sale_items; tabla candidata: sales |
| POS-05 | P0 | Ventas POS | tabla candidata: sale_items; tabla candidata: sales |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: customer_returns; tabla candidata: sale_items; tabla candidata: sales |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns; tabla candidata: dte_sale_test_attempts; tabla candidata: sales |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | módulo PROJECT_MAP (orientativo); tabla candidata: advance_reversal_execution_items; tabla candidata: advance_reversal_execution_units; tabla candidata: advance_reversal_executions; tabla candidata: customer_returns; tabla candidata: sale_commission_snapshots; tabla candidata: serial_sale_reversals |
| DASH-01 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: sales |
