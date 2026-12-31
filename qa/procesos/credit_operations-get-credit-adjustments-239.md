# GET /credit/adjustments

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: credit_accounts; tabla candidata: credit_adjustments |
| COT-05 | P0 | Cotizaciones | tabla candidata: habitual_clients |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_accounts |
| COT-161 | P0 | Agenda comercial | tabla candidata: habitual_clients |
| CRE-01 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-02 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-03 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-04 | P0 | Créditos | tabla candidata: credit_accounts |
| CRE-144 | P0 | Cobranza | tabla candidata: credit_accounts |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: credit_accounts |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: credit_accounts |
