# Ventas POS — mapa técnico
Fuente: backend/public/index.php y helpers revisados en main, 2026-12-19. Ficha parcial; frontend y dependencias transitivas pendientes.
## API
GET /sales: últimas 100 ventas de empresa; no administrador limitado a sus ventas. Lee sales, users, warehouses, sale_point_snapshots.
POST /sales: registra venta directa. Entradas observadas: request_id UUID, payment_method, items (product_id, quantity, unit_price_clp, discount_reason, serial_numbers), warehouse_id, client_id, customer_mode, reservation_id, bank_reference, commercial, payments, expected_total_clp, financed_clp, autorizaciones de descuento. No contrato exhaustivo.
GET /sales/{id}: detalle registrado en users_sales.php; SQL pendiente.
GET /sales/commercial-settings y POST /sales/commercial-preview: direct_commercial_sales.php; contratos pendientes.
## Secuencia POST /sales
1. Validar cliente, productos, cantidades, medio de pago y descuentos.
2. Abrir transacción, originLockCompany, comprobar request_id y hash de venta previa.
3. Validar disponibilidad operativa, cliente activo, ubicación, reserva y caja.
4. Insertar sales; guardar snapshots comercial/series y punto de venta cuando corresponda.
5. Bloquear products; validar precio, stock y series; insertar sale_items. Venta normal descuenta stock mediante titoApplyLocationStock o titoSellSerialLocationStock; serialSaleRecord registra series y move registra movimiento. Venta anticipada controlada no descuenta stock en este paso.
6. Guardar referencia bancaria cuando corresponda; actualizar total de sales.
7. Registrar caja o componentes de pago; cerrar reserva; registrar garantía y comisión.
8. Commit y respuesta con sale_id y total_clp; reintento válido devuelve already_recorded. Fallos deben verificarse mediante QA de rollback.
## Matriz SQL verificada
| Tabla | Operación | Origen |
|---|---|---|
| sales | SELECT/INSERT/UPDATE | index.php |
| sale_items | INSERT | index.php |
| products | SELECT FOR UPDATE | index.php |
| habitual_clients | SELECT FOR UPDATE | index.php |
| serial_sale_snapshots | SELECT/INSERT | index.php |
| sale_commercial_snapshots | INSERT condicional | direct_commercial_sales.php |
| serial_units | SELECT/UPDATE | serials.php: serialSaleRecord |
| serial_sale_units | INSERT | serials.php |
| serial_unit_events | INSERT | serials.php |
| cash_movements | INSERT condicional | cash_register.php: titoCashRegisterSale |
| sale_payment_lines | INSERT condicional | mixed_payments.php: mixedPaymentStore |
| sale_warranty_coverages | INSERT condicional | warranties.php: warrantyRecordSale |
| sale_commission_snapshots | INSERT condicional | users_sales.php: titoRecordSaleCommission |
| seller_commission_history | SELECT | users_sales.php |
| users, quotes | SELECT | users_sales.php |
| bank_transfer_sale_references | INSERT condicional | bank_transfers.php |
## Dependencias por verificar
warehouses.php (stock por ubicación y consolidado), move (kardex), salesPointRecord, titoConsumeDiscountApproval, reservationComplete, advanceReserveRecordedSale, advanceWarrantyRecordTerms, validaciones de caja, reglas comerciales y garantías. No se afirma que la matriz sea exhaustiva.
## Reglas
Empresa y usuario autenticados; cliente registrado obligatorio para series; consumidor final permitido según reglas POS. Máximo 50 productos distintos. Descuento requiere autorización según rol. Stock insuficiente rechaza venta normal. Pago mixto sujeto a flag y esquema; no crédito directo mixto. Venta anticipada limitada a prueba controlada. Registro de venta no equivale a emisión DTE: rutas tributarias separadas, documentar aparte.
## QA pendiente
Venta normal, series, stock por bodega, descuentos, caja, referencias duplicadas, permisos, idempotencia, garantías, comisiones, rollback, concurrencia y modalidades bloqueadas. Sin nuevas pruebas ejecutadas.
