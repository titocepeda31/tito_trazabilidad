# businesses

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| ACC-01 | P0 | Accesos | ruta candidata: POST /auth/login |
| ACC-02 | P0 | Accesos | ruta candidata: POST /auth/login |
| ACC-03 | P0 | Accesos | ruta candidata: POST /auth/login |
| ACC-04 | P0 | Accesos | ruta candidata: POST /auth/login |
| ACC-05 | P0 | Accesos | ruta candidata: POST /auth/login |
| CAJ-01 | P0 | Cajas | ruta candidata: POST /cash/fund-discrepancies; ruta candidata: POST /cash/sessions/open |
| CAJ-02 | P0 | Cajas | ruta candidata: POST /cash/sessions/open |
| CAJ-03 | P0 | Cajas | ruta candidata: POST /cash/sessions/open |
| CAJ-04 | P0 | Cajas | ruta candidata: POST /cash/sessions/open |
| CAT-159 | P0 | Productos y precios | ruta candidata: POST /products |
| COM-01 | P0 | Compras XML | ruta candidata: POST /receipts |
| COM-02 | P0 | Compras XML | ruta candidata: POST /receipts |
| COM-03 | P0 | Compras XML | ruta candidata: POST /receipts |
| COM-04 | P0 | Compras XML | ruta candidata: POST /receipts |
| COT-01 | P0 | Cotizaciones | ruta candidata: POST /quotes |
| COT-02 | P0 | Cotizaciones | ruta candidata: POST /quotes |
| COT-03 | P0 | Cotizaciones | ruta candidata: POST /quotes |
| COT-04 | P0 | Cotizaciones | ruta candidata: POST /quotes |
| COT-05 | P0 | Cotizaciones | ruta candidata: POST /public/quote/respond; ruta candidata: POST /quotes |
| COT-161 | P0 | Agenda comercial | ruta candidata: POST /quotes/followups |
| CRE-01 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-02 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-03 | P0 | Créditos | ruta candidata: POST /credit/sales |
| CRE-04 | P0 | Créditos | ruta candidata: POST /credit/sales |
| INV-01 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| INV-02 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| INV-03 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| INV-04 | P0 | Inventario | ruta candidata: POST /stock/adjust; ruta candidata: POST /warehouse-transfers |
| MAIL-01 | P0 | Configuración de correo | ruta candidata: POST /settings/mail; ruta candidata: POST /settings/mail/enable; ruta candidata: POST /settings/mail/test |
| POS-01 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-02 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-03 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-04 | P0 | Ventas POS | ruta candidata: POST /sales |
| POS-05 | P0 | Ventas POS | ruta candidata: POST /sales |
| RT014-01 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| RT014-02 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| RT014-03 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| RT014-04 | P0 | Transferencias múltiples | ruta candidata: POST /credit/bank-transfers |
| DTE-01 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-02 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-03 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-04 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| DTE-05 | sandbox | Facturación | ruta candidata: POST /dte/documents |
| BAN-01 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| BAN-02 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| BAN-03 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| BAN-04 | P1 | Conciliación | ruta candidata: GET /reports/bank-reconciliation |
| CAT-01 | P1 | Catálogo | ruta candidata: POST /products; ruta candidata: POST /reports/product-families |
| CAT-02 | P1 | Catálogo | ruta candidata: POST /products; ruta candidata: POST /reports/product-families |
| CAT-03 | P1 | Catálogo | ruta candidata: POST /products; ruta candidata: POST /reports/product-families |
| CAT-04 | P1 | Catálogo | ruta candidata: POST /products; ruta candidata: POST /reports/product-families |
| COM-COST-117 | P1 | Recepciones y costos | ruta candidata: POST /receipts |
| GAR-01 | P1 | Garantías | ruta candidata: POST /service/cases |
| GAR-02 | P1 | Garantías | ruta candidata: POST /service/cases |
| GAR-03 | P1 | Garantías | ruta candidata: POST /service/cases |
| GAR-04 | P1 | Garantías | ruta candidata: POST /service/cases |
| USR-NAME-136 | P1 | Usuarios e identidad | ruta candidata: POST /auth/login |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta candidata: POST /dte/config; ruta candidata: POST /dte/documents; ruta candidata: POST /dte/payment-policy; ruta candidata: POST /dte/tax/products |
| UI-HEADER-145 | UI | Identidad de sesión y cabecera | ruta candidata: POST /products; ruta candidata: POST /sales/discount-requests |
