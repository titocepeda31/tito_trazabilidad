# database/095_mixed_sale_refund_lines.sql

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| BAN-01 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches |
| BAN-02 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches |
| BAN-03 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches |
| BAN-04 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: sale_refund_lines |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: sale_refund_lines |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: sale_refund_lines |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: sale_refund_lines |
