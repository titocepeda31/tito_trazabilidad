# backend/private/cash_register.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | tabla candidata: users |
| ACC-02 | P0 | Accesos | tabla candidata: users |
| ACC-03 | P0 | Accesos | tabla candidata: users |
| ACC-04 | P0 | Accesos | tabla candidata: users |
| ACC-05 | P0 | Accesos | tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: users |
| CAJ-01 | P0 | Cajas | módulo PROJECT_MAP (orientativo); ruta candidata: GET /cash/fund-discrepancies; ruta candidata: POST /cash/fund-discrepancies; ruta candidata: POST /cash/sessions/open; tabla candidata: cash_drawers; tabla candidata: cash_fund_discrepancies; tabla candidata: cash_movements; tabla candidata: cash_sessions |
| CAJ-02 | P0 | Cajas | módulo PROJECT_MAP (orientativo); ruta candidata: POST /cash/sessions/open; tabla candidata: cash_drawers; tabla candidata: cash_movements; tabla candidata: cash_sessions |
| CAJ-03 | P0 | Cajas | módulo PROJECT_MAP (orientativo); ruta candidata: POST /cash/sessions/open; tabla candidata: cash_drawers; tabla candidata: cash_movements; tabla candidata: cash_sessions |
| CAJ-04 | P0 | Cajas | módulo PROJECT_MAP (orientativo); ruta candidata: POST /cash/sessions/open; tabla candidata: cash_drawers; tabla candidata: cash_movements; tabla candidata: cash_sessions |
| CAJ-05 | P0 | Cajas | módulo PROJECT_MAP (orientativo); ruta candidata: GET /cash/history; tabla candidata: cash_closure_rectifications; tabla candidata: cash_movements; tabla candidata: cash_sessions |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: credit_accounts; tabla candidata: customer_returns; tabla candidata: users |
| COT-06 | P0 | Cotizaciones | tabla candidata: cash_movements; tabla candidata: cash_sessions |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: cash_movements; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| COT-161 | P0 | Agenda comercial | tabla candidata: users |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla candidata: cash_movements; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales; tabla candidata: credit_accounts; tabla candidata: credit_payments |
| CRE-144 | P0 | Cobranza | tabla candidata: credit_accounts; tabla candidata: credit_payments |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: users |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: cash_movements |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: cash_movements |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: cash_movements |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: cash_movements |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: cash_movements |
| RT014-01 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-02 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-03 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-04 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: cash_sessions; tabla candidata: credit_accounts; tabla candidata: customer_returns |
| SCHEMA-88 | P0 | Diagnóstico estructural | tabla candidata: cash_drawer_fund_history; tabla candidata: cash_drawers; tabla candidata: cash_fund_discrepancies; tabla candidata: cash_sessions |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: cash_movements; tabla candidata: customer_returns |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| SALE-174 | P1 | Ventas y cuadratura | módulo PROJECT_MAP (orientativo); tabla candidata: cash_movements; tabla candidata: cash_sessions; tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: users; tabla candidata: warehouses |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: users |
| QA-UI-001 | UI | UI-001 | archivo matriz QA |
| QA-UI-002 | UI | UI-001 | archivo matriz QA |
| QA-UI-003 | UI | UI-001 | archivo matriz QA |
| QA-UI-004 | UI | UI-001 | archivo matriz QA |
| QA-UI-005 | UI | UI-001 | archivo matriz QA |
| QA-UI-006 | UI | UI-001 | archivo matriz QA |
