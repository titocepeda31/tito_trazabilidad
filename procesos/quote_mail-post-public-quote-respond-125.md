# POST /public/quote/respond

backend/private/quote_mail.php:125

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_mail_deliveries | U | backend/private/quote_mail.php | 136 |
| quotes | U | backend/private/quote_mail.php | 135 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| businesses | R | backend/private/origin_catalog.php | 38 |
| habitual_clients | R | backend/private/quote_mail.php | 31 |
| quote_events | C | backend/private/quotes.php | 40 |
| quote_mail_deliveries | R | backend/private/quote_mail.php | 26 |
| quotes | R | backend/private/quotes.php | 44 |
