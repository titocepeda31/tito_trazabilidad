# users

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | ruta candidata: GET /access/roles; tabla matriz QA |
| ACC-02 | P0 | Accesos | ruta candidata: GET /access/roles; tabla matriz QA |
| ACC-03 | P0 | Accesos | ruta candidata: GET /access/roles; ruta candidata: GET /reports/financial-movements; tabla matriz QA |
| ACC-04 | P0 | Accesos | ruta candidata: GET /access/roles; ruta candidata: GET /reports/financial-movements; tabla matriz QA |
| ACC-05 | P0 | Accesos | ruta candidata: GET /access/roles; tabla matriz QA |
| ACC-RECOVERY-96 | P0 | Recuperación automática por correo | tabla matriz QA |
| CAJ-01 | P0 | Cajas | ruta candidata: GET /cash/fund-discrepancies; ruta candidata: POST /cash/fund-discrepancies; ruta candidata: POST /cash/sessions/open |
| CAJ-02 | P0 | Cajas | ruta candidata: POST /cash/sessions/open |
| CAJ-03 | P0 | Cajas | ruta candidata: POST /cash/sessions/open |
| CAJ-04 | P0 | Cajas | ruta candidata: POST /cash/sessions/open |
| CAT-159 | P0 | Productos y precios | ruta candidata: GET /inventory/changes |
| COM-01 | P0 | Compras XML | ruta candidata: GET /receipts |
| COM-02 | P0 | Compras XML | ruta candidata: GET /receipts |
| COM-03 | P0 | Compras XML | ruta candidata: GET /receipts |
| COM-04 | P0 | Compras XML | ruta candidata: GET /receipts |
| COMMISSION-RETURNS | P0 | Comisiones | tabla matriz QA |
| COT-123 | P0 | Cotizaciones y pagos | ruta candidata: GET /credit/approvals/mine/{rid}; ruta candidata: POST /sales/mixed-payment-preview |
| COT-129 | P0 | Agenda comercial | ruta candidata: GET /quotes/followups |
| COT-161 | P0 | Agenda comercial | ruta candidata: GET /quotes/followups; ruta candidata: POST /quotes/followups; tabla matriz QA |
| CRE-01 | P0 | Créditos | ruta candidata: GET /credit/approvals; ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: GET /reports/financial-movements; ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-144 | P0 | Cobranza | ruta candidata: GET /reports/financial-summary |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla matriz QA |
| INV-01 | P0 | Inventario | ruta candidata: GET /warehouse-transfers |
| INV-02 | P0 | Inventario | ruta candidata: GET /warehouse-transfers |
| INV-03 | P0 | Inventario | ruta candidata: GET /warehouse-transfers |
| INV-04 | P0 | Inventario | ruta candidata: GET /warehouse-transfers |
| POS-01 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales |
| POS-02 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales |
| POS-03 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales |
| POS-04 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales |
| POS-05 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales |
| RT011-UI-RELEASE | P0 | Pagos mixtos | ruta candidata: POST /sales/mixed-payment-preview |
| RT014-01 | P0 | Transferencias múltiples | ruta candidata: GET /reports/financial-movements |
| SALE-121 | P0 | Ventas e historial diario | ruta candidata: GET /reports/financial-movements; ruta candidata: GET /sales |
| COM-COST-117 | P1 | Recepciones y costos | ruta candidata: GET /receipts |
| DASH-01 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-02 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-03 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-04 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/financial-movements; ruta candidata: GET /reports/management-dashboard |
| SALE-174 | P1 | Ventas y cuadratura | ruta candidata: GET /sales; tabla matriz QA |
| USR-NAME-136 | P1 | Usuarios e identidad | ruta candidata: POST /users; tabla matriz QA |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: GET /credit/alerts; ruta candidata: GET /sales/discount-requests; ruta candidata: POST /sales/discount-requests |
