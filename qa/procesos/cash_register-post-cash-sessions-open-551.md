# POST /cash/sessions/open

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | tabla candidata: users |
| ACC-02 | P0 | Accesos | tabla candidata: users |
| ACC-03 | P0 | Accesos | tabla candidata: users |
| ACC-04 | P0 | Accesos | tabla candidata: users |
| ACC-05 | P0 | Accesos | tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: users |
| CAJ-01 | P0 | Cajas | ruta matriz QA; tabla candidata: cash_drawers; tabla candidata: cash_fund_discrepancies; tabla candidata: cash_sessions |
| CAJ-02 | P0 | Cajas | ruta matriz QA; tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| CAJ-03 | P0 | Cajas | ruta matriz QA; tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| CAJ-04 | P0 | Cajas | ruta matriz QA; tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| CAJ-05 | P0 | Cajas | tabla candidata: cash_sessions |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: users |
| COT-06 | P0 | Cotizaciones | tabla candidata: cash_sessions |
| COT-161 | P0 | Agenda comercial | tabla candidata: users |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: users |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: cash_sessions |
| SCHEMA-88 | P0 | Diagnóstico estructural | tabla candidata: cash_drawers; tabla candidata: cash_fund_discrepancies; tabla candidata: cash_sessions |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: cash_sessions; tabla candidata: users; tabla candidata: warehouses |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: users |
| QA-UI-001 | UI | UI-001 | archivo matriz QA: backend/private/cash_register.php |
| QA-UI-002 | UI | UI-001 | archivo matriz QA: backend/private/cash_register.php |
| QA-UI-003 | UI | UI-001 | archivo matriz QA: backend/private/cash_register.php |
| QA-UI-004 | UI | UI-001 | archivo matriz QA: backend/private/cash_register.php |
| QA-UI-005 | UI | UI-001 | archivo matriz QA: backend/private/cash_register.php |
| QA-UI-006 | UI | UI-001 | archivo matriz QA: backend/private/cash_register.php |
