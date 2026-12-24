# credit_sale_approvals

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COT-123 | P0 | Cotizaciones y pagos | ruta candidata: GET /credit/approvals/mine/{rid}; tabla matriz QA |
| CRE-01 | P0 | Créditos | ruta candidata: GET /credit/approvals; ruta candidata: POST /credit/sales; tabla matriz QA |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
