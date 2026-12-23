# dte_tax_reviews

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_tax_reviews | C | backend/private/dte_tax.php | 150 |
| dte_tax_reviews | R | backend/private/dte_attempt_history.php | 55 |
| dte_tax_reviews | R | backend/private/dte_commercial_emission.php | 85 |
| dte_tax_reviews | R | backend/private/dte_commercial_reconciliation.php | 93 |
| dte_tax_reviews | R | backend/private/dte_guide_emission.php | 81 |
| dte_tax_reviews | R | backend/private/dte_guide_reconciliation.php | 65 |
| dte_tax_reviews | R | backend/private/dte_originals.php | 103 |
| dte_tax_reviews | R | backend/private/dte_originals.php | 143 |
| dte_tax_reviews | R | backend/private/dte_provider_preview.php | 128 |
| dte_tax_reviews | R | backend/private/dte_tax.php | 102 |
| dte_tax_reviews | R | backend/private/dte_tax.php | 136 |
| dte_tax_reviews | R | backend/private/dte_tax.php | 148 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_commercial_attempts → dte_tax_reviews (database/061_dte_commercial_attempts.sql:35)
- dte_guide_attempts → dte_tax_reviews (database/069_dte_guide_attempts.sql:32)
- dte_original_documents → dte_tax_reviews (database/052_dte_original_documents.sql:36)
- dte_tax_reviews → businesses (database/037_dte_tax_reviews.sql:40)
- dte_tax_reviews → dte_documents (database/037_dte_tax_reviews.sql:38)
- dte_tax_reviews → users (database/037_dte_tax_reviews.sql:42)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/037_dte_tax_reviews.sql | 25 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/037_dte_tax_reviews.sql | 25 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/037_dte_tax_reviews.sql | 26 | condicional/candidato |
| CREATE | COLUMN | document_id | BIGINT UNSIGNED; NOT NULL | database/037_dte_tax_reviews.sql | 27 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/037_dte_tax_reviews.sql | 28 | condicional/candidato |
| CREATE | COLUMN | result_status | ENUM(valores omitidos); NOT NULL | database/037_dte_tax_reviews.sql | 29 | condicional/candidato |
| CREATE | COLUMN | result_json | MEDIUMTEXT; NOT NULL | database/037_dte_tax_reviews.sql | 30 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/037_dte_tax_reviews.sql | 31 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/037_dte_tax_reviews.sql | 32 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/037_dte_tax_reviews.sql | 33 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/037_dte_tax_reviews.sql | 34 | condicional/candidato |
| CREATE | UNIQUE | uq_dte_tax_request | (business_id, request_id) | database/037_dte_tax_reviews.sql | 35 | condicional/candidato |
| CREATE | KEY | idx_dte_tax_review | (business_id, document_id, id) | database/037_dte_tax_reviews.sql | 36 | condicional/candidato |
| CREATE | FOREIGN | fk_dte_tax_review_document | (document_id) → dte_documents(id) | database/037_dte_tax_reviews.sql | 37 | condicional/candidato |
| CREATE | FOREIGN | fk_dte_tax_review_business | (business_id) → businesses(id) | database/037_dte_tax_reviews.sql | 39 | condicional/candidato |
| CREATE | FOREIGN | fk_dte_tax_review_actor | (actor_id) → users(id) | database/037_dte_tax_reviews.sql | 41 | condicional/candidato |
