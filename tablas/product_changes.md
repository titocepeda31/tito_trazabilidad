# product_changes

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| product_changes | C | backend/private/catalog_maintenance.php | 47 |
| product_changes | C | backend/private/product_families.php | 74 |
| product_changes | R | backend/private/inventory_reports.php | 35 |

## Rutas candidatas

- [GET /inventory/changes](../procesos/inventory_reports-get-inventory-changes-29.md)
- [POST /reports/product-families](../procesos/product_families-post-reports-product-families-40.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
