# credit_cheques

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_cheques | C | backend/private/credit_cheques.php | 77 |
| credit_cheques | R | backend/private/credit_cheques.php | 60 |
| credit_cheques | R | backend/private/credit_cheques.php | 74 |
| credit_cheques | R | backend/private/credit_cheques.php | 76 |
| credit_cheques | R | backend/private/credit_cheques.php | 89 |
| credit_cheques | R | backend/private/credit_cheques.php | 119 |
| credit_cheques | U | backend/private/credit_cheques.php | 132 |

## Rutas candidatas

- [POST /credit/cheques](../procesos/credit_cheques-post-credit-cheques-63.md)

## Relaciones históricas de migraciones

- credit_cheque_collections → credit_cheques (database/099_credit_cheque_collections.sql:12)
- credit_cheque_events → credit_cheques (database/098_credit_cheques.sql:42)
- credit_cheques → businesses (database/098_credit_cheques.sql:20)
- credit_cheques → credit_accounts (database/098_credit_cheques.sql:21)
- credit_cheques → habitual_clients (database/098_credit_cheques.sql:22)
- credit_cheques → users (database/098_credit_cheques.sql:23)

## Triggers declarados

