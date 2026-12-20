# dte_nc_reconciliations

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_nc_reconciliations | C | backend/private/dte_nc_reconciliation.php | 57 |
| dte_nc_reconciliations | R | backend/private/dte_commercial_mail.php | 24 |
| dte_nc_reconciliations | R | backend/private/dte_nc_reconciliation.php | 18 |
| dte_nc_reconciliations | R | backend/private/dte_nc_reconciliation.php | 33 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_nc_reconciliations → businesses (database/065_dte_nc_reconciliations.sql:17)
- dte_nc_reconciliations → dte_external_credit_notes (database/065_dte_nc_reconciliations.sql:19)
- dte_nc_reconciliations → dte_nc_attempts (database/065_dte_nc_reconciliations.sql:18)
- dte_nc_reconciliations → users (database/065_dte_nc_reconciliations.sql:20)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/065_dte_nc_reconciliations.sql | 6 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/065_dte_nc_reconciliations.sql | 6 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/065_dte_nc_reconciliations.sql | 7 | condicional/candidato |
| CREATE | COLUMN | attempt_id | BIGINT UNSIGNED; NOT NULL | database/065_dte_nc_reconciliations.sql | 8 | condicional/candidato |
| CREATE | COLUMN | external_id | BIGINT UNSIGNED; NOT NULL | database/065_dte_nc_reconciliations.sql | 9 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/065_dte_nc_reconciliations.sql | 10 | condicional/candidato |
| CREATE | COLUMN | xml_sha256 | CHAR(64); NOT NULL | database/065_dte_nc_reconciliations.sql | 11 | condicional/candidato |
| CREATE | COLUMN | xml_bytes | MEDIUMBLOB; NOT NULL | database/065_dte_nc_reconciliations.sql | 12 | condicional/candidato |
| CREATE | COLUMN | byte_size | INT UNSIGNED; NOT NULL | database/065_dte_nc_reconciliations.sql | 13 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/065_dte_nc_reconciliations.sql | 14 | condicional/candidato |
| CREATE | UNIQUE | uq_nc_reconcile_attempt | (business_id, attempt_id) | database/065_dte_nc_reconciliations.sql | 15 | condicional/candidato |
| CREATE | UNIQUE | uq_nc_reconcile_document | (business_id, external_id) | database/065_dte_nc_reconciliations.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/065_dte_nc_reconciliations.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (attempt_id) → dte_nc_attempts(id) | database/065_dte_nc_reconciliations.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (external_id) → dte_external_credit_notes(id) | database/065_dte_nc_reconciliations.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/065_dte_nc_reconciliations.sql | 20 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/065_dte_nc_reconciliations.sql | 21 | condicional/candidato |
