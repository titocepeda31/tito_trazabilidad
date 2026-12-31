# backend/private/dte.php

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | tabla candidata: products |
| COM-01 | P0 | Compras XML | tabla candidata: products |
| COM-02 | P0 | Compras XML | tabla candidata: products |
| COM-03 | P0 | Compras XML | tabla candidata: products |
| COM-04 | P0 | Compras XML | tabla candidata: products |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: credit_accounts; tabla candidata: credit_adjustments; tabla candidata: customer_returns; tabla candidata: sales |
| COT-05 | P0 | Cotizaciones | tabla candidata: habitual_clients |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: sales |
| COT-161 | P0 | Agenda comercial | tabla candidata: habitual_clients |
| CRE-01 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_installment_plans; tabla candidata: credit_payments |
| CRE-02 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_installment_plans; tabla candidata: credit_payments |
| CRE-03 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_installment_plans; tabla candidata: credit_payments |
| CRE-04 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_installment_plans; tabla candidata: credit_payments |
| CRE-144 | P0 | Cobranza | tabla candidata: credit_accounts; tabla candidata: credit_payments |
| INV-01 | P0 | Inventario | tabla candidata: products |
| INV-02 | P0 | Inventario | tabla candidata: products |
| INV-03 | P0 | Inventario | tabla candidata: products |
| INV-04 | P0 | Inventario | tabla candidata: products |
| POS-01 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-02 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-03 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-04 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| POS-05 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales |
| RT014-01 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-02 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-03 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-04 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: credit_accounts; tabla candidata: customer_returns; tabla candidata: sale_items; tabla candidata: sales |
| DTE-01 | sandbox | Facturación | módulo PROJECT_MAP (orientativo); ruta candidata: GET /dte/documents; ruta candidata: POST /dte/documents; tabla candidata: dte_documents |
| DTE-02 | sandbox | Facturación | módulo PROJECT_MAP (orientativo); ruta candidata: GET /dte/documents; ruta candidata: POST /dte/documents; tabla candidata: dte_documents |
| DTE-03 | sandbox | Facturación | módulo PROJECT_MAP (orientativo); ruta candidata: GET /dte/documents; ruta candidata: POST /dte/documents; tabla candidata: dte_documents |
| DTE-04 | sandbox | Facturación | módulo PROJECT_MAP (orientativo); ruta candidata: GET /dte/documents; ruta candidata: POST /dte/documents; tabla candidata: dte_documents |
| DTE-05 | sandbox | Facturación | módulo PROJECT_MAP (orientativo); ruta candidata: GET /dte/documents; ruta candidata: POST /dte/documents; tabla candidata: dte_documents |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns; tabla candidata: sales |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: customer_returns |
| CAT-01 | P1 | Catálogo | tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products |
| DASH-01 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-02 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-03 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-04 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DASH-05 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: sales |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta candidata: GET /dte/config; ruta candidata: GET /dte/documents; ruta candidata: POST /dte/config; ruta candidata: POST /dte/documents; tabla candidata: dte_config_versions; tabla candidata: dte_documents |
