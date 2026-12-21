# company_mail_settings

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| company_mail_settings | C/U | backend/private/company_mail.php | 105 |
| company_mail_settings | R | backend/private/company_mail.php | 41 |
| company_mail_settings | U | backend/private/company_mail.php | 119 |
| company_mail_settings | U | backend/private/company_mail.php | 122 |
| company_mail_settings | U | backend/private/company_mail.php | 133 |

## Rutas candidatas

- [GET /settings/mail](../procesos/company_mail-get-settings-mail-90.md)
- [POST /settings/mail](../procesos/company_mail-post-settings-mail-94.md)
- [POST /settings/mail/enable](../procesos/company_mail-post-settings-mail-enable-126.md)
- [POST /settings/mail/test](../procesos/company_mail-post-settings-mail-test-110.md)

## Relaciones históricas de migraciones

- company_mail_settings → businesses (database/107_company_mail_settings.sql:16)
- company_mail_settings → users (database/107_company_mail_settings.sql:17)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/107_company_mail_settings.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (business_id) | database/107_company_mail_settings.sql | 3 | condicional/candidato |
| CREATE | COLUMN | smtp_host | VARCHAR(253); NOT NULL | database/107_company_mail_settings.sql | 4 | condicional/candidato |
| CREATE | COLUMN | smtp_port | SMALLINT UNSIGNED; NOT NULL | database/107_company_mail_settings.sql | 5 | condicional/candidato |
| CREATE | COLUMN | smtp_user | VARCHAR(254); NOT NULL | database/107_company_mail_settings.sql | 6 | condicional/candidato |
| CREATE | COLUMN | password_box | TEXT; NOT NULL | database/107_company_mail_settings.sql | 7 | condicional/candidato |
| CREATE | COLUMN | sender_email | VARCHAR(254); NOT NULL | database/107_company_mail_settings.sql | 8 | condicional/candidato |
| CREATE | COLUMN | sender_name | VARCHAR(120); NOT NULL | database/107_company_mail_settings.sql | 9 | condicional/candidato |
| CREATE | COLUMN | revision | INT UNSIGNED; NOT NULL; DEFAULT declarado | database/107_company_mail_settings.sql | 10 | condicional/candidato |
| CREATE | COLUMN | enabled | TINYINT(1); NOT NULL; DEFAULT declarado | database/107_company_mail_settings.sql | 11 | condicional/candidato |
| CREATE | COLUMN | test_status | ENUM(valores omitidos); NULL | database/107_company_mail_settings.sql | 12 | condicional/candidato |
| CREATE | COLUMN | last_test_at | DATETIME; NULL | database/107_company_mail_settings.sql | 13 | condicional/candidato |
| CREATE | COLUMN | updated_by | BIGINT UNSIGNED; NOT NULL | database/107_company_mail_settings.sql | 14 | condicional/candidato |
| CREATE | COLUMN | updated_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/107_company_mail_settings.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | fk_company_mail_business | (business_id) → businesses(id) | database/107_company_mail_settings.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | fk_company_mail_actor | (updated_by) → users(id) | database/107_company_mail_settings.sql | 17 | condicional/candidato |
