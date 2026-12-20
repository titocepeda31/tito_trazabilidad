# warehouse_adjustments

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| warehouse_adjustments | C | backend/private/pilot_completion.php | 73 |
| warehouse_adjustments | R | backend/private/pilot_completion.php | 44 |
| warehouse_adjustments | R | backend/private/pilot_completion.php | 118 |
| warehouse_adjustments | U | backend/private/pilot_completion.php | 110 |

## Rutas candidatas

- [GET /warehouse-adjustments](../procesos/pilot_completion-get-warehouse-adjustments-42.md)
- [POST /stock/adjust-by-location](../procesos/pilot_completion-post-stock-adjust-by-location-49.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
