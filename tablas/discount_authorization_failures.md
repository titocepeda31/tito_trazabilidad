# discount_authorization_failures

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| discount_authorization_failures | C | backend/private/discount_approvals.php | 107 |
| discount_authorization_failures | R | backend/private/discount_approvals.php | 101 |

## Rutas candidatas

- [POST /sales/discount-approve](../procesos/discount_approvals-post-sales-discount-approve-87.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
