# POST /credit/bank-transfers/preview

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: credit_accounts; tabla candidata: credit_adjustments; tabla candidata: sales |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: sales |
| CRE-01 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-02 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-03 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-04 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-144 | P0 | Cobranza | tabla candidata: bank_transfer_receipts; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| POS-01 | P0 | Ventas POS | tabla candidata: sales |
| POS-02 | P0 | Ventas POS | tabla candidata: sales |
| POS-03 | P0 | Ventas POS | tabla candidata: sales |
| POS-04 | P0 | Ventas POS | tabla candidata: sales |
| POS-05 | P0 | Ventas POS | tabla candidata: sales |
| RT014-01 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-02 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-03 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-04 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: credit_accounts; tabla candidata: dte_original_documents; tabla candidata: sales |
| DTE-01 | sandbox | Facturación | tabla candidata: dte_documents; tabla candidata: dte_original_documents |
| DTE-02 | sandbox | Facturación | tabla candidata: dte_documents; tabla candidata: dte_original_documents |
| DTE-03 | sandbox | Facturación | tabla candidata: dte_documents; tabla candidata: dte_original_documents |
| DTE-04 | sandbox | Facturación | tabla candidata: dte_documents; tabla candidata: dte_original_documents |
| DTE-05 | sandbox | Facturación | tabla candidata: dte_documents; tabla candidata: dte_original_documents |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: dte_sale_test_attempts; tabla candidata: sales |
| DASH-01 | P1 | Dashboard | tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sales |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: bank_transfer_allocations; tabla candidata: credit_accounts; tabla candidata: credit_initial_payment_lines; tabla candidata: credit_payments; tabla candidata: sales |
| DTE-UI-165 | UI | Documentos tributarios: navegación | tabla candidata: dte_documents |
