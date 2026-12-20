# dte_sale_test_attempts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_sale_test_attempts | C | backend/private/dte_sale_test.php | 160 |
| dte_sale_test_attempts | R | backend/private/advance_dispatches.php | 83 |
| dte_sale_test_attempts | R | backend/private/advance_dispatches.php | 260 |
| dte_sale_test_attempts | R | backend/private/advance_dispatches.php | 287 |
| dte_sale_test_attempts | R | backend/private/dte_sale_test.php | 15 |
| dte_sale_test_attempts | R | backend/private/dte_sale_test.php | 18 |
| dte_sale_test_attempts | R | backend/private/dte_sale_test.php | 23 |
| dte_sale_test_attempts | R | backend/private/dte_sale_test.php | 92 |
| dte_sale_test_attempts | R | backend/private/dte_sale_test.php | 101 |
| dte_sale_test_attempts | R | backend/private/dte_sale_test.php | 122 |
| dte_sale_test_attempts | R | backend/private/dte_sale_test.php | 155 |
| dte_sale_test_attempts | R | backend/private/inventory_reports.php | 75 |
| dte_sale_test_attempts | U | backend/private/dte_sale_test.php | 164 |
| dte_sale_test_attempts | U | backend/private/dte_sale_test.php | 178 |

## Rutas candidatas

- [GET /dte/sale-test](../procesos/dte_sale_test-get-dte-sale-test-114.md)
- [POST /dte/lab/emit](../procesos/dte_lab-post-dte-lab-emit-124.md)
- [POST /dte/sandbox/attempts](../procesos/dte_sandbox-post-dte-sandbox-attempts-80.md)

## Relaciones históricas de migraciones

- advance_dispatches → dte_sale_test_attempts (database/101_advance_dispatches.sql:35)
- dte_sale_test_attempts → businesses (database/080_dte_sale_test.sql:36)
- dte_sale_test_attempts → dte_sale_test_attempts (database/080_dte_sale_test.sql:39)
- dte_sale_test_attempts → sales (database/080_dte_sale_test.sql:38)
- dte_sale_test_attempts → users (database/080_dte_sale_test.sql:37)

## Triggers declarados

