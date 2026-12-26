# dte_original_documents

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_original_documents | C | backend/private/dte_commercial_reconciliation.php | 107 |
| dte_original_documents | C | backend/private/dte_originals.php | 150 |
| dte_original_documents | R | backend/private/client_commercial_summary.php | 49 |
| dte_original_documents | R | backend/private/credit_sale_documents.php | 15 |
| dte_original_documents | R | backend/private/dashboard_operations.php | 40 |
| dte_original_documents | R | backend/private/dte_card_policy.php | 91 |
| dte_original_documents | R | backend/private/dte_commercial_emission.php | 34 |
| dte_original_documents | R | backend/private/dte_commercial_mail.php | 24 |
| dte_original_documents | R | backend/private/dte_commercial_mail.php | 28 |
| dte_original_documents | R | backend/private/dte_commercial_reconciliation.php | 91 |
| dte_original_documents | R | backend/private/dte_commercial_recovery.php | 82 |
| dte_original_documents | R | backend/private/dte_credit_notes.php | 12 |
| dte_original_documents | R | backend/private/dte_original_verifications.php | 38 |
| dte_original_documents | R | backend/private/dte_original_verifications.php | 52 |
| dte_original_documents | R | backend/private/dte_originals.php | 13 |
| dte_original_documents | R | backend/private/dte_originals.php | 115 |
| dte_original_documents | R | backend/private/dte_originals.php | 121 |
| dte_original_documents | R | backend/private/dte_originals.php | 138 |
| dte_original_documents | R | backend/private/dte_registry.php | 106 |
| dte_original_documents | R | backend/private/dte_review_folio_checks.php | 33 |
| dte_original_documents | R | backend/private/sales_history.php | 31 |

## Rutas candidatas

- [GET /dte/originals](../procesos/dte_originals-get-dte-originals-110.md)
- [GET /dte/sales-review](../procesos/dte_registry-get-dte-sales-review-133.md)
- [GET /reports/financial-movements](../procesos/credit_operations-get-reports-financial-movements-257.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-208.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)

## Relaciones históricas de migraciones

- dte_commercial_reconciliations → dte_original_documents (database/062_dte_commercial_reconciliations.sql:19)
- dte_credit_note_discards → dte_original_documents (database/056_dte_credit_note_discards.sql:28)
- dte_credit_note_drafts → dte_original_documents (database/053_dte_credit_note_drafts.sql:20)
- dte_debit_note_drafts → dte_original_documents (database/057_dte_debit_note_drafts.sql:19)
- dte_external_credit_notes → dte_original_documents (database/055_dte_external_credit_notes.sql:28)
- dte_nc_attempts → dte_original_documents (database/064_dte_nc_attempts.sql:28)
- dte_nd_attempts → dte_original_documents (database/067_dte_nd_attempts.sql:28)
- dte_original_documents → businesses (database/052_dte_original_documents.sql:33)
- dte_original_documents → dte_documents (database/052_dte_original_documents.sql:35)
- dte_original_documents → dte_tax_reviews (database/052_dte_original_documents.sql:36)
- dte_original_documents → sales (database/052_dte_original_documents.sql:34)
- dte_original_documents → users (database/052_dte_original_documents.sql:37)
- dte_original_verifications → dte_original_documents (database/054_dte_original_verifications.sql:21)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/052_dte_original_documents.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/052_dte_original_documents.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/052_dte_original_documents.sql | 5 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/052_dte_original_documents.sql | 6 | condicional/candidato |
| CREATE | COLUMN | draft_id | BIGINT UNSIGNED; NOT NULL | database/052_dte_original_documents.sql | 7 | condicional/candidato |
| CREATE | COLUMN | review_id | BIGINT UNSIGNED; NOT NULL | database/052_dte_original_documents.sql | 8 | condicional/candidato |
| CREATE | COLUMN | environment | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/052_dte_original_documents.sql | 9 | condicional/candidato |
| CREATE | COLUMN | source | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/052_dte_original_documents.sql | 10 | condicional/candidato |
| CREATE | COLUMN | verification_status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/052_dte_original_documents.sql | 11 | condicional/candidato |
| CREATE | COLUMN | issuer_rut | VARCHAR(16); NOT NULL | database/052_dte_original_documents.sql | 12 | condicional/candidato |
| CREATE | COLUMN | recipient_rut | VARCHAR(16); NOT NULL | database/052_dte_original_documents.sql | 13 | condicional/candidato |
| CREATE | COLUMN | document_type | SMALLINT UNSIGNED; NOT NULL | database/052_dte_original_documents.sql | 14 | condicional/candidato |
| CREATE | COLUMN | folio | BIGINT UNSIGNED; NOT NULL | database/052_dte_original_documents.sql | 15 | condicional/candidato |
| CREATE | COLUMN | issue_on | DATE; NOT NULL | database/052_dte_original_documents.sql | 16 | condicional/candidato |
| CREATE | COLUMN | net_clp | BIGINT UNSIGNED; NOT NULL | database/052_dte_original_documents.sql | 17 | condicional/candidato |
| CREATE | COLUMN | exempt_clp | BIGINT UNSIGNED; NOT NULL | database/052_dte_original_documents.sql | 18 | condicional/candidato |
| CREATE | COLUMN | vat_clp | BIGINT UNSIGNED; NOT NULL | database/052_dte_original_documents.sql | 19 | condicional/candidato |
| CREATE | COLUMN | total_clp | BIGINT UNSIGNED; NOT NULL | database/052_dte_original_documents.sql | 20 | condicional/candidato |
| CREATE | COLUMN | original_json | MEDIUMTEXT; NOT NULL | database/052_dte_original_documents.sql | 21 | condicional/candidato |
| CREATE | COLUMN | original_sha256 | CHAR(64); NOT NULL | database/052_dte_original_documents.sql | 22 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/052_dte_original_documents.sql | 23 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/052_dte_original_documents.sql | 24 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/052_dte_original_documents.sql | 25 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/052_dte_original_documents.sql | 26 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/052_dte_original_documents.sql | 27 | condicional/candidato |
| CREATE | UNIQUE | uq_dte_original_sale | (business_id, sale_id) | database/052_dte_original_documents.sql | 28 | condicional/candidato |
| CREATE | UNIQUE | uq_dte_original_draft | (business_id, draft_id) | database/052_dte_original_documents.sql | 29 | condicional/candidato |
| CREATE | UNIQUE | uq_dte_original_fiscal | (environment, issuer_rut, document_type, folio) | database/052_dte_original_documents.sql | 30 | condicional/candidato |
| CREATE | UNIQUE | uq_dte_original_request | (business_id, request_id) | database/052_dte_original_documents.sql | 31 | condicional/candidato |
| CREATE | KEY | idx_dte_original_history | (business_id, id) | database/052_dte_original_documents.sql | 32 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/052_dte_original_documents.sql | 33 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_id) → sales(id) | database/052_dte_original_documents.sql | 34 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (draft_id) → dte_documents(id) | database/052_dte_original_documents.sql | 35 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (review_id) → dte_tax_reviews(id) | database/052_dte_original_documents.sql | 36 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/052_dte_original_documents.sql | 37 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/052_dte_original_documents.sql | 38 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/052_dte_original_documents.sql | 39 | condicional/candidato |
| MODIFY | COLUMN | source | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/062_dte_commercial_reconciliations.sql | 4 | declarado |
