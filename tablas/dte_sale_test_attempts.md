# dte_sale_test_attempts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_sale_test_attempts | C | backend/private/dte_sale_test.php | 175 |
| dte_sale_test_attempts | R | backend/private/advance_commercial_execution.php | 74 |
| dte_sale_test_attempts | R | backend/private/advance_dispatches.php | 98 |
| dte_sale_test_attempts | R | backend/private/advance_dispatches.php | 278 |
| dte_sale_test_attempts | R | backend/private/advance_dispatches.php | 307 |
| dte_sale_test_attempts | R | backend/private/advance_refund_qa.php | 6 |
| dte_sale_test_attempts | R | backend/private/advance_refund_qa.php | 11 |
| dte_sale_test_attempts | R | backend/private/catalog_maintenance.php | 67 |
| dte_sale_test_attempts | R | backend/private/credit_sale_documents.php | 16 |
| dte_sale_test_attempts | R | backend/private/dte_sale_test.php | 26 |
| dte_sale_test_attempts | R | backend/private/dte_sale_test.php | 29 |
| dte_sale_test_attempts | R | backend/private/dte_sale_test.php | 34 |
| dte_sale_test_attempts | R | backend/private/dte_sale_test.php | 45 |
| dte_sale_test_attempts | R | backend/private/dte_sale_test.php | 119 |
| dte_sale_test_attempts | R | backend/private/dte_sale_test.php | 128 |
| dte_sale_test_attempts | R | backend/private/dte_sale_test.php | 194 |
| dte_sale_test_attempts | R | backend/private/inventory_reports.php | 78 |
| dte_sale_test_attempts | R | backend/private/sales_history.php | 30 |
| dte_sale_test_attempts | U | backend/private/dte_sale_test.php | 179 |
| dte_sale_test_attempts | U | backend/private/dte_sale_test.php | 241 |

## Rutas candidatas

- [GET /dte/sale-test](../procesos/dte_sale_test-get-dte-sale-test-186.md)
- [GET /reports/financial-movements](../procesos/credit_operations-get-reports-financial-movements-257.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-208.md)
- [POST /dte/lab/emit](../procesos/dte_lab-post-dte-lab-emit-126.md)
- [POST /dte/sandbox/attempts](../procesos/dte_sandbox-post-dte-sandbox-attempts-80.md)

## Relaciones históricas de migraciones

- advance_dispatches → dte_sale_test_attempts (database/101_advance_dispatches.sql:35)
- dte_sale_test_attempts → businesses (database/080_dte_sale_test.sql:36)
- dte_sale_test_attempts → dte_sale_test_attempts (database/080_dte_sale_test.sql:39)
- dte_sale_test_attempts → sales (database/080_dte_sale_test.sql:38)
- dte_sale_test_attempts → users (database/080_dte_sale_test.sql:37)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/080_dte_sale_test.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/080_dte_sale_test.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/080_dte_sale_test.sql | 5 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/080_dte_sale_test.sql | 6 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/080_dte_sale_test.sql | 7 | condicional/candidato |
| CREATE | COLUMN | source_key | VARCHAR(48); NOT NULL | database/080_dte_sale_test.sql | 8 | condicional/candidato |
| CREATE | COLUMN | reference_id | BIGINT UNSIGNED; NULL | database/080_dte_sale_test.sql | 9 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/080_dte_sale_test.sql | 10 | condicional/candidato |
| CREATE | COLUMN | idempotency_key | CHAR(36); NOT NULL | database/080_dte_sale_test.sql | 11 | condicional/candidato |
| CREATE | COLUMN | payload_sha256 | CHAR(64); NOT NULL | database/080_dte_sale_test.sql | 12 | condicional/candidato |
| CREATE | COLUMN | payload_json | MEDIUMTEXT; NOT NULL | database/080_dte_sale_test.sql | 13 | condicional/candidato |
| CREATE | COLUMN | snapshot_json | MEDIUMTEXT; NOT NULL | database/080_dte_sale_test.sql | 14 | condicional/candidato |
| CREATE | COLUMN | snapshot_sha256 | CHAR(64); NOT NULL | database/080_dte_sale_test.sql | 15 | condicional/candidato |
| CREATE | COLUMN | sandbox_rut | VARCHAR(16); NOT NULL | database/080_dte_sale_test.sql | 16 | condicional/candidato |
| CREATE | COLUMN | document_type | SMALLINT UNSIGNED; NOT NULL | database/080_dte_sale_test.sql | 17 | condicional/candidato |
| CREATE | COLUMN | issue_on | DATE; NOT NULL | database/080_dte_sale_test.sql | 18 | condicional/candidato |
| CREATE | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/080_dte_sale_test.sql | 19 | condicional/candidato |
| CREATE | COLUMN | http_status | SMALLINT UNSIGNED; NULL | database/080_dte_sale_test.sql | 20 | condicional/candidato |
| CREATE | COLUMN | provider_token | VARCHAR(250); NULL | database/080_dte_sale_test.sql | 21 | condicional/candidato |
| CREATE | COLUMN | folio | BIGINT UNSIGNED; NULL | database/080_dte_sale_test.sql | 22 | condicional/candidato |
| CREATE | COLUMN | provider_code | VARCHAR(30); NULL | database/080_dte_sale_test.sql | 23 | condicional/candidato |
| CREATE | COLUMN | xml_bytes | MEDIUMBLOB; NULL | database/080_dte_sale_test.sql | 24 | condicional/candidato |
| CREATE | COLUMN | xml_sha256 | CHAR(64); NULL | database/080_dte_sale_test.sql | 25 | condicional/candidato |
| CREATE | COLUMN | pdf_bytes | MEDIUMBLOB; NULL | database/080_dte_sale_test.sql | 26 | condicional/candidato |
| CREATE | COLUMN | pdf_sha256 | CHAR(64); NULL | database/080_dte_sale_test.sql | 27 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/080_dte_sale_test.sql | 28 | condicional/candidato |
| CREATE | COLUMN | finished_at | DATETIME; NULL | database/080_dte_sale_test.sql | 29 | condicional/candidato |
| CREATE | UNIQUE | uq_sale_test_source | (business_id, source_key) | database/080_dte_sale_test.sql | 30 | condicional/candidato |
| CREATE | UNIQUE | uq_sale_test_request | (business_id, request_id) | database/080_dte_sale_test.sql | 31 | condicional/candidato |
| CREATE | UNIQUE | uq_sale_test_idem | (idempotency_key) | database/080_dte_sale_test.sql | 32 | condicional/candidato |
| CREATE | UNIQUE | uq_sale_test_folio | (sandbox_rut, document_type, folio) | database/080_dte_sale_test.sql | 33 | condicional/candidato |
| CREATE | KEY | idx_sale_test_sale | (business_id, sale_id, id) | database/080_dte_sale_test.sql | 34 | condicional/candidato |
| CREATE | KEY | idx_sale_test_ref | (business_id, reference_id, id) | database/080_dte_sale_test.sql | 35 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/080_dte_sale_test.sql | 36 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/080_dte_sale_test.sql | 37 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_id) → sales(id) | database/080_dte_sale_test.sql | 38 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (reference_id) → dte_sale_test_attempts(id) | database/080_dte_sale_test.sql | 39 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/080_dte_sale_test.sql | 40 | condicional/candidato |
