# warranty_hold_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| warranty_hold_events | C | backend/private/service_cases.php | 156 |
| warranty_hold_events | R | backend/private/service_cases.php | 125 |
| warranty_hold_events | R | backend/private/service_cases.php | 139 |
| warranty_hold_events | R | backend/private/service_cases.php | 142 |
| warranty_hold_events | R | backend/private/traceability.php | 88 |

## Rutas candidatas


## Relaciones históricas de migraciones

- warranty_hold_events → serial_unit_events (database/032_warranty_hold_events.sql:25)
- warranty_hold_events → serial_units (database/032_warranty_hold_events.sql:23)
- warranty_hold_events → warehouses (database/032_warranty_hold_events.sql:27)

## Triggers declarados

