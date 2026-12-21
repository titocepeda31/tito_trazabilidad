# cash_movements

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| cash_movements | C | backend/private/cash_register.php | 105 |
| cash_movements | C | backend/private/cash_register.php | 144 |
| cash_movements | C | backend/private/cash_register.php | 467 |
| cash_movements | R | backend/private/cash_register.php | 164 |
| cash_movements | R | backend/private/cash_register.php | 261 |
| cash_movements | R | backend/private/cash_register.php | 456 |

## Rutas candidatas

- [GET /cash/current](../procesos/cash_register-get-cash-current-225.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-290.md)

## Relaciones históricas de migraciones

- cash_movements → quote_advance_movements (database/025_quote_advances.sql:40)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| MODIFY | COLUMN | movement_type | ENUM(valores omitidos); NOT NULL | database/025_quote_advances.sql | 34 | declarado |
| ADD | COLUMN | source_quote_advance_id | BIGINT UNSIGNED; NULL | database/025_quote_advances.sql | 35 | condicional/candidato |
| CREATE | UNIQUE | uq_cash_quote_advance | (source_quote_advance_id) | database/025_quote_advances.sql | 36 | condicional/candidato |
| ADD | FOREIGN | fk_cash_quote_advance | (source_quote_advance_id) → quote_advance_movements(id) | database/025_quote_advances.sql | 39 | declarado |
