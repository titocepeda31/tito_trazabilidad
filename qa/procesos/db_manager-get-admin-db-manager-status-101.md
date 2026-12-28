# GET /admin/db-manager/status

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | tabla candidata: access_roles; tabla candidata: access_user_branches |
| ACC-02 | P0 | Accesos | tabla candidata: access_roles; tabla candidata: access_user_branches |
| ACC-03 | P0 | Accesos | tabla candidata: access_roles; tabla candidata: access_user_branches |
| ACC-04 | P0 | Accesos | tabla candidata: access_roles; tabla candidata: access_user_branches |
| ACC-05 | P0 | Accesos | tabla candidata: access_roles; tabla candidata: access_user_branches |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | ruta matriz QA |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: access_user_roles |
