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


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/034_serial_opening_batches.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/034_serial_opening_batches.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/034_serial_opening_batches.sql | 5 | condicional/candidato |
| CREATE | COLUMN | product_id | BIGINT UNSIGNED; NOT NULL | database/034_serial_opening_batches.sql | 6 | condicional/candidato |
| CREATE | COLUMN | warehouse_id | BIGINT UNSIGNED; NOT NULL | database/034_serial_opening_batches.sql | 7 | condicional/candidato |
| CREATE | COLUMN | warehouse_name | VARCHAR(150); NOT NULL | database/034_serial_opening_batches.sql | 8 | condicional/candidato |
| CREATE | COLUMN | counted_on | DATE; NOT NULL | database/034_serial_opening_batches.sql | 9 | condicional/candidato |
| CREATE | COLUMN | quantity | INT UNSIGNED; NOT NULL | database/034_serial_opening_batches.sql | 10 | condicional/candidato |
| CREATE | COLUMN | unit_cost_clp | BIGINT UNSIGNED; NULL | database/034_serial_opening_batches.sql | 11 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/034_serial_opening_batches.sql | 12 | condicional/candidato |
| CREATE | COLUMN | note | VARCHAR(1000); NOT NULL | database/034_serial_opening_batches.sql | 13 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/034_serial_opening_batches.sql | 14 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/034_serial_opening_batches.sql | 15 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/034_serial_opening_batches.sql | 16 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/034_serial_opening_batches.sql | 17 | condicional/candidato |
| CREATE | UNIQUE | uq_serial_opening_request | (business_id, request_id) | database/034_serial_opening_batches.sql | 18 | condicional/candidato |
| CREATE | KEY | idx_serial_opening_product | (business_id, product_id, id) | database/034_serial_opening_batches.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_opening_product | (business_id, product_id) → serial_product_controls(business_id, product_id) | database/034_serial_opening_batches.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_opening_warehouse | (warehouse_id) → warehouses(id) | database/034_serial_opening_batches.sql | 22 | condicional/candidato |
