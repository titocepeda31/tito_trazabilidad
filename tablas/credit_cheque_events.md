# credit_cheque_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_cheque_events | C | backend/private/credit_cheques.php | 40 |
| credit_cheque_events | R | backend/private/credit_cheques.php | 33 |
| credit_cheque_events | R | backend/private/credit_cheques.php | 61 |

## Rutas candidatas

- [POST /credit/cheques](../procesos/credit_cheques-post-credit-cheques-63.md)

## Relaciones históricas de migraciones

- credit_cheque_events → businesses (database/098_credit_cheques.sql:41)
- credit_cheque_events → credit_cheques (database/098_credit_cheques.sql:42)
- credit_cheque_events → users (database/098_credit_cheques.sql:43)

## Triggers declarados

