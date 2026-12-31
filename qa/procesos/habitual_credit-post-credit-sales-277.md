# POST /credit/sales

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
| CAT-159 | P0 | Productos y precios | tabla candidata: product_commercial_prices; tabla candidata: products; tabla candidata: warehouse_stocks |
| COM-01 | P0 | Compras XML | tabla candidata: products |
| COM-02 | P0 | Compras XML | tabla candidata: products |
| COM-03 | P0 | Compras XML | tabla candidata: products |
| COM-04 | P0 | Compras XML | tabla candidata: products |
| COMMISSION-RETURNS | P0 | Comisiones | tabla candidata: advance_reversal_executions; tabla candidata: credit_accounts; tabla candidata: credit_adjustments; tabla candidata: customer_returns; tabla candidata: sale_commission_snapshots; tabla candidata: sales; tabla candidata: users |
| COT-01 | P0 | Cotizaciones | tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-02 | P0 | Cotizaciones | tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-03 | P0 | Cotizaciones | tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-04 | P0 | Cotizaciones | tabla candidata: quotes; tabla candidata: serial_reservations |
| COT-05 | P0 | Cotizaciones | tabla candidata: habitual_clients; tabla candidata: quotes |
| COT-06 | P0 | Cotizaciones | tabla candidata: cash_movements; tabla candidata: cash_sessions; tabla candidata: quotes; tabla candidata: sale_commission_snapshots; tabla candidata: sales; tabla candidata: warehouse_stocks |
| COT-123 | P0 | Cotizaciones y pagos | tabla candidata: cash_movements; tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: credit_sale_approvals; tabla candidata: quotes; tabla candidata: sale_commission_snapshots; tabla candidata: sale_payment_lines; tabla candidata: sales |
| COT-129 | P0 | Agenda comercial | tabla candidata: quotes |
| COT-161 | P0 | Agenda comercial | tabla candidata: habitual_clients; tabla candidata: quotes; tabla candidata: users |
| CRE-01 | P0 | Créditos | ruta matriz QA; tabla candidata: cash_movements; tabla candidata: credit_accounts; tabla candidata: credit_installment_plans; tabla candidata: credit_payments; tabla candidata: credit_sale_approvals |
| CRE-02 | P0 | Créditos | ruta matriz QA; tabla candidata: credit_accounts; tabla candidata: credit_installment_plans; tabla candidata: credit_payments |
| CRE-03 | P0 | Créditos | ruta matriz QA; tabla candidata: credit_accounts; tabla candidata: credit_installment_plans; tabla candidata: credit_payments |
| CRE-04 | P0 | Créditos | ruta matriz QA; tabla candidata: credit_accounts; tabla candidata: credit_installment_plans; tabla candidata: credit_payments |
| CRE-144 | P0 | Cobranza | tabla candidata: bank_transfer_receipts; tabla candidata: bank_transfer_sale_references; tabla candidata: credit_accounts; tabla candidata: credit_payments; tabla candidata: quote_advance_movements; tabla candidata: sale_payment_lines |
| DBM-INTEGRATION | P0 | Gestor privado de migraciones | tabla candidata: users |
| INV-01 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| INV-02 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| INV-03 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| INV-04 | P0 | Inventario | tabla candidata: products; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-01 | P0 | Ventas POS | tabla candidata: cash_movements; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-02 | P0 | Ventas POS | tabla candidata: cash_movements; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-03 | P0 | Ventas POS | tabla candidata: cash_movements; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-04 | P0 | Ventas POS | tabla candidata: cash_movements; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| POS-05 | P0 | Ventas POS | tabla candidata: cash_movements; tabla candidata: products; tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units; tabla candidata: warehouse_stocks |
| RT011-UI-RELEASE | P0 | Pagos mixtos | tabla candidata: sale_payment_lines |
| RT014-01 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-02 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-03 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| RT014-04 | P0 | Transferencias múltiples | tabla candidata: bank_transfer_allocations; tabla candidata: bank_transfer_receipts; tabla candidata: credit_payments |
| SALE-121 | P0 | Ventas e historial diario | tabla candidata: cash_sessions; tabla candidata: credit_accounts; tabla candidata: customer_returns; tabla candidata: sale_items; tabla candidata: sales |
| SCHEMA-88 | P0 | Diagnóstico estructural | tabla candidata: cash_drawers; tabla candidata: cash_sessions |
| DTE-AUTO-DEV | sandbox | Facturación | tabla candidata: customer_returns; tabla candidata: sales |
| RT003-REVERSAL-QA | sandbox | Inventario anticipado | tabla candidata: advance_reversal_execution_items; tabla candidata: advance_reversal_executions; tabla candidata: cash_movements; tabla candidata: customer_returns; tabla candidata: sale_commission_snapshots; tabla candidata: sale_warranty_coverages |
| BAN-01 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches; tabla candidata: bank_statement_entries |
| BAN-02 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches; tabla candidata: bank_statement_entries |
| BAN-03 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches; tabla candidata: bank_statement_entries |
| BAN-04 | P1 | Conciliación | tabla candidata: bank_reconciliation_matches; tabla candidata: bank_statement_entries |
| CAT-01 | P1 | Catálogo | tabla candidata: products |
| CAT-02 | P1 | Catálogo | tabla candidata: products |
| CAT-03 | P1 | Catálogo | tabla candidata: products |
| CAT-04 | P1 | Catálogo | tabla candidata: products |
| COM-COST-117 | P1 | Recepciones y costos | tabla candidata: products; tabla candidata: warehouse_stocks |
| DASH-01 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-02 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-03 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-04 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DASH-05 | P1 | Dashboard | tabla candidata: sale_items; tabla candidata: sales; tabla candidata: serial_units |
| DEV-01 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-02 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-03 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| DEV-04 | P1 | Devoluciones y NC | tabla candidata: customer_returns |
| GAR-01 | P1 | Garantías | tabla candidata: sale_warranty_coverages |
| GAR-02 | P1 | Garantías | tabla candidata: sale_warranty_coverages |
| GAR-03 | P1 | Garantías | tabla candidata: sale_warranty_coverages |
| GAR-04 | P1 | Garantías | tabla candidata: sale_warranty_coverages |
| SALE-174 | P1 | Ventas y cuadratura | tabla candidata: bank_transfer_allocations; tabla candidata: cash_movements; tabla candidata: cash_sessions; tabla candidata: credit_accounts; tabla candidata: credit_cheque_collections; tabla candidata: credit_initial_payment_lines; tabla candidata: credit_payments; tabla candidata: sale_payment_lines; tabla candidata: sales; tabla candidata: users; tabla candidata: warehouses |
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
