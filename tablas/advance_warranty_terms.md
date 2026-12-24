# advance_warranty_terms

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_warranty_terms | C | backend/private/advance_warranties.php | 65 |
| advance_warranty_terms | R | backend/private/advance_warranties.php | 87 |

## Rutas candidatas

- [POST /sales](../procesos/index-post-sales-310.md)

## Relaciones históricas de migraciones

- advance_warranty_terms → businesses (database/102_advance_dispatch_warranties.sql:22)
- advance_warranty_terms → sale_items (database/102_advance_dispatch_warranties.sql:24)
- advance_warranty_terms → sales (database/102_advance_dispatch_warranties.sql:23)
- advance_warranty_terms → warranty_policies (database/102_advance_dispatch_warranties.sql:25)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/102_advance_dispatch_warranties.sql | 7 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/102_advance_dispatch_warranties.sql | 8 | condicional/candidato |
| CREATE | COLUMN | sale_item_id | BIGINT UNSIGNED; NOT NULL | database/102_advance_dispatch_warranties.sql | 9 | condicional/candidato |
| CREATE | COLUMN | kind | ENUM(valores omitidos); NOT NULL | database/102_advance_dispatch_warranties.sql | 10 | condicional/candidato |
| CREATE | COLUMN | policy_id | BIGINT UNSIGNED; NULL | database/102_advance_dispatch_warranties.sql | 11 | condicional/candidato |
| CREATE | COLUMN | offered | TINYINT UNSIGNED; NULL | database/102_advance_dispatch_warranties.sql | 12 | condicional/candidato |
| CREATE | COLUMN | duration_value | INT UNSIGNED; NULL | database/102_advance_dispatch_warranties.sql | 13 | condicional/candidato |
| CREATE | COLUMN | duration_unit | ENUM(valores omitidos); NULL | database/102_advance_dispatch_warranties.sql | 14 | condicional/candidato |
| CREATE | COLUMN | start_event | ENUM(valores omitidos); NOT NULL | database/102_advance_dispatch_warranties.sql | 15 | condicional/candidato |
| CREATE | COLUMN | terms | TEXT; NOT NULL | database/102_advance_dispatch_warranties.sql | 16 | condicional/candidato |
| CREATE | COLUMN | manufacturer_name | VARCHAR(150); NULL | database/102_advance_dispatch_warranties.sql | 17 | condicional/candidato |
| CREATE | COLUMN | activation_status | ENUM(valores omitidos); NOT NULL | database/102_advance_dispatch_warranties.sql | 18 | condicional/candidato |
| CREATE | COLUMN | sold_on | DATE; NOT NULL | database/102_advance_dispatch_warranties.sql | 19 | condicional/candidato |
| CREATE | PRIMARY | primary | (business_id, sale_item_id, kind) | database/102_advance_dispatch_warranties.sql | 20 | condicional/candidato |
| CREATE | KEY | ix_adv_terms_sale | (business_id, sale_id, sale_item_id) | database/102_advance_dispatch_warranties.sql | 21 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/102_advance_dispatch_warranties.sql | 22 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_id) → sales(id) | database/102_advance_dispatch_warranties.sql | 23 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_item_id) → sale_items(id) | database/102_advance_dispatch_warranties.sql | 24 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (policy_id) → warranty_policies(id) | database/102_advance_dispatch_warranties.sql | 25 | condicional/candidato |
