# POST /dte/documents

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

| Caso | Prioridad | Grupo | Motivo |
|---|---|---|---|
| CAT-159 | P0 | Productos y precios | tabla candidata: products |
| COM-01 | P0 | Compras XML | tabla candidata: products |
| COM-02 | P0 | Compras XML | tabla candidata: products |
| COM-03 | P0 | Compras XML | tabla candidata: products |
| COM-04 | P0 | Compras XML | tabla candidata: products |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: advance_reversal_executions; tabla candidata: credit_accounts; tabla candidata: credit_adjustments; tabla candidata: customer_returns; tabla candidata: sales |
| COT-01 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-02 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-03 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-04 | P0 | Cotizaciones | tabla candidata: serial_reservations |
| COT-05 | P0 | Cotizaciones | tabla candidata: habitual_clients |
| COT-06 | P0 | Cotizaciones | tabla candidata: sales |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: sale_payment_lines; tabla candidata: sales |
| COT-161 | P0 | Agenda comercial | tabla candidata: habitual_clients |
| CRE-01 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_installment_plans; tabla candidata: credit_payments |
| CRE-02 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_installment_plans; tabla candidata: credit_payments |
| CRE-03 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_installment_plans; tabla candidata: credit_payments |
| CRE-04 | P0 | Créditos | tabla candidata: credit_accounts; tabla candidata: credit_installment_plans; tabla candidata: credit_payments |
| CRE-144 | P0 | Cobranza | tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: sale_payment_lines |
| INV-01 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-02 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-03 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| INV-04 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units |
| POS-01 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-02 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-03 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-04 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| POS-05 | P0 | Ventas POS | tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| RT011-UI-RELEASE | P0 | Pagos mixtos | tabla candidata: sale_payment_lines |
| RT014-01 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-02 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-03 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| RT014-04 | P0 | Transferencias múltiples | tabla candidata: credit_payments |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: credit_accounts; tabla candidata: customer_returns; tabla candidata: dte_original_documents; tabla candidata: sale_items; tabla candidata: sales |
| DTE-01 | sandbox | Facturación | ruta matriz QA; tabla candidata: dte_documents; tabla candidata: dte_original_documents |
| DTE-02 | sandbox | Facturación | ruta matriz QA; tabla candidata: dte_documents; tabla candidata: dte_original_documents |
| DTE-03 | sandbox | Facturación | ruta matriz QA; tabla candidata: dte_documents; tabla candidata: dte_original_documents |
| DTE-04 | sandbox | Facturación | ruta matriz QA; tabla candidata: dte_documents; tabla candidata: dte_original_documents |
| DTE-05 | sandbox | Facturación | ruta matriz QA; tabla candidata: dte_documents; tabla candidata: dte_original_documents |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns; tabla candidata: sales |
| DTE52-SCHEMA-COMMERCIAL | sandbox | Guías | tabla candidata: advance_dispatches |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: advance_reversal_executions; tabla candidata: customer_returns; tabla candidata: serial_sale_reversals |
| CAT-01 | P1 | Catálogo | tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products |
| DASH-01 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-02 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-03 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-04 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-05 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: sale_payment_lines; tabla candidata: sales |
| DTE-UI-165 | UI | Documentos tributarios: navegación | ruta matriz QA; tabla candidata: dte_config_versions; tabla candidata: dte_documents |
| QA-UI-011 | UI | UI-003 | archivo matriz QA: backend/private/mixed_payments.php |
| QA-UI-012 | UI | UI-003 | archivo matriz QA: backend/private/mixed_payments.php |
| QA-UI-013 | UI | UI-003 | archivo matriz QA: backend/private/mixed_payments.php |
| QA-UI-014 | UI | UI-003 | archivo matriz QA: backend/private/mixed_payments.php |
| QA-UI-015 | UI | UI-003 | archivo matriz QA: backend/private/mixed_payments.php |
| QA-UI-016 | UI | UI-003 | archivo matriz QA: backend/private/mixed_payments.php |
