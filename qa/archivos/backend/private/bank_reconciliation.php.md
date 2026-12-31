# backend/private/bank_reconciliation.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: credit_accounts; tabla candidata: customer_returns; tabla candidata: sales |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: sale_payment_lines; tabla candidata: sales |
| CRE-01 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-02 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-03 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-04 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-144 | P0 | Cobranza | tabla candidata: bank_transfer_receipts; tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: quote_advance_movements; tabla candidata: sale_payment_lines |
| POS-01 | P0 | Ventas POS | tabla candidata: sales |
| POS-02 | P0 | Ventas POS | tabla candidata: sales |
| POS-03 | P0 | Ventas POS | tabla candidata: sales |
| POS-04 | P0 | Ventas POS | tabla candidata: sales |
| POS-05 | P0 | Ventas POS | tabla candidata: sales |
| RT011-UI-RELEASE | P0 | Pagos mixtos | tabla candidata: sale_payment_lines |
| RT014-01 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-02 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-03 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-04 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: credit_accounts; tabla candidata: customer_returns; tabla candidata: sales |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns; tabla candidata: sales |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: customer_returns |
| BAN-01 | P1 | Conciliación | módulo PROJECT_MAP (orientativo); ruta candidata: GET /reports/bank-reconciliation; tabla candidata: bank_reconciliation_matches; tabla candidata: bank_statement_entries |
| BAN-02 | P1 | Conciliación | módulo PROJECT_MAP (orientativo); ruta candidata: GET /reports/bank-reconciliation; tabla candidata: bank_reconciliation_matches; tabla candidata: bank_statement_entries |
| BAN-03 | P1 | Conciliación | módulo PROJECT_MAP (orientativo); ruta candidata: GET /reports/bank-reconciliation; tabla candidata: bank_reconciliation_matches; tabla candidata: bank_statement_entries |
| BAN-04 | P1 | Conciliación | módulo PROJECT_MAP (orientativo); ruta candidata: GET /reports/bank-reconciliation; tabla candidata: bank_reconciliation_matches; tabla candidata: bank_statement_entries |
| DASH-01 | P1 | Dashboard | tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sales |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: sale_refund_lines |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: sale_refund_lines |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: sale_refund_lines |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns; tabla candidata: sale_refund_lines |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: credit_accounts; tabla candidata: credit_cheque_collections; tabla candidata: credit_payments; tabla candidata: sale_payment_lines; tabla candidata: sales |
