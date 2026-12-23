# POST /dte/lab/emit

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| DTE-ACTIONS-SANDBOX | sandbox | OpenFactura Actions | archivo matriz QA: backend/private/dte_lab.php |
| DTE-AUTO-DEV | sandbox | Facturación | archivo matriz QA: backend/private/dte_sale_test.php; tabla candidata: dte_sale_test_attempts |
