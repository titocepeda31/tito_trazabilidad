# business_access_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| business_access_events | C | backend/private/platform.php | 139 |

## Rutas candidatas


## Relaciones históricas de migraciones

- business_access_events → businesses (database/003_business_access.sql:18)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/003_business_access.sql | 12 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/003_business_access.sql | 12 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/003_business_access.sql | 13 | condicional/candidato |
| CREATE | COLUMN | is_active | TINYINT(1); NOT NULL | database/003_business_access.sql | 14 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(250); NOT NULL; DEFAULT declarado | database/003_business_access.sql | 15 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/003_business_access.sql | 16 | condicional/candidato |
| CREATE | KEY | idx_access_event_business | (business_id, id) | database/003_business_access.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | fk_platform_event_business | (business_id) → businesses(id) | database/003_business_access.sql | 18 | condicional/candidato |
