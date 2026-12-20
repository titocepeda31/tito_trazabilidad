# warehouse_transfers

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| warehouse_transfers | C | backend/private/warehouses.php | 620 |
| warehouse_transfers | R | backend/private/warehouses.php | 572 |
| warehouse_transfers | R | backend/private/warehouses.php | 577 |
| warehouse_transfers | R | backend/private/warehouses.php | 615 |
| warehouse_transfers | R | backend/private/warehouses.php | 656 |

## Rutas candidatas

- [GET /warehouse-transfers](../procesos/warehouses-get-warehouse-transfers-570.md)
- [POST /warehouse-transfers](../procesos/warehouses-post-warehouse-transfers-588.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
