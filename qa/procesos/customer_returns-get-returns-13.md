# GET /returns

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | tabla candidata: users |
| ACC-02 | P0 | Accesos | tabla candidata: users |
| ACC-03 | P0 | Accesos | tabla candidata: users |
| ACC-04 | P0 | Accesos | tabla candidata: users |
| ACC-05 | P0 | Accesos | tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: users |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: advance_reversal_executions; tabla candidata: customer_returns; tabla candidata: users |
| COT-161 | P0 | Agenda comercial | tabla candidata: users |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: users |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: customer_returns |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: advance_reversal_executions; tabla candidata: customer_returns |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: users |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: users |
