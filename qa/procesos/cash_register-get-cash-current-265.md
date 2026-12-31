# GET /cash/current

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | tabla candidata: users |
| ACC-02 | P0 | Accesos | tabla candidata: users |
| ACC-03 | P0 | Accesos | tabla candidata: users |
| ACC-04 | P0 | Accesos | tabla candidata: users |
| ACC-05 | P0 | Accesos | tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: users |
| CAJ-01 | P0 | Cajas | tabla candidata: cash_drawers; tabla candidata: cash_movements; tabla candidata: cash_sessions |
| CAJ-02 | P0 | Cajas | tabla candidata: cash_drawers; tabla candidata: cash_movements; tabla candidata: cash_sessions |
| CAJ-03 | P0 | Cajas | tabla candidata: cash_drawers; tabla candidata: cash_movements; tabla candidata: cash_sessions |
| CAJ-04 | P0 | Cajas | tabla candidata: cash_drawers; tabla candidata: cash_movements; tabla candidata: cash_sessions |
| CAJ-05 | P0 | Cajas | tabla candidata: cash_movements; tabla candidata: cash_sessions |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: customer_returns; tabla candidata: sales; tabla candidata: users |
| COT-06 | P0 | Cotizaciones | tabla candidata: cash_movements; tabla candidata: cash_sessions; tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: cash_movements; tabla candidata: sale_payment_lines; tabla candidata: sales |
| COT-161 | P0 | Agenda comercial | tabla candidata: users |
| CRE-01 | P0 | Créditos | tabla candidata: cash_movements |
| CRE-144 | P0 | Cobranza | tabla candidata: sale_payment_lines |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: users |
| POS-01 | P0 | Ventas POS | tabla candidata: cash_movements; tabla candidata: sales |
| POS-02 | P0 | Ventas POS | tabla candidata: cash_movements; tabla candidata: sales |
| POS-03 | P0 | Ventas POS | tabla candidata: cash_movements; tabla candidata: sales |
| POS-04 | P0 | Ventas POS | tabla candidata: cash_movements; tabla candidata: sales |
| POS-05 | P0 | Ventas POS | tabla candidata: cash_movements; tabla candidata: sales |
| RT011-UI-RELEASE | P0 | Pagos mixtos | tabla candidata: sale_payment_lines |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: cash_sessions; tabla candidata: customer_returns; tabla candidata: sales |
| SCHEMA-88 | P0 | Diagnóstico estructural | tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns; tabla candidata: sales |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: cash_movements; tabla candidata: customer_returns |
| DASH-01 | P1 | Dashboard | tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sales |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: cash_movements; tabla candidata: cash_sessions; tabla candidata: sale_payment_lines; tabla candidata: sales; tabla candidata: users; tabla candidata: warehouses |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: users |
| QA-UI-001 | UI | UI-001 | archivo matriz QA: backend/private/cash_register.php |
| QA-UI-002 | UI | UI-001 | archivo matriz QA: backend/private/cash_register.php |
| QA-UI-003 | UI | UI-001 | archivo matriz QA: backend/private/cash_register.php |
| QA-UI-004 | UI | UI-001 | archivo matriz QA: backend/private/cash_register.php |
| QA-UI-005 | UI | UI-001 | archivo matriz QA: backend/private/cash_register.php |
| QA-UI-006 | UI | UI-001 | archivo matriz QA: backend/private/cash_register.php |
| QA-UI-011 | UI | UI-003 | archivo matriz QA: backend/private/mixed_payments.php |
| QA-UI-012 | UI | UI-003 | archivo matriz QA: backend/private/mixed_payments.php |
| QA-UI-013 | UI | UI-003 | archivo matriz QA: backend/private/mixed_payments.php |
| QA-UI-014 | UI | UI-003 | archivo matriz QA: backend/private/mixed_payments.php |
| QA-UI-015 | UI | UI-003 | archivo matriz QA: backend/private/mixed_payments.php |
| QA-UI-016 | UI | UI-003 | archivo matriz QA: backend/private/mixed_payments.php |
