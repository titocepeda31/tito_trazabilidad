# Cotizaciones — mapa técnico
Fuente: backend/private/quotes.php en main, consultado 2026-12-19. Ficha parcial: SQL directo y helpers locales identificados; frontend, prefijo API, dependencias transitivas y QA pendientes.
## Flujo
Crear cotización → editar/gestionar estado → reservar inventario si corresponde → convertir a venta (con despacho parcial cuando corresponde) → crédito si aplica. Anticipos y seguimiento comercial son subprocesos.
## API y tablas
R=lectura, C=inserción, U=actualización, D=eliminación. Rutas relativas al grupo Slim; no se afirma que las tablas enumeradas sean todas las dependencias.
| Método/ruta | SQL directo identificado |
|---|---|
| POST /quotes | quotes R/C/U; habitual_clients R; products R; quote_items C |
| POST /quotes/{id}/edit | habitual_clients R; quotes U; quote_items R/D/C |
| POST /quotes/{id}/status | quotes R/U; habitual_clients R |
| GET /quotes | quotes R; serial_reservations R |
| GET /quotes/clients | habitual_clients R |
| GET /quotes/{id} | quotes, users, serial_product_controls, quote_items, quote_events, serial_reservations, warehouses, serial_reservation_items, quote_dispatches, sales, credit_accounts, quote_advance_movements R |
| POST /quotes/{id}/advances | quote_advance_movements R/C mediante helper local; habitual_clients R |
| GET /quotes/followups | quotes, quote_followups, users R |
| POST /quotes/{id}/followups | quote_followups R/C; users R |
| POST /quotes/{id}/followups/{fid}/close | quote_followups R/U |
| POST /quotes/{id}/reserve | serial_reservations R/C; habitual_clients, quote_items, products R; serial_reservation_items C; quotes U |
| POST /quotes/{id}/cancel-reservation | serial_reservations R/U; serial_reservation_items R; quotes U |
| POST /quotes/{id}/reservation-expiry | serial_reservations R/U; quotes U |
| POST /quotes/{id}/convert | quote_dispatches R/C; quote_events R; serial_reservations R; serial_reservation_items R/U; habitual_clients, quote_items, products R; sales C/U; serial_sale_snapshots C; sale_items C; quotes U; credit_accounts C; credit_payments C |
Helper local de auditoría inserta quote_events; revisar llamadas por ruta. No confundir la eliminación de líneas durante edición con eliminación de la cotización.
## Entradas observadas (no contrato exhaustivo)
Creación: request_id, client_id, customer_contact, notes, valid_until, items, commercial.
Edición: client_id, customer_contact, notes, valid_until, items, commercial.
Estado: status, note. Reserva: warehouse_id, note, expires_on. Cancelación: reservation_id. Vencimiento: reservation_id, expires_on.
Conversión: payment_method, advance_apply_clp, due_date, initial_payment_clp, initial_payment_method, initial_payment_reference, installments, warehouse_id, reservation_id, dispatch_items, serial_items, commercial_expected.
Anticipos: request_id, kind, method, amount_clp, uf_rate_id, reverses_movement_id.
Seguimiento: request_id, kind, channel, assigned_to, due_on; cierre: request_id, status.
## Conversión: persistencia observada
Inserta cabecera sales y sale_items, actualiza total_clp, vincula quotes.converted_sale_id y cambia estado/revisión. Puede insertar snapshot de series, cuenta de crédito y pagos, actualizar cantidad despachada de reserva y registrar quote_dispatches. No se presume emisión DTE ni se certifican efectos indirectos de inventario/caja sin revisar helpers.
## QA pendiente
Crear y editar con neto/IVA/total; permisos vendedor/empresa; revisión concurrente; reserva y liberación; expiración; conversión contado/crédito; anticipos; despacho parcial; idempotencia; consistencia de stock, series, caja y crédito; rollback. Sin pruebas nuevas ejecutadas.
