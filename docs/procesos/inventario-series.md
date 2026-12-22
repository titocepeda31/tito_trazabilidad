# Inventario, bodegas y números de serie
Fuentes: warehouses.php, serials.php, serial_opening.php, inventory_reports.php, reservations.php e index.php en main, 2026-12-19. Ficha parcial.
## Rutas y tablas
R=lectura, C=inserción, U=actualización. SQL directo y helpers identificados; no exhaustivo.
| Ruta | Tablas |
|---|---|
| GET /warehouses/locations | warehouses R |
| GET /warehouses | warehouses R |
| POST /warehouses | businesses, warehouses, products, warehouse_stocks R; warehouses C |
| POST /warehouses/{id}/configuration | warehouses R/U; cash_sessions, users, cash_drawers, pos_terminals, serial_reservations R |
| POST /warehouses/{id}/rename | businesses R; warehouses R/U |
| GET /warehouses/stock | products, warehouse_stocks, warehouses, serial_product_controls R |
| GET /warehouse-transfers | warehouse_transfers, warehouse_transfer_items, users, warehouses R |
| GET /warehouse-transfers/{id} | warehouse_transfers, warehouse_transfer_items, warehouses, users, products, serial_unit_events, serial_units R |
| POST /warehouse-transfers | warehouse_transfers R/C; warehouses, products R; warehouse_stocks R/U; warehouse_transfer_items C |
| POST /stock/adjust | ajuste de inventario; detalle SQL pendiente |
| GET /sales/serial-clients | habitual_clients R |
| GET /sales/serial-available | serial_units, products R |
| GET /serials/available | serial_units, products, warehouses R |
| GET /serials/products | products, serial_product_controls R |
| POST /serials/products/{id}/enable | products, sale_items, sales R; serial_product_controls C |
| GET /serials/units | serial_units, products, warehouses, receipt_supplier_snapshots, serial_sale_units, serial_sale_snapshots R |
| GET /serials/units/{id}/events | serial_units, serial_unit_events R |
| POST /serials/opening/preview | previsualización; helpers pendientes |
| GET /serials/opening/batches | serial_opening_batches, products R |
| POST /serials/opening | serial_opening_batches R/C; products, warehouses R; serial_units, serial_unit_events C |
| GET /inventory/movements | stock_movements, products, users R |
| GET /inventory/changes | product_changes, products, users R |
| GET /inventory/products/{id}/life | products, product_creation_audit, users, goods_receipt_items, goods_receipts, stock_movements, sale_items, sales, dte_sale_test_attempts, receipt_supplier_snapshots, receipt_warehouse_snapshots, receipt_xml_sources R |
| GET /inventory/export | products R |
| GET /sales/reservations | serial_reservations, serial_product_controls, serial_reservation_items, products, warehouse_stocks R |
| POST /sales/reservations | serial_reservations R/C; habitual_clients, products R; serial_reservation_items C |
| POST /sales/reservations/{id}/cancel | serial_reservations R/U |
## Integridad de stock
titoApplyLocationStockCore exige transacción, bloquea products y warehouse_stocks por empresa, valida que suma por ubicación coincida con products.stock_qty, protege stock reservado mediante serialRequireFree, rechaza negativos y verifica saldo final global y por ubicación. Actualiza warehouse_stocks y products. El algoritmo utiliza ubicación local como parte de su conciliación; verificar triggers y esquema antes de modificarlo. No inferir disponibilidad a partir de stock físico sin considerar reservas.
## Trazabilidad de series
serialSaleRecord bloquea serial_units disponibles en bodega, cambia estado a sold, inserta serial_sale_units y serial_unit_events. Helpers en serials.php también insertan unidades, eventos y serial_sale_reversals; mapear cada transición en segunda pasada. Recepciones, devoluciones y garantías se documentan por separado.
## QA pendiente
Conciliación global/bodegas, traslado sin variar total, ajuste autorizado, series únicas, apertura, venta, devolución, reserva y liberación, concurrencia, aislamiento por empresa, historial y rollback. No se ejecutaron pruebas nuevas. Frontend, permisos por ruta, triggers y dependencias transitivas pendientes.
