# qa_incident_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| qa_incident_events | C | backend/private/qa_incidents.php | 66 |
| qa_incident_events | R | backend/private/qa_incidents.php | 46 |
| qa_incident_events | R | backend/private/qa_incidents.php | 63 |

## Rutas candidatas


## Relaciones históricas de migraciones

- qa_incident_events → businesses (database/078_qa_incidents.sql:38)
- qa_incident_events → qa_incidents (database/078_qa_incidents.sql:39)
- qa_incident_events → users (database/078_qa_incidents.sql:40)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/078_qa_incidents.sql | 26 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/078_qa_incidents.sql | 26 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/078_qa_incidents.sql | 27 | condicional/candidato |
| CREATE | COLUMN | incident_id | BIGINT UNSIGNED; NOT NULL | database/078_qa_incidents.sql | 28 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/078_qa_incidents.sql | 29 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/078_qa_incidents.sql | 30 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/078_qa_incidents.sql | 31 | condicional/candidato |
| CREATE | COLUMN | from_status | VARCHAR(20); NOT NULL | database/078_qa_incidents.sql | 32 | condicional/candidato |
| CREATE | COLUMN | to_status | VARCHAR(20); NOT NULL | database/078_qa_incidents.sql | 33 | condicional/candidato |
| CREATE | COLUMN | note | TEXT; NOT NULL | database/078_qa_incidents.sql | 34 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/078_qa_incidents.sql | 35 | condicional/candidato |
| CREATE | UNIQUE | uq_qa_event_request | (business_id, request_id) | database/078_qa_incidents.sql | 36 | condicional/candidato |
| CREATE | KEY | idx_qa_event_history | (business_id, incident_id, id) | database/078_qa_incidents.sql | 37 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/078_qa_incidents.sql | 38 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (incident_id) → qa_incidents(id) | database/078_qa_incidents.sql | 39 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/078_qa_incidents.sql | 40 | condicional/candidato |
