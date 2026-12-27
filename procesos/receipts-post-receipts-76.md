# POST /receipts

backend/private/receipts.php:76

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| goods_receipt_items | C | backend/private/receipts.php | 192 |
| goods_receipts | C | backend/private/receipts.php | 186 |
| goods_receipts | R | backend/private/receipts.php | 170 |
| goods_receipts | R | backend/private/receipts.php | 278 |
| goods_receipts | U | backend/private/receipts.php | 265 |
| products | C | backend/private/receipts.php | 225 |
| products | R | backend/private/receipts.php | 191 |
| products | R | backend/private/receipts.php | 222 |
| products | R | backend/private/receipts.php | 223 |
| products | R | backend/private/receipts.php | 224 |
| products | U | backend/private/receipts.php | 226 |
| receipt_supplier_snapshots | C | backend/private/receipts.php | 190 |
| receipt_warehouse_snapshots | C | backend/private/receipts.php | 189 |
| serial_product_controls | C | backend/private/receipts.php | 254 |
| warehouses | R | backend/private/receipts.php | 179 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_reversal_execution_items | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_plans | R | backend/private/advance_reversals.php | 99 |
| business_profiles | R | backend/private/receipt_xml.php | 69 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| goods_receipts | R | backend/private/receipt_xml.php | 74 |
| goods_receipts | R | backend/private/receipt_xml.php | 135 |
| product_commercial_prices | R | backend/private/commercial_prices.php | 19 |
| product_suppliers | C/U | backend/private/receipts.php | 20 |
| products | R | backend/private/receipt_xml.php | 102 |
| products | R | backend/private/warehouses.php | 187 |
| products | U | backend/private/warehouses.php | 218 |
| receipt_cost_snapshots | C | backend/private/receipt_costs.php | 43 |
| receipt_supplier_codes | C | backend/private/receipt_xml.php | 108 |
| receipt_supplier_codes | R | backend/private/receipt_xml.php | 107 |
| receipt_supplier_snapshots | R | backend/private/receipt_xml.php | 74 |
| receipt_supplier_snapshots | R | backend/private/receipt_xml.php | 135 |
| receipt_xml_sources | C | backend/private/receipt_xml.php | 120 |
| receipt_xml_sources | R | backend/private/receipt_xml.php | 72 |
| serial_product_controls | R | backend/private/serials.php | 10 |
| serial_reservation_items | R | backend/private/advance_reservations.php | 12 |
| serial_reservations | R | backend/private/advance_reservations.php | 12 |
| serial_unit_events | C | backend/private/serials.php | 40 |
| serial_units | C | backend/private/serials.php | 39 |
| serial_units | R | backend/private/serials.php | 32 |
| stock_movements | C | backend/private/bootstrap.php | 63 |
| trim | R | backend/private/receipt_xml.php | 74 |
| trim | R | backend/private/receipt_xml.php | 135 |
| warehouse_stocks | R | backend/private/reservations.php | 46 |
| warehouse_stocks | R | backend/private/serials.php | 30 |
| warehouse_stocks | R | backend/private/warehouses.php | 193 |
| warehouse_stocks | R | backend/private/warehouses.php | 230 |
| warehouse_stocks | U | backend/private/warehouses.php | 217 |
| warehouses | R | backend/private/serials.php | 30 |
| warehouses | R | backend/private/warehouses.php | 143 |
| warehouses | R | backend/private/warehouses.php | 193 |
