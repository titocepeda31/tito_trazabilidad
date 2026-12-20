# warranty_replacements

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| warranty_replacements | C | backend/private/service_cases.php | 244 |
| warranty_replacements | R | backend/private/service_cases.php | 62 |
| warranty_replacements | R | backend/private/service_cases.php | 109 |
| warranty_replacements | R | backend/private/service_cases.php | 234 |
| warranty_replacements | R | backend/private/service_cases.php | 243 |

## Rutas candidatas

- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/replacements](../procesos/service_cases-get-service-replacements-213.md)
- [POST /service/replacements](../procesos/service_cases-post-service-replacements-226.md)

## Relaciones históricas de migraciones

- warranty_replacements → serial_sale_units (database/030_warranty_replacements.sql:25)
- warranty_replacements → serial_sale_units (database/030_warranty_replacements.sql:27)
- warranty_replacements → service_cases (database/030_warranty_replacements.sql:29)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/030_warranty_replacements.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/030_warranty_replacements.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/030_warranty_replacements.sql | 5 | condicional/candidato |
| CREATE | COLUMN | original_sale_id | BIGINT UNSIGNED; NOT NULL | database/030_warranty_replacements.sql | 6 | condicional/candidato |
| CREATE | COLUMN | original_unit_id | BIGINT UNSIGNED; NOT NULL | database/030_warranty_replacements.sql | 7 | condicional/candidato |
| CREATE | COLUMN | replacement_sale_id | BIGINT UNSIGNED; NOT NULL | database/030_warranty_replacements.sql | 8 | condicional/candidato |
| CREATE | COLUMN | replacement_unit_id | BIGINT UNSIGNED; NOT NULL | database/030_warranty_replacements.sql | 9 | condicional/candidato |
| CREATE | COLUMN | client_id | BIGINT UNSIGNED; NOT NULL | database/030_warranty_replacements.sql | 10 | condicional/candidato |
| CREATE | COLUMN | case_id | BIGINT UNSIGNED; NULL | database/030_warranty_replacements.sql | 11 | condicional/candidato |
| CREATE | COLUMN | delivered_on | DATE; NOT NULL | database/030_warranty_replacements.sql | 12 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(1000); NOT NULL | database/030_warranty_replacements.sql | 13 | condicional/candidato |
| CREATE | COLUMN | coverage_review | VARCHAR(1000); NOT NULL | database/030_warranty_replacements.sql | 14 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/030_warranty_replacements.sql | 15 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/030_warranty_replacements.sql | 16 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/030_warranty_replacements.sql | 17 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/030_warranty_replacements.sql | 18 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/030_warranty_replacements.sql | 19 | condicional/candidato |
| CREATE | UNIQUE | uq_replacement_original | (original_unit_id, original_sale_id) | database/030_warranty_replacements.sql | 20 | condicional/candidato |
| CREATE | UNIQUE | uq_replacement_new | (replacement_unit_id, replacement_sale_id) | database/030_warranty_replacements.sql | 21 | condicional/candidato |
| CREATE | UNIQUE | uq_replacement_request | (business_id, request_id) | database/030_warranty_replacements.sql | 22 | condicional/candidato |
| CREATE | KEY | idx_replacement_client | (business_id, client_id, id) | database/030_warranty_replacements.sql | 23 | condicional/candidato |
| CREATE | FOREIGN | fk_replacement_original | (original_unit_id, original_sale_id) → serial_sale_units(unit_id, sale_id) | database/030_warranty_replacements.sql | 24 | condicional/candidato |
| CREATE | FOREIGN | fk_replacement_new | (replacement_unit_id, replacement_sale_id) → serial_sale_units(unit_id, sale_id) | database/030_warranty_replacements.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | fk_replacement_case | (case_id) → service_cases(id) | database/030_warranty_replacements.sql | 28 | condicional/candidato |
