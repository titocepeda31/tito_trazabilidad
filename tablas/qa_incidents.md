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

