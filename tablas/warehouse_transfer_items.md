# warehouse_transfer_items

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| warehouse_transfer_items | C | backend/private/warehouses.php | 626 |
| warehouse_transfer_items | R | backend/private/warehouses.php | 572 |
| warehouse_transfer_items | R | backend/private/warehouses.php | 580 |

## Rutas candidatas

- [GET /warehouse-transfers](../procesos/warehouses-get-warehouse-transfers-570.md)
- [POST /warehouse-transfers](../procesos/warehouses-post-warehouse-transfers-588.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
