# backend/private/bank_transfers.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: credit_accounts; tabla candidata: sales |
| COT-05 | P0 | Cotizaciones | tabla candidata: habitual_clients |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: sale_payment_lines; tabla candidata: sales |
| COT-161 | P0 | Agenda comercial | tabla candidata: habitual_clients |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-144 | P0 | Cobranza | módulo PROJECT_MAP (orientativo); ruta candidata: GET /reports/financial-summary; tabla candidata: bank_transfer_receipts; tabla candidata: bank_transfer_sale_references; tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: quote_advance_movements; tabla candidata: sale_payment_lines |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: sales |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: sales |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: sales |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: sales |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: sales |
| RT011-UI-RELEASE | P0 | Pagos mixtos | tabla candidata: sale_payment_lines |
| RT014-01 | P0 | Transferencias múltiples | módulo PROJECT_MAP (orientativo); ruta candidata: GET /credit/bank-transfers; ruta candidata: POST /credit/bank-transfers; tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-02 | P0 | Transferencias múltiples | módulo PROJECT_MAP (orientativo); ruta candidata: GET /credit/bank-transfers; ruta candidata: POST /credit/bank-transfers; tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-03 | P0 | Transferencias múltiples | módulo PROJECT_MAP (orientativo); ruta candidata: GET /credit/bank-transfers; ruta candidata: POST /credit/bank-transfers; tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-04 | P0 | Transferencias múltiples | módulo PROJECT_MAP (orientativo); ruta candidata: GET /credit/bank-transfers; ruta candidata: POST /credit/bank-transfers; tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: credit_accounts; tabla candidata: sales |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: sales |
| BAN-01 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches; tabla candidata: bank_statement_entries |
| BAN-02 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches; tabla candidata: bank_statement_entries |
| BAN-03 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches; tabla candidata: bank_statement_entries |
| BAN-04 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches; tabla candidata: bank_statement_entries |
| DASH-01 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sales |
| DASH-02 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sales |
| DASH-03 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sales |
| DASH-04 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sales |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard; tabla candidata: sales |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: bank_transfer_allocations; tabla candidata: credit_accounts; tabla candidata: credit_cheque_collections; tabla candidata: credit_payments; tabla candidata: sale_payment_lines; tabla candidata: sales |
