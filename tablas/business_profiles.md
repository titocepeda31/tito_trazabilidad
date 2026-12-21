# business_profiles

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| business_profiles | C | backend/private/platform.php | 85 |
| business_profiles | C/U | backend/private/organization.php | 58 |
| business_profiles | C/U | backend/private/platform.php | 122 |
| business_profiles | R | backend/private/dte.php | 16 |
| business_profiles | R | backend/private/organization.php | 36 |
| business_profiles | R | backend/private/organization.php | 43 |
| business_profiles | R | backend/private/pilot_setup.php | 14 |
| business_profiles | R | backend/private/platform.php | 65 |
| business_profiles | R | backend/private/quote_presentation.php | 32 |
| business_profiles | R | backend/private/receipt_xml.php | 69 |

## Rutas candidatas

- [GET /dte/provider/lookup](../procesos/dte_lookup-get-dte-provider-lookup-57.md)
- [GET /dte/sandbox/lookup](../procesos/dte_lookup-get-dte-sandbox-lookup-63.md)
- [GET /organization](../procesos/organization-get-organization-41.md)
- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /platform/businesses](../procesos/platform-get-platform-businesses-60.md)
- [POST /dte/config](../procesos/dte-post-dte-config-158.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /dte/lab/emit](../procesos/dte_lab-post-dte-lab-emit-124.md)
- [POST /organization/profile](../procesos/organization-post-organization-profile-51.md)
- [POST /platform/businesses](../procesos/platform-post-platform-businesses-68.md)
- [POST /receipts](../procesos/receipts-post-receipts-73.md)
- [POST /receipts/xml/preview](../procesos/receipt_xml-post-receipts-xml-preview-171.md)
- [POST /receipts/xml/supplier](../procesos/receipt_xml-post-receipts-xml-supplier-149.md)

## Relaciones históricas de migraciones

- business_profiles → businesses (database/001_organization.sql:12)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/001_organization.sql | 5 | condicional/candidato |
| CREATE | PRIMARY | primary | (business_id) | database/001_organization.sql | 5 | condicional/candidato |
| CREATE | COLUMN | legal_name | VARCHAR(160); NOT NULL; DEFAULT declarado | database/001_organization.sql | 6 | condicional/candidato |
| CREATE | COLUMN | tax_id | VARCHAR(16); NOT NULL; DEFAULT declarado | database/001_organization.sql | 7 | condicional/candidato |
| CREATE | COLUMN | address | VARCHAR(200); NOT NULL; DEFAULT declarado | database/001_organization.sql | 8 | condicional/candidato |
| CREATE | COLUMN | city | VARCHAR(100); NOT NULL; DEFAULT declarado | database/001_organization.sql | 9 | condicional/candidato |
| CREATE | COLUMN | email | VARCHAR(160); NOT NULL; DEFAULT declarado | database/001_organization.sql | 10 | condicional/candidato |
| CREATE | COLUMN | phone | VARCHAR(40); NOT NULL; DEFAULT declarado | database/001_organization.sql | 11 | condicional/candidato |
| CREATE | FOREIGN | fk_org_profile_business | (business_id) → businesses(id) | database/001_organization.sql | 12 | condicional/candidato |
