# warranty_replacements

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| warranty_replacements | C | backend/private/service_cases.php | 244 |
| warranty_replacements | R | backend/private/service_cases.php | 62 |
| warranty_replacements | R | backend/private/service_cases.php | 109 |
| warranty_replacements | R | backend/private/service_cases.php | 234 |
| warranty_replacements | R | backend/private/service_cases.php | 243 |

## Rutas candidatas

- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/replacements](../procesos/service_cases-get-service-replacements-213.md)
- [POST /service/replacements](../procesos/service_cases-post-service-replacements-226.md)

## Relaciones históricas de migraciones

- warranty_replacements → serial_sale_units (database/030_warranty_replacements.sql:25)
- warranty_replacements → serial_sale_units (database/030_warranty_replacements.sql:27)
- warranty_replacements → service_cases (database/030_warranty_replacements.sql:29)

## Triggers declarados

