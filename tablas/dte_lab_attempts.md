# dte_lab_attempts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_lab_attempts | C | backend/private/dte_lab.php | 141 |
| dte_lab_attempts | R | backend/private/dte_lab.php | 16 |
| dte_lab_attempts | R | backend/private/dte_lab.php | 101 |
| dte_lab_attempts | R | backend/private/dte_lab.php | 131 |
| dte_lab_attempts | R | backend/private/dte_lab.php | 137 |
| dte_lab_attempts | R | backend/private/dte_lab.php | 178 |
| dte_lab_attempts | R | backend/private/dte_lookup.php | 67 |
| dte_lab_attempts | U | backend/private/dte_lab.php | 145 |
| dte_lab_attempts | U | backend/private/dte_lab.php | 160 |
| dte_lab_attempts | U | backend/private/dte_lab.php | 180 |

## Rutas candidatas

- [GET /dte/lab](../procesos/dte_lab-get-dte-lab-116.md)
- [GET /dte/sandbox/lookup](../procesos/dte_lookup-get-dte-sandbox-lookup-63.md)
- [POST /dte/lab/emit](../procesos/dte_lab-post-dte-lab-emit-126.md)
- [POST /dte/lab/preview](../procesos/dte_lab-post-dte-lab-preview-120.md)

## Relaciones históricas de migraciones

- dte_lab_attempts → businesses (database/072_dte_lab.sql:31)
- dte_lab_attempts → dte_lab_attempts (database/072_dte_lab.sql:33)
- dte_lab_attempts → users (database/072_dte_lab.sql:32)
- dte_lab_queries → dte_lab_attempts (database/072_dte_lab.sql:46)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/072_dte_lab.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/072_dte_lab.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/072_dte_lab.sql | 4 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/072_dte_lab.sql | 5 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/072_dte_lab.sql | 6 | condicional/candidato |
| CREATE | COLUMN | case_id | CHAR(36); NOT NULL | database/072_dte_lab.sql | 7 | condicional/candidato |
| CREATE | COLUMN | idempotency_key | CHAR(36); NOT NULL | database/072_dte_lab.sql | 8 | condicional/candidato |
| CREATE | COLUMN | payload_sha256 | CHAR(64); NOT NULL | database/072_dte_lab.sql | 9 | condicional/candidato |
| CREATE | COLUMN | payload_json | MEDIUMTEXT; NOT NULL | database/072_dte_lab.sql | 10 | condicional/candidato |
| CREATE | COLUMN | sandbox_rut | VARCHAR(16); NOT NULL | database/072_dte_lab.sql | 11 | condicional/candidato |
| CREATE | COLUMN | document_type | SMALLINT UNSIGNED; NOT NULL | database/072_dte_lab.sql | 12 | condicional/candidato |
| CREATE | COLUMN | reference_id | BIGINT UNSIGNED; NULL | database/072_dte_lab.sql | 13 | condicional/candidato |
| CREATE | COLUMN | issue_on | DATE; NOT NULL | database/072_dte_lab.sql | 14 | condicional/candidato |
| CREATE | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/072_dte_lab.sql | 15 | condicional/candidato |
| CREATE | COLUMN | http_status | SMALLINT UNSIGNED; NULL | database/072_dte_lab.sql | 16 | condicional/candidato |
| CREATE | COLUMN | provider_token | VARCHAR(250); NULL | database/072_dte_lab.sql | 17 | condicional/candidato |
| CREATE | COLUMN | folio | BIGINT UNSIGNED; NULL | database/072_dte_lab.sql | 18 | condicional/candidato |
| CREATE | COLUMN | provider_code | VARCHAR(30); NULL | database/072_dte_lab.sql | 19 | condicional/candidato |
| CREATE | COLUMN | xml_bytes | MEDIUMBLOB; NULL | database/072_dte_lab.sql | 20 | condicional/candidato |
| CREATE | COLUMN | xml_sha256 | CHAR(64); NULL | database/072_dte_lab.sql | 21 | condicional/candidato |
| CREATE | COLUMN | pdf_bytes | MEDIUMBLOB; NULL | database/072_dte_lab.sql | 22 | condicional/candidato |
| CREATE | COLUMN | pdf_sha256 | CHAR(64); NULL | database/072_dte_lab.sql | 23 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/072_dte_lab.sql | 24 | condicional/candidato |
| CREATE | COLUMN | finished_at | DATETIME; NULL | database/072_dte_lab.sql | 25 | condicional/candidato |
| CREATE | UNIQUE | uq_lab_request | (business_id, request_id) | database/072_dte_lab.sql | 26 | condicional/candidato |
| CREATE | UNIQUE | uq_lab_case | (business_id, case_id) | database/072_dte_lab.sql | 27 | condicional/candidato |
| CREATE | UNIQUE | uq_lab_idem | (idempotency_key) | database/072_dte_lab.sql | 28 | condicional/candidato |
| CREATE | UNIQUE | uq_lab_reference | (business_id, reference_id) | database/072_dte_lab.sql | 29 | condicional/candidato |
| CREATE | UNIQUE | uq_lab_folio | (sandbox_rut, document_type, folio) | database/072_dte_lab.sql | 30 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/072_dte_lab.sql | 31 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/072_dte_lab.sql | 32 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (reference_id) → dte_lab_attempts(id) | database/072_dte_lab.sql | 33 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/072_dte_lab.sql | 34 | condicional/candidato |
