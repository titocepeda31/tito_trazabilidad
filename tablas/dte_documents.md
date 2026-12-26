# dte_documents

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_documents | C | backend/private/dte.php | 201 |
| dte_documents | R | backend/private/credit_sale_documents.php | 17 |
| dte_documents | R | backend/private/dte.php | 182 |
| dte_documents | R | backend/private/dte.php | 186 |
| dte_documents | R | backend/private/dte.php | 195 |
| dte_documents | R | backend/private/dte.php | 198 |
| dte_documents | R | backend/private/dte.php | 208 |
| dte_documents | R | backend/private/dte_attempt_history.php | 57 |
| dte_documents | R | backend/private/dte_card_policy.php | 92 |
| dte_documents | R | backend/private/dte_commercial_emission.php | 76 |
| dte_documents | R | backend/private/dte_commercial_emission.php | 87 |
| dte_documents | R | backend/private/dte_commercial_reconciliation.php | 92 |
| dte_documents | R | backend/private/dte_guide_emission.php | 78 |
| dte_documents | R | backend/private/dte_guide_reconciliation.php | 65 |
| dte_documents | R | backend/private/dte_originals.php | 105 |
| dte_documents | R | backend/private/dte_originals.php | 139 |
| dte_documents | R | backend/private/dte_provider_preview.php | 132 |
| dte_documents | R | backend/private/dte_registry.php | 102 |
| dte_documents | R | backend/private/dte_sale_issue.php | 20 |
| dte_documents | R | backend/private/dte_sale_issue.php | 34 |
| dte_documents | R | backend/private/dte_tax.php | 86 |
| dte_documents | R | backend/private/dte_tax.php | 135 |
| dte_documents | U | backend/private/dte.php | 211 |

## Rutas candidatas

- [GET /dte/documents](../procesos/dte-get-dte-documents-179.md)
- [GET /dte/sales-review](../procesos/dte_registry-get-dte-sales-review-133.md)
- [GET /reports/financial-movements](../procesos/credit_operations-get-reports-financial-movements-257.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-208.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)

## Relaciones históricas de migraciones

- dte_commercial_attempts → dte_documents (database/061_dte_commercial_attempts.sql:34)
- dte_documents → businesses (database/036_dte_drafts.sql:43)
- dte_documents → dte_config_versions (database/036_dte_drafts.sql:47)
- dte_documents → sales (database/036_dte_drafts.sql:45)
- dte_documents → users (database/036_dte_drafts.sql:49)
- dte_original_documents → dte_documents (database/052_dte_original_documents.sql:35)
- dte_tax_reviews → dte_documents (database/037_dte_tax_reviews.sql:38)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/036_dte_drafts.sql | 23 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/036_dte_drafts.sql | 23 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/036_dte_drafts.sql | 24 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/036_dte_drafts.sql | 25 | condicional/candidato |
| CREATE | COLUMN | active_sale_id | BIGINT UNSIGNED; NULL | database/036_dte_drafts.sql | 26 | condicional/candidato |
| CREATE | COLUMN | config_id | BIGINT UNSIGNED; NOT NULL | database/036_dte_drafts.sql | 27 | condicional/candidato |
| CREATE | COLUMN | document_type | SMALLINT UNSIGNED; NOT NULL | database/036_dte_drafts.sql | 28 | condicional/candidato |
| CREATE | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/036_dte_drafts.sql | 29 | condicional/candidato |
| CREATE | COLUMN | snapshot_json | MEDIUMTEXT; NOT NULL | database/036_dte_drafts.sql | 30 | condicional/candidato |
| CREATE | COLUMN | commercial_total_clp | BIGINT UNSIGNED; NOT NULL | database/036_dte_drafts.sql | 31 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/036_dte_drafts.sql | 32 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/036_dte_drafts.sql | 33 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/036_dte_drafts.sql | 34 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/036_dte_drafts.sql | 35 | condicional/candidato |
| CREATE | COLUMN | discarded_by | BIGINT UNSIGNED; NULL | database/036_dte_drafts.sql | 36 | condicional/candidato |
| CREATE | COLUMN | discarded_at | DATETIME; NULL | database/036_dte_drafts.sql | 37 | condicional/candidato |
| CREATE | COLUMN | discard_reason | VARCHAR(500); NULL | database/036_dte_drafts.sql | 38 | condicional/candidato |
| CREATE | UNIQUE | uq_dte_active_sale | (business_id, active_sale_id) | database/036_dte_drafts.sql | 39 | condicional/candidato |
| CREATE | UNIQUE | uq_dte_draft_request | (business_id, request_id) | database/036_dte_drafts.sql | 40 | condicional/candidato |
| CREATE | KEY | idx_dte_documents_history | (business_id, id) | database/036_dte_drafts.sql | 41 | condicional/candidato |
| CREATE | FOREIGN | fk_dte_doc_business | (business_id) → businesses(id) | database/036_dte_drafts.sql | 42 | condicional/candidato |
| CREATE | FOREIGN | fk_dte_doc_sale | (sale_id) → sales(id) | database/036_dte_drafts.sql | 44 | condicional/candidato |
| CREATE | FOREIGN | fk_dte_doc_config | (config_id) → dte_config_versions(id) | database/036_dte_drafts.sql | 46 | condicional/candidato |
| CREATE | FOREIGN | fk_dte_doc_actor | (actor_id) → users(id) | database/036_dte_drafts.sql | 48 | condicional/candidato |
