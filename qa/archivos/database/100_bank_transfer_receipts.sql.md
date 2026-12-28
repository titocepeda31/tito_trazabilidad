# database/100_bank_transfer_receipts.sql

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CRE-144 | P0 | Cobranza | tabla candidata: bank_transfer_receipts; tabla candidata: bank_transfer_sale_references |
| RT014-01 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts |
| RT014-02 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts |
| RT014-03 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts |
| RT014-04 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts |
| BAN-01 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches |
| BAN-02 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches |
| BAN-03 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches |
| BAN-04 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: bank_transfer_allocations |
