# dte_guide_reconciliations

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_guide_reconciliations | C | backend/private/dte_guide_reconciliation.php | 70 |
| dte_guide_reconciliations | R | backend/private/dte_commercial_mail.php | 32 |
| dte_guide_reconciliations | R | backend/private/dte_guide_emission.php | 14 |
| dte_guide_reconciliations | R | backend/private/dte_guide_reconciliation.php | 41 |
| dte_guide_reconciliations | R | backend/private/dte_guide_reconciliation.php | 56 |
| dte_guide_reconciliations | R | backend/private/dte_guide_reconciliation.php | 90 |
| dte_guide_reconciliations | R | backend/private/dte_guide_reconciliation.php | 97 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_guide_reconciliations → businesses (database/070_dte_guide_recovery.sql:12)
- dte_guide_reconciliations → dte_guide_attempts (database/070_dte_guide_recovery.sql:13)
- dte_guide_reconciliations → users (database/070_dte_guide_recovery.sql:14)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/070_dte_guide_recovery.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/070_dte_guide_recovery.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/070_dte_guide_recovery.sql | 4 | condicional/candidato |
| CREATE | COLUMN | attempt_id | BIGINT UNSIGNED; NOT NULL | database/070_dte_guide_recovery.sql | 5 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/070_dte_guide_recovery.sql | 6 | condicional/candidato |
| CREATE | COLUMN | xml_sha256 | CHAR(64); NOT NULL | database/070_dte_guide_recovery.sql | 7 | condicional/candidato |
| CREATE | COLUMN | xml_bytes | MEDIUMBLOB; NOT NULL | database/070_dte_guide_recovery.sql | 8 | condicional/candidato |
| CREATE | COLUMN | byte_size | INT UNSIGNED; NOT NULL | database/070_dte_guide_recovery.sql | 9 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/070_dte_guide_recovery.sql | 10 | condicional/candidato |
| CREATE | UNIQUE | uq_guide_reconcile_attempt | (business_id, attempt_id) | database/070_dte_guide_recovery.sql | 11 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/070_dte_guide_recovery.sql | 12 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (attempt_id) → dte_guide_attempts(id) | database/070_dte_guide_recovery.sql | 13 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/070_dte_guide_recovery.sql | 14 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/070_dte_guide_recovery.sql | 15 | condicional/candidato |
