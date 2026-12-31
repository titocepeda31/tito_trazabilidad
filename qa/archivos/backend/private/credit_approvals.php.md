# backend/private/credit_approvals.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | tabla candidata: users |
| ACC-02 | P0 | Accesos | tabla candidata: users |
| ACC-03 | P0 | Accesos | tabla candidata: users |
| ACC-04 | P0 | Accesos | tabla candidata: users |
| ACC-05 | P0 | Accesos | tabla candidata: users |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla candidata: users |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: users |
| COT-123 | P0 | Cotizaciones y pagos | ruta candidata: GET /credit/approvals/mine/{rid}; tabla candidata: credit_sale_approvals |
| COT-161 | P0 | Agenda comercial | tabla candidata: users |
| CRE-01 | P0 | Créditos | módulo PROJECT_MAP (orientativo); ruta candidata: GET /credit/approvals; ruta candidata: POST /credit/sales; tabla candidata: credit_sale_approvals |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: users |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: users |
| USR-NAME-136 | P1 | Usuarios e identidad | tabla candidata: users |
