# product_import_chunks

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| product_import_chunks | C | backend/private/import_products.php | 143 |
| product_import_chunks | R | backend/private/import_products.php | 85 |
| product_import_chunks | R | backend/private/import_products.php | 99 |
| product_import_chunks | U | backend/private/import_products.php | 218 |

## Rutas candidatas

- [POST /products/import](../procesos/index-post-products-import-235.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
