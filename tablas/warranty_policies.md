# warranty_policies

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| warranty_policies | C | backend/private/warranties.php | 137 |
| warranty_policies | R | backend/private/pilot_setup.php | 43 |
| warranty_policies | R | backend/private/warranties.php | 19 |
| warranty_policies | R | backend/private/warranties.php | 124 |
| warranty_policies | R | backend/private/warranties.php | 135 |
| warranty_policies | R | backend/private/warranties.php | 180 |

## Rutas candidatas

- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /warranties/policies](../procesos/warranties-get-warranties-policies-122.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-290.md)
- [POST /warranties/policies](../procesos/warranties-post-warranties-policies-126.md)

## Relaciones históricas de migraciones

- advance_warranty_terms → warranty_policies (database/102_advance_dispatch_warranties.sql:25)
- sale_warranty_coverages → warranty_policies (database/027_warranty_coverages.sql:52)
- warranty_policies → products (database/027_warranty_coverages.sql:20)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/027_warranty_coverages.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/027_warranty_coverages.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/027_warranty_coverages.sql | 4 | condicional/candidato |
| CREATE | COLUMN | product_id | BIGINT UNSIGNED; NULL | database/027_warranty_coverages.sql | 5 | condicional/candidato |
| CREATE | COLUMN | kind | ENUM(valores omitidos); NOT NULL | database/027_warranty_coverages.sql | 6 | condicional/candidato |
| CREATE | COLUMN | offered | TINYINT UNSIGNED; NOT NULL; DEFAULT declarado | database/027_warranty_coverages.sql | 7 | condicional/candidato |
| CREATE | COLUMN | duration_value | SMALLINT UNSIGNED; NULL | database/027_warranty_coverages.sql | 8 | condicional/candidato |
| CREATE | COLUMN | duration_unit | ENUM(valores omitidos); NULL | database/027_warranty_coverages.sql | 9 | condicional/candidato |
| CREATE | COLUMN | start_event | ENUM(valores omitidos); NOT NULL | database/027_warranty_coverages.sql | 10 | condicional/candidato |
| CREATE | COLUMN | requires_notification | TINYINT UNSIGNED; NOT NULL; DEFAULT declarado | database/027_warranty_coverages.sql | 11 | condicional/candidato |
| CREATE | COLUMN | terms | VARCHAR(1000); NOT NULL | database/027_warranty_coverages.sql | 12 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/027_warranty_coverages.sql | 13 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/027_warranty_coverages.sql | 14 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/027_warranty_coverages.sql | 15 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/027_warranty_coverages.sql | 16 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/027_warranty_coverages.sql | 17 | condicional/candidato |
| CREATE | UNIQUE | uq_warranty_policy_request | (business_id, request_id) | database/027_warranty_coverages.sql | 18 | condicional/candidato |
| CREATE | KEY | idx_warranty_policy_scope | (business_id, kind, product_id, id) | database/027_warranty_coverages.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | fk_warranty_policy_product | (product_id) → products(id) | database/027_warranty_coverages.sql | 20 | condicional/candidato |
