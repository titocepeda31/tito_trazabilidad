# GET /credit/bank-transfers

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_payments |
| CRE-01 | P0 | Créditos | tabla candidata: credit_payments |
| CRE-02 | P0 | Créditos | tabla candidata: credit_payments |
| CRE-03 | P0 | Créditos | tabla candidata: credit_payments |
| CRE-04 | P0 | Créditos | tabla candidata: credit_payments |
| CRE-144 | P0 | Cobranza | tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-01 | P0 | Transferencias múltiples | ruta matriz QA; tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-02 | P0 | Transferencias múltiples | ruta matriz QA; tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-03 | P0 | Transferencias múltiples | ruta matriz QA; tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-04 | P0 | Transferencias múltiples | ruta matriz QA; tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: bank_transfer_allocations; tabla candidata: credit_payments |
