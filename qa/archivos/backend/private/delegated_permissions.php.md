# backend/private/delegated_permissions.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | módulo PROJECT_MAP (orientativo); tabla candidata: users |
| ACC-02 | P0 | Accesos | módulo PROJECT_MAP (orientativo); tabla candidata: users |
| ACC-03 | P0 | Accesos | módulo PROJECT_MAP (orientativo); tabla candidata: users |
| ACC-04 | P0 | Accesos | módulo PROJECT_MAP (orientativo); tabla candidata: users |
| ACC-05 | P0 | Accesos | módulo PROJECT_MAP (orientativo); tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: users |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: sales; tabla candidata: users |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | ruta candidata: GET /credit/approvals/mine/{rid}; ruta candidata: POST /sales/mixed-payment-preview; tabla candidata: sales |
| COT-161 | P0 | Agenda comercial | tabla candidata: users |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: users |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: sales |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: sales |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: sales |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: sales |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales; tabla candidata: sales |
| RT011-UI-RELEASE | P0 | Pagos mixtos | ruta candidata: POST /sales/mixed-payment-preview |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: sales |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: sales |
| DASH-01 | P1 | Dashboard | tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sales |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: sales; tabla candidata: users |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: users |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: GET /sales/discount-requests |
