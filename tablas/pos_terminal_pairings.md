# pos_terminal_pairings

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| pos_terminal_pairings | U | backend/private/warehouses.php | 289 |
| pos_terminal_pairings | U | backend/private/warehouses.php | 357 |
| pos_terminal_pairings | U | backend/private/warehouses.php | 383 |

## Rutas candidatas


## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| ADD | COLUMN | target_terminal_id | BIGINT UNSIGNED; NULL | database/081_terminal_registry.sql | 7 | condicional/candidato |
| ADD | COLUMN | cancelled_at | DATETIME; NULL | database/081_terminal_registry.sql | 8 | condicional/candidato |
| ADD | INDEX | if |  | database/081_terminal_registry.sql | 9 | condicional/candidato |
| MODIFY | COLUMN | kind | ENUM(valores omitidos); NOT NULL | database/082_terminal_permanent.sql | 5 | declarado |
