# database/109_return_authorizations.sql

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: return_operation_requests |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: return_operation_requests; tabla candidata: return_permission_changes; tabla candidata: return_staff_permissions |
