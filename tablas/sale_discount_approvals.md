# sale_discount_approvals

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sale_discount_approvals | C | backend/private/delegated_permissions.php | 100 |
| sale_discount_approvals | C | backend/private/discount_approvals.php | 140 |
| sale_discount_approvals | R | backend/private/discount_approvals.php | 68 |
| sale_discount_approvals | R | backend/private/discount_approvals.php | 148 |
| sale_discount_approvals | U | backend/private/discount_approvals.php | 80 |

## Rutas candidatas

- [POST /sales](../procesos/index-post-sales-290.md)
- [POST /sales/delegated-discount-approve](../procesos/delegated_permissions-post-sales-delegated-discount-approve-86.md)
- [POST /sales/discount-approve](../procesos/discount_approvals-post-sales-discount-approve-87.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
