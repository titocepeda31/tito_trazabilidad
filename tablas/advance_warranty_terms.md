# advance_warranty_terms

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_warranty_terms | C | backend/private/advance_warranties.php | 65 |
| advance_warranty_terms | R | backend/private/advance_warranties.php | 87 |

## Rutas candidatas

- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- advance_warranty_terms → businesses (database/102_advance_dispatch_warranties.sql:22)
- advance_warranty_terms → sale_items (database/102_advance_dispatch_warranties.sql:24)
- advance_warranty_terms → sales (database/102_advance_dispatch_warranties.sql:23)
- advance_warranty_terms → warranty_policies (database/102_advance_dispatch_warranties.sql:25)

## Triggers declarados

