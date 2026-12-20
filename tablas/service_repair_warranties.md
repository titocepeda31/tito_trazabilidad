# service_repair_warranties

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| service_repair_warranties | C | backend/private/service_cases.php | 58 |
| service_repair_warranties | R | backend/private/service_cases.php | 31 |
| service_repair_warranties | R | backend/private/service_cases.php | 296 |
| service_repair_warranties | R | backend/private/traceability.php | 43 |

## Rutas candidatas

- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/repair-warranties](../procesos/service_cases-get-service-repair-warranties-248.md)
- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)

## Relaciones históricas de migraciones

- service_cases → service_repair_warranties (database/029_service_repair_warranties.sql:38)
- service_repair_warranties → service_cases (database/029_service_repair_warranties.sql:28)
- service_repair_warranties → users (database/029_service_repair_warranties.sql:30)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/029_service_repair_warranties.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/029_service_repair_warranties.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/029_service_repair_warranties.sql | 5 | condicional/candidato |
| CREATE | COLUMN | case_id | BIGINT UNSIGNED; NOT NULL | database/029_service_repair_warranties.sql | 6 | condicional/candidato |
| CREATE | COLUMN | provider_kind | ENUM(valores omitidos); NOT NULL | database/029_service_repair_warranties.sql | 7 | condicional/candidato |
| CREATE | COLUMN | provider_name | VARCHAR(150); NOT NULL | database/029_service_repair_warranties.sql | 8 | condicional/candidato |
| CREATE | COLUMN | technician_name | VARCHAR(150); NOT NULL | database/029_service_repair_warranties.sql | 9 | condicional/candidato |
| CREATE | COLUMN | work_description | VARCHAR(1000); NOT NULL | database/029_service_repair_warranties.sql | 10 | condicional/candidato |
| CREATE | COLUMN | components | VARCHAR(1000); NOT NULL | database/029_service_repair_warranties.sql | 11 | condicional/candidato |
| CREATE | COLUMN | billing_kind | ENUM(valores omitidos); NOT NULL | database/029_service_repair_warranties.sql | 12 | condicional/candidato |
| CREATE | COLUMN | completed_on | DATE; NOT NULL | database/029_service_repair_warranties.sql | 13 | condicional/candidato |
| CREATE | COLUMN | delivered_on | DATE; NOT NULL | database/029_service_repair_warranties.sql | 14 | condicional/candidato |
| CREATE | COLUMN | commercial_duration | SMALLINT UNSIGNED; NULL | database/029_service_repair_warranties.sql | 15 | condicional/candidato |
| CREATE | COLUMN | commercial_unit | ENUM(valores omitidos); NULL | database/029_service_repair_warranties.sql | 16 | condicional/candidato |
| CREATE | COLUMN | commercial_ends_on | DATE; NULL | database/029_service_repair_warranties.sql | 17 | condicional/candidato |
| CREATE | COLUMN | legal_review_basis | ENUM(valores omitidos); NULL | database/029_service_repair_warranties.sql | 18 | condicional/candidato |
| CREATE | COLUMN | legal_review_until | DATE; NULL | database/029_service_repair_warranties.sql | 19 | condicional/candidato |
| CREATE | COLUMN | legal_review_note | VARCHAR(1000); NULL | database/029_service_repair_warranties.sql | 20 | condicional/candidato |
| CREATE | COLUMN | terms | VARCHAR(1000); NOT NULL | database/029_service_repair_warranties.sql | 21 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/029_service_repair_warranties.sql | 22 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/029_service_repair_warranties.sql | 23 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/029_service_repair_warranties.sql | 24 | condicional/candidato |
| CREATE | UNIQUE | uq_repair_warranty_case | (case_id) | database/029_service_repair_warranties.sql | 25 | condicional/candidato |
| CREATE | KEY | idx_repair_warranty_business | (business_id, id) | database/029_service_repair_warranties.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | fk_repair_warranty_case | (case_id) → service_cases(id) | database/029_service_repair_warranties.sql | 27 | condicional/candidato |
| CREATE | FOREIGN | fk_repair_warranty_actor | (created_by) → users(id) | database/029_service_repair_warranties.sql | 29 | condicional/candidato |
