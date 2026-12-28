# warehouses

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAJ-01 | P0 | Cajas | ruta candidata: POST /cash/fund-discrepancies; ruta candidata: POST /cash/sessions/open |
| CAJ-02 | P0 | Cajas | ruta candidata: POST /cash/sessions/open |
| CAJ-03 | P0 | Cajas | ruta candidata: POST /cash/sessions/open |
| CAJ-04 | P0 | Cajas | ruta candidata: POST /cash/sessions/open |
| COM-01 | P0 | Compras XML | ruta candidata: POST /receipts |
| COM-02 | P0 | Compras XML | ruta candidata: POST /receipts |
| COM-03 | P0 | Compras XML | ruta candidata: POST /receipts |
| COM-04 | P0 | Compras XML | ruta candidata: POST /receipts |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| INV-01 | P0 | Inventario | ruta candidata: GET /warehouse-transfers; ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| INV-02 | P0 | Inventario | ruta candidata: GET /warehouse-transfers; ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| INV-03 | P0 | Inventario | ruta candidata: GET /warehouse-transfers; ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| INV-04 | P0 | Inventario | ruta candidata: GET /warehouse-transfers; ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| POS-01 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales |
| POS-02 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales |
| POS-03 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales |
| POS-04 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales |
| POS-05 | P0 | Ventas POS | ruta candidata: GET /sales; ruta candidata: POST /sales |
| SALE-121 | P0 | Ventas e historial diario | ruta candidata: GET /sales |
| COM-COST-117 | P1 | Recepciones y costos | ruta candidata: POST /receipts |
| DASH-01 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-02 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-03 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-04 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| DASH-05 | P1 | Dashboard | ruta candidata: GET /reports/management-dashboard |
| SALE-174 | P1 | Ventas y cuadratura | ruta candidata: GET /sales; tabla matriz QA |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: POST /sales/discount-requests |
