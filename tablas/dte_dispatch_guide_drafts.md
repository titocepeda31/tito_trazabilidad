# dte_dispatch_guide_drafts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_dispatch_guide_drafts | C | backend/private/dte_dispatch_guides.php | 88 |
| dte_dispatch_guide_drafts | R | backend/private/dte_commercial_mail.php | 32 |
| dte_dispatch_guide_drafts | R | backend/private/dte_dispatch_guides.php | 55 |
| dte_dispatch_guide_drafts | R | backend/private/dte_dispatch_guides.php | 65 |
| dte_dispatch_guide_drafts | R | backend/private/dte_dispatch_guides.php | 71 |
| dte_dispatch_guide_drafts | R | backend/private/dte_dispatch_guides.php | 86 |
| dte_dispatch_guide_drafts | R | backend/private/dte_dispatch_guides.php | 97 |
| dte_dispatch_guide_drafts | R | backend/private/dte_dispatch_guides.php | 99 |
| dte_dispatch_guide_drafts | R | backend/private/dte_guide_emission.php | 66 |
| dte_dispatch_guide_drafts | R | backend/private/dte_guide_emission.php | 93 |
| dte_dispatch_guide_drafts | R | backend/private/dte_guide_emission.php | 104 |
| dte_dispatch_guide_drafts | R | backend/private/dte_guide_reconciliation.php | 61 |
| dte_dispatch_guide_drafts | R | backend/private/dte_guide_reconciliation.php | 81 |
| dte_dispatch_guide_drafts | R | backend/private/dte_guide_reconciliation.php | 88 |
| dte_dispatch_guide_drafts | R | backend/private/dte_guide_reconciliation.php | 108 |
| dte_dispatch_guide_drafts | U | backend/private/dte_dispatch_guides.php | 100 |

## Rutas candidatas

- [GET /dte/dispatch-guides](../procesos/dte_dispatch_guides-get-dte-dispatch-guides-62.md)

## Relaciones históricas de migraciones

- dte_dispatch_guide_drafts → businesses (database/058_dte_dispatch_guide_drafts.sql:26)
- dte_dispatch_guide_drafts → dte_config_versions (database/058_dte_dispatch_guide_drafts.sql:29)
- dte_dispatch_guide_drafts → quote_dispatches (database/058_dte_dispatch_guide_drafts.sql:27)
- dte_dispatch_guide_drafts → sales (database/058_dte_dispatch_guide_drafts.sql:28)
- dte_dispatch_guide_drafts → users (database/058_dte_dispatch_guide_drafts.sql:30)
- dte_dispatch_guide_drafts → users (database/058_dte_dispatch_guide_drafts.sql:31)
- dte_guide_attempts → dte_dispatch_guide_drafts (database/069_dte_guide_attempts.sql:31)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/058_dte_dispatch_guide_drafts.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/058_dte_dispatch_guide_drafts.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/058_dte_dispatch_guide_drafts.sql | 4 | condicional/candidato |
| CREATE | COLUMN | dispatch_id | BIGINT UNSIGNED; NOT NULL | database/058_dte_dispatch_guide_drafts.sql | 5 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/058_dte_dispatch_guide_drafts.sql | 6 | condicional/candidato |
| CREATE | COLUMN | config_id | BIGINT UNSIGNED; NOT NULL | database/058_dte_dispatch_guide_drafts.sql | 7 | condicional/candidato |
| CREATE | COLUMN | active_slot | TINYINT UNSIGNED; NULL; DEFAULT declarado | database/058_dte_dispatch_guide_drafts.sql | 8 | condicional/candidato |
| CREATE | COLUMN | snapshot_json | MEDIUMTEXT; NOT NULL | database/058_dte_dispatch_guide_drafts.sql | 9 | condicional/candidato |
| CREATE | COLUMN | snapshot_sha256 | CHAR(64); NOT NULL | database/058_dte_dispatch_guide_drafts.sql | 10 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/058_dte_dispatch_guide_drafts.sql | 11 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/058_dte_dispatch_guide_drafts.sql | 12 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/058_dte_dispatch_guide_drafts.sql | 13 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/058_dte_dispatch_guide_drafts.sql | 14 | condicional/candidato |
| CREATE | COLUMN | discarded_by | BIGINT UNSIGNED; NULL | database/058_dte_dispatch_guide_drafts.sql | 15 | condicional/candidato |
| CREATE | COLUMN | discarded_at | DATETIME; NULL | database/058_dte_dispatch_guide_drafts.sql | 16 | condicional/candidato |
| CREATE | COLUMN | discard_reason | VARCHAR(500); NULL | database/058_dte_dispatch_guide_drafts.sql | 17 | condicional/candidato |
| CREATE | COLUMN | discard_evidence | VARCHAR(250); NULL | database/058_dte_dispatch_guide_drafts.sql | 18 | condicional/candidato |
| CREATE | COLUMN | discard_request_id | CHAR(36); NULL | database/058_dte_dispatch_guide_drafts.sql | 19 | condicional/candidato |
| CREATE | COLUMN | discard_hash | CHAR(64); NULL | database/058_dte_dispatch_guide_drafts.sql | 20 | condicional/candidato |
| CREATE | UNIQUE | uq_guide_active_dispatch | (business_id, dispatch_id, active_slot) | database/058_dte_dispatch_guide_drafts.sql | 21 | condicional/candidato |
| CREATE | UNIQUE | uq_guide_active_sale | (business_id, sale_id, active_slot) | database/058_dte_dispatch_guide_drafts.sql | 22 | condicional/candidato |
| CREATE | UNIQUE | uq_guide_request | (business_id, request_id) | database/058_dte_dispatch_guide_drafts.sql | 23 | condicional/candidato |
| CREATE | UNIQUE | uq_guide_discard_request | (business_id, discard_request_id) | database/058_dte_dispatch_guide_drafts.sql | 24 | condicional/candidato |
| CREATE | KEY | idx_guide_history | (business_id, id) | database/058_dte_dispatch_guide_drafts.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/058_dte_dispatch_guide_drafts.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (dispatch_id) → quote_dispatches(id) | database/058_dte_dispatch_guide_drafts.sql | 27 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_id) → sales(id) | database/058_dte_dispatch_guide_drafts.sql | 28 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (config_id) → dte_config_versions(id) | database/058_dte_dispatch_guide_drafts.sql | 29 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/058_dte_dispatch_guide_drafts.sql | 30 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (discarded_by) → users(id) | database/058_dte_dispatch_guide_drafts.sql | 31 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/058_dte_dispatch_guide_drafts.sql | 32 | condicional/candidato |
