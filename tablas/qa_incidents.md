# qa_incidents

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| qa_incidents | C | backend/private/qa_incidents.php | 53 |
| qa_incidents | R | backend/private/qa_incidents.php | 35 |
| qa_incidents | R | backend/private/qa_incidents.php | 40 |
| qa_incidents | R | backend/private/qa_incidents.php | 45 |
| qa_incidents | R | backend/private/qa_incidents.php | 51 |
| qa_incidents | R | backend/private/qa_incidents.php | 64 |
| qa_incidents | U | backend/private/qa_incidents.php | 67 |

## Rutas candidatas

- [GET /incidents](../procesos/qa_incidents-get-incidents-30.md)
- [POST /incidents](../procesos/qa_incidents-post-incidents-48.md)

## Relaciones históricas de migraciones

- qa_incident_events → qa_incidents (database/078_qa_incidents.sql:39)
- qa_incidents → businesses (database/078_qa_incidents.sql:22)
- qa_incidents → users (database/078_qa_incidents.sql:23)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/078_qa_incidents.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/078_qa_incidents.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/078_qa_incidents.sql | 4 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/078_qa_incidents.sql | 5 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/078_qa_incidents.sql | 6 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/078_qa_incidents.sql | 7 | condicional/candidato |
| CREATE | COLUMN | module_code | VARCHAR(40); NOT NULL | database/078_qa_incidents.sql | 8 | condicional/candidato |
| CREATE | COLUMN | title | VARCHAR(160); NOT NULL | database/078_qa_incidents.sql | 9 | condicional/candidato |
| CREATE | COLUMN | priority | ENUM(valores omitidos); NOT NULL | database/078_qa_incidents.sql | 10 | condicional/candidato |
| CREATE | COLUMN | description | TEXT; NOT NULL | database/078_qa_incidents.sql | 11 | condicional/candidato |
| CREATE | COLUMN | steps | TEXT; NOT NULL | database/078_qa_incidents.sql | 12 | condicional/candidato |
| CREATE | COLUMN | expected_result | TEXT; NOT NULL | database/078_qa_incidents.sql | 13 | condicional/candidato |
| CREATE | COLUMN | observed_result | TEXT; NOT NULL | database/078_qa_incidents.sql | 14 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NULL | database/078_qa_incidents.sql | 15 | condicional/candidato |
| CREATE | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/078_qa_incidents.sql | 16 | condicional/candidato |
| CREATE | COLUMN | revision | INT UNSIGNED; NOT NULL; DEFAULT declarado | database/078_qa_incidents.sql | 17 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/078_qa_incidents.sql | 18 | condicional/candidato |
| CREATE | COLUMN | updated_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/078_qa_incidents.sql | 19 | condicional/candidato |
| CREATE | UNIQUE | uq_qa_incident_request | (business_id, request_id) | database/078_qa_incidents.sql | 20 | condicional/candidato |
| CREATE | KEY | idx_qa_incident_filter | (business_id, status, module_code, id) | database/078_qa_incidents.sql | 21 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/078_qa_incidents.sql | 22 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/078_qa_incidents.sql | 23 | condicional/candidato |
