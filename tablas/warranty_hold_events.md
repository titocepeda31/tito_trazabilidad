# warranty_hold_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| warranty_hold_events | C | backend/private/service_cases.php | 156 |
| warranty_hold_events | R | backend/private/service_cases.php | 125 |
| warranty_hold_events | R | backend/private/service_cases.php | 139 |
| warranty_hold_events | R | backend/private/service_cases.php | 142 |
| warranty_hold_events | R | backend/private/traceability.php | 88 |

## Rutas candidatas


## Relaciones históricas de migraciones

- warranty_hold_events → serial_unit_events (database/032_warranty_hold_events.sql:25)
- warranty_hold_events → serial_units (database/032_warranty_hold_events.sql:23)
- warranty_hold_events → warehouses (database/032_warranty_hold_events.sql:27)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/032_warranty_hold_events.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/032_warranty_hold_events.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/032_warranty_hold_events.sql | 5 | condicional/candidato |
| CREATE | COLUMN | unit_id | BIGINT UNSIGNED; NOT NULL | database/032_warranty_hold_events.sql | 6 | condicional/candidato |
| CREATE | COLUMN | hold_event_id | BIGINT UNSIGNED; NOT NULL | database/032_warranty_hold_events.sql | 7 | condicional/candidato |
| CREATE | COLUMN | warehouse_id | BIGINT UNSIGNED; NOT NULL | database/032_warranty_hold_events.sql | 8 | condicional/candidato |
| CREATE | COLUMN | action | ENUM(valores omitidos); NOT NULL | database/032_warranty_hold_events.sql | 9 | condicional/candidato |
| CREATE | COLUMN | from_status | VARCHAR(24); NOT NULL | database/032_warranty_hold_events.sql | 10 | condicional/candidato |
| CREATE | COLUMN | to_status | VARCHAR(24); NOT NULL | database/032_warranty_hold_events.sql | 11 | condicional/candidato |
| CREATE | COLUMN | recipient | VARCHAR(150); NULL | database/032_warranty_hold_events.sql | 12 | condicional/candidato |
| CREATE | COLUMN | note | VARCHAR(1000); NOT NULL | database/032_warranty_hold_events.sql | 13 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/032_warranty_hold_events.sql | 14 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/032_warranty_hold_events.sql | 15 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/032_warranty_hold_events.sql | 16 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/032_warranty_hold_events.sql | 17 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/032_warranty_hold_events.sql | 18 | condicional/candidato |
| CREATE | UNIQUE | uq_hold_request | (business_id, request_id) | database/032_warranty_hold_events.sql | 19 | condicional/candidato |
| CREATE | KEY | idx_hold_unit | (business_id, unit_id, id) | database/032_warranty_hold_events.sql | 20 | condicional/candidato |
| CREATE | KEY | idx_hold_cycle | (business_id, hold_event_id, id) | database/032_warranty_hold_events.sql | 21 | condicional/candidato |
| CREATE | FOREIGN | fk_hold_unit | (unit_id) → serial_units(id) | database/032_warranty_hold_events.sql | 22 | condicional/candidato |
| CREATE | FOREIGN | fk_hold_origin_event | (hold_event_id) → serial_unit_events(id) | database/032_warranty_hold_events.sql | 24 | condicional/candidato |
| CREATE | FOREIGN | fk_hold_warehouse | (warehouse_id) → warehouses(id) | database/032_warranty_hold_events.sql | 26 | condicional/candidato |
