# POST /auth/login

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | ruta matriz QA; tabla candidata: access_roles; tabla candidata: access_user_branches; tabla candidata: sessions |
| ACC-02 | P0 | Accesos | ruta matriz QA; tabla candidata: access_roles; tabla candidata: access_user_branches; tabla candidata: sessions |
| ACC-03 | P0 | Accesos | ruta matriz QA; tabla candidata: access_roles; tabla candidata: access_user_branches; tabla candidata: sessions |
| ACC-04 | P0 | Accesos | ruta matriz QA; tabla candidata: access_roles; tabla candidata: access_user_branches; tabla candidata: sessions |
| ACC-05 | P0 | Accesos | ruta matriz QA; tabla candidata: access_roles; tabla candidata: access_user_branches; tabla candidata: sessions |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: business_access_state; tabla candidata: sessions |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: business_access_state; tabla candidata: sessions |
| USR-NAME-136 | P1 | Usuarios e identidad | ruta matriz QA; tabla candidata: access_user_roles; tabla candidata: sessions |
