# database/087_sale_commission_snapshots.sql

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: sale_commission_snapshots |
| COT-06 | P0 | Cotizaciones | tabla candidata: sale_commission_snapshots |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: sale_commission_snapshots |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: sale_commission_snapshots |
