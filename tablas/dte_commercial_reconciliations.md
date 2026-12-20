# dte_commercial_reconciliations

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_commercial_reconciliations | C | backend/private/dte_commercial_reconciliation.php | 109 |
| dte_commercial_reconciliations | R | backend/private/dte_commercial_emission.php | 36 |
| dte_commercial_reconciliations | R | backend/private/dte_commercial_mail.php | 20 |
| dte_commercial_reconciliations | R | backend/private/dte_commercial_reconciliation.php | 72 |
| dte_commercial_reconciliations | R | backend/private/dte_commercial_reconciliation.php | 85 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_commercial_reconciliations → businesses (database/062_dte_commercial_reconciliations.sql:17)
- dte_commercial_reconciliations → dte_commercial_attempts (database/062_dte_commercial_reconciliations.sql:18)
- dte_commercial_reconciliations → dte_original_documents (database/062_dte_commercial_reconciliations.sql:19)
- dte_commercial_reconciliations → users (database/062_dte_commercial_reconciliations.sql:20)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/062_dte_commercial_reconciliations.sql | 6 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/062_dte_commercial_reconciliations.sql | 6 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/062_dte_commercial_reconciliations.sql | 7 | condicional/candidato |
| CREATE | COLUMN | attempt_id | BIGINT UNSIGNED; NOT NULL | database/062_dte_commercial_reconciliations.sql | 8 | condicional/candidato |
| CREATE | COLUMN | original_id | BIGINT UNSIGNED; NOT NULL | database/062_dte_commercial_reconciliations.sql | 9 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/062_dte_commercial_reconciliations.sql | 10 | condicional/candidato |
| CREATE | COLUMN | xml_sha256 | CHAR(64); NOT NULL | database/062_dte_commercial_reconciliations.sql | 11 | condicional/candidato |
| CREATE | COLUMN | xml_bytes | MEDIUMBLOB; NOT NULL | database/062_dte_commercial_reconciliations.sql | 12 | condicional/candidato |
| CREATE | COLUMN | byte_size | INT UNSIGNED; NOT NULL | database/062_dte_commercial_reconciliations.sql | 13 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/062_dte_commercial_reconciliations.sql | 14 | condicional/candidato |
| CREATE | UNIQUE | uq_reconciled_attempt | (business_id, attempt_id) | database/062_dte_commercial_reconciliations.sql | 15 | condicional/candidato |
| CREATE | UNIQUE | uq_reconciled_original | (business_id, original_id) | database/062_dte_commercial_reconciliations.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/062_dte_commercial_reconciliations.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (attempt_id) → dte_commercial_attempts(id) | database/062_dte_commercial_reconciliations.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (original_id) → dte_original_documents(id) | database/062_dte_commercial_reconciliations.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/062_dte_commercial_reconciliations.sql | 20 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/062_dte_commercial_reconciliations.sql | 21 | condicional/candidato |
