# POST /credit/sales

backend/private/habitual_credit.php:274

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_accounts | C | backend/private/habitual_credit.php | 401 |
| credit_accounts | R | backend/private/habitual_credit.php | 305 |
| credit_sale_approvals | C | backend/private/habitual_credit.php | 372 |
| credit_sale_approvals | U | backend/private/habitual_credit.php | 406 |
| habitual_clients | R | backend/private/habitual_credit.php | 302 |
| products | R | backend/private/habitual_credit.php | 336 |
| sale_items | C | backend/private/habitual_credit.php | 393 |
| sales | C | backend/private/habitual_credit.php | 380 |
| sales | U | backend/private/habitual_credit.php | 383 |
| serial_sale_snapshots | C | backend/private/habitual_credit.php | 388 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_reversal_execution_items | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_plans | R | backend/private/advance_reversals.php | 99 |
| bank_reconciliation_matches | R | backend/private/bank_transfers.php | 151 |
| bank_statement_entries | R | backend/private/bank_transfers.php | 151 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 90 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 144 |
| bank_transfer_sale_references | R | backend/private/bank_transfers.php | 93 |
| bank_transfer_sale_references | R | backend/private/bank_transfers.php | 146 |
| branches | R | backend/private/sales_points.php | 32 |
| business_currency_settings | R | backend/private/currency_units.php | 27 |
| business_uf_rates | R | backend/private/currency_units.php | 30 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| cash_drawers | R | backend/private/cash_register.php | 88 |
| cash_drawers | R | backend/private/warehouses.php | 101 |
| cash_drawers | R | backend/private/warehouses.php | 123 |
| cash_drawers | R | backend/private/warehouses.php | 127 |
| cash_movements | C | backend/private/cash_register.php | 144 |
| cash_movements | R | backend/private/cash_register.php | 164 |
| cash_sessions | R | backend/private/cash_register.php | 88 |
| cash_sessions | R | backend/private/warehouses.php | 101 |
| cash_sessions | R | backend/private/warehouses.php | 123 |
| credit_accounts | R | backend/private/credit_uf.php | 22 |
| credit_accounts | R | backend/private/habitual_credit.php | 75 |
| credit_adjustments | R | backend/private/habitual_credit.php | 79 |
| credit_cheque_collections | R | backend/private/bank_transfers.php | 95 |
| credit_initial_payment_lines | C | backend/private/credit_mixed_initial.php | 23 |
| credit_initial_payment_lines | R | backend/private/credit_mixed_initial.php | 37 |
| credit_installment_plans | C | backend/private/credit_installments.php | 58 |
| credit_installment_plans | R | backend/private/credit_installments.php | 88 |
| credit_payments | C | backend/private/credit_installments.php | 51 |
| credit_payments | C | backend/private/credit_mixed_initial.php | 22 |
| credit_payments | R | backend/private/bank_transfers.php | 90 |
| credit_payments | R | backend/private/bank_transfers.php | 95 |
| credit_payments | R | backend/private/credit_installments.php | 88 |
| credit_payments | R | backend/private/credit_mixed_initial.php | 37 |
| credit_payments | R | backend/private/credit_uf.php | 37 |
| credit_payments | R | backend/private/habitual_credit.php | 78 |
| credit_refunds | R | backend/private/habitual_credit.php | 80 |
| credit_sale_approvals | R | backend/private/credit_approvals.php | 17 |
| credit_uf_accounts | C | backend/private/credit_uf.php | 26 |
| credit_uf_accounts | R | backend/private/credit_uf.php | 67 |
| credit_uf_payment_snapshots | R | backend/private/credit_uf.php | 37 |
| customer_returns | R | backend/private/cash_register.php | 194 |
| habitual_clients | R | backend/private/habitual_credit.php | 76 |
| manufacturers | R | backend/private/warranties.php | 25 |
| onesignal_push_subscriptions | R | backend/private/delegated_permissions.php | 31 |
| pos_staff_events | C | backend/private/delegated_permissions.php | 24 |
| pos_staff_permissions | R | backend/private/delegated_permissions.php | 13 |
| pos_terminals | R | backend/private/warehouses.php | 102 |
| product_commercial_prices | R | backend/private/commercial_prices.php | 19 |
| product_origins | R | backend/private/warranties.php | 25 |
| products | R | backend/private/quote_commercial.php | 43 |
| products | R | backend/private/warehouses.php | 187 |
| products | U | backend/private/warehouses.php | 218 |
| quote_advance_movements | R | backend/private/bank_transfers.php | 91 |
| quotes | R | backend/private/users_sales.php | 96 |
| sale_commercial_snapshots | C | backend/private/direct_commercial_sales.php | 93 |
| sale_commercial_snapshots | R | backend/private/credit_uf.php | 22 |
| sale_commission_snapshots | C | backend/private/users_sales.php | 111 |
| sale_items | R | backend/private/warranties.php | 25 |
| sale_payment_lines | R | backend/private/bank_transfers.php | 92 |
| sale_payment_lines | R | backend/private/mixed_payments.php | 104 |
| sale_payment_lines | R | backend/private/mixed_payments.php | 106 |
| sale_point_snapshots | C | backend/private/sales_points.php | 34 |
| sale_warranty_coverages | C | backend/private/warranties.php | 27 |
| sales | R | backend/private/mixed_payments.php | 99 |
| sales | R | backend/private/mixed_payments.php | 104 |
| sales | R | backend/private/mixed_payments.php | 106 |
| sales | R | backend/private/warranties.php | 25 |
| sales_point_terminals | R | backend/private/sales_points.php | 29 |
| sales_points | R | backend/private/sales_points.php | 17 |
| seller_commission_history | R | backend/private/users_sales.php | 106 |
| serial_product_controls | R | backend/private/serials.php | 10 |
| serial_reservation_items | R | backend/private/advance_reservations.php | 12 |
| serial_reservations | R | backend/private/advance_reservations.php | 12 |
| serial_sale_units | C | backend/private/serials.php | 67 |
| serial_sale_units | R | backend/private/warranties.php | 25 |
| serial_unit_events | C | backend/private/serials.php | 68 |
| serial_units | R | backend/private/serials.php | 32 |
| serial_units | R | backend/private/serials.php | 65 |
| serial_units | U | backend/private/serials.php | 66 |
| stock_movements | C | backend/private/bootstrap.php | 63 |
| unit_warranties | R | backend/private/warranties.php | 25 |
| users | R | backend/private/credit_approvals.php | 30 |
| users | R | backend/private/delegated_permissions.php | 13 |
| users | R | backend/private/delegated_permissions.php | 31 |
| users | R | backend/private/habitual_credit.php | 77 |
| users | R | backend/private/users_sales.php | 103 |
| users | R | backend/private/warehouses.php | 118 |
| warehouse_stocks | R | backend/private/reservations.php | 46 |
| warehouse_stocks | R | backend/private/serials.php | 30 |
| warehouse_stocks | R | backend/private/warehouses.php | 193 |
| warehouse_stocks | R | backend/private/warehouses.php | 230 |
| warehouse_stocks | U | backend/private/warehouses.php | 217 |
| warehouses | R | backend/private/serials.php | 30 |
| warehouses | R | backend/private/warehouses.php | 103 |
| warehouses | R | backend/private/warehouses.php | 127 |
| warehouses | R | backend/private/warehouses.php | 137 |
| warehouses | R | backend/private/warehouses.php | 193 |
| warranty_policies | R | backend/private/warranties.php | 19 |
