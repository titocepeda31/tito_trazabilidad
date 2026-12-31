# database/084_cash_fixed_opening_fund.sql

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAJ-01 | P0 | Cajas | tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| CAJ-02 | P0 | Cajas | tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| CAJ-03 | P0 | Cajas | tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| CAJ-04 | P0 | Cajas | tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| CAJ-05 | P0 | Cajas | tabla candidata: cash_sessions |
| COT-06 | P0 | Cotizaciones | tabla candidata: cash_sessions |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: cash_sessions |
| SCHEMA-88 | P0 | Diagnóstico estructural | tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: cash_sessions |
