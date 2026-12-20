# warranty_free_exchanges

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| warranty_free_exchanges | C | backend/private/service_cases.php | 201 |
| warranty_free_exchanges | R | backend/private/advance_reversals.php | 256 |
| warranty_free_exchanges | R | backend/private/dashboard_profit.php | 47 |
| warranty_free_exchanges | R | backend/private/management_dashboard.php | 56 |
| warranty_free_exchanges | R | backend/private/replacement_warranties.php | 8 |
| warranty_free_exchanges | R | backend/private/replacement_warranties.php | 17 |
| warranty_free_exchanges | R | backend/private/replacement_warranties.php | 45 |
| warranty_free_exchanges | R | backend/private/serials.php | 85 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 19 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 75 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 81 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 101 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 185 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 196 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 258 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 259 |
| warranty_free_exchanges | R | backend/private/traceability.php | 39 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/free-exchanges](../procesos/service_cases-get-service-free-exchanges-165.md)
- [GET /warranties/replacements](../procesos/replacement_warranties-get-warranties-replacements-20.md)
- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /service/warranties](../procesos/service_cases-post-service-warranties-261.md)

## Relaciones históricas de migraciones

- replacement_coverage_events → warranty_free_exchanges (database/033_replacement_coverage_events.sql:27)
- warranty_free_exchanges → serial_sale_units (database/031_warranty_free_exchanges.sql:27)
- warranty_free_exchanges → serial_units (database/031_warranty_free_exchanges.sql:29)
- warranty_free_exchanges → serial_units (database/031_warranty_free_exchanges.sql:31)
- warranty_free_exchanges → service_cases (database/031_warranty_free_exchanges.sql:35)
- warranty_free_exchanges → warehouses (database/031_warranty_free_exchanges.sql:33)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/031_warranty_free_exchanges.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/031_warranty_free_exchanges.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/031_warranty_free_exchanges.sql | 5 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/031_warranty_free_exchanges.sql | 6 | condicional/candidato |
| CREATE | COLUMN | root_unit_id | BIGINT UNSIGNED; NOT NULL | database/031_warranty_free_exchanges.sql | 7 | condicional/candidato |
| CREATE | COLUMN | returned_unit_id | BIGINT UNSIGNED; NOT NULL | database/031_warranty_free_exchanges.sql | 8 | condicional/candidato |
| CREATE | COLUMN | replacement_unit_id | BIGINT UNSIGNED; NOT NULL | database/031_warranty_free_exchanges.sql | 9 | condicional/candidato |
| CREATE | COLUMN | client_id | BIGINT UNSIGNED; NOT NULL | database/031_warranty_free_exchanges.sql | 10 | condicional/candidato |
| CREATE | COLUMN | warehouse_id | BIGINT UNSIGNED; NOT NULL | database/031_warranty_free_exchanges.sql | 11 | condicional/candidato |
| CREATE | COLUMN | case_id | BIGINT UNSIGNED; NULL | database/031_warranty_free_exchanges.sql | 12 | condicional/candidato |
| CREATE | COLUMN | delivered_on | DATE; NOT NULL | database/031_warranty_free_exchanges.sql | 13 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(1000); NOT NULL | database/031_warranty_free_exchanges.sql | 14 | condicional/candidato |
| CREATE | COLUMN | coverage_review | VARCHAR(1000); NOT NULL | database/031_warranty_free_exchanges.sql | 15 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/031_warranty_free_exchanges.sql | 16 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/031_warranty_free_exchanges.sql | 17 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/031_warranty_free_exchanges.sql | 18 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/031_warranty_free_exchanges.sql | 19 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/031_warranty_free_exchanges.sql | 20 | condicional/candidato |
| CREATE | UNIQUE | uq_free_exchange_out | (sale_id, root_unit_id, returned_unit_id) | database/031_warranty_free_exchanges.sql | 21 | condicional/candidato |
| CREATE | UNIQUE | uq_free_exchange_in | (sale_id, root_unit_id, replacement_unit_id) | database/031_warranty_free_exchanges.sql | 22 | condicional/candidato |
| CREATE | UNIQUE | uq_free_exchange_request | (business_id, request_id) | database/031_warranty_free_exchanges.sql | 23 | condicional/candidato |
| CREATE | KEY | idx_free_exchange_client | (business_id, client_id, id) | database/031_warranty_free_exchanges.sql | 24 | condicional/candidato |
| CREATE | KEY | idx_free_exchange_unit | (business_id, replacement_unit_id, id) | database/031_warranty_free_exchanges.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | fk_free_exchange_root | (root_unit_id, sale_id) → serial_sale_units(unit_id, sale_id) | database/031_warranty_free_exchanges.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | fk_free_exchange_returned | (returned_unit_id) → serial_units(id) | database/031_warranty_free_exchanges.sql | 28 | condicional/candidato |
| CREATE | FOREIGN | fk_free_exchange_new | (replacement_unit_id) → serial_units(id) | database/031_warranty_free_exchanges.sql | 30 | condicional/candidato |
| CREATE | FOREIGN | fk_free_exchange_warehouse | (warehouse_id) → warehouses(id) | database/031_warranty_free_exchanges.sql | 32 | condicional/candidato |
| CREATE | FOREIGN | fk_free_exchange_case | (case_id) → service_cases(id) | database/031_warranty_free_exchanges.sql | 34 | condicional/candidato |
