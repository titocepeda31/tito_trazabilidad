# database/025_quote_advances.sql

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAJ-01 | P0 | Cajas | tabla candidata: cash_movements |
| CAJ-02 | P0 | Cajas | tabla candidata: cash_movements |
| CAJ-03 | P0 | Cajas | tabla candidata: cash_movements |
| CAJ-04 | P0 | Cajas | tabla candidata: cash_movements |
| CAJ-05 | P0 | Cajas | tabla candidata: cash_movements |
| COT-06 | P0 | Cotizaciones | tabla candidata: cash_movements |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: cash_movements; tabla candidata: credit_payments |
| CRE-01 | P0 | Créditos | tabla candidata: cash_movements; tabla candidata: credit_payments |
| CRE-02 | P0 | Créditos | tabla candidata: credit_payments |
| CRE-03 | P0 | Créditos | tabla candidata: credit_payments |
| CRE-04 | P0 | Créditos | tabla candidata: credit_payments |
| CRE-144 | P0 | Cobranza | tabla candidata: credit_payments; tabla candidata: quote_advance_movements |
| POS-01 | P0 | Ventas POS | tabla candidata: cash_movements |
| POS-02 | P0 | Ventas POS | tabla candidata: cash_movements |
| POS-03 | P0 | Ventas POS | tabla candidata: cash_movements |
| POS-04 | P0 | Ventas POS | tabla candidata: cash_movements |
| POS-05 | P0 | Ventas POS | tabla candidata: cash_movements |
| RT014-01 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-02 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-03 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-04 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: cash_movements |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: cash_movements; tabla candidata: credit_payments |
