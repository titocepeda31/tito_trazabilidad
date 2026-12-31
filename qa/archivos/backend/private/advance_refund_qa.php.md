# backend/private/advance_refund_qa.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAJ-01 | P0 | Cajas | tabla candidata: cash_movements |
| CAJ-02 | P0 | Cajas | tabla candidata: cash_movements |
| CAJ-03 | P0 | Cajas | tabla candidata: cash_movements |
| CAJ-04 | P0 | Cajas | tabla candidata: cash_movements |
| CAJ-05 | P0 | Cajas | tabla candidata: cash_movements |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: customer_returns; tabla candidata: sales |
| COT-06 | P0 | Cotizaciones | tabla candidata: cash_movements; tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: cash_movements; tabla candidata: sales |
| CRE-01 | P0 | Créditos | tabla candidata: cash_movements |
| CRE-144 | P0 | Cobranza | tabla candidata: bank_transfer_receipts; tabla candidata: bank_transfer_sale_references; tabla candidata: quote_advance_movements |
| POS-01 | P0 | Ventas POS | tabla candidata: cash_movements; tabla candidata: sales |
| POS-02 | P0 | Ventas POS | tabla candidata: cash_movements; tabla candidata: sales |
| POS-03 | P0 | Ventas POS | tabla candidata: cash_movements; tabla candidata: sales |
| POS-04 | P0 | Ventas POS | tabla candidata: cash_movements; tabla candidata: sales |
| POS-05 | P0 | Ventas POS | tabla candidata: cash_movements; tabla candidata: sales |
| RT014-01 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_receipts |
| RT014-02 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_receipts |
| RT014-03 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_receipts |
| RT014-04 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_receipts |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: customer_returns; tabla candidata: sales |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns; tabla candidata: dte_sale_test_attempts; tabla candidata: sales |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | módulo PROJECT_MAP (orientativo); tabla candidata: cash_movements; tabla candidata: customer_returns |
| DASH-01 | P1 | Dashboard | tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sales |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: sale_refund_lines |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: sale_refund_lines |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: sale_refund_lines |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: sale_refund_lines |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: cash_movements; tabla candidata: sales |
