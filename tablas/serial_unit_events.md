# serial_unit_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| serial_unit_events | C | backend/private/serial_opening.php | 54 |
| serial_unit_events | C | backend/private/serials.php | 40 |
| serial_unit_events | C | backend/private/serials.php | 52 |
| serial_unit_events | C | backend/private/serials.php | 68 |
| serial_unit_events | C | backend/private/serials.php | 93 |
| serial_unit_events | C | backend/private/service_cases.php | 158 |
| serial_unit_events | C | backend/private/service_cases.php | 203 |
| serial_unit_events | R | backend/private/serials.php | 162 |
| serial_unit_events | R | backend/private/service_cases.php | 94 |
| serial_unit_events | R | backend/private/service_cases.php | 112 |
| serial_unit_events | R | backend/private/traceability.php | 24 |
| serial_unit_events | R | backend/private/warehouses.php | 583 |

## Rutas candidatas

- [GET /service/held-units](../procesos/service_cases-get-service-held-units-115.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /receipts](../procesos/receipts-post-receipts-73.md)
- [POST /sales](../procesos/index-post-sales-288.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /warehouse-transfers](../procesos/warehouses-post-warehouse-transfers-588.md)

## Relaciones históricas de migraciones

- serial_unit_events → serial_units (database/009_serial_units.sql:41)
- warranty_hold_events → serial_unit_events (database/032_warranty_hold_events.sql:25)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/009_serial_units.sql | 33 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/009_serial_units.sql | 33 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/009_serial_units.sql | 34 | condicional/candidato |
| CREATE | COLUMN | unit_id | BIGINT UNSIGNED; NOT NULL | database/009_serial_units.sql | 35 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/009_serial_units.sql | 36 | condicional/candidato |
| CREATE | COLUMN | event_type | VARCHAR(40); NOT NULL | database/009_serial_units.sql | 37 | condicional/candidato |
| CREATE | COLUMN | details | TEXT; NOT NULL | database/009_serial_units.sql | 38 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/009_serial_units.sql | 39 | condicional/candidato |
| CREATE | KEY | idx_serial_unit_events | (business_id, unit_id, id) | database/009_serial_units.sql | 40 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_event_unit | (unit_id) → serial_units(id) | database/009_serial_units.sql | 41 | condicional/candidato |
