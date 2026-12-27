# pos_staff_permissions

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| COT-123 | P0 | Cotizaciones y pagos | ruta candidata: GET /credit/approvals/mine/{rid}; ruta candidata: POST /sales/mixed-payment-preview |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales |
| RT011-UI-RELEASE | P0 | Pagos mixtos | ruta candidata: POST /sales/mixed-payment-preview |
| USR-NAME-136 | P1 | Usuarios e identidad | ruta candidata: POST /users |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: GET /sales/discount-requests |
