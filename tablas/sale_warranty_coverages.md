# sale_warranty_coverages

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sale_warranty_coverages | C | backend/private/advance_warranties.php | 90 |
| sale_warranty_coverages | C | backend/private/warranties.php | 27 |
| sale_warranty_coverages | R | backend/private/advance_dispatches.php | 68 |
| sale_warranty_coverages | R | backend/private/advance_warranties.php | 126 |
| sale_warranty_coverages | R | backend/private/management_dashboard.php | 56 |
| sale_warranty_coverages | R | backend/private/traceability.php | 34 |
| sale_warranty_coverages | R | backend/private/warranties.php | 58 |
| sale_warranty_coverages | R | backend/private/warranties.php | 107 |
| sale_warranty_coverages | R | backend/private/warranties.php | 120 |
| sale_warranty_coverages | R | backend/private/warranties.php | 124 |
| sale_warranty_coverages | R | backend/private/warranties.php | 171 |
| sale_warranty_coverages | R | backend/private/warranties.php | 187 |
| sale_warranty_coverages | U | backend/private/warranties.php | 178 |
| sale_warranty_coverages | U | backend/private/warranties.php | 199 |
| sale_warranty_coverages | U | backend/private/warranties.php | 203 |
| sale_warranty_coverages | U | backend/private/warranties.php | 207 |
| sale_warranty_coverages | U | backend/private/warranties.php | 209 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /warranties/coverages](../procesos/warranties-get-warranties-coverages-152.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /sales](../procesos/index-post-sales-323.md)

## Relaciones históricas de migraciones

- sale_warranty_coverages → advance_dispatches (database/102_advance_dispatch_warranties.sql:57)
- sale_warranty_coverages → sale_items (database/027_warranty_coverages.sql:50)
- sale_warranty_coverages → sales (database/027_warranty_coverages.sql:49)
- sale_warranty_coverages → serial_units (database/027_warranty_coverages.sql:51)
- sale_warranty_coverages → unit_warranties (database/028_warranty_review_suspensions.sql:8)
- sale_warranty_coverages → warranty_policies (database/027_warranty_coverages.sql:52)
- warranty_coverage_events → sale_warranty_coverages (database/027_warranty_coverages.sql:69)
- warranty_suspensions → sale_warranty_coverages (database/028_warranty_review_suspensions.sql:25)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/027_warranty_coverages.sql | 24 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/027_warranty_coverages.sql | 24 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/027_warranty_coverages.sql | 25 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/027_warranty_coverages.sql | 26 | condicional/candidato |
| CREATE | COLUMN | sale_item_id | BIGINT UNSIGNED; NOT NULL | database/027_warranty_coverages.sql | 27 | condicional/candidato |
| CREATE | COLUMN | unit_id | BIGINT UNSIGNED; NULL | database/027_warranty_coverages.sql | 28 | condicional/candidato |
| CREATE | COLUMN | unit_key | BIGINT UNSIGNED; NOT NULL; DEFAULT declarado | database/027_warranty_coverages.sql | 29 | condicional/candidato |
| CREATE | COLUMN | client_id | BIGINT UNSIGNED; NULL | database/027_warranty_coverages.sql | 30 | condicional/candidato |
| CREATE | COLUMN | kind | ENUM(valores omitidos); NOT NULL | database/027_warranty_coverages.sql | 31 | condicional/candidato |
| CREATE | COLUMN | policy_id | BIGINT UNSIGNED; NULL | database/027_warranty_coverages.sql | 32 | condicional/candidato |
| CREATE | COLUMN | offered | TINYINT UNSIGNED; NULL | database/027_warranty_coverages.sql | 33 | condicional/candidato |
| CREATE | COLUMN | duration_value | SMALLINT UNSIGNED; NULL | database/027_warranty_coverages.sql | 34 | condicional/candidato |
| CREATE | COLUMN | duration_unit | ENUM(valores omitidos); NULL | database/027_warranty_coverages.sql | 35 | condicional/candidato |
| CREATE | COLUMN | start_event | ENUM(valores omitidos); NOT NULL | database/027_warranty_coverages.sql | 36 | condicional/candidato |
| CREATE | COLUMN | starts_on | DATE; NULL | database/027_warranty_coverages.sql | 37 | condicional/candidato |
| CREATE | COLUMN | ends_on | DATE; NULL | database/027_warranty_coverages.sql | 38 | condicional/candidato |
| CREATE | COLUMN | terms | VARCHAR(1000); NOT NULL | database/027_warranty_coverages.sql | 39 | condicional/candidato |
| CREATE | COLUMN | manufacturer_name | VARCHAR(150); NULL | database/027_warranty_coverages.sql | 40 | condicional/candidato |
| CREATE | COLUMN | activation_status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/027_warranty_coverages.sql | 41 | condicional/candidato |
| CREATE | COLUMN | notified_on | DATE; NULL | database/027_warranty_coverages.sql | 42 | condicional/candidato |
| CREATE | COLUMN | confirmed_on | DATE; NULL | database/027_warranty_coverages.sql | 43 | condicional/candidato |
| CREATE | COLUMN | revision | INT UNSIGNED; NOT NULL; DEFAULT declarado | database/027_warranty_coverages.sql | 44 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/027_warranty_coverages.sql | 45 | condicional/candidato |
| CREATE | UNIQUE | uq_sale_warranty_line | (sale_item_id, unit_key, kind) | database/027_warranty_coverages.sql | 46 | condicional/candidato |
| CREATE | KEY | idx_sale_warranty_business | (business_id, kind, activation_status, id) | database/027_warranty_coverages.sql | 47 | condicional/candidato |
| CREATE | KEY | idx_sale_warranty_client | (business_id, client_id, id) | database/027_warranty_coverages.sql | 48 | condicional/candidato |
| CREATE | FOREIGN | fk_sale_warranty_sale | (sale_id) → sales(id) | database/027_warranty_coverages.sql | 49 | condicional/candidato |
| CREATE | FOREIGN | fk_sale_warranty_line | (sale_item_id) → sale_items(id) | database/027_warranty_coverages.sql | 50 | condicional/candidato |
| CREATE | FOREIGN | fk_sale_warranty_unit | (unit_id) → serial_units(id) | database/027_warranty_coverages.sql | 51 | condicional/candidato |
| CREATE | FOREIGN | fk_sale_warranty_policy | (policy_id) → warranty_policies(id) | database/027_warranty_coverages.sql | 52 | condicional/candidato |
| ADD | COLUMN | legal_review_until | DATE; NULL | database/028_warranty_review_suspensions.sql | 4 | condicional/candidato |
| ADD | COLUMN | legacy_warranty_id | BIGINT UNSIGNED; NULL | database/028_warranty_review_suspensions.sql | 5 | condicional/candidato |
| ADD | FOREIGN | fk_coverage_legacy_warranty | (legacy_warranty_id) → unit_warranties(id) | database/028_warranty_review_suspensions.sql | 7 | declarado |
