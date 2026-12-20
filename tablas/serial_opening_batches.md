# serial_opening_batches

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| serial_opening_batches | C | backend/private/serial_opening.php | 51 |
| serial_opening_batches | R | backend/private/pilot_setup.php | 36 |
| serial_opening_batches | R | backend/private/serial_opening.php | 32 |
| serial_opening_batches | R | backend/private/serial_opening.php | 42 |
| serial_opening_batches | R | backend/private/traceability.php | 9 |

## Rutas candidatas

- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /serials/opening/batches](../procesos/serial_opening-get-serials-opening-batches-29.md)
- [GET /traceability/units](../procesos/traceability-get-traceability-units-48.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)

## Relaciones históricas de migraciones

- serial_opening_batches → serial_product_controls (database/034_serial_opening_batches.sql:21)
- serial_opening_batches → warehouses (database/034_serial_opening_batches.sql:23)
- serial_units → serial_opening_batches (database/034_serial_opening_batches.sql:40)

## Triggers declarados

