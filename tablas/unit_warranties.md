# unit_warranties

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| unit_warranties | R | backend/private/service_cases.php | 258 |
| unit_warranties | R | backend/private/service_cases.php | 269 |
| unit_warranties | R | backend/private/service_cases.php | 283 |
| unit_warranties | R | backend/private/service_cases.php | 300 |
| unit_warranties | R | backend/private/warranties.php | 25 |

## Rutas candidatas

- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-290.md)
- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)
- [POST /service/warranties](../procesos/service_cases-post-service-warranties-261.md)

## Relaciones históricas de migraciones

- sale_warranty_coverages → unit_warranties (database/028_warranty_review_suspensions.sql:8)
- service_cases → unit_warranties (database/026_service_cases.sql:50)
- unit_warranties → habitual_clients (database/026_service_cases.sql:21)
- unit_warranties → serial_sale_units (database/026_service_cases.sql:19)
- unit_warranties → users (database/026_service_cases.sql:23)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/026_service_cases.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/026_service_cases.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/026_service_cases.sql | 5 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/026_service_cases.sql | 6 | condicional/candidato |
| CREATE | COLUMN | unit_id | BIGINT UNSIGNED; NOT NULL | database/026_service_cases.sql | 7 | condicional/candidato |
| CREATE | COLUMN | client_id | BIGINT UNSIGNED; NOT NULL | database/026_service_cases.sql | 8 | condicional/candidato |
| CREATE | COLUMN | manufacturer_name | VARCHAR(150); NOT NULL | database/026_service_cases.sql | 9 | condicional/candidato |
| CREATE | COLUMN | starts_on | DATE; NOT NULL | database/026_service_cases.sql | 10 | condicional/candidato |
| CREATE | COLUMN | ends_on | DATE; NOT NULL | database/026_service_cases.sql | 11 | condicional/candidato |
| CREATE | COLUMN | terms | VARCHAR(1000); NOT NULL | database/026_service_cases.sql | 12 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NULL | database/026_service_cases.sql | 13 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/026_service_cases.sql | 14 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/026_service_cases.sql | 15 | condicional/candidato |
| CREATE | UNIQUE | uq_unit_warranty_sale | (unit_id, sale_id) | database/026_service_cases.sql | 16 | condicional/candidato |
| CREATE | KEY | idx_unit_warranty_client | (business_id, client_id, id) | database/026_service_cases.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | fk_unit_warranty_sold | (unit_id, sale_id) → serial_sale_units(unit_id, sale_id) | database/026_service_cases.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | fk_unit_warranty_client | (client_id) → habitual_clients(id) | database/026_service_cases.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | fk_unit_warranty_actor | (created_by) → users(id) | database/026_service_cases.sql | 22 | condicional/candidato |
