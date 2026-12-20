# product_suppliers

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| product_suppliers | C | backend/private/origin_catalog.php | 134 |
| product_suppliers | C/U | backend/private/receipts.php | 19 |
| product_suppliers | D | backend/private/origin_catalog.php | 133 |
| product_suppliers | R | backend/private/origin_catalog.php | 107 |
| product_suppliers | R | backend/private/origin_catalog.php | 121 |

## Rutas candidatas

- [GET /origin-catalog/products](../procesos/origin_catalog-get-origin-catalog-products-100.md)
- [POST /receipts](../procesos/receipts-post-receipts-73.md)

## Relaciones históricas de migraciones

- product_suppliers → products (database/007_origin_catalog.sql:63)
- product_suppliers → suppliers (database/007_origin_catalog.sql:64)

## Triggers declarados

