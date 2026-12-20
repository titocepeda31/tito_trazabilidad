# cash_policy

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| cash_policy | C/U | backend/private/cash_register.php | 525 |
| cash_policy | R | backend/private/cash_register.php | 68 |

## Rutas candidatas

- [POST /cash/policy](../procesos/cash_register-post-cash-policy-506.md)

## Relaciones históricas de migraciones


## Triggers declarados

