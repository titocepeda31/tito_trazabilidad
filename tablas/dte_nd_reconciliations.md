# dte_nd_reconciliations

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_nd_reconciliations | C | backend/private/dte_nd_reconciliation.php | 49 |
| dte_nd_reconciliations | R | backend/private/dte_commercial_mail.php | 28 |
| dte_nd_reconciliations | R | backend/private/dte_nd_emission.php | 14 |
| dte_nd_reconciliations | R | backend/private/dte_nd_reconciliation.php | 18 |
| dte_nd_reconciliations | R | backend/private/dte_nd_reconciliation.php | 33 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_nd_reconciliations → businesses (database/068_dte_nd_recovery.sql:12)
- dte_nd_reconciliations → dte_nd_attempts (database/068_dte_nd_recovery.sql:13)
- dte_nd_reconciliations → users (database/068_dte_nd_recovery.sql:14)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/068_dte_nd_recovery.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/068_dte_nd_recovery.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/068_dte_nd_recovery.sql | 4 | condicional/candidato |
| CREATE | COLUMN | attempt_id | BIGINT UNSIGNED; NOT NULL | database/068_dte_nd_recovery.sql | 5 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/068_dte_nd_recovery.sql | 6 | condicional/candidato |
| CREATE | COLUMN | xml_sha256 | CHAR(64); NOT NULL | database/068_dte_nd_recovery.sql | 7 | condicional/candidato |
| CREATE | COLUMN | xml_bytes | MEDIUMBLOB; NOT NULL | database/068_dte_nd_recovery.sql | 8 | condicional/candidato |
| CREATE | COLUMN | byte_size | INT UNSIGNED; NOT NULL | database/068_dte_nd_recovery.sql | 9 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/068_dte_nd_recovery.sql | 10 | condicional/candidato |
| CREATE | UNIQUE | uq_nd_reconcile_attempt | (business_id, attempt_id) | database/068_dte_nd_recovery.sql | 11 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/068_dte_nd_recovery.sql | 12 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (attempt_id) → dte_nd_attempts(id) | database/068_dte_nd_recovery.sql | 13 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/068_dte_nd_recovery.sql | 14 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/068_dte_nd_recovery.sql | 15 | condicional/candidato |
