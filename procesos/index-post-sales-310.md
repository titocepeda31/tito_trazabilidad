# POST /sales

backend/public/index.php:310

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| habitual_clients | R | backend/public/index.php | 415 |
| products | R | backend/public/index.php | 428 |
| sale_items | C | backend/public/index.php | 429 |
| sales | C | backend/public/index.php | 420 |
| sales | R | backend/public/index.php | 378 |
| sales | R | backend/public/index.php | 499 |
| sales | U | backend/public/index.php | 485 |
| serial_sale_snapshots | C | backend/public/index.php | 424 |
| serial_sale_snapshots | R | backend/public/index.php | 378 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_dispatches | R | backend/private/advance_dispatches.php | 18 |
| advance_reversal_execution_items | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 92 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_plans | R | backend/private/advance_reversals.php | 99 |
| advance_warranty_terms | C | backend/private/advance_warranties.php | 65 |
| bank_reconciliation_matches | R | backend/private/bank_transfers.php | 151 |
| bank_statement_entries | R | backend/private/bank_transfers.php | 151 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 90 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 144 |
| bank_transfer_sale_references | C | backend/private/bank_transfers.php | 130 |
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
| cash_movements | C | backend/private/cash_register.php | 105 |
| cash_sessions | R | backend/private/cash_register.php | 88 |
| cash_sessions | R | backend/private/warehouses.php | 101 |
| cash_sessions | R | backend/private/warehouses.php | 123 |
| credit_cheque_collections | R | backend/private/bank_transfers.php | 95 |
| credit_payments | R | backend/private/bank_transfers.php | 90 |
| credit_payments | R | backend/private/bank_transfers.php | 95 |
| manufacturers | R | backend/private/advance_warranties.php | 63 |
| manufacturers | R | backend/private/warranties.php | 25 |
| pos_staff_permissions | R | backend/private/delegated_permissions.php | 13 |
| pos_terminals | R | backend/private/warehouses.php | 102 |
| product_commercial_prices | R | backend/private/commercial_prices.php | 19 |
| product_origins | R | backend/private/advance_warranties.php | 63 |
| product_origins | R | backend/private/warranties.php | 25 |
| products | R | backend/private/quote_commercial.php | 43 |
| products | R | backend/private/remote_discount_requests.php | 84 |
| products | R | backend/private/warehouses.php | 187 |
| products | U | backend/private/warehouses.php | 218 |
| quote_advance_movements | R | backend/private/bank_transfers.php | 91 |
| quotes | R | backend/private/users_sales.php | 96 |
| remote_discount_requests | R | backend/private/remote_discount_requests.php | 70 |
| remote_discount_requests | U | backend/private/remote_discount_requests.php | 92 |
| sale_commercial_snapshots | C | backend/private/direct_commercial_sales.php | 93 |
| sale_commission_snapshots | C | backend/private/users_sales.php | 111 |
| sale_discount_approvals | R | backend/private/discount_approvals.php | 68 |
| sale_discount_approvals | U | backend/private/discount_approvals.php | 80 |
| sale_items | R | backend/private/advance_reservations.php | 40 |
| sale_items | R | backend/private/advance_warranties.php | 63 |
| sale_items | R | backend/private/warranties.php | 25 |
| sale_payment_lines | C | backend/private/mixed_payments.php | 84 |
| sale_payment_lines | R | backend/private/bank_transfers.php | 92 |
| sale_point_snapshots | C | backend/private/sales_points.php | 34 |
| sale_warranty_coverages | C | backend/private/warranties.php | 27 |
| sales | R | backend/private/advance_reservations.php | 36 |
| sales | R | backend/private/advance_warranties.php | 63 |
| sales | R | backend/private/mixed_payments.php | 80 |
| sales | R | backend/private/warranties.php | 25 |
| sales_point_terminals | R | backend/private/sales_points.php | 29 |
| sales_points | R | backend/private/sales_points.php | 17 |
| seller_commission_history | R | backend/private/users_sales.php | 106 |
| serial_product_controls | R | backend/private/serials.php | 10 |
| serial_reservation_items | C | backend/private/advance_reservations.php | 49 |
| serial_reservation_items | R | backend/private/advance_reservations.php | 12 |
| serial_reservation_items | R | backend/private/reservations.php | 58 |
| serial_reservation_items | U | backend/private/reservations.php | 64 |
| serial_reservations | C | backend/private/advance_reservations.php | 47 |
| serial_reservations | R | backend/private/advance_reservations.php | 12 |
| serial_reservations | R | backend/private/advance_reservations.php | 44 |
| serial_reservations | R | backend/private/advance_reservations.php | 73 |
| serial_reservations | R | backend/private/reservations.php | 53 |
| serial_reservations | U | backend/private/reservations.php | 63 |
| serial_sale_units | C | backend/private/serials.php | 67 |
| serial_sale_units | R | backend/private/warranties.php | 25 |
| serial_unit_events | C | backend/private/serials.php | 68 |
| serial_units | R | backend/private/serials.php | 32 |
| serial_units | R | backend/private/serials.php | 65 |
| serial_units | U | backend/private/serials.php | 66 |
| stock_movements | C | backend/private/bootstrap.php | 63 |
| stock_movements | R | backend/private/advance_reservations.php | 46 |
| unit_warranties | R | backend/private/warranties.php | 25 |
| users | R | backend/private/delegated_permissions.php | 13 |
| users | R | backend/private/discount_approvals.php | 77 |
| users | R | backend/private/remote_discount_requests.php | 78 |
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

QA sugerido (no ejecutado): venta normal, pagos mixtos, inventario, series, caja, comisiones, reservas, garantías y rollback. Consultar documentación QA vigente.
