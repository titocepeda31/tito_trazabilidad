# supplier_contacts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| supplier_contacts | C | backend/private/supplier_contacts.php | 54 |
| supplier_contacts | R | backend/private/supplier_contacts.php | 30 |
| supplier_contacts | R | backend/private/supplier_contacts.php | 45 |
| supplier_contacts | R | backend/private/supplier_contacts.php | 48 |
| supplier_contacts | U | backend/private/supplier_contacts.php | 56 |

## Rutas candidatas


## Relaciones históricas de migraciones

- supplier_contacts → suppliers (database/090_supplier_contacts.sql:22)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/090_supplier_contacts.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/090_supplier_contacts.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/090_supplier_contacts.sql | 5 | condicional/candidato |
| CREATE | COLUMN | supplier_id | BIGINT UNSIGNED; NOT NULL | database/090_supplier_contacts.sql | 6 | condicional/candidato |
| CREATE | COLUMN | name | VARCHAR(120); NOT NULL | database/090_supplier_contacts.sql | 7 | condicional/candidato |
| CREATE | COLUMN | role_label | VARCHAR(100); NOT NULL; DEFAULT declarado | database/090_supplier_contacts.sql | 8 | condicional/candidato |
| CREATE | COLUMN | email | VARCHAR(160); NOT NULL; DEFAULT declarado | database/090_supplier_contacts.sql | 9 | condicional/candidato |
| CREATE | COLUMN | phone | VARCHAR(40); NOT NULL; DEFAULT declarado | database/090_supplier_contacts.sql | 10 | condicional/candidato |
| CREATE | COLUMN | is_active | TINYINT(1); NOT NULL; DEFAULT declarado | database/090_supplier_contacts.sql | 11 | condicional/candidato |
| CREATE | COLUMN | revision | INT UNSIGNED; NOT NULL; DEFAULT declarado | database/090_supplier_contacts.sql | 12 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/090_supplier_contacts.sql | 13 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/090_supplier_contacts.sql | 14 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/090_supplier_contacts.sql | 15 | condicional/candidato |
| CREATE | COLUMN | updated_by | BIGINT UNSIGNED; NOT NULL | database/090_supplier_contacts.sql | 16 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/090_supplier_contacts.sql | 17 | condicional/candidato |
| CREATE | COLUMN | updated_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/090_supplier_contacts.sql | 18 | condicional/candidato |
| CREATE | UNIQUE | uq_supplier_contact_request | (business_id, request_id) | database/090_supplier_contacts.sql | 19 | condicional/candidato |
| CREATE | KEY | idx_supplier_contact_list | (business_id, supplier_id, is_active, id) | database/090_supplier_contacts.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | fk_supplier_contact_supplier | (business_id, supplier_id) → suppliers(business_id, id) | database/090_supplier_contacts.sql | 21 | condicional/candidato |
